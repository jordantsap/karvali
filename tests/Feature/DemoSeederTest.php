<?php
namespace Tests\Feature;
use App\Models\{Accommodation, Plan, Role, Room, User};
use Database\Seeders\{AccommodationSeeder, RoomSeeder};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Http};
use Tests\TestCase;
class DemoSeederTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['auto_translate.enabled' => true]); }
    public function test_demo_accommodations_have_active_rooms_and_english_translation() {
        Http::fake(['api.mymemory.translated.net/*' => Http::response(
            ['responseData' => ['translatedText' => 'Translated demo text']])]);
        $role = Role::create(['name' => 'Accommodation/Rooms Owner']);
        $owner = new User();
        $owner->forceFill(['username' => 'accommodationManager', 'fullname' => 'Demo Owner',
            'email' => 'accommodation@example.test', 'password' => self::passwordHash(),
            'active' => 1, 'email_verified_at' => now()])->save();
        $owner->roles()->attach($role);
        $plan = new Plan();
        $plan->forceFill(['price' => 0, 'duration' => 30]);
        $plan->translateOrNew('el')->name = 'Δωρεάν';
        $plan->translateOrNew('el')->slug = 'dwrean-test';
        $plan->translateOrNew('el')->status = 'Ενεργό';
        $plan->translateOrNew('el')->description = 'Δωρεάν πακέτο';
        $plan->save();
        $this->seed(AccommodationSeeder::class);
        $this->seed(RoomSeeder::class);
        $acc = Accommodation::whereTranslation('slug', 'xenodoxeio-thalassa')->first();
        $this->assertNotNull($acc);
        $this->assertSame($owner->id, $acc->user_id);
        $this->assertGreaterThanOrEqual(3, $acc->rooms()->where('active', 1)->count());
        $this->assertSame($acc->rooms()->where('active', 1)->count(), (int) $acc->fresh()->total_rooms);
        $room = $acc->rooms()->first();
        $this->assertSame($acc->id, $room->accommodation->id);
        $this->assertNotEmpty($room->fresh()->translate('en')->title ?? null);
        // Ξανατρέξιμο: χωρίς διπλασιασμό.
        $count = Room::count();
        $this->seed(RoomSeeder::class);
        $this->assertSame($count, Room::count());
    }
}
