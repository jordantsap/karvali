<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Plan;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Έλεγχοι ασφαλείας για το site της Νέας Καρβάλης.
 *
 * Τρέχουν ΜΟΝΟ σε ξεχωριστή βάση δοκιμών (δες README-el.md).
 * Κάθε τεστ που αποτυγχάνει δείχνει ένα πραγματικό πρόβλημα ασφαλείας
 * στον τωρινό κώδικα. Μετά τις διορθώσεις ασφαλείας όλα πρέπει να περνούν.
 */
class SecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Το Language middleware ανακατευθύνει σε /en/... αλλά στα τεστ
        // τα routes καταχωρούνται χωρίς γλώσσα, οπότε το απενεργοποιούμε.
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);

        foreach (['view-users', 'view-roles', 'view-permissions'] as $name) {
            Permission::create(['name' => $name]);
        }

        $super = Role::create(['name' => 'Super-Admin']);
        $super->givePermissionTo(Permission::all());

        $admin = Role::create(['name' => 'Admin']);
        $admin->givePermissionTo(['view-users']);

        Role::create(['name' => 'Customer']);
        Role::create(['name' => 'Accommodation/Rooms Owner']);
        Role::create(['name' => 'Company/Products Owner']);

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
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role);

        return $user;
    }

    /** Ο επισκέπτης δεν πρέπει να βλέπει τη λίστα με όλες τις κρατήσεις. */
    public function test_guest_cannot_see_all_bookings()
    {
        $response = $this->get('/bookings');

        $this->assertNotSame(200, $response->getStatusCode(),
            'Η λίστα κρατήσεων είναι δημόσια! Πρέπει να ζητά σύνδεση/admin.');
    }

    /** Ο πελάτης δεν πρέπει να μπαίνει στο admin πάνελ. */
    public function test_customer_cannot_open_admin_users()
    {
        $customer = $this->makeUser('customer1', 'Customer');

        $this->actingAs($customer)
            ->get('/manage/users')
            ->assertForbidden();
    }

    /** Ο Admin δεν πρέπει να βλέπει Roles/Permissions, ο Super-Admin πρέπει. */
    public function test_only_super_admin_opens_roles_page()
    {
        $admin = $this->makeUser('manager1', 'Admin');
        $super = $this->makeUser('super1', 'Super-Admin');

        $this->actingAs($admin)
            ->get('/manage/roles')
            ->assertForbidden();

        $this->actingAs($super)
            ->get('/manage/roles')
            ->assertOk();
    }

    /** Η εγγραφή δεν πρέπει να μπορεί να δώσει ρόλο Super-Admin (role=1). */
    public function test_registration_cannot_become_super_admin()
    {
        $response = $this->post('/register', [
            'fullname' => 'Evil User',
            'username' => 'eviluser',
            'email' => 'evil@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'role' => 1, // Super-Admin
        ]);

        // Η whitelist ρόλων απορρίπτει την εγγραφή εντελώς.
        $response->assertSessionHasErrors('role');
        $this->assertNull(User::where('username', 'eviluser')->first(),
            'Η εγγραφή με role=1 δημιούργησε χρήστη! Κρίσιμο πρόβλημα ασφαλείας.');
        $this->assertGuest();
    }

    /** Το sidebar του Admin δεν πρέπει να δείχνει Roles/Permissions. */
    public function test_admin_sidebar_hides_roles_and_permissions()
    {
        $admin = $this->makeUser('manager2', 'Admin');

        $response = $this->actingAs($admin)->get('/manage/dashboard');

        $response->assertOk();
        $response->assertDontSee('/manage/roles', false);
        $response->assertDontSee('/manage/permissions', false);
    }

    /** Το sidebar του Super-Admin πρέπει να δείχνει Roles/Permissions. */
    public function test_super_admin_sidebar_shows_roles_and_permissions()
    {
        $super = $this->makeUser('super2', 'Super-Admin');

        $response = $this->actingAs($super)->get('/manage/dashboard');

        $response->assertOk();
        $response->assertSee('/manage/roles', false);
        $response->assertSee('/manage/permissions', false);
    }

    /** Ο αγοραστής δεν πρέπει να αλλάζει την τιμή στο καλάθι. */
    public function test_cart_price_comes_from_database_not_browser()
    {
        $owner = $this->makeUser('seller1', 'Customer');
        $product = new \App\Models\Product();
        $product->forceFill([
            'user_id' => $owner->id,
            'sku' => 'TEST-100',
            'price' => 100,
            'active' => 1,
        ])->save();

        $this->post('/cart', [
            'id' => $product->id,
            'title' => 'Test product',
            'price' => 1, // ψεύτικη τιμή από τον browser
        ]);

        $item = \Gloudemans\Shoppingcart\Facades\Cart::instance('default')
            ->content()->first();

        $this->assertNotNull($item, 'Το προϊόν δεν μπήκε στο καλάθι.');
        $this->assertEquals(100, $item->price,
            'Η τιμή στο καλάθι ήρθε από τον browser, όχι από τη βάση!');
    }

    /** Ο owner δεν πρέπει να επεξεργάζεται κατάλυμα άλλου owner. */
    public function test_owner_cannot_edit_another_owners_accommodation()
    {
        $ownerA = $this->makeUser('ownerA', 'Accommodation/Rooms Owner');
        $ownerB = $this->makeUser('ownerB', 'Accommodation/Rooms Owner');

        foreach ([$ownerA, $ownerB] as $owner) {
            \App\Models\Membership::create([
                'user_id' => $owner->id,
                'plan_id' => \App\Models\Plan::first()->id,
                'start_date' => now(),
                'end_date' => now()->addDays(30),
                'status' => 'active',
            ]);
        }

        $type = new \App\Models\AccommodationType();
        $type->forceFill([])->save();

        $accommodation = new \App\Models\Accommodation();
        $accommodation->forceFill([
            'user_id' => $ownerA->id,
            'accommodation_type_id' => $type->id,
            'active' => 1,
        ])->save();

        $this->actingAs($ownerB)
            ->get('/owner/accommodations/' . $accommodation->id . '/edit')
            ->assertForbidden();
    }

    /** Επισκέπτης δεν πρέπει να σχολιάζει ως άλλος χρήστης. */
    public function test_guest_cannot_comment_as_another_user()
    {
        $victim = $this->makeUser('victim1', 'Super-Admin');

        $response = $this->post('/comment', [
            'user_id' => $victim->id,
            'comment' => 'This comment pretends to be the admin.',
            'commentable_id' => 1,
            'commentable_type' => 'App\\Models\\Post',
        ]);

        $this->assertNotSame(500, $response->getStatusCode(),
            'Η αποθήκευση σχολίου έσκασε με 500.');
        $this->assertDatabaseMissing('comments', ['user_id' => $victim->id]);
    }

    private function giveMembership($user): void
    {
        \App\Models\Membership::create([
            'user_id' => $user->id,
            'plan_id' => \App\Models\Plan::first()->id,
            'start_date' => now(),
            'end_date' => now()->addDays(30),
            'status' => 'active',
        ]);
    }

    /** Ο owner δεν πρέπει να επεξεργάζεται εταιρεία άλλου owner. */
    public function test_owner_cannot_edit_another_owners_company()
    {
        $ownerA = $this->makeUser('companyA', 'Company/Products Owner');
        $ownerB = $this->makeUser('companyB', 'Company/Products Owner');
        $this->giveMembership($ownerA);
        $this->giveMembership($ownerB);

        $company = new \App\Models\Company();
        $company->forceFill(['user_id' => $ownerA->id, 'delivery' => 'no', 'active' => 1])->save();

        $this->actingAs($ownerB)
            ->get('/owner/companies/' . $company->id . '/edit')
            ->assertForbidden();
    }

    /** Ο owner δεν πρέπει να επεξεργάζεται προϊόν άλλου owner. */
    public function test_owner_cannot_edit_another_owners_product()
    {
        $ownerA = $this->makeUser('productA', 'Company/Products Owner');
        $ownerB = $this->makeUser('productB', 'Company/Products Owner');
        $this->giveMembership($ownerA);
        $this->giveMembership($ownerB);

        $product = new \App\Models\Product();
        $product->forceFill(['user_id' => $ownerA->id, 'sku' => 'TEST-IDOR', 'price' => 10, 'active' => 1])->save();

        $this->actingAs($ownerB)
            ->get('/owner/products/' . $product->id . '/edit')
            ->assertForbidden();
    }

    /** Η εγγραφή owner δεν πρέπει να δέχεται Super-Admin/Admin/Blogger/Customer. */
    public function test_owner_registration_role_whitelist()
    {
        $payload = [
            'fullname' => 'Role Test',
            'username' => 'roletest',
            'email' => 'roletest@example.test',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ];

        foreach (['Super-Admin', 'Admin', 'Customer'] as $forbidden) {
            $roleId = Role::where('name', $forbidden)->value('id');
            $this->post('/register', $payload + ['role' => $roleId])
                ->assertSessionHasErrors('role');
            $this->assertDatabaseMissing('users', ['email' => 'roletest@example.test']);
        }

        $ownerRoleId = Role::where('name', 'Company/Products Owner')->value('id');
        $this->post('/register', $payload + ['role' => $ownerRoleId])
            ->assertSessionHasNoErrors();

        $user = User::where('email', 'roletest@example.test')->first();
        $this->assertNotNull($user);
        $this->assertTrue($user->hasRole('Company/Products Owner'));
        $this->assertFalse($user->hasRole('Super-Admin'));
    }

    public function test_manage_area_requires_admin_role()
    {
        $customer = $this->makeUser('managecustomer', 'Customer');
        $this->actingAs($customer)->get('/manage/users')->assertForbidden();
        $this->actingAs($customer)->get('/manage/roles')->assertForbidden();
        $this->actingAs($customer)->get('/manage/posts')->assertForbidden();
        $this->actingAs($customer)->get('/manage/accommodations')->assertForbidden();
        // Dashboard stays reachable for every logged-in role.
        $this->actingAs($customer)->get('/manage/dashboard')->assertOk();

        $admin = $this->makeUser('manageadmin', 'Admin');
        $this->actingAs($admin)->get('/manage/users')->assertOk();
        // Roles/permissions are Super-Admin only.
        $this->actingAs($admin)->get('/manage/roles')->assertForbidden();
    }

    public function test_blogger_can_open_posts_but_not_admin_crud()
    {
        Permission::create(['name' => 'view-posts']);
        $bloggerRole = Role::create(['name' => 'Blogger']);
        $bloggerRole->givePermissionTo('view-posts');
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $blogger = $this->makeUser('bloggeruser', 'Blogger');
        $this->actingAs($blogger)->get('/manage/posts')->assertOk();
        $this->actingAs($blogger)->get('/manage/users')->assertForbidden();
        $this->actingAs($blogger)->get('/manage/roles')->assertForbidden();
    }

    public function test_fullcalendar_action_route_is_gone()
    {
        $this->post('/fullcalendar/action', ['id' => 1, 'type' => 'delete'])
            ->assertNotFound();
    }
}
