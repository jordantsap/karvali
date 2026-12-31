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
            'password' => Hash::make('password123'),
        ]);
        $user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
        $user->assignRole($role);

        return $user;
    }

    /** Φόρμα header (customer/login): κάθε ρόλος -> dashboard, dashboard 200. */
    public function test_customer_login_lands_every_role_on_dashboard()
    {
        foreach (self::ROLES as $i => $role) {
            $user = $this->makeUser('user' . $i, $role);

            $this->post('/customer/login', [
                'email' => $user->email,
                'password' => 'password123',
            ])->assertRedirect('/manage/dashboard');

            $this->assertAuthenticatedAs($user);
            $this->get('/manage/dashboard')->assertOk();
            $this->post('/logout');
            $this->assertGuest();
        }
    }

    /** Φόρμα Laravel (/login): επίσης dashboard, ακόμα και με intended URL. */
    public function test_laravel_login_lands_on_dashboard_ignoring_intended()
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
        $this->get('/manage/dashboard')->assertOk();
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
}
