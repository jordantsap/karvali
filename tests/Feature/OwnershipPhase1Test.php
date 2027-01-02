<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\AccommodationType;
use App\Models\Amenity;
use App\Models\Attribute;
use App\Models\AttributeType;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Event;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Post;
use App\Models\PostType;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Φάση 1 ownership: δημιουργία/επεξεργασία μόνο από owning role/account.
 * Admin/Super-Admin: system/categories/attributes/users + view/delete
 * moderation owner items, όχι create/edit για άλλους.
 */
class OwnershipPhase1Test extends TestCase
{
    use RefreshDatabase;

    private $users = [];
    private $companyType;
    private $productType;
    private $accommodationType;
    private $groupType;
    private $postType;
    private $roomType;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        Http::fake();
        foreach (['Super-Admin', 'Admin', 'Company/Products Owner',
                  'Accommodation/Rooms Owner', 'Venue/Events Owner',
                  'Group/Events Owner', 'Blogger', 'Customer'] as $role) {
            Role::create(['name' => $role]);
        }
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach ([
            'super' => 'Super-Admin', 'admin' => 'Admin',
            'company' => 'Company/Products Owner', 'company2' => 'Company/Products Owner',
            'host' => 'Accommodation/Rooms Owner', 'host2' => 'Accommodation/Rooms Owner',
            'venue' => 'Venue/Events Owner', 'venue2' => 'Venue/Events Owner',
            'group' => 'Group/Events Owner', 'group2' => 'Group/Events Owner',
            'blogger' => 'Blogger', 'blogger2' => 'Blogger',
            'customer' => 'Customer',
        ] as $name => $role) {
            $this->users[$name] = $this->makeUser('phase1' . $name, $role);
        }

        $this->companyType = $this->makeType(CompanyType::class, 'Φαγητό', 'Food');
        $this->productType = $this->makeType(ProductType::class, 'Μενού', 'Menu');
        $this->accommodationType = $this->makeType(AccommodationType::class, 'Σπίτι', 'House');
        $this->groupType = $this->makeType(GroupType::class, 'Σύλλογος', 'Club');
        $this->postType = $this->makeType(PostType::class, 'Νέα', 'News');
        $this->roomType = $this->translated(new RoomType(), 'Double Room');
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
            'start_date' => now(), 'end_date' => now()->addDays(30),
            'status' => 'active',
        ]);
        return $user;
    }

    private function makeType(string $class, string $el, string $en)
    {
        $type = new $class();
        foreach (['el' => $el, 'en' => $en] as $locale => $title) {
            $t = $type->translateOrNew($locale);
            $t->title = $title;
            $t->slug = Str::slug($en) . '-' . $locale . '-' . uniqid();
            // property_exists() is false for Eloquent attributes; strict
            // MySQL needs every NOT NULL translation column filled.
            foreach (['meta_description', 'meta_keywords', 'description'] as $field) {
                if (Schema::hasColumn($t->getTable(), $field)) $t->{$field} = $title;
            }
        }
        $type->save();
        return $type;
    }

    private function translated($model, string $title)
    {
        foreach (['el', 'en'] as $locale) {
            $t = $model->translateOrNew($locale);
            $t->title = $title . ' ' . $locale;
            $t->slug = Str::slug($title) . '-' . $locale . '-' . uniqid();
            // property_exists() is false for Eloquent attributes, so the
            // NOT NULL meta/manager/description columns stayed empty and
            // strict MySQL rejected the insert. Fill every real column.
            foreach (['meta_description', 'meta_keywords', 'description', 'ingredients'] as $field) {
                if (Schema::hasColumn($t->getTable(), $field)) $t->{$field} = $title;
            }
            if (Schema::hasColumn($t->getTable(), 'manager')) $t->manager = 'Manager';
        }
        $model->save();
        return $model;
    }

    private function makeCompany(User $owner): Company
    {
        $company = new Company();
        $company->forceFill([
            'user_id' => $owner->id, 'company_type' => $this->companyType->id,
            'email' => 'shop' . uniqid() . '@example.test', 'active' => 1,
            'delivery' => 'No', 'orders_open' => 1,
        ]);
        return $this->translated($company, 'Shop');
    }

    private function makeProduct(User $owner, Company $company): Product
    {
        $product = new Product();
        $product->forceFill([
            'user_id' => $owner->id, 'company_id' => $company->id,
            'product_type' => $this->productType->id, 'sku' => 'P' . uniqid(),
            'price' => 10, 'stock' => 5, 'active' => 1,
        ]);
        return $this->translated($product, 'Product');
    }

    private function makeAccommodation(User $owner): Accommodation
    {
        $item = new Accommodation();
        $item->forceFill([
            'user_id' => $owner->id,
            'accommodation_type_id' => $this->accommodationType->id,
            'email' => 'home' . uniqid() . '@example.test', 'active' => 1,
            'total_rooms' => 2,
        ]);
        return $this->translated($item, 'Home');
    }

    private function makeRoom(Accommodation $accommodation): Room
    {
        $room = new Room();
        $room->forceFill([
            'accommodation_id' => $accommodation->id,
            'room_type_id' => $this->roomType->id, 'active' => 1,
            'capacity' => 2, 'price' => 50, 'beds' => 1, 'adults' => 2, 'kids' => 0,
        ]);
        return $this->translated($room, 'Room');
    }

    private function makeVenue(User $owner): Venue
    {
        $venue = new Venue();
        $venue->forceFill(['user_id' => $owner->id, 'active' => 1, 'entrance' => 'Free',
            'telephone' => '2500000000', 'email' => 'venue' . uniqid() . '@example.test']);
        return $this->translated($venue, 'Venue');
    }

    private function makeGroup(User $owner): Group
    {
        $group = new Group();
        $group->forceFill(['user_id' => $owner->id, 'group_type' => $this->groupType->id,
            'active' => 1, 'telephone' => '2500000000',
            'email' => 'group' . uniqid() . '@example.test']);
        return $this->translated($group, 'Group');
    }

    private function makeEvent(User $owner, array $extra = []): Event
    {
        $event = new Event();
        $event->forceFill(array_merge([
            'user_id' => $owner->id, 'active' => 1,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'end_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '10:00', 'end_time' => '12:00',
            'telephone' => '2500000000', 'entrance' => 'Free',
            'email' => 'event' . uniqid() . '@example.test',
        ], $extra));
        return $this->translated($event, 'Event');
    }

    private function makePost(User $owner, string $title): Post
    {
        $post = new Post();
        $post->forceFill(['user_id' => $owner->id, 'post_type' => $this->postType->id,
            'active' => 1, 'image' => 'x.jpg']);
        return $this->translated($post, $title);
    }

    private function localePayload(string $title): array
    {
        $payload = [];
        foreach (['el', 'en'] as $locale) {
            $payload[$locale] = [
                'title' => $title . ' ' . $locale . ' ' . uniqid(),
                'meta_description' => $title, 'meta_keywords' => $title,
                'manager' => 'Manager', 'description' => $title,
                'ingredients' => $title,
            ];
        }
        return $payload;
    }

    public function test_admin_and_super_cannot_create_or_edit_owner_items_but_can_view()
    {
        $company = $this->makeCompany($this->users['company']);
        $product = $this->makeProduct($this->users['company'], $company);
        $accommodation = $this->makeAccommodation($this->users['host']);
        $room = $this->makeRoom($accommodation);
        $venue = $this->makeVenue($this->users['venue']);
        $group = $this->makeGroup($this->users['group']);
        $venueEvent = $this->makeEvent($this->users['venue'], ['venue_id' => $venue->id]);
        $clubEvent = $this->makeEvent($this->users['group'], ['group_id' => $group->id]);
        // Real owner data may have Greek only. Admin index/show pages must
        // fall back to it instead of returning 500 in the English locale.
        foreach ([$company, $product, $accommodation, $group, $venueEvent] as $item) {
            $item->translations()->where('locale', 'en')->delete();
            $item->unsetRelation('translations');
        }

        $adminItems = [
            ['companies', $company->id], ['products', $product->id],
            ['accommodations', $accommodation->id], ['teams', $group->id],
            ['events', $venueEvent->id],
        ];
        foreach (['super', 'admin'] as $name) {
            $user = $this->users[$name];
            foreach ($adminItems as [$resource, $id]) {
                $index = $this->actingAs($user)->get("/manage/{$resource}")->assertOk()
                    ->assertDontSee('href="' . url("/manage/{$resource}/create") . '"', false)
                    ->assertDontSee('href="' . url("/manage/{$resource}/{$id}/edit") . '"', false);
                $show = $this->actingAs($user)->get("/manage/{$resource}/{$id}")->assertOk();
                $expectedTitles = [
                    'companies' => 'Shop el', 'products' => 'Product el',
                    'accommodations' => 'Home el', 'teams' => 'Group el',
                    'events' => 'Event el',
                ];
                $index->assertSee($expectedTitles[$resource]);
                $show->assertSee($expectedTitles[$resource]);
                $this->actingAs($user)->get("/manage/{$resource}/create")->assertForbidden();
                $this->actingAs($user)->post("/manage/{$resource}", [])->assertForbidden();
                $this->actingAs($user)->get("/manage/{$resource}/{$id}/edit")->assertForbidden();
                $this->actingAs($user)->put("/manage/{$resource}/{$id}", [])->assertForbidden();
            }
            // Rooms/venues/club events: μόνο owner routes, Admin κλειστός.
            // Άδειο payload: authorization πριν validation, πάντα 403.
            foreach ([
                '/owner/companies', '/owner/products', '/owner/accommodations',
                '/owner/rooms', '/owner/venues', '/owner/events',
                '/owner/groups', '/owner/clubevents',
            ] as $url) {
                $this->actingAs($user)->post($url, [])->assertForbidden();
            }
            foreach ([
                '/owner/companies/' . $company->id,
                '/owner/products/' . $product->id,
                '/owner/accommodations/' . $accommodation->id,
                '/owner/rooms/' . $room->id,
                '/owner/venues/' . $venue->id,
                '/owner/events/' . $venueEvent->id,
                '/owner/groups/' . $group->id,
                '/owner/clubevents/' . $clubEvent->id,
            ] as $url) {
                $this->actingAs($user)->put($url, [])->assertForbidden();
            }
            foreach ([
                '/owner/companies/create', '/owner/products/create',
                '/owner/accommodations/create', '/owner/rooms/create',
                '/owner/venues/create', '/owner/events/create',
                '/owner/groups/create', '/owner/clubevents/create',
                '/owner/rooms/' . $room->id . '/edit',
                '/owner/venues/' . $venue->id . '/edit',
                '/owner/clubevents/' . $clubEvent->id . '/edit',
                '/manage/products/' . $product->id . '/options',
            ] as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }
    }

    public function test_company_owner_only_own_company_and_product()
    {
        $owner = $this->users['company'];
        $other = $this->users['company2'];
        $company = $this->makeCompany($owner);
        $product = $this->makeProduct($owner, $company);

        $this->actingAs($owner)->post('/owner/companies', array_merge(
            $this->localePayload('New Shop'),
            ['company_type' => $this->companyType->id, 'active' => 1,
             'email' => 'newshop' . uniqid() . '@example.test']
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->post('/owner/products', array_merge(
            $this->localePayload('New Product'),
            ['company_id' => $company->id, 'product_type' => $this->productType->id,
             'sku' => 'NEW' . uniqid(), 'price' => 5, 'stock' => 2, 'active' => 1]
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->get('/owner/companies/' . $company->id . '/edit')->assertOk();
        $this->actingAs($owner)->get('/owner/products/' . $product->id . '/edit')->assertOk();

        foreach ([$other, $this->users['host'], $this->users['customer']] as $user) {
            $this->actingAs($user)->get('/owner/companies/' . $company->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/companies/' . $company->id, [])->assertForbidden();
            $this->actingAs($user)->get('/owner/products/' . $product->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/products/' . $product->id, [])->assertForbidden();
        }
        $this->actingAs($this->users['host'])->get('/owner/companies/create')->assertForbidden();
        $this->actingAs($this->users['customer'])->post('/owner/products', [])->assertForbidden();
    }

    public function test_accommodation_owner_only_own_home_and_room()
    {
        $owner = $this->users['host'];
        $other = $this->users['host2'];
        $accommodation = $this->makeAccommodation($owner);
        $room = $this->makeRoom($accommodation);

        $this->actingAs($owner)->post('/owner/accommodations', array_merge(
            $this->localePayload('New Home'),
            ['accommodation_type_id' => $this->accommodationType->id, 'active' => 1,
             'email' => 'newhome' . uniqid() . '@example.test', 'total_rooms' => 1]
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->post('/owner/rooms', array_merge(
            $this->localePayload('New Room'),
            ['accommodation_id' => $accommodation->id,
            'room_type_id' => $this->roomType->id, 'active' => 1,
             'capacity' => 2, 'price' => 40, 'beds' => 1, 'adults' => 2, 'kids' => 0]
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->get('/owner/accommodations/' . $accommodation->id . '/edit')->assertOk();
        $this->actingAs($owner)->get('/owner/rooms/' . $room->id . '/edit')->assertOk();
        $this->actingAs($owner)->get('/owner/rooms/' . $room->id . '/pricing')->assertOk();

        foreach ([$other, $this->users['company'], $this->users['customer']] as $user) {
            $this->actingAs($user)->get('/owner/accommodations/' . $accommodation->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/accommodations/' . $accommodation->id, [])->assertForbidden();
            $this->actingAs($user)->get('/owner/rooms/' . $room->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/rooms/' . $room->id, [])->assertForbidden();
            $this->actingAs($user)->get('/owner/rooms/' . $room->id . '/pricing')->assertForbidden();
        }
        $this->actingAs($this->users['company'])->get('/owner/accommodations/create')->assertForbidden();
        $this->actingAs($this->users['customer'])->post('/owner/rooms', [])->assertForbidden();
    }

    public function test_venue_owner_only_own_venue_and_event()
    {
        $owner = $this->users['venue'];
        $other = $this->users['venue2'];
        $venue = $this->makeVenue($owner);
        $event = $this->makeEvent($owner, ['venue_id' => $venue->id]);

        $this->actingAs($owner)->post('/owner/venues', array_merge(
            $this->localePayload('New Venue'),
            ['active' => 1, 'entrance' => 'Free', 'telephone' => '2500000000',
             'email' => 'newvenue' . uniqid() . '@example.test']
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->post('/owner/events', array_merge(
            $this->localePayload('New Event'),
            ['venue_id' => $venue->id, 'active' => 1, 'entrance' => 'Free',
             'telephone' => '2500000000',
             'email' => 'newevent' . uniqid() . '@example.test',
             'start_date' => now()->addDay()->format('Y-m-d'),
             'end_date' => now()->addDays(2)->format('Y-m-d'),
             'start_time' => '10:00', 'end_time' => '12:00']
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->get('/owner/venues/' . $venue->id . '/edit')->assertOk();
        $this->actingAs($owner)->get('/owner/events/' . $event->id . '/edit')->assertOk();

        foreach ([$other, $this->users['group'], $this->users['customer']] as $user) {
            $this->actingAs($user)->get('/owner/venues/' . $venue->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/venues/' . $venue->id, [])->assertForbidden();
            $this->actingAs($user)->get('/owner/events/' . $event->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/events/' . $event->id, [])->assertForbidden();
        }
        $this->actingAs($this->users['group'])->get('/owner/venues/create')->assertForbidden();
        $this->actingAs($this->users['customer'])->post('/owner/events', [])->assertForbidden();
    }

    public function test_group_owner_only_own_group_and_club_event()
    {
        $owner = $this->users['group'];
        $other = $this->users['group2'];
        $group = $this->makeGroup($owner);
        $event = $this->makeEvent($owner, ['group_id' => $group->id]);

        $this->actingAs($owner)->post('/owner/groups', array_merge(
            $this->localePayload('New Group'),
            ['group_type' => $this->groupType->id, 'active' => 1,
             'telephone' => '2500000000', 'website' => 'example.test',
             'email' => 'newgroup' . uniqid() . '@example.test',
             'facebook' => 'example', 'twitter' => 'example']
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->post('/owner/clubevents', array_merge(
            $this->localePayload('New Club Event'),
            ['group_id' => $group->id, 'active' => 1, 'entrance' => 'Free',
             'telephone' => '2500000000',
             'email' => 'newclub' . uniqid() . '@example.test',
             'start_date' => now()->addDay()->format('Y-m-d'),
             'end_date' => now()->addDays(2)->format('Y-m-d'),
             'start_time' => '10:00', 'end_time' => '12:00']
        ))->assertRedirect()->assertSessionHasNoErrors();
        $this->actingAs($owner)->get('/owner/groups/' . $group->id . '/edit')->assertOk();
        $this->actingAs($owner)->get('/owner/clubevents/' . $event->id . '/edit')->assertOk();

        foreach ([$other, $this->users['venue'], $this->users['customer']] as $user) {
            $this->actingAs($user)->get('/owner/groups/' . $group->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/groups/' . $group->id, [])->assertForbidden();
            $this->actingAs($user)->get('/owner/clubevents/' . $event->id . '/edit')->assertForbidden();
            $this->actingAs($user)->put('/owner/clubevents/' . $event->id, [])->assertForbidden();
        }
        $this->actingAs($this->users['venue'])->get('/owner/groups/create')->assertForbidden();
        $this->actingAs($this->users['customer'])->post('/owner/clubevents', [])->assertForbidden();
    }

    public function test_posts_blogger_sees_all_admin_super_all_create_and_edit_only_own()
    {
        app()->setLocale('el');
        $posts = [];
        foreach (['blogger', 'admin', 'super'] as $name) {
            $posts[$name] = $this->makePost($this->users[$name], ucfirst($name) . ' Post');
        }

        foreach (['blogger', 'admin', 'super'] as $name) {
            $user = $this->users[$name];
            $list = $this->actingAs($user)->get('/manage/posts')->assertOk();
            if ($name === 'blogger') {
                // Blogger sees all posts in dashboard.
                $list->assertSee('Blogger Post el', false)
                    ->assertSee('Admin Post el', false)
                    ->assertSee('Super Post el', false);
            } else {
                $list->assertSee('Blogger Post el', false)
                    ->assertSee('Admin Post el', false)
                    ->assertSee('Super Post el', false);
            }
            foreach ($posts as $ownerName => $post) {
                if ($name === 'blogger' && $ownerName !== $name) {
                    // View allowed, intervention forbidden.
                    $this->actingAs($user)->get('/manage/posts/' . $post->id)->assertOk();
                    $this->actingAs($user)->delete('/manage/posts/' . $post->id)->assertForbidden();
                    $this->assertDatabaseHas('posts', ['id' => $post->id]);
                } else {
                    $this->actingAs($user)->get('/manage/posts/' . $post->id)->assertOk();
                }
                if ($ownerName === $name) {
                    $this->actingAs($user)->get('/manage/posts/' . $post->id . '/edit')->assertOk();
                } else {
                    $this->actingAs($user)->get('/manage/posts/' . $post->id . '/edit')->assertForbidden();
                    $this->actingAs($user)->put('/manage/posts/' . $post->id, [
                        'title' => 'Hack', 'description' => 'Hack',
                        'post_type' => $this->postType->id,
                    ])->assertForbidden();
                    $this->actingAs($user)->put('/manage/posts/' . $post->id, [])
                        ->assertForbidden();
                }
            }
            $this->actingAs($user)->post('/manage/posts', [
                'title' => 'Own New ' . $name . ' ' . uniqid(),
                'description' => 'Own', 'meta_description' => 'Own',
                'meta_keywords' => 'own', 'post_type' => $this->postType->id,
                'active' => 1,
            ])->assertRedirect()->assertSessionHasNoErrors();
            $created = Post::latest('id')->firstOrFail();
            $this->assertSame($user->id, (int) $created->user_id);
        }

        $this->actingAs($this->users['customer'])->get('/manage/posts')->assertForbidden();
        $this->actingAs($this->users['customer'])->post('/manage/posts', [])->assertForbidden();
        $this->actingAs($this->users['company'])->get('/manage/posts')->assertForbidden();
    }

    public function test_customer_own_account_only_and_no_owner_items()
    {
        $customer = $this->users['customer'];
        $this->actingAs($customer)->get('/my-account')->assertRedirect('/manage/dashboard');
        $this->actingAs($customer)->get('/my-orders')->assertRedirect('/manage/my-orders');
        $this->actingAs($customer)->get('/my-bookings')->assertRedirect('/manage/my-bookings');
        $this->actingAs($customer)->get('/manage/my-orders')->assertOk();
        $this->actingAs($customer)->get('/manage/my-bookings')->assertOk();
        $this->actingAs($customer)->get('/manage/my-membership')->assertOk();
        $this->actingAs($customer)->get('/manage/profile')->assertOk();

        foreach ([
            '/owner/companies', '/owner/products', '/owner/accommodations',
            '/owner/rooms', '/owner/venues', '/owner/events',
            '/owner/groups', '/owner/clubevents', '/owner/attributes',
            '/manage/companies', '/manage/products', '/manage/accommodations',
            '/manage/teams', '/manage/events', '/manage/posts',
        ] as $url) {
            $this->actingAs($customer)->get($url)->assertForbidden();
        }
    }

    public function test_company_owner_views_only_global_and_own_attributes()
    {
        // created_by must match users.id exactly (increments = INT
        // UNSIGNED); a BIGINT foreignId breaks the MySQL foreign key.
        $this->assertTrue(Schema::hasColumn('attributes', 'created_by'));
        if (DB::connection()->getDriverName() === 'mysql') {
            $columnType = function (string $table, string $column) {
                return DB::selectOne(
                    'SELECT column_type AS t FROM information_schema.columns
                     WHERE table_schema = DATABASE() AND table_name = ?
                       AND column_name = ?',
                    [$table, $column]
                )->t;
            };
            $this->assertSame(
                $columnType('users', 'id'),
                $columnType('attributes', 'created_by')
            );
            $this->assertSame(1, (int) DB::selectOne(
                'SELECT COUNT(*) AS c FROM information_schema.key_column_usage
                 WHERE table_schema = DATABASE() AND table_name = ?
                   AND column_name = ? AND referenced_table_name = ?',
                ['attributes', 'created_by', 'users']
            )->c);
        }

        app()->setLocale('el');
        $owner = $this->users['company'];
        $type = AttributeType::create(['type' => 'checkbox']);
        $make = function ($createdBy, string $title) use ($type) {
            $attribute = Attribute::create([
                'product_type_id' => $this->productType->id,
                'attribute_type_id' => $type->id,
                'created_by' => $createdBy,
            ]);
            return $this->translated($attribute, $title);
        };
        $global = $make(null, 'Global Attribute');
        $other = $make($this->users['company2']->id, 'Other Attribute');
        $own = $make($owner->id, 'Own Attribute');

        $this->actingAs($owner)->get('/owner/attributes')->assertOk()
            ->assertSee('Global Attribute el', false)
            ->assertDontSee('Other Attribute el', false)
            ->assertSee('Own Attribute el', false)
            ->assertSee('href="' . url('/owner/attributes/' . $global->id) . '"', false)
            ->assertDontSee('href="' . url('/owner/attributes/' . $other->id) . '"', false)
            ->assertSee('href="' . url('/owner/attributes/' . $own->id . '/edit') . '"', false)
            ->assertSee('action="' . url('/owner/attributes/' . $own->id) . '"', false)
            ->assertDontSee('href="' . url('/owner/attributes/' . $global->id . '/edit') . '"', false)
            ->assertDontSee('action="' . url('/owner/attributes/' . $global->id) . '"', false)
            ->assertDontSee('href="' . url('/owner/attributes/' . $other->id . '/edit') . '"', false)
            ->assertDontSee('action="' . url('/owner/attributes/' . $other->id) . '"', false);

        $this->actingAs($owner)->get('/owner/attributes/' . $other->id)->assertForbidden();
        foreach ([$global, $other] as $readOnly) {
            if ($readOnly->id === $global->id) {
                $this->actingAs($owner)->get('/owner/attributes/' . $readOnly->id)->assertOk()
                    ->assertDontSee('href="' . url('/owner/attributes/' . $readOnly->id . '/edit') . '"', false);
            }
            $this->actingAs($owner)->get('/owner/attributes/' . $readOnly->id . '/edit')->assertForbidden();
            $this->actingAs($owner)->patch('/owner/attributes/' . $readOnly->id, [
                'product_type' => $this->productType->id,
                'attribute_type' => $type->id,
                'el' => ['title' => 'Hack'],
            ])->assertForbidden();
            $this->actingAs($owner)->patch('/owner/attributes/' . $readOnly->id, [])
                ->assertForbidden();
            $this->actingAs($owner)->delete('/owner/attributes/' . $readOnly->id)->assertForbidden();
            $this->assertDatabaseHas('attributes', ['id' => $readOnly->id]);
        }
        $this->actingAs($owner)->get('/owner/attributes/' . $own->id)->assertOk()
            ->assertSee('href="' . url('/owner/attributes/' . $own->id . '/edit') . '"', false);
    }

    public function test_shared_amenities_and_room_types_are_read_only_for_host()
    {
        app()->setLocale('el');
        $host = $this->users['host'];
        $amenity = $this->translated(new Amenity(), 'Shared Amenity');
        $roomType = $this->translated(new RoomType(), 'Shared Room Type');

        $this->actingAs($host)->get('/owner/amenities')->assertOk()
            ->assertSee('Shared Amenity el', false)
            ->assertSee('href="' . url('/owner/amenities/' . $amenity->id) . '"', false)
            ->assertDontSee('href="' . url('/owner/amenities/create') . '"', false)
            ->assertDontSee('href="' . url('/owner/amenities/' . $amenity->id . '/edit') . '"', false)
            ->assertDontSee('action="' . url('/owner/amenities/' . $amenity->id) . '"', false);
        $this->actingAs($host)->get('/owner/amenities/' . $amenity->id)->assertOk();
        $this->actingAs($host)->get('/owner/amenities/create')->assertForbidden();
        $this->actingAs($host)->post('/owner/amenities', [])->assertForbidden();
        $this->actingAs($host)->get('/owner/amenities/' . $amenity->id . '/edit')->assertForbidden();
        $this->actingAs($host)->put('/owner/amenities/' . $amenity->id, [])->assertForbidden();
        $this->actingAs($host)->delete('/owner/amenities/' . $amenity->id)->assertForbidden();

        $this->actingAs($host)->get('/owner/room-types')->assertOk()
            ->assertSee('Shared Room Type el', false)
            ->assertSee('href="' . url('/owner/room-types/' . $roomType->id) . '"', false)
            ->assertDontSee('href="' . url('/owner/room-types/create') . '"', false)
            ->assertDontSee('href="' . url('/owner/room-types/' . $roomType->id . '/edit') . '"', false)
            ->assertDontSee('action="' . url('/owner/room-types/' . $roomType->id) . '"', false);
        $this->actingAs($host)->get('/owner/room-types/' . $roomType->id)->assertOk();
        $this->actingAs($host)->get('/owner/room-types/create')->assertForbidden();
        $this->actingAs($host)->post('/owner/room-types', [])->assertForbidden();
        $this->actingAs($host)->get('/owner/room-types/' . $roomType->id . '/edit')->assertForbidden();
        $this->actingAs($host)->put('/owner/room-types/' . $roomType->id, [])->assertForbidden();
        $this->actingAs($host)->delete('/owner/room-types/' . $roomType->id)->assertForbidden();
    }

    public function test_admin_index_has_no_create_edit_or_product_options_buttons()
    {
        $company = $this->makeCompany($this->users['company']);
        $product = $this->makeProduct($this->users['company'], $company);
        $this->actingAs($this->users['admin'])->get('/manage/companies')->assertOk()
            ->assertDontSee('/manage/companies/create', false)
            ->assertDontSee('/manage/companies/' . $company->id . '/edit', false)
            ->assertSee('/manage/companies/' . $company->id, false);
        $this->actingAs($this->users['admin'])->get('/manage/products')->assertOk()
            ->assertDontSee('/manage/products/create', false)
            ->assertDontSee('/manage/products/' . $product->id . '/edit', false)
            ->assertDontSee('/manage/products/' . $product->id . '/options', false)
            ->assertSee('/manage/products/' . $product->id, false);
    }
}
