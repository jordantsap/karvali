<?php
namespace Tests\Feature;
use App\Models\{Accommodation, AccommodationType, Booking, Membership, Plan, Role, Room, RoomType, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail};
use Tests\TestCase;
class BookingFrontBackendTest extends TestCase {
    use RefreshDatabase;
    private $owner; private $room; private $customer; private $other;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        foreach (['Accommodation/Rooms Owner', 'Customer', 'Super-Admin', 'Admin'] as $r) Role::create(['name' => $r]);
        Plan::create(['price' => 0, 'duration' => 30]);
        $this->owner = $this->makeUser('fbowner', 'Accommodation/Rooms Owner', true);
        $this->customer = $this->makeUser('fbcustomer', 'Customer');
        $this->other = $this->makeUser('fbother', 'Customer');
        $type = new AccommodationType(); $type->forceFill([])->save();
        $acc = new Accommodation();
        $acc->forceFill(['user_id' => $this->owner->id, 'accommodation_type_id' => $type->id, 'active' => 1])->save();
        $roomType = new RoomType(); $roomType->forceFill([])->save();
        $this->room = new Room();
        $this->room->forceFill(['accommodation_id' => $acc->id, 'room_type_id' => $roomType->id, 'price' => 50, 'active' => 1, 'capacity' => 4])->save();
    }
    private function makeUser(string $name, string $role, bool $membership = false): User {
        $u = User::create(['fullname' => $name, 'username' => $name, 'email' => $name.'@example.test', 'password' => self::passwordHash()]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($membership) Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }
    private function makeBooking($userId, string $status = 'Pending', int $in = 10, int $out = 12): Booking {
        return Booking::create(['room_id' => $this->room->id, 'user_id' => $userId,
            'email' => 'guest'.$userId.'@example.test',
            'check_in_date' => now()->addDays($in)->toDateString(),
            'check_out_date' => now()->addDays($out)->toDateString(),
            'adults' => 2, 'status' => $status, 'nights' => $out - $in, 'total_price' => 50 * ($out - $in)]);
    }
    public function test_my_bookings_shows_only_own() {
        $mine = $this->makeBooking($this->customer->id, 'Pending', 10, 12);
        $this->makeBooking($this->other->id, 'Pending', 20, 22);
        $this->get('/manage/my-bookings')->assertRedirect();
        $this->actingAs($this->customer)->get('/my-bookings')->assertRedirect('/manage/my-bookings');
        // assertSee αντί assertViewHas: η απόκριση δεν είναι View object εδώ.
        $this->actingAs($this->customer)->get('/manage/my-bookings')->assertOk()
            ->assertSee('content-wrapper', false)
            ->assertSee(__('panel.bookings_i_made'))->assertSee(__('panel.total_label').': '.trans_choice('panel.bookings_i_made_count', 1, ['count' => 1]))
            ->assertSee(now()->addDays(10)->toDateString())
            ->assertDontSee(now()->addDays(20)->toDateString());
    }
    public function test_customer_cancels_own_booking_and_owner_is_emailed() {
        Mail::fake();
        $booking = $this->makeBooking($this->customer->id, 'Confirmed');
        $this->actingAs($this->customer)->post('/manage/my-bookings/'.$booking->id.'/cancel')
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'Confirmed') && str_contains($m, 'CanceledByUser'));
        $this->assertSame('CanceledByUser', $booking->fresh()->status);
        Mail::assertQueued(\App\Mail\BookingCancelled::class);
    }
    public function test_customer_cannot_cancel_anothers_booking() {
        Mail::fake();
        $booking = $this->makeBooking($this->other->id, 'Confirmed');
        $this->actingAs($this->customer)->post('/manage/my-bookings/'.$booking->id.'/cancel')->assertForbidden();
        $this->assertSame('Confirmed', $booking->fresh()->status);
    }
    public function test_blocked_dates_excludes_rejected_and_cancelled() {
        $this->makeBooking($this->customer->id, 'Confirmed', 10, 12);
        $this->makeBooking($this->customer->id, 'Rejected', 20, 22);
        $this->makeBooking($this->customer->id, 'CanceledByUser', 30, 32);
        $this->getJson('/rooms/'.$this->room->id.'/blocked-dates')->assertOk()
            ->assertJsonCount(1, 'blocked')
            ->assertJsonPath('blocked.0.start', now()->addDays(10)->toDateString());
    }
    public function test_admin_sees_all_bookings_customer_blocked() {
        $this->makeBooking($this->customer->id);
        $this->makeBooking($this->other->id, 'Confirmed', 20, 22);
        $admin = $this->makeUser('fbadmin', 'Admin');
        $this->actingAs($admin)->get('/manage/bookings')->assertOk()
            ->assertSee('guest'.$this->customer->id.'@example.test')
            ->assertSee('guest'.$this->other->id.'@example.test');
        $this->actingAs($this->customer)->get('/manage/bookings')->assertForbidden();
    }
    public function test_owner_filter_by_status_and_search() {
        $this->makeBooking($this->customer->id, 'Pending');
        $this->makeBooking($this->other->id, 'Confirmed', 20, 22);
        $this->actingAs($this->owner)->get('/owner/bookings?status=Confirmed')->assertOk()
            ->assertSee('guest'.$this->other->id.'@example.test')
            ->assertDontSee('guest'.$this->customer->id.'@example.test');
        $this->actingAs($this->owner)->get('/owner/bookings?search=fbcustomer')->assertOk()
            ->assertSee('guest'.$this->customer->id.'@example.test')
            ->assertDontSee('guest'.$this->other->id.'@example.test');
    }
}
