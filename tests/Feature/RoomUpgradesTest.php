<?php
namespace Tests\Feature;
use App\Models\{Accommodation, AccommodationType, Booking, Membership, Plan, Role, Room, RoomExtra, RoomSeasonalPrice, RoomType, User};
use App\Services\RoomPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail};
use Tests\TestCase;
// B1 εποχικές τιμές, B2 ελάχιστες νύχτες + πολιτική ακύρωσης, B3 έξτρα.
class RoomUpgradesTest extends TestCase {
    use RefreshDatabase;
    private $owner; private $room; private $acc;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        foreach (['Accommodation/Rooms Owner', 'Admin', 'Super-Admin', 'Customer'] as $role) Role::create(['name' => $role]);
        Plan::create(['price' => 0, 'duration' => 30]);
        $this->owner = $this->makeUser('upowner', 'Accommodation/Rooms Owner');
        $type = new AccommodationType(); $type->forceFill([])->save();
        $this->acc = new Accommodation();
        $this->acc->forceFill(['user_id' => $this->owner->id, 'accommodation_type_id' => $type->id, 'active' => 1])->save();
        $roomType = new RoomType(); $roomType->forceFill([])->save();
        $this->room = new Room();
        $this->room->forceFill(['accommodation_id' => $this->acc->id, 'room_type_id' => $roomType->id,
            'price' => 50, 'active' => 1, 'capacity' => 4])->save();
    }
    private function makeUser(string $name, ?string $role = null): User {
        $u = User::create(['fullname' => $name, 'username' => $name, 'email' => $name.'@example.test',
            'password' => self::passwordHash()]);
        $u->forceFill(['email_verified_at' => now()])->save();
        if ($role) $u->assignRole($role);
        Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }
    private function seasonal(int $fromDays, int $toDays, $price): RoomSeasonalPrice {
        return RoomSeasonalPrice::create(['room_id' => $this->room->id,
            'start_date' => now()->addDays($fromDays)->toDateString(),
            'end_date' => now()->addDays($toDays)->toDateString(), 'price' => $price, 'active' => 1]);
    }
    private function extra($price, string $type, string $el = 'Πρωινό', string $en = 'Breakfast', int $active = 1): RoomExtra {
        $extra = RoomExtra::create(['room_id' => $this->room->id, 'price' => $price,
            'charge_type' => $type, 'active' => $active]);
        $extra->translateOrNew('el')->title = $el;
        $extra->translateOrNew('en')->title = $en;
        $extra->save();
        return $extra;
    }
    private function book(int $inDays, int $nights, array $extra = []) {
        Mail::fake();
        return $this->post('/rooms/'.$this->room->id.'/book', array_merge([
            'check_in_date' => now()->addDays($inDays)->toDateString(),
            'check_out_date' => now()->addDays($inDays + $nights)->toDateString(),
            'adults' => 2, 'email' => 'guest@example.test',
        ], $extra));
    }

    public function test_seasonal_price_applies_per_night_in_quote_and_booking() {
        $this->seasonal(11, 12, 80); // νύχτες +11,+12 στα 80, η +10 στα 50
        $this->getJson('/rooms/'.$this->room->id.'/quote?check_in_date='.now()->addDays(10)->toDateString()
            .'&check_out_date='.now()->addDays(13)->toDateString())
            ->assertOk()->assertJson(['available' => true, 'nights' => 3, 'total_price' => '210.00', 'room_total' => '210.00']);
        $this->book(10, 3);
        $this->assertDatabaseHas('bookings', ['room_id' => $this->room->id, 'nights' => 3,
            'room_total' => 210, 'extras_total' => 0, 'total_price' => 210]);
    }
    public function test_inactive_seasonal_price_is_ignored() {
        $this->seasonal(10, 12, 80)->update(['active' => 0]);
        $quote = app(RoomPricing::class)->quote($this->room, now()->addDays(10), now()->addDays(13));
        $this->assertSame(150.0, $quote['total']);
    }
    public function test_owner_seasonal_crud_rejects_overlap_allows_adjacent() {
        $url = '/owner/rooms/'.$this->room->id.'/pricing/seasonal';
        $this->actingAs($this->owner)->post($url, ['start_date' => now()->addDays(10)->toDateString(),
            'end_date' => now()->addDays(12)->toDateString(), 'price' => 80, 'active' => 1])
            ->assertSessionHasNoErrors();
        $this->actingAs($this->owner)->post($url, ['start_date' => now()->addDays(12)->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(), 'price' => 90, 'active' => 1])
            ->assertSessionHasErrors('start_date');
        $this->actingAs($this->owner)->post($url, ['start_date' => now()->addDays(13)->toDateString(),
            'end_date' => now()->addDays(15)->toDateString(), 'price' => 90, 'active' => 1])
            ->assertSessionHasNoErrors();
        $this->assertSame(2, RoomSeasonalPrice::count());
        $seasonal = RoomSeasonalPrice::first();
        $this->actingAs($this->owner)->put($url.'/'.$seasonal->id, [
            'start_date' => now()->addDays(10)->toDateString(), 'end_date' => now()->addDays(13)->toDateString(),
            'price' => 85, 'active' => 1])->assertSessionHasErrors('start_date');
        $this->actingAs($this->owner)->delete($url.'/'.$seasonal->id);
        $this->assertSame(1, RoomSeasonalPrice::count());
    }
    public function test_min_nights_blocks_quote_and_booking() {
        $this->room->update(['min_nights' => 3]);
        $this->getJson('/rooms/'.$this->room->id.'/quote?check_in_date='.now()->addDays(10)->toDateString()
            .'&check_out_date='.now()->addDays(12)->toDateString())
            ->assertOk()->assertJson(['available' => false, 'min_nights' => 3]);
        $this->book(10, 2)->assertSessionHasErrors('check_out_date');
        $this->assertSame(0, Booking::count());
        $this->book(10, 3);
        $this->assertSame(1, Booking::count());
    }
    public function test_extras_per_night_and_per_stay_with_snapshot_and_deposit() {
        $breakfast = $this->extra(10, 'per_night');
        $parking = $this->extra(20, 'per_stay', 'Πάρκινγκ', 'Parking');
        // 3 νύχτες: δωμάτιο 150 + πρωινό 30 + πάρκινγκ 20 = 200, προκαταβολή 30% = 60
        $this->getJson('/rooms/'.$this->room->id.'/quote?check_in_date='.now()->addDays(10)->toDateString()
            .'&check_out_date='.now()->addDays(13)->toDateString()
            .'&payment_method=deposit_transfer&extras='.$breakfast->id.','.$parking->id)
            ->assertOk()->assertJson(['total_price' => '200.00', 'extras_total' => '50.00', 'deposit_amount' => 60.0]);
        $this->book(10, 3, ['extras' => [$breakfast->id, $parking->id], 'payment_method' => 'deposit_transfer']);
        $booking = Booking::first();
        $this->assertEquals(200, (float) $booking->total_price);
        $this->assertEquals(60, (float) $booking->deposit_amount);
        $this->assertDatabaseHas('booking_extras', ['booking_id' => $booking->id, 'room_extra_id' => $breakfast->id,
            'title_el' => 'Πρωινό', 'title_en' => 'Breakfast', 'price' => 10, 'charge_type' => 'per_night', 'total' => 30]);
        $this->assertDatabaseHas('booking_extras', ['booking_id' => $booking->id, 'room_extra_id' => $parking->id,
            'title_el' => 'Πάρκινγκ', 'title_en' => 'Parking', 'total' => 20]);
        // Αλλαγή/διαγραφή έξτρα δεν αγγίζει το snapshot.
        $breakfast->update(['price' => 99]);
        $parking->delete();
        $this->assertDatabaseHas('booking_extras', ['booking_id' => $booking->id, 'title_el' => 'Πρωινό', 'price' => 10]);
        $this->assertDatabaseHas('booking_extras', ['booking_id' => $booking->id, 'title_el' => 'Πάρκινγκ', 'room_extra_id' => null]);
    }
    public function test_inactive_or_foreign_extra_is_rejected() {
        $inactive = $this->extra(10, 'per_stay', 'Σάουνα', 'Sauna', 0);
        $this->book(10, 2, ['extras' => [$inactive->id]])->assertSessionHasErrors('extras');
        $otherRoom = new Room();
        $otherRoom->forceFill(['accommodation_id' => $this->acc->id, 'room_type_id' => $this->room->room_type_id,
            'price' => 40, 'active' => 1])->save();
        $foreign = RoomExtra::create(['room_id' => $otherRoom->id, 'price' => 5, 'charge_type' => 'per_stay', 'active' => 1]);
        $this->book(10, 2, ['extras' => [$foreign->id]])->assertSessionHasErrors('extras');
        $this->assertSame(0, Booking::count());
    }
    public function test_cancellation_snapshot_and_fee_inside_free_window() {
        $this->room->update(['cancellation_free_days' => 7, 'cancellation_fee_percent' => 50]);
        $guest = $this->makeUser('guest1', 'Customer');
        $this->actingAs($guest);
        $this->book(5, 2); // check-in σε 5 ημέρες, μέσα στο παράθυρο των 7
        $booking = Booking::first();
        $this->assertSame(7, (int) $booking->cancellation_free_days);
        $this->assertEquals(50, (float) $booking->cancellation_fee_percent);
        // Η πολιτική αλλάζει μετά: το snapshot μένει.
        $this->room->update(['cancellation_free_days' => 0, 'cancellation_fee_percent' => 0]);
        Mail::fake();
        $this->actingAs($guest)->post('/my-bookings/'.$booking->id.'/cancel');
        $booking->refresh();
        $this->assertSame('CanceledByUser', $booking->status);
        $this->assertEquals(50, (float) $booking->cancellation_fee); // 50% των 100
        $this->assertNotNull($booking->cancelled_at);
    }
    public function test_cancellation_is_free_before_the_window() {
        $this->room->update(['cancellation_free_days' => 7, 'cancellation_fee_percent' => 50]);
        $guest = $this->makeUser('guest2', 'Customer');
        $this->actingAs($guest);
        $this->book(20, 2);
        $booking = Booking::first();
        Mail::fake();
        $this->actingAs($guest)->post('/my-bookings/'.$booking->id.'/cancel');
        $this->assertEquals(0, (float) $booking->fresh()->cancellation_fee);
    }
    public function test_owner_policy_and_extras_crud_other_owner_and_admin_forbidden() {
        $base = '/owner/rooms/'.$this->room->id.'/pricing';
        $this->actingAs($this->owner)->put($base.'/policy', ['min_nights' => 2,
            'cancellation_free_days' => 5, 'cancellation_fee_percent' => 30])->assertSessionHasNoErrors();
        $this->assertSame(2, (int) $this->room->fresh()->min_nights);
        $this->actingAs($this->owner)->post($base.'/extras', ['price' => 15, 'charge_type' => 'per_night',
            'active' => 1, 'el' => ['title' => 'Πρωινό'], 'en' => ['title' => 'Breakfast']])
            ->assertSessionHasNoErrors();
        $extra = RoomExtra::first();
        $this->assertSame('Πρωινό', $extra->titleFor('el'));
        $this->assertSame('Breakfast', $extra->titleFor('en'));
        $this->actingAs($this->owner)->put($base.'/extras/'.$extra->id, ['price' => 18,
            'charge_type' => 'per_stay', 'active' => 1, 'el' => ['title' => 'Πρωινό'], 'en' => ['title' => 'Breakfast']]);
        $this->assertEquals(18, (float) $extra->fresh()->price);

        $other = $this->makeUser('otherowner2', 'Accommodation/Rooms Owner');
        $this->actingAs($other)->get($base)->assertForbidden();
        $this->actingAs($other)->put($base.'/policy', ['min_nights' => 9,
            'cancellation_free_days' => 0, 'cancellation_fee_percent' => 0])->assertForbidden();
        $this->actingAs($other)->post($base.'/seasonal', ['start_date' => now()->addDays(1)->toDateString(),
            'end_date' => now()->addDays(2)->toDateString(), 'price' => 1])->assertForbidden();
        $this->actingAs($other)->delete($base.'/extras/'.$extra->id)->assertForbidden();

        $admin = $this->makeUser('bossadmin', 'Admin');
        $this->actingAs($admin)->get($base)->assertForbidden();
        $this->actingAs($admin)->put($base.'/policy', ['min_nights' => 4,
            'cancellation_free_days' => 3, 'cancellation_fee_percent' => 10])->assertForbidden();
        $this->assertSame(2, (int) $this->room->fresh()->min_nights);
        $super = $this->makeUser('bosssuper', 'Super-Admin');
        $this->actingAs($super)->delete($base.'/extras/'.$extra->id)->assertForbidden();
        $this->assertSame(1, RoomExtra::count());
    }
}
