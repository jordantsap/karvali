<?php
namespace Tests\Feature;
use App\Models\{Newsletter, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Hash, Http, URL};
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
// Εύρημα 16: footer έγραφε subscribers, admin έβλεπε newsletters.
class NewsletterUnifyTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Http::fake();
    }
    public function test_subscribe_lands_in_admin_table_and_duplicate_rejected() {
        $this->post('/subscribers', ['name' => 'Maria', 'email' => 'Maria@Example.test'])
            ->assertSessionHasNoErrors();
        // Ο πίνακας που βλέπει το admin, με κανονικοποιημένο email.
        $this->assertDatabaseHas('newsletters', ['name' => 'Maria', 'email' => 'maria@example.test']);
        $this->assertSame(0, DB::table('subscribers')->count());

        $this->post('/subscribers', ['name' => 'Maria Again', 'email' => 'maria@example.test'])
            ->assertSessionHasErrors('email');
        $this->assertSame(1, Newsletter::count());

        $this->post('/subscribers', ['name' => 'Bad', 'email' => 'not-an-email'])
            ->assertSessionHasErrors('email');
        $this->assertSame(1, Newsletter::count());
    }
    public function test_admin_sees_footer_subscription() {
        Role::create(['name' => 'Admin']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $admin = User::create(['fullname' => 'Admin', 'username' => 'newsadmin',
            'email' => 'newsadmin@example.test', 'password' => Hash::make('password123')]);
        $admin->assignRole('Admin');

        $this->post('/subscribers', ['name' => 'Giannis', 'email' => 'giannis@example.test']);
        $this->actingAs($admin)->get('/manage/newsletters')
            ->assertOk()->assertSee('giannis@example.test');
    }
    public function test_unsubscribe_requires_signed_link_and_confirm() {
        $newsletter = Newsletter::create(['name' => 'Eleni', 'email' => 'eleni@example.test']);

        // Χωρίς υπογραφή: 403, καμία διαγραφή.
        $this->get('/newsletters/unsubscribe/' . $newsletter->id)->assertForbidden();
        $this->assertSame(1, Newsletter::count());

        // Signed GET: μόνο επιβεβαίωση, δεν διαγράφει (email scanners!).
        $this->get($newsletter->unsubscribeUrl())->assertOk()->assertSee('eleni@example.test');
        $this->assertSame(1, Newsletter::count());

        $confirm = URL::signedRoute('newsletters.unsubscribe.confirm', ['newsletter' => $newsletter->id]);
        $this->post($confirm)->assertRedirect(route('front.homepage'));
        $this->assertSame(0, Newsletter::count());
    }
}
