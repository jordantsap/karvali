<?php
namespace Tests\Feature;
use App\Models\{Amenity, User, Venue};
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class AutoTranslateTest extends TestCase {
    use RefreshDatabase;
    public function test_venue_saved_in_greek_gets_english_translation() {
        Http::fake(['api.mymemory.translated.net/*' => Http::response([
            'responseData' => ['translatedText' => 'Translated text'],
        ])]);
        $venue = new Venue();
        $user = User::create(['fullname' => 'v', 'username' => 'venueuser' . uniqid(), 'email' => uniqid() . '@example.test', 'password' => Hash::make('password123')]);
        $venue->forceFill(['active' => 1, 'telephone' => '2510000000', 'user_id' => $user->id]);
        $venue->translateOrNew('el')->title = 'Ταβέρνα Καρβάλη';
        $venue->translateOrNew('el')->slug = 'taverna-karvali';
        $venue->save();
        $this->assertSame('Translated text', $venue->fresh()->translate('en')->title);
    }
    public function test_existing_translation_is_not_overwritten() {
        Http::fake();
        $venue = new Venue();
        $user = User::create(['fullname' => 'v', 'username' => 'venueuser' . uniqid(), 'email' => uniqid() . '@example.test', 'password' => Hash::make('password123')]);
        $venue->forceFill(['active' => 1, 'telephone' => '2510000000', 'user_id' => $user->id]);
        $venue->translateOrNew('el')->title = 'Ταβέρνα';
        foreach (['meta_description','meta_keywords','description','manager'] as $a) { $venue->translateOrNew('el')->{$a} = 'x'; $venue->translateOrNew('en')->{$a} = 'x'; }
        $venue->translateOrNew('el')->slug = 'taverna-el';
        $venue->translateOrNew('en')->slug = 'my-tavern-en';
        $venue->translateOrNew('en')->title = 'My Tavern';
        $venue->save();
        $this->assertSame('My Tavern', $venue->fresh()->translate('en')->title);
    }
    public function test_amenity_saved_in_greek_gets_english_translation() {
        Http::fake(['api.mymemory.translated.net/*' => Http::response([
            'responseData' => ['translatedText' => 'Pool'],
        ])]);
        $amenity = new Amenity();
        $amenity->translateOrNew('el')->title = 'Πισίνα';
        $amenity->translateOrNew('el')->slug = 'pisina';
        $amenity->save();
        $this->assertSame('Pool', $amenity->fresh()->translate('en')->title);
    }
}
