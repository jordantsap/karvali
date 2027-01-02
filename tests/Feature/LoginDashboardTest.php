<?php

namespace Tests\Feature;

use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Μετά το login κάθε χρήστης πάει στην αρχική του admin (dashboard),
 * με το sidebar του δικού του ρόλου — όποια φόρμα κι αν χρησιμοποίησε.
 */
class LoginDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = [
        'Super-Admin', 'Admin', 'Company/Products Owner',
        'Accommodation/Rooms Owner', 'Venue/Events Owner',
        'Group/Events Owner', 'Blogger', 'Customer',
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);

        foreach (self::ROLES as $role) {
            Role::create(['name' => $role]);
        }
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function makeUser(string $username, string $role): User
    {
        $user = User::create([
            'fullname' => $username,
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => self::passwordHash(),
        ]);
        $user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
        $user->assignRole($role);

        return $user;
    }

    /** Ένα σκέτο /login για όλους: όλοι οι ρόλοι, και Customer, -> dashboard. */
    public function test_customer_login_lands_every_role_on_dashboard()
    {
        foreach (self::ROLES as $i => $role) {
            $user = $this->makeUser('user' . $i, $role);

            $this->post('/login', [
                'email' => $user->email,
                'password' => 'password123',
            ])->assertRedirect('/manage/dashboard');

            $this->assertAuthenticatedAs($user);
            $this->get('/manage/dashboard')->assertOk();
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    /** Customer από σκέτο /login: dashboard, ακόμα και με intended URL. */
    public function test_customer_login_lands_on_dashboard()
    {
        $user = $this->makeUser('customerx', 'Customer');

        $this->withSession(['url.intended' => 'http://localhost/checkout'])
            ->post('/login', [
                'email' => $user->email,
                'password' => 'password123',
            ])->assertRedirect('/manage/dashboard');
    }

    /** Συνδεδεμένος χρήστης που ανοίγει login πάει dashboard (όχι σπασμένο URL). */
    public function test_logged_in_user_visiting_login_goes_to_dashboard()
    {
        $user = $this->makeUser('ownery', 'Company/Products Owner');

        $this->actingAs($user)->get('/login')->assertRedirect('/manage/dashboard');
        $this->actingAs($user)->get('/customer/login')->assertRedirect('/manage/dashboard');
    }

    /** Εγγραφή πελάτη (auto-login) -> dashboard. */
    public function test_customer_registration_lands_on_dashboard()
    {
        $this->post('/customer/register', [
            'fullname' => 'New Customer',
            'username' => 'newcustomer',
            'email' => 'newcustomer@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/manage/dashboard');

        $this->assertAuthenticated();
        $this->get('/manage/dashboard')->assertOk()->assertSee('0 '.__('panel.menu_my_bookings'))
            ->assertSee('0 '.__('panel.menu_my_orders'));
    }

    public function test_customer_account_hub_links_and_header()
    {
        $user = $this->makeUser('hubcustomer', 'Customer');
        $this->actingAs($user)->get('/manage/dashboard')->assertOk()
            ->assertSee('/manage/profile', false)
            ->assertSee('/manage/my-bookings', false)
            ->assertSee('/manage/my-orders', false)
            ->assertSee('/manage/my-membership', false)
            ->assertSee('0 '.__('panel.menu_my_bookings'))
            ->assertSee('0 '.__('panel.menu_my_orders'))
            ->assertSee(__('panel.menu_my_membership'))
            ->assertSee('/logout', false);
        $this->actingAs($user)->get('/login')->assertRedirect('/manage/dashboard');
        $this->actingAs($user)->get('/my-account')->assertRedirect('/manage/dashboard');
        $owner = $this->makeUser('hubowner', 'Company/Products Owner');
        $this->actingAs($owner)->get('/my-account')->assertRedirect('/manage/dashboard');
    }

    /** Εγγραφή owner (auto-login) -> dashboard. */
    public function test_owner_registration_lands_on_dashboard()
    {
        $roleId = Role::where('name', 'Accommodation/Rooms Owner')->value('id');

        $this->post('/register', [
            'fullname' => 'New Owner',
            'username' => 'newowner',
            'email' => 'newowner@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => $roleId,
        ])->assertRedirect('/manage/dashboard');

        $this->assertAuthenticated();
        $this->get('/manage/dashboard')->assertOk();
    }

    public function test_clean_auth_urls_and_front_design()
    {
        // Ένα σκέτο /login για όλους· εγγραφή επαγγελματία /register, πελάτη /customer/register.
        $this->get('/login')->assertOk()->assertSee(__('front.login'))
            ->assertSee(__('front.customer_register'))->assertSee(__('front.admin_register'));
        $this->assertSame(url('/register'), route('register'));
        $this->assertSame(url('/register/main'), route('register', ['membership_title' => 'main']));
        $this->get('/register')->assertOk()->assertSee(__('front.admin_register'));
        $this->get('/register/main')->assertOk()->assertSee(__('front.admin_register'));
        $this->get('/customer/login')->assertRedirect('/login');
        $this->get('/customer/register')->assertOk()->assertSee(__('front.customer_register'));
        $this->get('/admin/login')->assertRedirect('/login');
        $this->get('/admin/register')->assertRedirect('/register');
        $this->get('/admin/register/main')->assertRedirect('/register/main');
        $this->get('/manage/dashboard')->assertRedirect('/login');
        $this->get('/my-account')->assertRedirect('/login');
        // Browser/password-manager autocomplete on auth forms.
        $this->get('/login')->assertOk()
            ->assertSee('name="email" value="" required autofocus autocomplete="email"', false)
            ->assertSee('autocomplete="current-password"', false)
            ->assertDontSee('autocomplete="off"', false);
        foreach (['/register', '/customer/register'] as $registerUrl) {
            $this->get($registerUrl)->assertOk()
                ->assertSee('autocomplete="name"', false)
                ->assertSee('autocomplete="username"', false)
                ->assertSee('autocomplete="email"', false)
                ->assertSee('name="password" autocomplete="new-password"', false)
                ->assertSee('name="password_confirmation" autocomplete="new-password"', false);
        }
        $this->get('/password/reset')->assertOk()
            ->assertSee('autocomplete="email"', false);
        $this->get('/password/reset/test-token?email=reset@example.test')->assertOk()
            ->assertSee('autocomplete="email"', false)
            ->assertSee('name="password" required autocomplete="new-password"', false)
            ->assertSee('name="password_confirmation" required autocomplete="new-password"', false);
        $profile = file_get_contents(resource_path('views/admin/profile.blade.php'));
        foreach (['autocomplete="name"', 'autocomplete="username"', 'autocomplete="tel"',
                  'autocomplete="tel-mobile"', 'autocomplete="email"',
                  'autocomplete="current-password"', 'autocomplete="new-password"'] as $attr) {
            $this->assertStringContainsString($attr, $profile);
        }
        // Footer: ένα login για όλους, εγγραφή πελάτη + εγγραφή επαγγελματία.
        $footer = file_get_contents(resource_path('views/partials/bottom.blade.php'));
        $this->assertSame(1, substr_count($footer, "route('login')"));
        $this->assertStringContainsString("route('customer.register')", $footer);
        $this->assertStringContainsString("route('register')", $footer);
        foreach (['auth/login','auth/customer/register','auth/admin/register'] as $v) {
            $this->assertStringContainsString("@extends('layouts.main')", file_get_contents(resource_path("views/$v.blade.php")));
        }
    }
}
