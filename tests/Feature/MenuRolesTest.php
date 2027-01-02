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
 * Μενού κρατήσεων/παραγγελιών ανά ρόλο:
 * All Bookings/All Orders ΜΟΝΟ Super-Admin + Admin.
 * Accommodation owner: μόνο δικές του κρατήσεις (/owner/bookings).
 * Company owner: μόνο δικές του παραγγελίες (/owner/orders).
 * Customer+owners: προσωπικά My Bookings/My Orders. Blogger: τίποτα.
 * Και τα routes επιβάλλουν το ίδιο (403 στους υπόλοιπους).
 */
class MenuRolesTest extends TestCase
{
    use RefreshDatabase;

    private const ROLES = [
        'Super-Admin', 'Admin', 'Company/Products Owner',
        'Accommodation/Rooms Owner', 'Venue/Events Owner',
        'Group/Events Owner', 'Blogger', 'Customer',
    ];

    // Ποια links κρατήσεων/παραγγελιών επιτρέπεται να βλέπει κάθε ρόλος.
    private const ALLOWED = [
        'Super-Admin' => ['/manage/bookings', '/manage/orders'],
        'Admin' => ['/manage/bookings', '/manage/orders'],
        'Company/Products Owner' => ['/owner/orders', '/manage/my-bookings', '/manage/my-orders'],
        'Accommodation/Rooms Owner' => ['/owner/bookings', '/manage/my-bookings', '/manage/my-orders'],
        'Venue/Events Owner' => ['/manage/my-bookings', '/manage/my-orders'],
        'Group/Events Owner' => ['/manage/my-bookings', '/manage/my-orders'],
        'Blogger' => [],
        'Customer' => ['/manage/my-bookings', '/manage/my-orders'],
    ];

    private const ALL_LINKS = [
        '/manage/bookings', '/manage/orders',
        '/owner/bookings', '/owner/orders',
        '/manage/my-bookings', '/manage/my-orders',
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
        Membership::create([
            'user_id' => $user->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active',
        ]);

        return $user;
    }

    public function test_each_role_sees_only_its_bookings_orders_menu()
    {
        foreach (self::ROLES as $i => $role) {
            $user = $this->makeUser('roleuser' . $i, $role);

            $response = $this->actingAs($user)->get('/manage/dashboard')->assertOk();

            foreach (self::ALL_LINKS as $link) {
                if (in_array($link, self::ALLOWED[$role], true)) {
                    $response->assertSee('href="' . url($link) . '"', false);
                } else {
                    $response->assertDontSee('href="' . url($link) . '"', false);
                }
            }

            // Ετικέτες: All μόνο στους admin, My στους owner/customer.
            if (in_array($role, ['Super-Admin', 'Admin'], true)) {
                $response->assertSee(__('panel.menu_all_bookings'), false);
                $response->assertSee(__('panel.menu_all_orders'), false);
            } else {
                $response->assertDontSee(__('panel.menu_all_bookings'), false);
                $response->assertDontSee(__('panel.menu_all_orders'), false);
            }
        }
    }

    public function test_profile_has_no_activity_boxes_dashboard_has_them()
    {
        // My Activity κουτιά ΜΟΝΟ στο κεντρικό Dashboard, ποτέ στο
        // Προφίλ, για όλους τους ρόλους. Προφίλ κρατά στοιχεία/
        // avatar/email/κωδικό/συνδρομή. (Links μενού στο sidebar
        // του προφίλ παραμένουν, κουτιά όχι.)
        foreach (self::ROLES as $i => $role) {
            $user = $this->makeUser('profileuser' . $i, $role);

            $profile = $this->actingAs($user)->get('/manage/profile')->assertOk();
            $profile->assertDontSee(__('panel.my_activity'), false);
            $profile->assertDontSee('small-box', false);
            $profile->assertSee(__('panel.membership_status'), false);
            $profile->assertSee(__('panel.change_email'), false);
            $profile->assertSee(__('panel.change_password'), false);

            $dashboard = $this->actingAs($user)->get('/manage/dashboard')->assertOk();
            $dashboard->assertSee('small-box', false);
            foreach (self::ALL_LINKS as $link) {
                if (in_array($link, self::ALLOWED[$role], true)) {
                    $dashboard->assertSee('href="' . url($link) . '" class="small-box-footer"', false);
                } else {
                    $dashboard->assertDontSee('href="' . url($link) . '" class="small-box-footer"', false);
                }
            }
        }
    }

    public function test_all_bookings_orders_routes_are_admin_only()
    {
        foreach (self::ROLES as $i => $role) {
            $user = $this->makeUser('routeuser' . $i, $role);

            foreach (['/manage/bookings', '/manage/orders'] as $url) {
                $response = $this->actingAs($user)->get($url);
                if (in_array($role, ['Super-Admin', 'Admin'], true)) {
                    $response->assertOk();
                } else {
                    $response->assertForbidden();
                }
            }
        }
    }

    public function test_owner_pages_open_for_relevant_owner()
    {
        $seller = $this->makeUser('roleseller', 'Company/Products Owner');
        $this->actingAs($seller)->get('/owner/orders')->assertOk()
            ->assertSee(__('panel.orders_to_my_shops'), false);

        $host = $this->makeUser('rolehost', 'Accommodation/Rooms Owner');
        $this->actingAs($host)->get('/owner/bookings')->assertOk()
            ->assertSee(__('panel.bookings_for_my_rooms'), false);
    }

    public function test_boxes_match_sidebar_menu_per_role()
    {
        // Κάθε μπλε κουτί Dashboard (μόνο εκεί) υπάρχει στο μενού με ίδια
        // ετικέτα και προορισμό, και κανένα στοιχείο μενού (εκτός
        // Dashboard/Προφίλ/Create/Logout) δεν λείπει από τα κουτιά.
        $admin = [
            '/manage/memberships' => 'panel.memberships',
            '/manage/bookings' => 'panel.menu_all_bookings', '/manage/orders' => 'panel.menu_all_orders',
            '/manage/users' => 'panel.users', '/manage/newsletters' => 'panel.newsletters',
            '/manage/adverts' => 'panel.adverts',
            '/manage/accommodations' => 'panel.accommodations',
            '/manage/accommodation-types' => 'panel.accommodation_types',
            '/manage/posts' => 'panel.posts', '/manage/companies' => 'panel.companies',
            '/manage/company-types' => 'panel.company_types',
            '/manage/products' => 'front.products',
            '/manage/product-types' => 'panel.product_types',
            '/manage/attributes' => 'panel.attributes',
            '/manage/teams' => 'panel.groups_teams', '/manage/events' => 'front.events',
        ];
        $expected = [
            'Super-Admin' => ['/manage/roles' => 'panel.roles', '/manage/permissions' => 'panel.permissions', '/manage/plan-settings' => 'panel.pricing_settings'] + $admin,
            'Admin' => $admin,
            'Company/Products Owner' => [
                '/manage/my-bookings' => 'panel.menu_my_bookings', '/manage/my-orders' => 'panel.menu_my_orders',
                '/manage/my-membership' => 'panel.menu_my_membership',
                '/owner/companies' => 'panel.companies', '/owner/products' => 'front.products',
                '/owner/orders' => 'panel.menu_shop_orders', '/owner/pro-orders' => 'panel.menu_live_orders',
                '/owner/attributes' => 'panel.attributes',
            ],
            'Accommodation/Rooms Owner' => [
                '/manage/my-bookings' => 'panel.menu_my_bookings', '/manage/my-orders' => 'panel.menu_my_orders',
                '/manage/my-membership' => 'panel.menu_my_membership',
                '/owner/accommodations' => 'panel.accommodations', '/owner/rooms' => 'panel.rooms',
                '/owner/bookings' => 'panel.menu_room_bookings', '/owner/room-types' => 'panel.menu_room_types',
                '/owner/amenities' => 'panel.menu_system_amenities',
            ],
            'Venue/Events Owner' => [
                '/manage/my-bookings' => 'panel.menu_my_bookings', '/manage/my-orders' => 'panel.menu_my_orders',
                '/manage/my-membership' => 'panel.menu_my_membership',
                '/owner/venues' => 'panel.venues', '/owner/events' => 'front.events',
            ],
            'Group/Events Owner' => [
                '/manage/my-bookings' => 'panel.menu_my_bookings', '/manage/my-orders' => 'panel.menu_my_orders',
                '/manage/my-membership' => 'panel.menu_my_membership',
                '/owner/groups' => 'front.groups', '/owner/clubevents' => 'front.events',
            ],
            'Blogger' => ['/manage/posts' => 'panel.posts'],
            'Customer' => [
                '/manage/my-bookings' => 'panel.menu_my_bookings', '/manage/my-orders' => 'panel.menu_my_orders',
                '/manage/my-membership' => 'panel.menu_my_membership',
            ],
        ];

        foreach (self::ROLES as $i => $role) {
            $user = $this->makeUser('boxuser' . $i, $role);

            foreach (['/manage/dashboard'] as $page) {
                $html = $this->actingAs($user)->get($page)->assertOk()->getContent();

                preg_match('/<aside.*?<\/aside>/s', $html, $m);
                $sidebar = $m[0] ?? '';
                preg_match_all('/href="([^"]+)"/', $sidebar, $mm);
                $menuPaths = array_map(fn ($u) => parse_url($u, PHP_URL_PATH), $mm[1]);

                preg_match_all('/href="([^"]+)" class="small-box-footer"/', $html, $bm);
                $boxPaths = array_map(fn ($u) => parse_url($u, PHP_URL_PATH), $bm[1]);

                $want = array_keys($expected[$role]);
                sort($want); $got = $boxPaths; sort($got);
                $this->assertSame($want, $got, "$role $page boxes");

                foreach ($expected[$role] as $path => $labelKey) {
                    $this->assertContains($path, $menuPaths, "$role menu missing $path");
                    $this->assertStringContainsString(__($labelKey), $sidebar, "$role menu label $labelKey");
                }

                $menuOnly = array_values(array_filter(array_unique($menuPaths), function ($path) {
                    return $path && !in_array($path, ['/manage/dashboard', '/manage/profile', '/logout'], true)
                        && !str_ends_with($path, '/create');
                }));
                sort($menuOnly);
                $this->assertSame($want, $menuOnly, "$role $page menu without box");

                $this->assertStringNotContainsString('panel.', $html, "$role $page raw panel key");
                $this->assertStringNotContainsString('front.', $html, "$role $page raw front key");

                // Ο αριθμός στο κουτί συνδρομής εξηγείται: «30 ημέρες
                // μένουν» / «30 days left» (makeUser: λήξη σε 30 ημέρες).
                // Αριθμός + κατηγορία μαζί στο h3 (και 0), κατηγορία όχι ξανά από κάτω σε <p>.
                foreach ($expected[$role] as $path => $labelKey) {
                    if ($labelKey === 'panel.menu_my_membership') continue;
                    $this->assertMatchesRegularExpression('/<h3[^>]*>\d+ '.preg_quote(__($labelKey), '/').'<\/h3>/', $html, "$role box count+label $labelKey");
                    $this->assertStringNotContainsString('<p>'.__($labelKey).'</p>', $html, "$role box label repeated $labelKey");
                }
                if (in_array($role, ['Company/Products Owner', 'Accommodation/Rooms Owner', 'Venue/Events Owner', 'Group/Events Owner', 'Customer'], true)) {
                    $this->assertStringContainsString('<h3 style="font-size:30px">'.__('panel.membership_days_left', ['days' => 30]).'</h3>', $html, "$role membership days big");
                    $this->assertSame('30 ημέρες μένουν', __('panel.membership_days_left', ['days' => 30], 'el'));
                    $this->assertSame('30 days left', __('panel.membership_days_left', ['days' => 30], 'en'));
                }
            }
        }
    }

    public function test_groups_are_called_clubs_in_ui_role_name_unchanged_in_db()
    {
        // Ετικέτες Clubs/Κλαμπ παντού, αλλά το Spatie όνομα στη βάση
        // μένει 'Group/Events Owner' ώστε έλεγχοι ρόλου να δουλεύουν.
        $clubOwner = $this->makeUser('clubowner', 'Group/Events Owner');
        $this->assertTrue($clubOwner->hasRole('Group/Events Owner'));

        $this->actingAs($clubOwner)->get('/manage/dashboard')->assertOk()
            ->assertSee('Clubs', false)
            ->assertSee('Create Club', false)
            ->assertSee('Club/Events Owner', false)
            ->assertDontSee('Group/Events Owner', false)
            ->assertDontSee('>Groups<', false);

        $admin = $this->makeUser('clubadmin', 'Admin');
        $this->actingAs($admin)->get('/manage/dashboard')->assertOk()
            ->assertSee('Clubs', false)
            ->assertDontSee('Groups/Teams', false);

        auth()->logout();
        $this->get('/register')->assertOk()
            ->assertSee('Company/Products Owner', false)
            ->assertSee('Accommodation/Rooms Owner', false)
            ->assertSee('Venue/Events Owner', false)
            ->assertSee('Club/Events Owner', false)
            ->assertDontSee('Group/Events Owner', false);

        app()->setLocale('el');
        $this->assertSame('Κλαμπ (Σύλλογοι)', __('front.groups'));
        $this->assertSame('Κλαμπ (Σύλλογοι)', __('panel.groups_teams'));
        $this->assertSame('Ιδιοκτήτης Κλαμπ (Συλλόγου)/Εκδηλώσεων', \App\Services\RoleDisplay::name('Group/Events Owner'));
    }
}
