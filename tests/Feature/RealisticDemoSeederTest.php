<?php
namespace Tests\Feature;
use App\Models\{Booking, Company, Event, Group, Membership, Order, Payment, Post, Product, Accommodation, User, Venue};
use Database\Seeders\RealisticDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class RealisticDemoSeederTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void { parent::setUp(); config(['auto_translate.enabled' => true]); }

    public function test_realistic_demo_seeder_is_idempotent_and_varied()
    {
        Http::fake(['api.mymemory.translated.net/*' => Http::response(
            ['responseData' => ['translatedText' => 'Translated demo text']])]);

        $this->seed(RealisticDemoSeeder::class);

        // Χρήστες: ένας ανά ρόλο.
        foreach (['Super-Admin', 'Admin', 'Company/Products Owner', 'Accommodation/Rooms Owner',
                  'Venue/Events Owner', 'Group/Events Owner', 'Blogger', 'Customer'] as $role) {
            $this->assertTrue(User::whereHas('roles', fn ($q) => $q->where('name', $role))->exists(), $role);
        }
        // Έως 5 ανά κατηγορία καταχωρίσεων.
        $this->assertSame(5, Company::count());
        $this->assertSame(5, Product::count());
        $this->assertSame(5, Accommodation::count());
        $this->assertSame(5, Venue::count());
        $this->assertSame(5, Group::count());
        $this->assertSame(5, Post::count());
        $this->assertGreaterThanOrEqual(5, Event::whereNotNull('venue_id')->count());
        $this->assertGreaterThanOrEqual(5, Event::whereNotNull('group_id')->count());
        // Κρατήσεις/παραγγελίες/πληρωμές: 5, διάφορες καταστάσεις.
        $this->assertSame(5, Booking::where('email', 'like', 'demo-booking-%')->count());
        $this->assertEqualsCanonicalizing(['Pending', 'Confirmed', 'Rejected', 'Cancelled'],
            Booking::where('email', 'like', 'demo-booking-%')->pluck('status')->unique()->values()->all());
        $this->assertSame(5, Order::where('billing_email', 'like', 'demo-order-%')->count());
        $this->assertSame(5, Order::where('billing_email', 'like', 'demo-order-%')
            ->whereHas('products')->count());
        $this->assertSame(5, Payment::where('invoice_number', 'like', 'DEMO-INV-%')->count());
        $this->assertTrue(Membership::where('status', 'expired')->exists());
        $this->assertTrue(Membership::where('status', 'pending')->exists());
        // Ελληνικό κείμενο + αγγλική μετάφραση γεμισμένη.
        $company = Company::whereTranslation('slug', 'taverna-kyra-maria')->first();
        $this->assertNotNull($company);
        $this->assertSame('Ταβέρνα Κυρά Μαρία', $company->translate('el')->title);
        $this->assertNotEmpty($company->fresh()->translate('en')->title ?? null);

        // Ξανατρέξιμο: κανένας διπλασιασμός.
        $counts = [User::count(), Company::count(), Product::count(), Accommodation::count(),
            Venue::count(), Group::count(), Post::count(), Booking::count(), Order::count(),
            Payment::count(), Membership::count()];
        $this->seed(RealisticDemoSeeder::class);
        $this->assertSame($counts, [User::count(), Company::count(), Product::count(), Accommodation::count(),
            Venue::count(), Group::count(), Post::count(), Booking::count(), Order::count(),
            Payment::count(), Membership::count()]);
    }
}
