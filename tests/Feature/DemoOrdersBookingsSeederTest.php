<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Membership;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use App\Models\Room;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DemoOrdersBookingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class DemoOrdersBookingsSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auto_translate.enabled' => false]);
    }

    public function test_seeder_is_idempotent_and_populates_dashboards(): void
    {
        // Υπάρχων customer: ο seeder δεν πρέπει να αλλάξει κωδικό.
        $existing = new User();
        $existing->forceFill([
            'username' => 'customer',
            'fullname' => 'Υπάρχων Πελάτης',
            'email' => 'customer@example.test',
            'password' => self::passwordHash(),
            'active' => 1,
            'email_verified_at' => now(),
        ])->save();
        $passwordBefore = $existing->password;

        $this->seed(DemoOrdersBookingsSeeder::class);

        $this->assertSame($passwordBefore, $existing->fresh()->password);
        foreach (['customer', 'demoCustomer2', 'companyManager', 'accommodationManager'] as $username) {
            $this->assertTrue(User::where('username', $username)->exists(), $username);
        }
        $this->assertTrue($existing->fresh()->hasRole('Customer'));

        $customer = User::where('username', 'customer')->firstOrFail();
        $customer2 = User::where('username', 'demoCustomer2')->firstOrFail();
        $companyOwner = User::where('username', 'companyManager')->firstOrFail();
        $accommodationOwner = User::where('username', 'accommodationManager')->firstOrFail();

        $orders = Order::where('billing_email', 'like', 'demo-activity-order-%@example.test');
        $bookings = Booking::where('email', 'like', 'demo-activity-booking-%@example.test');

        $this->assertSame(12, (clone $orders)->count());
        $this->assertSame(12, (clone $bookings)->count());
        $this->assertSame(8, (clone $orders)->where('user_id', $customer->id)->count());
        $this->assertSame(4, (clone $orders)->where('user_id', $customer2->id)->count());
        $this->assertSame(7, (clone $bookings)->where('user_id', $customer->id)->count());
        $this->assertSame(5, (clone $bookings)->where('user_id', $customer2->id)->count());

        $this->assertEqualsCanonicalizing(
            ['Pending', 'Confirmed', 'Shipped', 'ReadyForPickup', 'Completed', 'Rejected', 'Cancelled'],
            (clone $orders)->pluck('status')->unique()->values()->all()
        );
        $this->assertEqualsCanonicalizing(
            ['Pending', 'Confirmed', 'Rejected', 'CanceledByUser', 'CanceledByAdmin'],
            (clone $bookings)->pluck('status')->unique()->values()->all()
        );
        $this->assertGreaterThanOrEqual(3, (clone $orders)->where('status', 'Pending')->count());

        // Owner dashboards: εισερχόμενες παραγγελίες/κρατήσεις.
        $this->assertGreaterThan(0, (clone $orders)
            ->whereHas('company', fn ($q) => $q->where('user_id', $companyOwner->id))->count());
        $this->assertGreaterThan(0, (clone $bookings)
            ->whereHas('room.accommodation', fn ($q) => $q->where('user_id', $accommodationOwner->id))->count());

        $this->assertGreaterThanOrEqual(3, Company::where('active', 1)->count());
        $this->assertGreaterThanOrEqual(3, Accommodation::where('active', 1)->count());
        $this->assertSame(3, (clone $orders)->pluck('company_id')->unique()->count());
        $this->assertSame(3, (clone $bookings)
            ->join('rooms', 'rooms.id', '=', 'bookings.room_id')
            ->pluck('rooms.accommodation_id')->unique()->count());

        // Ενεργές συνδρομές owners για owner panel.
        foreach ([$companyOwner, $accommodationOwner] as $owner) {
            $this->assertTrue(Membership::where('user_id', $owner->id)
                ->whereRaw('LOWER(status) = ?', ['active'])
                ->whereDate('end_date', '>=', now()->toDateString())->exists());
        }

        $counts = $this->counts();
        $stock = (int) Product::sum('stock');

        $this->seed(DemoOrdersBookingsSeeder::class);

        $this->assertSame($counts, $this->counts());
        $this->assertSame($stock, (int) Product::sum('stock'));
        $this->assertSame($passwordBefore, $existing->fresh()->password);

        // Κανένα διπλό demo key.
        $this->assertSame(0, DB::table('orders')
            ->where('billing_email', 'like', 'demo-activity-order-%@example.test')
            ->select('billing_email')->groupBy('billing_email')
            ->havingRaw('COUNT(*) > 1')->get()->count());
        $this->assertSame(0, DB::table('bookings')
            ->where('email', 'like', 'demo-activity-booking-%@example.test')
            ->select('email')->groupBy('email')
            ->havingRaw('COUNT(*) > 1')->get()->count());
    }

    public function test_order_and_booking_totals_are_coherent(): void
    {
        $this->seed(DemoOrdersBookingsSeeder::class);

        $orders = Order::where('billing_email', 'like', 'demo-activity-order-%@example.test')
            ->with(['lines.product', 'company'])->get();
        $this->assertCount(12, $orders);

        foreach ($orders as $order) {
            $this->assertGreaterThanOrEqual(1, $order->lines->count(), 'order lines');
            $lineSubtotal = round($order->lines->sum(
                fn ($line) => (float) $line->price * (int) $line->quantity
            ), 2);
            $this->assertEqualsWithDelta($lineSubtotal, (float) $order->billing_subtotal, 0.01);
            $this->assertEqualsWithDelta(
                (float) $order->billing_subtotal + (float) $order->billing_tax + (float) $order->shipping_cost,
                (float) $order->billing_total,
                0.01
            );
            $this->assertLessThanOrEqual((float) $order->billing_total + 0.01, (float) $order->amount_paid);
            $this->assertLessThanOrEqual((float) $order->billing_total + 0.01, (float) $order->deposit_amount);

            if ($order->payment_status === 'paid') {
                $this->assertEqualsWithDelta((float) $order->billing_total, (float) $order->amount_paid, 0.01);
            }
            if ($order->payment_status === 'deposit_paid') {
                $this->assertEqualsWithDelta((float) $order->deposit_amount, (float) $order->amount_paid, 0.01);
            }
            foreach ($order->lines as $line) {
                $this->assertSame((int) $order->company_id, (int) $line->product->company_id);
                $this->assertNotEmpty($line->title);
            }
        }

        $bookings = Booking::where('email', 'like', 'demo-activity-booking-%@example.test')
            ->with('extras')->get();
        $this->assertCount(12, $bookings);

        foreach ($bookings as $booking) {
            $nights = Carbon::parse($booking->check_in_date)
                ->diffInDays(Carbon::parse($booking->check_out_date));
            $this->assertSame($nights, (int) $booking->nights);
            $this->assertGreaterThan(0, $nights);
            $this->assertEqualsWithDelta(
                (float) $booking->room_total + (float) $booking->extras_total,
                (float) $booking->total_price,
                0.01
            );
            $this->assertEqualsWithDelta(
                (float) $booking->extras->sum('total'),
                (float) $booking->extras_total,
                0.01
            );
            $this->assertLessThanOrEqual((float) $booking->total_price + 0.01, (float) $booking->amount_paid);
            $this->assertLessThanOrEqual((float) $booking->total_price + 0.01, (float) $booking->deposit_amount);

            if ($booking->payment_status === 'paid') {
                $this->assertEqualsWithDelta((float) $booking->total_price, (float) $booking->amount_paid, 0.01);
            }
            if ($booking->payment_status === 'deposit_paid') {
                $this->assertEqualsWithDelta((float) $booking->deposit_amount, (float) $booking->amount_paid, 0.01);
            }
            if (in_array($booking->status, ['CanceledByUser', 'CanceledByAdmin'], true)) {
                $this->assertNotNull($booking->cancelled_at);
                $this->assertNotNull($booking->cancellation_fee);
            }
        }
    }

    private function counts(): array
    {
        return [
            User::count(),
            Company::count(),
            Product::count(),
            Accommodation::count(),
            Room::count(),
            Order::count(),
            OrderProduct::count(),
            Booking::count(),
            Membership::count(),
        ];
    }
}
