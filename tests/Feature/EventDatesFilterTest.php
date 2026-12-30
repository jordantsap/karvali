<?php
namespace Tests\Feature;
use App\Models\{Event, User};
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Http};
use Tests\TestCase;
// Εύρημα 18: orderBy('date') ανύπαρκτη στήλη (500), today μόνο ημέρα μήνα.
class EventDatesFilterTest extends TestCase {
    use RefreshDatabase;
    private $owner;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Http::fake();
        $this->owner = User::create(['fullname' => 'Owner', 'username' => 'evowner',
            'email' => 'evowner@example.test', 'password' => Hash::make('password123')]);
    }
    private function makeEvent(string $title, Carbon $start, Carbon $end, int $active = 1): Event {
        $e = new Event();
        $e->forceFill(['user_id' => $this->owner->id, 'active' => $active,
            'start_date' => $start->toDateString(), 'start_time' => '20:00',
            'end_date' => $end->toDateString(), 'end_time' => '23:00',
            'entrance' => 'free', 'telephone' => '6900000000']);
        foreach (['el', 'en'] as $locale) {
            $e->translateOrNew($locale)->title = $title;
            $e->translateOrNew($locale)->slug = strtolower($title);
            $e->translateOrNew($locale)->manager = 'x';
            $e->translateOrNew($locale)->meta_description = 'x';
            $e->translateOrNew($locale)->meta_keywords = 'x';
            $e->translateOrNew($locale)->description = 'x';
        }
        $e->save();
        return $e;
    }
    public function test_event_date_filters() {
        $today = Carbon::today();
        $this->makeEvent('TodayEv', $today, $today);
        $this->makeEvent('OngoingEv', $today->copy()->subDays(2), $today->copy()->addDays(2));
        // Ίδια ημέρα μήνα, άλλος μήνας: δεν είναι σημερινή.
        $this->makeEvent('NextMonthEv', $today->copy()->addMonthNoOverflow(), $today->copy()->addMonthNoOverflow());
        $this->makeEvent('PastEv', $today->copy()->subDays(5), $today->copy()->subDays(4));
        $this->makeEvent('TomorrowEv', $today->copy()->addDay(), $today->copy()->addDay());
        $this->makeEvent('HiddenEv', $today, $today, 0);

        $this->get('/today-events')->assertOk()
            ->assertSee('TodayEv')->assertSee('OngoingEv')
            ->assertDontSee('NextMonthEv')->assertDontSee('PastEv')->assertDontSee('HiddenEv');
        $this->get('/past-events')->assertOk()
            ->assertSee('PastEv')->assertDontSee('TodayEv');
        $this->get('/next-events')->assertOk()
            ->assertSee('TodayEv')->assertSee('TomorrowEv')->assertSee('NextMonthEv')
            ->assertDontSee('PastEv');
        // week/month: όχι 500 (orderBy date), σημερινή μέσα, παρελθούσα έξω.
        $this->get('/week-events')->assertOk()->assertSee('TodayEv')->assertDontSee('PastEv');
        $this->get('/month-events')->assertOk()->assertSee('TodayEv')->assertDontSee('PastEv');
    }
}
