<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\AccommodationType;
use App\Models\Booking;
use App\Models\Company;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Customer account lives in the dashboard: sidebar, boxes, profile,
 * membership, my orders and my bookings all use dashboard design.
 * Old front account URLs redirect there; cancel POSTs stay compatible.
 */
class CustomerDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $customer;
    private User $other;
    private User $seller;
    private Company $company;
    private Room $room;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);

        foreach (['Customer', 'Company/Products Owner', 'Accommodation/Rooms Owner', 'Venue/Events Owner', 'Group/Events Owner', 'Blogger', 'Admin', 'Super-Admin'] as $role) {
            Role::create(['name' => $role]);
        }
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $seller = $this->seller = $this->makeUser('cdseller', 'Company/Products Owner');
        $host = $this->makeUser('cdhost', 'Accommodation/Rooms Owner');
        $this->customer = $this->makeUser('cdcustomer', 'Customer', true);
        $this->other = $this->makeUser('cdother', 'Customer');

        $this->company = new Company();
        $this->company->forceFill([
            'user_id' => $seller->id,
            'email' => 'cd-shop@example.test',
            'active' => 1,
            'delivery' => 'Yes',
        ]);
        $this->greekOnly($this->company, 'Μόνο Ελληνικό Μαγαζί', 'cd-shop');
        $this->company->save();

        $type = new AccommodationType();
        $type->forceFill([])->save();
        $accommodation = new Accommodation();
        $accommodation->forceFill([
            'user_id' => $host->id,
            'accommodation_type_id' => $type->id,
            'active' => 1,
        ]);
        $this->greekOnly($accommodation, 'Μόνο Ελληνικό Κατάλυμα', 'cd-stay');
        $accommodation->save();

        $roomType = new RoomType();
        $roomType->forceFill([])->save();
        $this->room = new Room();
        $this->room->forceFill([
            'accommodation_id' => $accommodation->id,
            'room_type_id' => $roomType->id,
            'price' => 50,
            'active' => 1,
            'capacity' => 4,
        ]);
        $this->greekOnly($this->room, 'Μόνο Ελληνικό Δωμάτιο', 'cd-room');
        $this->room->save();
    }

    private function makeUser(string $name, string $role, bool $membership = false): User
    {
        $user = User::create([
            'fullname' => $name,
            'username' => $name,
            'email' => $name . '@example.test',
            'password' => self::passwordHash(),
        ]);
        $user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
        $user->assignRole($role);
        if ($membership) {
            Membership::create([
                'user_id' => $user->id,
                'plan_id' => Plan::first()->id,
                'start_date' => now(),
                'end_date' => now()->addDays(30),
                'status' => 'active',
            ]);
        }

        return $user;
    }

    private function greekOnly($model, string $title, string $slug): void
    {
        $translation = $model->translateOrNew('el');
        $translation->title = $title;
        $translation->slug = $slug;
        $translation->meta_description = $title;
        $translation->meta_keywords = $title;
        // Room declares manager translatable, but room_translations has no manager column.
        if (Schema::hasColumn($translation->getTable(), 'manager')) {
            $translation->manager = 'Manager';
        }
        $translation->description = $title;
    }

    private function makeOrder(User $buyer, string $status = 'Pending'): Order
    {
        return Order::create([
            'user_id' => $buyer->id,
            'company_id' => $this->company->id,
            'status' => $status,
            'payment_method' => 'cash',
            'payment_status' => 'unpaid',
            'amount_paid' => 0,
            'deposit_amount' => 0,
            'delivery_method' => 'pickup',
            'shipping_cost' => 0,
            'billing_name' => $buyer->fullname,
            'billing_email' => $buyer->email,
            'billing_phone' => '6900000000',
            'billing_subtotal' => 10,
            'billing_tax' => 2.4,
            'billing_total' => 12.4,
        ]);
    }

    private function makeBooking(User $guest, string $status = 'Confirmed', int $in = 10): Booking
    {
        return Booking::create([
            'room_id' => $this->room->id,
            'user_id' => $guest->id,
            'email' => $guest->email,
            'check_in_date' => now()->addDays($in)->toDateString(),
            'check_out_date' => now()->addDays($in + 2)->toDateString(),
            'adults' => 2,
            'status' => $status,
            'nights' => 2,
            'total_price' => 100,
        ]);
    }

    public function test_dashboard_sidebar_boxes_profile_and_membership_use_dashboard_design()
    {
        $this->makeOrder($this->customer);
        $this->makeBooking($this->customer);

        $dashboard = $this->actingAs($this->customer)->get('/manage/dashboard')->assertOk();
        $dashboard->assertSee('main-sidebar', false)
            ->assertSee('href="' . url('/manage/my-bookings') . '"', false)
            ->assertSee('href="' . url('/manage/my-orders') . '"', false)
            ->assertSee('href="' . url('/manage/my-membership') . '"', false)
            ->assertSee('1 ' . __('panel.menu_my_bookings'))
            ->assertSee('1 ' . __('panel.menu_my_orders'))
            ->assertSee(__('panel.membership_days_left', ['days' => 30]))
            ->assertDontSee('href="' . url('/my-bookings') . '"', false)
            ->assertDontSee('href="' . url('/my-orders') . '"', false)
            ->assertDontSee('href="' . url('/my-account') . '"', false);

        foreach (['/manage/profile', '/manage/my-membership'] as $url) {
            $this->actingAs($this->customer)->get($url)->assertOk()
                ->assertSee('content-wrapper', false)
                ->assertSee('main-sidebar', false)
                ->assertSee('/manage/my-bookings', false)
                ->assertSee('/manage/my-orders', false)
                ->assertSee('/manage/my-membership', false);
        }
    }

    public function test_my_orders_and_bookings_show_only_own_with_greek_fallback_in_english()
    {
        $mineOrder = $this->makeOrder($this->customer);
        $this->makeOrder($this->customer, 'Completed');
        $otherOrder = $this->makeOrder($this->other);
        $mineBooking = $this->makeBooking($this->customer, 'Confirmed', 10);
        $this->makeBooking($this->customer, 'Rejected', 15);
        $this->makeBooking($this->customer, 'Confirmed', -2);
        $this->makeBooking($this->other, 'Confirmed', 20);
        app()->setLocale('en');

        $this->actingAs($this->customer)->get('/manage/my-orders')->assertOk()
            ->assertSee('content-wrapper', false)
            ->assertSee('Orders I placed')->assertSee('Total: 2 orders')
            ->assertSee('Action')
            ->assertSee('Cannot cancel now: Completed')
            ->assertSee('Cash · Unpaid')
            ->assertSee('Μόνο Ελληνικό Μαγαζί')
            ->assertSee('<td>' . $mineOrder->id . '<br>', false)
            ->assertDontSee('<td>' . $otherOrder->id . '<br>', false);

        $this->actingAs($this->customer)->get('/manage/my-bookings')->assertOk()
            ->assertSee('content-wrapper', false)
            ->assertSee('Bookings I made')->assertSee('Total: 3 bookings')
            ->assertSee('Action')
            ->assertSee('Cannot cancel: rejected')
            ->assertSee('Cannot cancel now: check-in date reached or passed')
            ->assertSee('Μόνο Ελληνικό Κατάλυμα')
            ->assertSee('Μόνο Ελληνικό Δωμάτιο')
            ->assertSee(now()->addDays(10)->toDateString())
            ->assertDontSee(now()->addDays(20)->toDateString())
            ->assertSee('2 Nights');
        $this->assertNotNull($mineBooking->id);

        // Filters combine (AND) and never widen own-data scope.
        $this->actingAs($this->customer)->get('/manage/my-orders?status=Completed&payment_status=unpaid')
            ->assertOk()->assertSee('Found: 1')->assertDontSee('<td>' . $mineOrder->id . '<br>', false)
            ->assertDontSee('<td>' . $otherOrder->id . '<br>', false);
        $this->actingAs($this->customer)->get('/manage/my-bookings?status=Rejected')
            ->assertOk()->assertSee('Found: 1')->assertDontSee(now()->addDays(10)->toDateString());
    }

    public function test_old_front_account_urls_redirect_to_dashboard_and_guest_to_login()
    {
        $this->get('/my-account')->assertRedirect('/login');
        $this->get('/my-orders')->assertRedirect('/login');
        $this->get('/my-bookings')->assertRedirect('/login');

        $this->actingAs($this->customer)->get('/my-account')->assertRedirect('/manage/dashboard');
        $this->actingAs($this->customer)->get('/my-orders')->assertRedirect('/manage/my-orders');
        $this->actingAs($this->customer)->get('/my-bookings')->assertRedirect('/manage/my-bookings');

        // Blogger/Admin/Super-Admin without Customer/owner role get 403.
        $order = $this->makeOrder($this->customer);
        $booking = $this->makeBooking($this->customer);
        $nonCustomers = [
            $this->makeUser('cdblogger', 'Blogger'),
            $this->makeUser('cdadmin', 'Admin'),
            $this->makeUser('cdsuper', 'Super-Admin'),
        ];
        foreach ($nonCustomers as $user) {
            $this->actingAs($user)->get('/manage/my-orders')->assertForbidden();
            $this->actingAs($user)->get('/manage/my-bookings')->assertForbidden();
            $this->actingAs($user)->get('/my-orders')->assertForbidden();
            $this->actingAs($user)->get('/my-bookings')->assertForbidden();
            $this->actingAs($user)->post('/manage/my-orders/' . $order->id . '/cancel')->assertForbidden();
            $this->actingAs($user)->post('/my-bookings/' . $booking->id . '/cancel')->assertForbidden();
        }
        $this->assertSame('Pending', $order->fresh()->status);
        $this->assertSame('Confirmed', $booking->fresh()->status);

        // Owner with same account/email: personal pages + cancel own.
        $sellerOrder = $this->makeOrder($this->seller);
        $this->actingAs($this->seller)->get('/manage/my-orders')->assertOk();
        $this->actingAs($this->seller)->get('/manage/my-bookings')->assertOk();
        $this->actingAs($this->seller)->post('/manage/my-orders/' . $sellerOrder->id . '/cancel')
            ->assertRedirect();
        $this->assertSame('Cancelled', $sellerOrder->fresh()->status);

        // Every owner role (exact seeded names) opens personal pages.
        foreach (['Accommodation/Rooms Owner' => 'cdhost2', 'Venue/Events Owner' => 'cdvenue', 'Group/Events Owner' => 'cdgroup'] as $role => $name) {
            $owner = $this->makeUser($name, $role);
            $this->actingAs($owner)->get('/manage/my-orders')->assertOk();
            $this->actingAs($owner)->get('/manage/my-bookings')->assertOk();
            $this->actingAs($owner)->get('/my-orders')->assertRedirect('/manage/my-orders');
        }

        // Multi-role with Customer included is allowed.
        $multi = $this->makeUser('cdmulti', 'Blogger');
        $multi->assignRole('Customer');
        $this->actingAs($multi)->get('/manage/my-orders')->assertOk();
        $this->actingAs($multi)->get('/manage/my-bookings')->assertOk();
    }

    public function test_cancel_own_order_and_booking_exact_toast_and_other_forbidden()
    {
        Mail::fake();
        $order = $this->makeOrder($this->customer);
        $otherOrder = $this->makeOrder($this->other);
        $booking = $this->makeBooking($this->customer);
        $otherBooking = $this->makeBooking($this->other, 'Confirmed', 20);

        $this->actingAs($this->customer)->post('/manage/my-orders/' . $otherOrder->id . '/cancel')
            ->assertForbidden();
        $this->actingAs($this->customer)->post('/manage/my-bookings/' . $otherBooking->id . '/cancel')
            ->assertForbidden();
        $this->assertSame('Pending', $otherOrder->fresh()->status);
        $this->assertSame('Confirmed', $otherBooking->fresh()->status);

        $this->actingAs($this->customer)->from('/manage/my-orders')
            ->post('/manage/my-orders/' . $order->id . '/cancel')
            ->assertRedirect('/manage/my-orders')
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'Pending') && str_contains($m, 'Cancelled'));
        $this->assertSame('Cancelled', $order->fresh()->status);

        // Old cancel POST remains compatible with the dashboard controller.
        $this->actingAs($this->customer)->from('/manage/my-bookings')
            ->post('/my-bookings/' . $booking->id . '/cancel')
            ->assertRedirect('/manage/my-bookings')
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'Confirmed') && str_contains($m, 'CanceledByUser'));
        $this->assertSame('CanceledByUser', $booking->fresh()->status);
    }

    public function test_front_header_and_thankyou_account_links_point_to_dashboard()
    {
        $header = file_get_contents(resource_path('views/partials/header.blade.php'));
        $thankyou = file_get_contents(resource_path('views/cart/thankyou.blade.php'));
        $this->assertStringContainsString("route('admin.dashboard')", $header);
        $this->assertStringNotContainsString('front.my-account', $header);
        $this->assertStringContainsString('PersonalAccess::allowed', $thankyou);
        $this->assertStringContainsString("route('admin.my-orders')", $thankyou);
        $this->assertStringContainsString("route('admin.dashboard')", $thankyou);
        $this->assertStringContainsString("panel.orders_i_placed", $thankyou);
        $this->assertStringNotContainsString('front.my-orders', $thankyou);
        $this->assertFileDoesNotExist(resource_path('views/front/my-account.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/front/my-orders.blade.php'));
        $this->assertFileDoesNotExist(resource_path('views/front/my-bookings.blade.php'));
    }
}
