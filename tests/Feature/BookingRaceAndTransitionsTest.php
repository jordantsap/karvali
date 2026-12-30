<?php
namespace Tests\Feature;
use App\Models\{Accommodation, AccommodationType, Booking, Membership, Plan, Role, Room, RoomType, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail};
use Tests\TestCase;
// Finding 14: booking race (transaction+lock), active/capacity/max-nights/
// throttle, και κανόνες μετάβασης κατάστασης owner/admin.
class BookingRaceAndTransitionsTest extends TestCase {
    use RefreshDatabase;
    private $owner; private $admin; private $room;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        foreach (['Accommodation/Rooms Owner', 'Admin'] as $r) Role::create(['name' => $r]);
        Plan::create(['price' => 0, 'duration' => 30]);
        $this->owner = $this->makeUser('raceowner', 'Accommodation/Rooms Owner', true);
        $this->admin = $this->makeUser('raceadmin', 'Admin');
        $type = new AccommodationType(); $type->forceFill([])->save();
        $acc = new Accommodation();
        $acc->forceFill(['user_id' => $this->owner->id, 'accommodation_type_id' => $type->id, 'active' => 1])->save();
        $roomType = new RoomType(); $roomType->forceFill([])->save();
        $this->room = new Room();
        $this->room->forceFill(['accommodation_id' => $acc->id, 'room_type_id' => $roomType->id,
            'price' => 50, 'active' => 1, 'capacity' => 4, 'adults' => '2', 'kids' => '2'])->save();
    }
    private function makeUser(string $name, string $role, bool $membership = false): User {
        $u = User::create(['fullname' => $name, 'username' => $name, 'email' => $name.'@example.test',
            'password' => Hash::make('password123')]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($membership) Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }
    private function book(int $in, int $out, array $extra = []) {
        return $this->post('/rooms/'.$this->room->id.'/book', array_merge([
            'check_in_date' => now()->addDays($in)->toDateString(),
            'check_out_date' => now()->addDays($out)->toDateString(),
            'adults' => 2, 'children' => 0, 'email' => 'guest@example.test',
        ], $extra));
    }
    private function makeBooking(string $status = 'Pending', int $in = 10, int $out = 12): Booking {
        return Booking::create(['room_id' => $this->room->id, 'email' => 'guest@example.test',
            'check_in_date' => now()->addDays($in)->toDateString(),
            'check_out_date' => now()->addDays($out)->toDateString(),
            'adults' => 2, 'status' => $status, 'nights' => $out - $in, 'total_price' => 50 * ($out - $in)]);
    }

    public function test_second_overlapping_booking_is_rejected_inside_transaction() {
        Mail::fake();
        $this->book(10, 13);
        $this->assertSame(1, Booking::count());
        // Ίδιες/επικαλυπτόμενες ημερομηνίες: ο επανέλεγχος μέσα στο
        // transaction (με lock στη γραμμή δωματίου) το απορρίπτει.
        $this->book(12, 15)->assertSessionHasErrors('availability');
        $this->assertSame(1, Booking::count());
        // Μη επικαλυπτόμενη (check-in = προηγούμενο check-out) περνάει.
        $this->book(13, 15);
        $this->assertSame(2, Booking::count());
    }
    public function test_inactive_room_cannot_be_booked() {
        Mail::fake();
        $this->room->forceFill(['active' => 0])->save();
        $this->book(10, 12)->assertSessionHasErrors('availability');
        $this->assertSame(0, Booking::count());
    }
    public function test_capacity_and_adults_kids_limits() {
        Mail::fake();
        // Σύνολο 3+2=5 > capacity 4.
        $this->book(10, 12, ['adults' => 3, 'children' => 2])->assertSessionHasErrors('capacity');
        // Σύνολο 3 <= 4, αλλά adults 3 > όριο adults=2.
        $this->book(10, 12, ['adults' => 3, 'children' => 0])->assertSessionHasErrors('capacity');
        // children 3 > όριο kids=2 (σύνολο 4 = capacity).
        $this->book(10, 12, ['adults' => 1, 'children' => 3])->assertSessionHasErrors('capacity');
        $this->assertSame(0, Booking::count());
        $this->book(10, 12, ['adults' => 2, 'children' => 2]);
        $this->assertSame(1, Booking::count());
    }
    public function test_max_nights_from_config() {
        Mail::fake();
        config(['booking.max_nights' => 30]);
        $this->book(10, 41)->assertSessionHasErrors('check_out_date');
        $this->assertSame(0, Booking::count());
        $this->book(10, 40);
        $this->assertSame(1, Booking::count());
    }
    public function test_booking_store_is_throttled() {
        Mail::fake();
        for ($i = 0; $i < 5; $i++) {
            $this->book(10 + $i * 10, 12 + $i * 10)->assertRedirect();
        }
        $this->book(100, 102)->assertStatus(429);
        $this->assertSame(5, Booking::count());
    }
    public function test_owner_status_transitions() {
        $booking = $this->makeBooking('Pending');
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/confirm');
        $this->assertSame('Confirmed', $booking->fresh()->status);
        // Confirmed δεν γίνεται Rejected.
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/reject')
            ->assertSessionHasErrors('status');
        $this->assertSame('Confirmed', $booking->fresh()->status);
        // Confirmed -> Cancelled επιτρέπεται.
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/cancel');
        $this->assertSame('CanceledByAdmin', $booking->fresh()->status);
        // Cancelled δεν ανασταίνεται.
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/confirm')
            ->assertSessionHasErrors('status');
        $this->assertSame('CanceledByAdmin', $booking->fresh()->status);
    }
    public function test_rejected_booking_cannot_be_resurrected_by_owner_or_admin() {
        $booking = $this->makeBooking('Pending');
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/reject');
        $this->assertSame('Rejected', $booking->fresh()->status);
        $this->actingAs($this->owner)->post('/owner/bookings/'.$booking->id.'/confirm')
            ->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->post('/manage/bookings/'.$booking->id.'/confirm')
            ->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->post('/manage/bookings/'.$booking->id.'/cancel')
            ->assertSessionHasErrors('status');
        $this->assertSame('Rejected', $booking->fresh()->status);
    }
    public function test_admin_status_transitions() {
        $booking = $this->makeBooking('Pending');
        $this->actingAs($this->admin)->post('/manage/bookings/'.$booking->id.'/confirm');
        $this->assertSame('Confirmed', $booking->fresh()->status);
        $this->actingAs($this->admin)->post('/manage/bookings/'.$booking->id.'/reject')
            ->assertSessionHasErrors('status');
        $this->actingAs($this->admin)->post('/manage/bookings/'.$booking->id.'/cancel');
        $this->assertSame('CanceledByAdmin', $booking->fresh()->status);
        $this->actingAs($this->admin)->post('/manage/bookings/'.$booking->id.'/confirm')
            ->assertSessionHasErrors('status');
        $this->assertSame('CanceledByAdmin', $booking->fresh()->status);
    }
}
