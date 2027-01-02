<?php
namespace Tests\Feature;
use App\Models\{Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialUser;
use Mockery;
use Tests\TestCase;
class SocialLoginTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Role::create(['name' => 'Customer']);
        config(['services.google.client_id' => 'test-client-id']);
    }
    private function mockSocial(string $id, string $name, string $email, $verified = true): void {
        $social = new SocialUser();
        $social->id = $id; $social->name = $name; $social->email = $email;
        $social->user = $verified === null ? [] : ['email_verified' => $verified];
        $provider = Mockery::mock();
        $provider->shouldReceive('user')->andReturn($social);
        Socialite::shouldReceive('driver')->with('google')->andReturn($provider);
    }
    public function test_new_social_user_created_and_logged_in_as_customer() {
        $this->mockSocial('g-123', 'Maria Papadopoulou', 'maria@example.test');
        $this->get('/auth/google/callback')->assertRedirect('/manage/dashboard');
        $user = User::where('email', 'maria@example.test')->first();
        $this->assertNotNull($user);
        $this->assertSame('google', $user->provider);
        $this->assertSame('g-123', $user->provider_id);
        $this->assertNotNull($user->email_verified_at);
        $this->assertTrue($user->hasRole('Customer'));
        $this->assertAuthenticatedAs($user);
    }
    public function test_existing_email_is_linked_and_logged_in() {
        $existing = User::create(['fullname' => 'Nikos', 'username' => 'nikos',
            'email' => 'nikos@example.test', 'password' => self::passwordHash()]);
        $existing->assignRole('Customer');
        $this->mockSocial('g-999', 'Nikos', 'nikos@example.test');
        $this->get('/auth/google/callback')->assertRedirect('/manage/dashboard');
        $this->assertSame(1, User::count());
        $this->assertSame('g-999', $existing->fresh()->provider_id);
        $this->assertAuthenticatedAs($existing);
    }
    public function test_unverified_or_unknown_email_is_not_linked() {
        $existing = User::create(['fullname' => 'Eleni', 'username' => 'eleni',
            'email' => 'eleni@example.test', 'password' => self::passwordHash()]);
        $this->mockSocial('g-111', 'Eleni', 'eleni@example.test', null);
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('social');
        $this->assertNull($existing->fresh()->provider_id);
        $this->assertGuest();
    }
    public function test_privileged_account_is_never_linked_via_social() {
        Role::create(['name' => 'Admin']);
        $admin = User::create(['fullname' => 'Boss', 'username' => 'boss',
            'email' => 'boss@example.test', 'password' => self::passwordHash()]);
        $admin->assignRole('Admin');
        $this->mockSocial('g-222', 'Boss', 'boss@example.test', true);
        $this->get('/auth/google/callback')->assertRedirect('/login')->assertSessionHasErrors('social');
        $this->assertNull($admin->fresh()->provider_id);
        $this->assertGuest();
    }
    public function test_invalid_provider_is_404() {
        $this->get('/auth/twitter/redirect')->assertNotFound();
        $this->get('/auth/twitter/callback')->assertNotFound();
    }
    public function test_button_shown_only_when_configured() {
        $this->get('/login')->assertOk()->assertSee('auth/google/redirect', false);
        config(['services.google.client_id' => null, 'services.facebook.client_id' => null,
            'services.social_buttons_preview' => false]);
        $this->get('/login')->assertOk()->assertDontSee('auth/google/redirect', false);
        // Προεπισκόπηση: φαίνονται χωρίς κλειδιά όταν το toggle είναι true.
        config(['services.social_buttons_preview' => true]);
        $this->get('/login')->assertOk()->assertSee('auth/google/redirect', false)
            ->assertSee('auth/facebook/redirect', false);
    }
    protected function tearDown(): void { Mockery::close(); parent::tearDown(); }
}
