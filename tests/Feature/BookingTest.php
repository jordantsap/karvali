<?php
namespace Tests\Feature;
use App\Models\{Accommodation, AccommodationType, Booking, Membership, Plan, Role, Room, RoomType, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail};
use Tests\TestCase;
class BookingTest extends TestCase {
    use RefreshDatabase;
    private $owner; private $room;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Role::create(['name' => 'Accommodation/Rooms Owner']);
        Plan::create(['price' => 0, 'duration' => 30]);
        $this->owner = $this->makeOwner('bookowner');
        $type = new AccommodationType(); $type->forceFill([])->save();
        $acc = new Accommodation();
        $acc->forceFill(['user_id' => $this->owner->id, 'accommodation_type_id' => $type->id, 'active' => 1])->save();
        $roomType = new RoomType(); $roomType->forceFill([])->save();
        $this->room = new Room();
        $this->room->forceFill(['accommodation_id' => $acc->id, 'room_type_id' => $roomType->id, 'price' => 50, 'active' => 1, 'capacity' => 4])->save();
    }
    private function makeOwner(string $name): User {
        $u = User::create(['fullname' => $name, 'username' => $name, 'email' => $name.'@example.test', 'password' => Hash::make('password123')]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole('Accommodation/Rooms Owner');
        Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id, 'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }
    public function test_booking_calculates_total_price_and_nights() {
        Mail::fake();
        $this->post('/rooms/'.$this->room->id.'/book', [
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(13)->toDateString(),
            'adults' => 2, 'children' => 1, 'email' => 'guest@example.test',
        ]);
        $this->assertDatabaseHas('bookings', ['room_id' => $this->room->id, 'nights' => 3, 'total_price' => 150, 'status' => 'Pending']);
    }
    public function test_overlapping_booking_is_rejected() {
        Mail::fake();
        Booking::create(['room_id' => $this->room->id, 'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(13)->toDateString(), 'adults' => 2, 'status' => 'Confirmed']);
        $this->post('/rooms/'.$this->room->id.'/book', [
            'check_in_date' => now()->addDays(12)->toDateString(),
            'check_out_date' => now()->addDays(15)->toDateString(), 'adults' => 2,
        ])->assertSessionHasErrors('availability');
        $this->assertSame(1, Booking::count());
    }
    public function test_owner_confirms_own_booking_other_owner_cannot() {
        $booking = Booking::create(['room_id' => $this->room->id, 'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(12)->toDateString(), 'adults' => 2, 'status' => 'Pending']);
        $other = $this->makeOwner('otherowner');
        $this->actingAs($other)->post('/owner/bookings/'.$booking->id.'/confirm')->assertForbidden();
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/confirm');
        $this->assertSame('Confirmed', $booking->fresh()->status);
    }

    public function test_quote_returns_server_price_and_availability() {
        $this->getJson('/rooms/'.$this->room->id.'/quote?check_in_date='.now()->addDays(10)->toDateString()
            .'&check_out_date='.now()->addDays(13)->toDateString().'&payment_method=deposit_transfer')
            ->assertOk()->assertJson(['available' => true, 'nights' => 3, 'total_price' => '150.00', 'deposit_amount' => 45.0]);
    }
    public function test_deposit_booking_and_owner_marks_paid() {
        Mail::fake();
        $this->post('/rooms/'.$this->room->id.'/book', [
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(13)->toDateString(),
            'adults' => 2, 'email' => 'guest@example.test', 'payment_method' => 'deposit_transfer',
        ]);
        $booking = Booking::first();
        $this->assertSame('awaiting_transfer', $booking->payment_status);
        $this->assertEquals(45, (float) $booking->deposit_amount);
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/mark-paid');
        $this->assertSame('deposit_paid', $booking->fresh()->payment_status);
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/mark-paid');
        $this->assertSame('paid', $booking->fresh()->payment_status);
    }
    public function test_booking_succeeds_when_mail_fails() {
        Mail::shouldReceive('to')->andThrow(new \RuntimeException('SMTP down'));
        $this->post('/rooms/'.$this->room->id.'/book', [
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(12)->toDateString(),
            'adults' => 2, 'email' => 'guest@example.test',
        ])->assertRedirect();
        $this->assertSame(1, Booking::count());
    }
}
