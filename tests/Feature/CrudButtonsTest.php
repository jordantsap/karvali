<?php

namespace Tests\Feature;

use App\Models\Membership;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Post;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Κουμπιά Create/Edit/View/Delete στις λίστες ανά ρόλο.
 * Blogger: βλέπει όλα posts, edit μόνο δικά του. Admin/Super: system CRUD,
 * owner items μόνο view/delete moderation, όχι create/edit.
 * Owners: create στα δικά τους, shared κατηγορίες μόνο admin write.
 */
class CrudButtonsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Http::fake();

        foreach (Permission::defaultPermissions() as $name) {
            Permission::firstOrCreate(['name' => $name]);
        }
        $perms = [
            'Super-Admin' => Permission::all()->pluck('name')->all(),
            'Admin' => ['view-events', 'view-products', 'view-venues', 'view-companies',
                'view-users', 'create-users', 'update-users',
                'create-posts', 'update-posts', 'view-posts'],
            'Company/Products Owner' => ['view-companies', 'create-companies', 'update-companies', 'delete-companies',
                'view-products', 'create-products', 'update-products', 'delete-products'],
            'Accommodation/Rooms Owner' => ['view-accommodation', 'create-accommodation', 'update-accommodation', 'delete-accommodation',
                'view-rooms', 'create-rooms', 'update-rooms', 'delete-rooms'],
            'Venue/Events Owner' => ['view-venues', 'create-venues', 'update-venues', 'delete-venues',
                'view-events', 'create-events', 'update-events', 'delete-events'],
            'Group/Events Owner' => ['view-groups', 'create-groups', 'update-groups', 'delete-groups',
                'view-events', 'create-events', 'update-events', 'delete-events'],
            'Blogger' => ['view-posts', 'create-posts', 'update-posts'],
            'Customer' => [],
        ];
        foreach ($perms as $role => $names) {
            Role::create(['name' => $role])->givePermissionTo($names);
        }
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function makeUser(string $username, string $role): User
    {
        $user = User::create([
            'fullname' => $username, 'username' => $username,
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

    private function makePost(User $owner, string $title): Post
    {
        $post = new Post();
        $post->forceFill(['user_id' => $owner->id, 'active' => 1, 'image' => 'x.jpg']);
        foreach (['el', 'en'] as $locale) {
            $t = $post->translateOrNew($locale);
            $t->title = $title . ' ' . $locale;
            $t->slug = \Illuminate\Support\Str::slug($title) . '-' . $locale;
            $t->description = 'desc';
        }
        $post->save();

        return $post;
    }

    public function test_blogger_sees_create_and_all_posts_but_intervenes_only_own()
    {
        app()->setLocale('el');
        $blogger = $this->makeUser('blogger1', 'Blogger');
        $other = $this->makeUser('blogger2', 'Blogger');
        $mine = $this->makePost($blogger, 'Mine');
        $theirs = $this->makePost($other, 'Theirs');

        $this->actingAs($blogger)->get('/manage/posts')->assertOk()
            ->assertSee('href="' . url('/manage/posts/create') . '"', false)
            ->assertSee(__('panel.add_new'), false)
            ->assertSee('href="' . url('/manage/posts/' . $mine->id . '/edit') . '"', false)
            ->assertSee('action="' . url('/manage/posts/' . $mine->id) . '"', false)
            ->assertSee('Theirs el', false)
            ->assertSee('href="' . url('/manage/posts/' . $theirs->id) . '"', false)
            ->assertDontSee('href="' . url('/manage/posts/' . $theirs->id . '/edit') . '"', false)
            ->assertDontSee('action="' . url('/manage/posts/' . $theirs->id) . '"', false);

        $this->actingAs($blogger)->get('/manage/posts/create')->assertOk();
        $this->actingAs($blogger)->get('/manage/posts/' . $theirs->id . '/edit')->assertForbidden();
        $this->actingAs($blogger)->delete('/manage/posts/' . $theirs->id)->assertForbidden();
        $this->actingAs($blogger)->delete('/manage/posts/' . $mine->id)->assertRedirect();
        $this->assertDatabaseMissing('posts', ['id' => $mine->id]);
    }

    public function test_admin_and_super_see_crud_buttons()
    {
        $admin = $this->makeUser('admin1', 'Admin');
        foreach (['newsletters', 'users'] as $resource) {
            $this->actingAs($admin)->get('/manage/' . $resource)->assertOk()
                ->assertSee('href="' . url('/manage/' . $resource . '/create') . '"', false);
        }
        foreach (['companies', 'events', 'teams', 'products', 'accommodations'] as $resource) {
            $this->actingAs($admin)->get('/manage/' . $resource)->assertOk()
                ->assertDontSee('href="' . url('/manage/' . $resource . '/create') . '"', false);
        }
        // Delete χρήστη μόνο Super-Admin (delete-users).
        $this->actingAs($admin)->get('/manage/users')->assertOk()
            ->assertDontSee('action="' . url('/manage/users/' . $admin->id) . '"', false);

        $super = $this->makeUser('super1', 'Super-Admin');
        $this->actingAs($super)->get('/manage/users')->assertOk()
            ->assertSee('action="' . url('/manage/users/' . $admin->id) . '"', false);
        $this->actingAs($super)->get('/manage/roles')->assertOk()
            ->assertSee('href="' . url('/manage/roles/create') . '"', false)
            ->assertSee(__('panel.delete'), false);
        $this->actingAs($super)->get('/manage/permissions')->assertOk()
            ->assertSee('href="' . url('/manage/permissions/create') . '"', false)
            ->assertSee(__('panel.edit'), false)
            ->assertSee(__('panel.delete'), false);
    }

    public function test_owners_see_create_buttons_shared_categories_admin_only()
    {
        $cases = [
            'Company/Products Owner' => ['/owner/companies', '/owner/products'],
            'Accommodation/Rooms Owner' => ['/owner/accommodations', '/owner/rooms'],
            'Venue/Events Owner' => ['/owner/venues', '/owner/events'],
            'Group/Events Owner' => ['/owner/groups', '/owner/clubevents'],
        ];
        $i = 0;
        foreach ($cases as $role => $pages) {
            $user = $this->makeUser('owner' . $i++, $role);
            foreach ($pages as $page) {
                $this->actingAs($user)->get($page)->assertOk()
                    ->assertSee('href="' . url($page . '/create') . '"', false);
            }
        }

        // Shared κατηγορίες: owner βλέπει λίστα χωρίς Create, admin με Create.
        $host = $this->makeUser('hostshared', 'Accommodation/Rooms Owner');
        $this->actingAs($host)->get('/owner/amenities')->assertOk()
            ->assertDontSee('href="' . url('/owner/amenities/create') . '"', false);
        $admin = $this->makeUser('adminshared', 'Admin');
        $this->actingAs($admin)->get('/owner/amenities')->assertOk()
            ->assertSee('href="' . url('/owner/amenities/create') . '"', false);
    }

    public function test_forbidden_roles_cannot_open_crud_pages()
    {
        $customer = $this->makeUser('cust1', 'Customer');
        $this->actingAs($customer)->get('/manage/posts')->assertForbidden();
        $this->actingAs($customer)->get('/manage/users')->assertForbidden();

        $blogger = $this->makeUser('bloggerx', 'Blogger');
        $this->actingAs($blogger)->get('/manage/users')->assertForbidden();
        $this->actingAs($blogger)->get('/manage/roles')->assertForbidden();
    }
}
