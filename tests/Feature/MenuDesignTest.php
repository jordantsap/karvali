<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Backend μενού: ίδιο design (AdminLTE content-wrapper/box) σε
 * Orders/Bookings για όλους τους ρόλους, Customer μενού μόνο
 * Dashboard/Profile/My Bookings/My Orders/My Membership/Logout.
 */
class MenuDesignTest extends TestCase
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

    private function makeUser(string $username, string $role, bool $membership = false): User
    {
        $user = User::create([
            'fullname' => $username,
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => self::passwordHash(),
        ]);
        $user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
        $user->assignRole($role);
        if ($membership) {
            Membership::create([
                'user_id' => $user->id, 'plan_id' => Plan::first()->id,
                'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active',
            ]);
        }

        return $user;
    }

    public function test_customer_menu_has_only_backend_links()
    {
        $customer = $this->makeUser('menucustomer', 'Customer');

        $response = $this->actingAs($customer)->get('/manage/dashboard')->assertOk();

        // Μόνο backend links στο μενού του Customer.
        $response->assertSee('/manage/dashboard', false);
        $response->assertSee('/manage/profile', false);
        $response->assertSee('/manage/my-bookings', false);
        $response->assertSee('/manage/my-orders', false);
        $response->assertSee('/manage/my-membership', false);
        $response->assertSee('/logout', false);

        // Όχι links προς front σελίδες (αρχική/προϊόντα/καταστήματα/καταλύματα).
        $response->assertDontSee('href="' . url('/accommodations') . '"', false);
        $response->assertDontSee('href="' . url('/markets') . '"', false);
        $response->assertDontSee('href="' . url('/products') . '"', false);
    }

    public function test_every_role_dashboard_has_clean_sidebar()
    {
        foreach (self::ROLES as $i => $role) {
            $user = $this->makeUser('menuuser' . $i, $role, true);

            $response = $this->actingAs($user)->get('/manage/dashboard')->assertOk();
            // Ο ρόλος φαίνεται σαν κείμενο, όχι JSON collection.
            $displayRole = \App\Services\RoleDisplay::name($role);
            $response->assertSee($displayRole, false);
            // Όνομα χρήστη — ρόλος τέρμα πάνω: έντονο άσπρο, ευανάγνωστο.
            $response->assertSee('color:#fff;font-weight:bold;font-size:15px', false);
            $response->assertSee('menuuser' . $i . ' — ' . $displayRole, false);
            $response->assertDontSee('["' . $role . '"]', false);
            $response->assertSee('/manage/profile', false);
            $response->assertSee('/logout', false);
        }
    }

    public function test_orders_and_bookings_pages_use_admin_layout()
    {
        $admin = $this->makeUser('menuadmin', 'Admin');
        foreach (['/manage/orders', '/manage/bookings'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk()
                ->assertSee('content-wrapper', false)
                ->assertDontSee('class="card"', false);
        }

        $seller = $this->makeUser('menuseller', 'Company/Products Owner', true);
        $this->actingAs($seller)->get('/owner/orders')->assertOk()
            ->assertSee('content-wrapper', false)
            ->assertDontSee('class="card"', false);

        $host = $this->makeUser('menuhost', 'Accommodation/Rooms Owner', true);
        $this->actingAs($host)->get('/owner/bookings')->assertOk()
            ->assertSee('content-wrapper', false)
            ->assertDontSee('class="card"', false);
    }
}
