<?php
namespace Tests\Feature;
use App\Models\{Amenity, PendingTranslation, User, Venue};
use Illuminate\Support\Facades\Hash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
class AutoTranslateTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['auto_translate.enabled' => true]); }
    public function test_venue_saved_in_greek_gets_english_translation() {
        Http::fake(['api.mymemory.translated.net/*' => Http::response([
            'responseData' => ['translatedText' => 'Translated text'],
        ])]);
        $venue = new Venue();
        $user = User::create(['fullname' => 'v', 'username' => 'venueuser' . uniqid(), 'email' => uniqid() . '@example.test', 'password' => self::passwordHash()]);
        $venue->forceFill(['active' => 1, 'telephone' => '2510000000', 'user_id' => $user->id]);
        $venue->translateOrNew('el')->title = 'Ταβέρνα Καρβάλη';
        $venue->translateOrNew('el')->slug = 'taverna-karvali';
        $venue->save();
        $this->assertSame('Translated text', $venue->fresh()->translate('en')->title);
        $this->assertSame(0, PendingTranslation::count());
    }
    public function test_existing_translation_is_not_overwritten() {
        Http::fake();
        $venue = new Venue();
        $user = User::create(['fullname' => 'v', 'username' => 'venueuser' . uniqid(), 'email' => uniqid() . '@example.test', 'password' => self::passwordHash()]);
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
    public function test_same_title_and_slug_in_both_locales_get_locale_suffix() {
        Http::fake();
        // Ίδιο κείμενο el+en (π.χ. «Wifi»): title/slug μοναδικά σε όλο τον
        // πίνακα, άρα το en παίρνει επίθεμα αντί για duplicate entry.
        $amenity = new Amenity();
        foreach (['el', 'en'] as $locale) {
            $amenity->translateOrNew($locale)->title = 'Wifi';
            $amenity->translateOrNew($locale)->slug = 'wifi';
        }
        $amenity->save();
        $fresh = $amenity->fresh();
        $this->assertSame('Wifi', $fresh->translate('el')->title);
        $this->assertSame('Wifi (EN)', $fresh->translate('en')->title);
        $this->assertSame('wifi', $fresh->translate('el')->slug);
        $this->assertSame('wifi-en', $fresh->translate('en')->slug);
    }
    private function makeGreekAmenity(): Amenity {
        $amenity = new Amenity();
        $amenity->translateOrNew('el')->title = 'Πισίνα';
        $amenity->translateOrNew('el')->slug = 'pisina';
        $amenity->save();
        return $amenity;
    }
    private function quotaResponse() {
        // quotaFinished=true: ακόμη κι αν το κείμενο μοιάζει μετάφραση,
        // είναι αποτυχία και δεν πρέπει να αποθηκευτεί ως μετάφραση.
        // Σώμα απάντησης για Http::sequence()->push(): το push() παίρνει
        // body/status, όχι Http::response() (αλλιώς Guzzle: Invalid resource type).
        return [
            'responseData' => ['translatedText' => 'Pool'],
            'quotaFinished' => true, 'responseStatus' => 200,
        ];
    }
    private function poolResponse() {
        return [
            'responseData' => ['translatedText' => 'Pool'],
            'quotaFinished' => false, 'responseStatus' => 200,
        ];
    }
    public function test_quota_failure_records_pending_and_retry_clears_it() {
        config(['auto_translate.models' => [Amenity::class]]);
        // Sequence: δεύτερο Http::fake() στο ίδιο URL δεν αντικαθιστά το πρώτο.
        Http::fake(['api.mymemory.translated.net/*' => Http::sequence()
            ->push($this->quotaResponse())->push($this->quotaResponse())
            ->push($this->quotaResponse())->push($this->quotaResponse())
            ->push($this->poolResponse())->push($this->poolResponse())]);
        $amenity = $this->makeGreekAmenity();
        // Προσωρινό αντίγραφο (NOT NULL), όχι η «μετάφραση» του quota.
        $this->assertStringStartsWith('Πισίνα', $amenity->fresh()->translate('en')->title);
        $this->assertSame(2, PendingTranslation::count());
        $this->assertDatabaseHas('pending_translations', [
            'model_type' => Amenity::class, 'model_id' => $amenity->id,
            'source_locale' => 'el', 'locale' => 'en', 'field' => 'title', 'attempts' => 1,
        ]);
        // Ξανά με quota: μένει εκκρεμές, attempts ανεβαίνει μία φορά.
        $this->artisan('translations:fill-missing')->assertExitCode(0);
        $this->assertSame(2, PendingTranslation::count());
        $this->assertSame(2, (int) PendingTranslation::where('field', 'title')->value('attempts'));
        // Τώρα πετυχαίνει: πραγματική μετάφραση και εκκρεμότητα σβήνει.
        $this->artisan('translations:fill-missing')->assertExitCode(0);
        $this->assertSame('Pool', $amenity->fresh()->translate('en')->title);
        $this->assertSame('pool', $amenity->fresh()->translate('en')->slug);
        $this->assertSame(0, PendingTranslation::count());
    }
    public function test_human_edit_of_pending_field_is_never_overwritten() {
        config(['auto_translate.models' => [Amenity::class]]);
        // 2 quota στη δημιουργία (title+slug), μετά επιτυχία μόνο για slug.
        Http::fake(['api.mymemory.translated.net/*' => Http::sequence()
            ->push($this->quotaResponse())->push($this->quotaResponse())
            ->push($this->poolResponse())]);
        $amenity = $this->makeGreekAmenity();
        $this->assertSame(2, PendingTranslation::count());
        // Ο άνθρωπος διορθώνει τον τίτλο μόνος του.
        $amenity->fresh()->translate('en')->forceFill(['title' => 'My Pool'])->save();
        $this->artisan('translations:fill-missing')->assertExitCode(0);
        $this->assertSame('My Pool', $amenity->fresh()->translate('en')->title);
        // Το slug ήταν ακόμη αντίγραφο, άρα μεταφράστηκε κανονικά.
        $this->assertSame('pool', $amenity->fresh()->translate('en')->slug);
        $this->assertSame(0, PendingTranslation::count());
    }

}
