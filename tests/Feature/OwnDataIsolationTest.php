<?php

namespace Tests\Feature;

use App\Http\Livewire\CategoryField;
use App\Models\Accommodation;
use App\Models\AccommodationType;
use App\Models\Attribute;
use App\Models\AttributeType;
use App\Models\Booking;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Event;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Membership;
use App\Models\Order;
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
use App\Services\MembershipCapabilities;
use App\Services\RoleBoxes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Own-data isolation: every non-admin sees only own records (or incoming
 * records for own businesses). Blogger exception: sees all posts, but
 * intervenes only in own posts. Only Admin/Super-Admin see all else.
 */
class OwnDataIsolationTest extends TestCase
{
    use RefreshDatabase;

    private $users = [];
    private $plan;
    private $companyType;
    private $productType;
    private $accommodationType;
    private $groupType;
    private $postType;
    private $roomType;
    private $attributeType;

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
        $this->plan = Plan::create([
            'price' => 10, 'yearly_price' => 100, 'duration' => 30,
            'limit_shops' => 5, 'limit_products' => 50,
            'limit_rooms' => 5, 'limit_events' => 10, 'grace_days' => 7,
            'is_active' => true, 'payment_methods' => ['cash'],
        ]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        foreach ([
            'super' => 'Super-Admin', 'admin' => 'Admin',
            'company' => 'Company/Products Owner', 'company2' => 'Company/Products Owner',
            'host' => 'Accommodation/Rooms Owner', 'host2' => 'Accommodation/Rooms Owner',
            'venue' => 'Venue/Events Owner', 'venue2' => 'Venue/Events Owner',
            'group' => 'Group/Events Owner', 'group2' => 'Group/Events Owner',
            'blogger' => 'Blogger', 'blogger2' => 'Blogger',
            'customer' => 'Customer', 'customer2' => 'Customer',
        ] as $name => $role) {
            $this->users[$name] = $this->makeUser('own' . $name, $role);
        }
        $this->companyType = $this->makeType(CompanyType::class, 'Food');
        $this->productType = $this->makeType(ProductType::class, 'Menu');
        $this->accommodationType = $this->makeType(AccommodationType::class, 'House');
        $this->groupType = $this->makeType(GroupType::class, 'Club');
        $this->postType = $this->makeType(PostType::class, 'News');
        $this->roomType = $this->translated(new RoomType(), 'Double Room');
        $this->attributeType = AttributeType::create(['type' => 'checkbox']);
    }

    public function test_customer_own_orders_bookings_boxes_and_owner_incoming_only()
    {
        app()->setLocale('el');
        $company = $this->makeCompany($this->users['company'], 'Own Shop Alpha');
        $otherCompany = $this->makeCompany($this->users['company2'], 'Other Shop Beta');
        $home = $this->makeAccommodation($this->users['host'], 'Own Home Alpha');
        $otherHome = $this->makeAccommodation($this->users['host2'], 'Other Home Beta');
        $room = $this->makeRoom($home, 'Own Room Alpha');
        $otherRoom = $this->makeRoom($otherHome, 'Other Room Beta');

        $myOrder = $this->makeOrder($this->users['customer'], $company, 'My Buyer Alpha');
        $otherOrder = $this->makeOrder($this->users['customer2'], $otherCompany, 'Other Buyer Beta');
        $incomingOrder = $this->makeOrder($this->users['customer2'], $company, 'Incoming Buyer Gamma');
        $myBooking = $this->makeBooking($this->users['customer'], $room);
        $otherBooking = $this->makeBooking($this->users['customer2'], $otherRoom);
        $incomingBooking = $this->makeBooking($this->users['customer2'], $room);

        $this->actingAs($this->users['customer'])->get('/manage/my-orders')->assertOk()
            ->assertSee('Own Shop Alpha el', false)->assertDontSee('Other Shop Beta el', false)
            ->assertSee(__('panel.orders_i_placed'), false)->assertSee(__('panel.total_label') . ': 1 παραγγελία', false)
            ->assertSee(__('panel.action'), false);
        $this->actingAs($this->users['customer'])->get('/manage/my-bookings')->assertOk()
            ->assertSee('Own Room Alpha el', false)->assertDontSee('Other Room Beta el', false);
        $this->actingAs($this->users['customer'])->get('/manage/dashboard')->assertOk()
            ->assertSee('1 ' . __('panel.menu_my_orders'))
            ->assertSee('1 ' . __('panel.menu_my_bookings'));
        $this->actingAs($this->users['customer'])->get('/manage/profile')->assertOk()
            ->assertSee($this->users['customer']->email, false)
            ->assertDontSee($this->users['customer2']->email, false);
        $this->actingAs($this->users['customer'])->get('/manage/my-membership')->assertOk();

        $this->actingAs($this->users['customer'])
            ->post('/manage/my-orders/' . $otherOrder->id . '/cancel')->assertForbidden();
        $this->actingAs($this->users['customer'])
            ->post('/manage/my-bookings/' . $otherBooking->id . '/cancel')->assertForbidden();
        $this->assertSame('Pending', $otherOrder->fresh()->status);
        $this->assertSame('Confirmed', $otherBooking->fresh()->status);

        // Company owner: only incoming orders for own companies.
        $this->actingAs($this->users['company'])->get('/owner/orders')->assertOk()
            ->assertSee(__('panel.orders_to_my_shops'), false)
            ->assertSee('My Buyer Alpha', false)->assertSee('Incoming Buyer Gamma', false)
            ->assertDontSee('Other Buyer Beta', false)
            ->assertSee('Εκκρεμής', false)->assertSee('Μετρητά · Απλήρωτη', false)
            ->assertDontSee('cash · unpaid', false);
        $this->actingAs($this->users['company'])->get('/owner/pro-orders')->assertOk()
            ->assertSee('My Buyer Alpha', false)->assertDontSee('Other Buyer Beta', false);
        // Filters: search narrows, never widens own-data scope.
        $this->actingAs($this->users['company'])->get('/owner/orders?search=Gamma&status=Pending')
            ->assertOk()->assertSee('Incoming Buyer Gamma', false)->assertDontSee('My Buyer Alpha', false)
            ->assertDontSee('Other Buyer Beta', false)->assertSee('Βρέθηκαν: 1', false);
        $this->actingAs($this->users['admin'])->get('/manage/orders?company_id=' . $otherCompany->id)
            ->assertOk()->assertSee('Other Buyer Beta', false)->assertDontSee('My Buyer Alpha', false);
        $this->actingAs($this->users['company'])
            ->get('/owner/pro-orders/' . $otherOrder->id . '/print')->assertForbidden();
        $this->actingAs($this->users['company'])
            ->post('/owner/orders/' . $otherOrder->id . '/mark-paid')->assertForbidden();
        $this->assertSame('unpaid', $otherOrder->fresh()->payment_status);

        // Accommodation owner: only incoming bookings for own rooms.
        $this->actingAs($this->users['host'])->get('/owner/bookings')->assertOk()
            ->assertSee(__('panel.bookings_for_my_rooms'), false)
            ->assertSee('Own Room Alpha el', false)
            ->assertDontSee('Other Room Beta el', false)
            ->assertSee('Επιβεβαιωμένη', false)
            ->assertSee('Πληρωμή κατά την άφιξη · Απλήρωτη', false);
        $this->actingAs($this->users['host'])
            ->post('/owner/bookings/' . $otherBooking->id . '/mark-paid')->assertForbidden();
        $this->assertNotSame('paid', $otherBooking->fresh()->payment_status);

        // Admin/Super-Admin see all orders/bookings.
        foreach (['admin', 'super'] as $name) {
            $this->actingAs($this->users[$name])->get('/manage/orders')->assertOk()
                ->assertSee(__('panel.all_orders'), false)
                ->assertSee('Other Buyer Beta', false);
            $this->actingAs($this->users[$name])->get('/manage/bookings')->assertOk()
                ->assertSee(__('panel.all_bookings'), false);
        }
        $this->assertNotNull($myOrder->id);
        $this->assertNotNull($myBooking->id);
        $this->assertNotNull($incomingOrder->id);
        $this->assertNotNull($incomingBooking->id);
    }

    public function test_owner_lists_selects_direct_access_and_event_separation()
    {
        app()->setLocale('el');
        $company = $this->makeCompany($this->users['company'], 'Own Shop Alpha');
        $otherCompany = $this->makeCompany($this->users['company2'], 'Other Shop Beta');
        $product = $this->makeProduct($this->users['company'], $company, 'Own Product Alpha');
        $otherProduct = $this->makeProduct($this->users['company2'], $otherCompany, 'Other Product Beta');

        $home = $this->makeAccommodation($this->users['host'], 'Own Home Alpha');
        $otherHome = $this->makeAccommodation($this->users['host2'], 'Other Home Beta');
        $room = $this->makeRoom($home, 'Own Room Alpha');
        $otherRoom = $this->makeRoom($otherHome, 'Other Room Beta');

        $venue = $this->makeVenue($this->users['venue'], 'Own Venue Alpha');
        $otherVenue = $this->makeVenue($this->users['venue2'], 'Other Venue Beta');
        $group = $this->makeGroup($this->users['group'], 'Own Group Alpha');
        $otherGroup = $this->makeGroup($this->users['group2'], 'Other Group Beta');

        $this->actingAs($this->users['company'])->get('/owner/companies')->assertOk()
            ->assertSee('Own Shop Alpha el', false)->assertDontSee('Other Shop Beta el', false);
        $this->actingAs($this->users['company'])->get('/owner/products')->assertOk()
            ->assertSee('Own Product Alpha el', false)->assertDontSee('Other Product Beta el', false);
        $this->actingAs($this->users['company'])->get('/owner/products/create')->assertOk()
            ->assertSee('Own Shop Alpha el', false)->assertDontSee('Other Shop Beta el', false);
        $this->actingAs($this->users['company'])->get('/owner/companies/' . $otherCompany->id)->assertForbidden();
        $this->actingAs($this->users['company'])->get('/owner/products/' . $otherProduct->id)->assertForbidden();
        $this->actingAs($this->users['company'])->get('/owner/products/' . $otherProduct->id . '/options')->assertForbidden();

        $this->actingAs($this->users['host'])->get('/owner/accommodations')->assertOk()
            ->assertSee('Own Home Alpha el', false)->assertDontSee('Other Home Beta el', false);
        // Rooms index truncates the title with Str::limit($room->title, 10)
        // and has no full-title alt text, so assert the truncated forms:
        // 'Own Room Alpha el' -> 'Own Room A...', 'Other Room Beta el' -> 'Other Room...'.
        $this->actingAs($this->users['host'])->get('/owner/rooms')->assertOk()
            ->assertSee('Own Room A...', false)->assertDontSee('Other Room...', false)
            ->assertSee('Own Home Alpha el', false)->assertDontSee('Other Home Beta el', false);
        $this->actingAs($this->users['host'])->get('/owner/rooms/create')->assertOk()
            ->assertSee('Own Home Alpha el', false)->assertDontSee('Other Home Beta el', false)
            ->assertSee(__('panel.menu_room_types'), false)
            ->assertSee(__('panel.menu_system_amenities'), false);
        $this->actingAs($this->users['host'])->get('/owner/accommodations/' . $otherHome->id)->assertForbidden();
        $this->actingAs($this->users['host'])->get('/owner/rooms/' . $otherRoom->id)->assertForbidden();
        $this->actingAs($this->users['host'])->get('/owner/rooms/' . $otherRoom->id . '/pricing')->assertForbidden();

        $this->actingAs($this->users['venue'])->get('/owner/venues')->assertOk()
            ->assertSee('Own Venue Alpha el', false)->assertDontSee('Other Venue Beta el', false);
        $this->actingAs($this->users['venue'])->get('/owner/venues/' . $otherVenue->id)->assertForbidden();
        $this->actingAs($this->users['group'])->get('/owner/groups')->assertOk()
            ->assertSee('Own Group Alpha el', false)->assertDontSee('Other Group Beta el', false);
        $this->actingAs($this->users['group'])->get('/owner/groups/' . $otherGroup->id)->assertForbidden();

        // One user, both event roles: venue list ≠ club list, counts separated.
        $both = $this->users['venue'];
        $both->assignRole('Group/Events Owner');
        $ownGroup = $this->makeGroup($both, 'Both Group Alpha');
        $venueEvent = $this->makeEvent($both, 'Venue Event Alpha', ['venue_id' => $venue->id]);
        $clubEvent = $this->makeEvent($both, 'Club Event Alpha', ['group_id' => $ownGroup->id]);
        $this->makeEvent($this->users['venue2'], 'Other Event Beta', ['venue_id' => $otherVenue->id]);

        $this->actingAs($both)->get('/owner/events')->assertOk()
            ->assertSee('Venue Event Alpha el', false)
            ->assertDontSee('Club Event Alpha el', false)
            ->assertDontSee('Other Event Beta el', false);
        $this->actingAs($both)->get('/owner/clubevents')->assertOk()
            ->assertSee('Club Event Alpha el', false)
            ->assertDontSee('Venue Event Alpha el', false);
        $this->actingAs($both)->get('/owner/events/' . $clubEvent->id)->assertNotFound();
        $this->actingAs($both)->get('/owner/clubevents/' . $venueEvent->id)->assertNotFound();
        $this->actingAs($both)->delete('/owner/events/' . $clubEvent->id)->assertNotFound();
        $this->assertDatabaseHas('events', ['id' => $clubEvent->id]);

        // Generic list filters combine and keep own scope.
        $this->actingAs($this->users['company'])->get('/owner/products?search=Alpha&active=1')
            ->assertOk()->assertSee('Own Product Alpha el', false)->assertDontSee('Other Product Beta el', false);
        $this->actingAs($this->users['company'])->get('/owner/products?search=Beta')
            ->assertOk()->assertDontSee('Other Product Beta el', false)->assertSee('Βρέθηκαν: 0', false);
        $this->actingAs($this->users['host'])->get('/owner/rooms?accommodation_id=' . $otherHome->id)
            ->assertOk()->assertDontSee('Other Room...', false)->assertSee('Βρέθηκαν: 0', false);
        $this->actingAs($both)->get('/owner/events?search=Club')
            ->assertOk()->assertDontSee('Club Event Alpha el', false);

        // No-reload filter hooks + sort/per-page validation (server stays source of truth).
        $cheap = $this->makeProduct($this->users['company'], $company, 'Cheap Product Alpha');
        $cheap->forceFill(['price' => 1])->save();
        $sorted = $this->actingAs($this->users['company'])
            ->get('/owner/products?sort=price_asc&per_page=10')->assertOk()
            ->assertSee('data-karvali-filter-form', false)
            ->assertSee('data-filter-chips', false)
            ->assertSee('data-filter-count', false)
            ->assertSee('data-filter-toggle', false)
            ->assertSee('aria-expanded="true"', false)
            ->assertSee('data-filter-fields', false)
            ->assertSee('data-filter-active-count', false)
            ->assertSee('js/dashboard-filters.js', false)
            ->assertDontSee('Other Product Beta el', false);
        $this->assertTrue(strpos($sorted->getContent(), 'Cheap Product Alpha el') < strpos($sorted->getContent(), 'Own Product Alpha el'));
        // Invalid sort/per-page fall back safely, scope unchanged.
        $this->actingAs($this->users['company'])->get('/owner/products?sort=hack;drop&per_page=9999')
            ->assertOk()->assertSee('Own Product Alpha el', false)->assertDontSee('Other Product Beta el', false);
        $this->actingAs($this->users['company'])->get('/owner/products?per_page=1')
            ->assertOk()->assertSee('Own Product Alpha el', false);
        $boxes = collect(RoleBoxes::forUser($both));
        $this->assertSame(1, $boxes->firstWhere('url', route('owner.events.index'))['count']);
        $this->assertSame(1, $boxes->firstWhere('url', route('owner.clubevents.index'))['count']);
        $this->assertNotNull($product->id);
        $this->assertNotNull($room->id);
    }

    public function test_blogger_sees_all_posts_intervenes_own_only_and_company_attributes_own_plus_global_only()
    {
        app()->setLocale('el');
        $mine = $this->makePost($this->users['blogger'], 'My Post Alpha');
        $theirs = $this->makePost($this->users['blogger2'], 'Their Post Beta');
        $adminPost = $this->makePost($this->users['admin'], 'Admin Post Gamma');

        // Blogger exception: sees every post, intervenes only in own posts.
        $this->actingAs($this->users['blogger'])->get('/manage/posts')->assertOk()
            ->assertSee('My Post Alpha el', false)
            ->assertSee('Their Post Beta el', false)
            ->assertSee('Admin Post Gamma el', false)
            ->assertSee('href="' . url('/manage/posts/' . $theirs->id) . '"', false)
            ->assertDontSee('href="' . url('/manage/posts/' . $theirs->id . '/edit') . '"', false)
            ->assertDontSee('action="' . url('/manage/posts/' . $theirs->id) . '"', false);
        $this->actingAs($this->users['blogger'])->get('/manage/posts/' . $theirs->id)->assertOk();
        $this->actingAs($this->users['blogger'])->get('/manage/posts/' . $theirs->id . '/edit')->assertForbidden();
        $this->actingAs($this->users['blogger'])->put('/manage/posts/' . $theirs->id, [
            'title' => 'Hack', 'description' => 'Hack', 'post_type' => $this->postType->id,
        ])->assertForbidden();
        $this->actingAs($this->users['blogger'])->delete('/manage/posts/' . $theirs->id)->assertForbidden();
        $this->assertDatabaseHas('posts', ['id' => $theirs->id]);
        $boxes = collect(RoleBoxes::forUser($this->users['blogger']));
        $this->assertSame(3, $boxes->firstWhere('url', route('admin.posts.index'))['count']);

        foreach (['admin', 'super'] as $name) {
            $this->actingAs($this->users[$name])->get('/manage/posts')->assertOk()
                ->assertSee('My Post Alpha el', false)
                ->assertSee('Their Post Beta el', false)
                ->assertSee('Admin Post Gamma el', false);
            $this->actingAs($this->users[$name])->get('/manage/posts/' . $theirs->id)->assertOk();
        }

        $global = $this->makeAttribute(null, 'Global Attr Alpha');
        $own = $this->makeAttribute($this->users['company']->id, 'Own Attr Alpha');
        $other = $this->makeAttribute($this->users['company2']->id, 'Other Attr Beta');
        $legacyAdmin = $this->makeAttribute($this->users['admin']->id, 'Legacy Admin Attr');

        $this->actingAs($this->users['company'])->get('/owner/attributes')->assertOk()
            ->assertSee('Global Attr Alpha el', false)
            ->assertSee('Own Attr Alpha el', false)
            ->assertDontSee('Other Attr Beta el', false)
            ->assertDontSee('Legacy Admin Attr el', false);
        $this->actingAs($this->users['company'])->get('/owner/attributes/' . $global->id)->assertOk();
        $this->actingAs($this->users['company'])->get('/owner/attributes/' . $other->id)->assertForbidden();
        $boxes = collect(RoleBoxes::forUser($this->users['company']));
        $this->assertSame(2, $boxes->firstWhere('url', route('owner.attributes.index'))['count']);

        // Product form characteristics: own + global only, and another
        // product's saved values never preload.
        $company = $this->makeCompany($this->users['company'], 'Attr Shop Alpha');
        $product = $this->makeProduct($this->users['company'], $company, 'Attr Product Alpha');
        $product->attributes()->attach($other->id, ['value' => 'secret-other-value']);
        $this->actingAs($this->users['company']);
        Livewire::test(CategoryField::class, [
            'productType' => $this->productType->id, 'productId' => $product->id,
        ])->assertSee('Global Attr Alpha el')->assertSee('Own Attr Alpha el')
            ->assertDontSee('Other Attr Beta el')->assertDontSee('secret-other-value');

        // Saving a product with another owner's attribute is rejected.
        $this->actingAs($this->users['company'])->post('/owner/products', [
            'company_id' => $company->id, 'product_type' => $this->productType->id,
            'price' => 5, 'stock' => 1, 'active' => 1,
            'el' => ['title' => 'Hack Product'],
            'attributevalue_present' => 1,
            'attributevalue' => [$other->id => 'hack'],
        ])->assertSessionHasErrors('attributevalue');

        // Admin-created attributes are global system choices from now on.
        $this->actingAs($this->users['admin'])->post('/manage/attributes', [
            'product_type' => $this->productType->id,
            'attribute_type' => $this->attributeType->id,
            'el' => ['title' => 'New Global Attr'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $created = Attribute::latest('id')->firstOrFail();
        $this->assertNull($created->created_by);
        $this->actingAs($this->users['company'])->get('/owner/attributes')->assertOk()
            ->assertSee('New Global Attr', false);
        $this->assertNotNull($mine->id);
        $this->assertNotNull($own->id);
        $this->assertNotNull($legacyAdmin->id);
    }

    public function test_multi_role_union_own_only_and_admin_multi_role_all()
    {
        app()->setLocale('el');
        $multi = $this->users['company'];
        $multi->assignRole('Blogger');
        $multi->assignRole('Customer');
        $multi->assignRole('Accommodation/Rooms Owner');
        $this->makeCompany($multi, 'Multi Shop Alpha');
        $this->makeCompany($this->users['company2'], 'Multi Other Shop Beta');
        $this->makePost($multi, 'Multi Post Alpha');
        $this->makePost($this->users['blogger'], 'Multi Other Post Beta');

        $this->actingAs($multi)->get('/owner/companies')->assertOk()
            ->assertSee('Multi Shop Alpha el', false)
            ->assertDontSee('Multi Other Shop Beta el', false);
        // Multi-role Blogger still sees all posts; other areas stay own-only.
        $this->actingAs($multi)->get('/manage/posts')->assertOk()
            ->assertSee('Multi Post Alpha el', false)
            ->assertSee('Multi Other Post Beta el', false);
        // Customer + owner roles: placed/made vs incoming labels stay distinct.
        $this->actingAs($multi)->get('/manage/dashboard')->assertOk()
            ->assertSee(__('panel.menu_my_orders'), false)
            ->assertSee(__('panel.menu_my_bookings'), false)
            ->assertSee(__('panel.menu_shop_orders'), false)
            ->assertSee(__('panel.menu_room_bookings'), false)
            ->assertSee(__('panel.menu_my_orders_help'), false)
            ->assertSee(__('panel.menu_shop_orders_help'), false);

        $adminMulti = $this->users['admin'];
        $adminMulti->assignRole('Blogger');
        $this->actingAs($adminMulti)->get('/manage/posts')->assertOk()
            ->assertSee('Multi Post Alpha el', false)
            ->assertSee('Multi Other Post Beta el', false);
    }

    public function test_membership_limits_come_from_database_plan_settings()
    {
        app()->setLocale('el');
        $user = $this->users['company'];
        $this->makeCompany($user, 'Limit Shop Alpha');

        $this->plan->update(['limit_shops' => 1]);
        $rows = collect(MembershipCapabilities::forUser($user)['capabilities'])->keyBy('key');
        $this->assertFalse($rows['shops']['can']);
        $this->assertSame(1, $rows['shops']['limit']);
        $this->actingAs($user)->get('/manage/my-membership')->assertOk()
            ->assertSee(__('panel.limit_created_full', ['used' => 1, 'limit' => 1]), false);
        $this->actingAs($user)->get('/owner/companies/create')
            ->assertRedirect(route('admin.my-membership'));

        // Super Admin changes the plan in the database: page + enforcement follow.
        $this->plan->update(['limit_shops' => 3]);
        $rows = collect(MembershipCapabilities::forUser($user->fresh())['capabilities'])->keyBy('key');
        $this->assertTrue($rows['shops']['can']);
        $this->assertSame(3, $rows['shops']['limit']);
        $this->assertSame(2, $rows['shops']['remaining']);
        $this->actingAs($user)->get('/manage/my-membership')->assertOk()
            ->assertSee(__('panel.limit_created_remaining', ['used' => 1, 'limit' => 3, 'remaining' => 2]), false);
        $this->actingAs($user)->get('/owner/companies/create')->assertOk();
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
            'user_id' => $user->id, 'plan_id' => $this->plan->id,
            'start_date' => now(), 'end_date' => now()->addDays(30),
            'status' => 'active', 'billing_period' => 'monthly', 'price_snapshot' => 10,
        ]);
        return $user;
    }

    private function makeType(string $class, string $title)
    {
        $type = new $class();
        foreach (['el', 'en'] as $locale) {
            $t = $type->translateOrNew($locale);
            $t->title = $title . ' ' . $locale;
            $t->slug = Str::slug($title) . '-' . $locale . '-' . uniqid();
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
            foreach (['meta_description', 'meta_keywords', 'description', 'ingredients'] as $field) {
                if (Schema::hasColumn($t->getTable(), $field)) $t->{$field} = $title;
            }
            if (Schema::hasColumn($t->getTable(), 'manager')) $t->manager = 'Manager';
        }
        $model->save();
        return $model;
    }

    private function makeCompany(User $owner, string $title): Company
    {
        $company = new Company();
        $company->forceFill([
            'user_id' => $owner->id, 'company_type' => $this->companyType->id,
            'email' => 'shop' . uniqid() . '@example.test', 'active' => 1,
            'delivery' => 'No', 'orders_open' => 1,
        ]);
        return $this->translated($company, $title);
    }

    private function makeProduct(User $owner, Company $company, string $title): Product
    {
        $product = new Product();
        $product->forceFill([
            'user_id' => $owner->id, 'company_id' => $company->id,
            'product_type' => $this->productType->id, 'sku' => 'P' . uniqid(),
            'price' => 10, 'stock' => 5, 'active' => 1,
        ]);
        return $this->translated($product, $title);
    }

    private function makeAccommodation(User $owner, string $title): Accommodation
    {
        $item = new Accommodation();
        $item->forceFill([
            'user_id' => $owner->id,
            'accommodation_type_id' => $this->accommodationType->id,
            'email' => 'home' . uniqid() . '@example.test', 'active' => 1,
            'total_rooms' => 2,
        ]);
        return $this->translated($item, $title);
    }

    private function makeRoom(Accommodation $accommodation, string $title): Room
    {
        $room = new Room();
        $room->forceFill([
            'accommodation_id' => $accommodation->id,
            'room_type_id' => $this->roomType->id, 'active' => 1,
            'capacity' => 2, 'price' => 50, 'beds' => 1, 'adults' => 2, 'kids' => 0,
        ]);
        return $this->translated($room, $title);
    }

    private function makeVenue(User $owner, string $title): Venue
    {
        $venue = new Venue();
        $venue->forceFill(['user_id' => $owner->id, 'active' => 1, 'entrance' => 'Free',
            'telephone' => '2500000000', 'email' => 'venue' . uniqid() . '@example.test']);
        return $this->translated($venue, $title);
    }

    private function makeGroup(User $owner, string $title): Group
    {
        $group = new Group();
        $group->forceFill(['user_id' => $owner->id, 'group_type' => $this->groupType->id,
            'active' => 1, 'telephone' => '2500000000',
            'email' => 'group' . uniqid() . '@example.test']);
        return $this->translated($group, $title);
    }

    private function makeEvent(User $owner, string $title, array $extra = []): Event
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
        return $this->translated($event, $title);
    }

    private function makePost(User $owner, string $title): Post
    {
        $post = new Post();
        $post->forceFill(['user_id' => $owner->id, 'post_type' => $this->postType->id,
            'active' => 1, 'image' => 'x.jpg']);
        return $this->translated($post, $title);
    }

    private function makeAttribute(?int $createdBy, string $title): Attribute
    {
        $attribute = Attribute::create([
            'product_type_id' => $this->productType->id,
            'attribute_type_id' => $this->attributeType->id,
            'created_by' => $createdBy,
        ]);
        return $this->translated($attribute, $title);
    }

    private function makeOrder(User $buyer, Company $company, string $billingName): Order
    {
        return Order::create([
            'user_id' => $buyer->id, 'company_id' => $company->id,
            'status' => 'Pending', 'payment_method' => 'cash',
            'payment_status' => 'unpaid', 'amount_paid' => 0, 'deposit_amount' => 0,
            'delivery_method' => 'pickup', 'shipping_cost' => 0,
            'billing_name' => $billingName, 'billing_email' => $buyer->email,
            'billing_phone' => '6900000000', 'billing_subtotal' => 10,
            'billing_tax' => 2.4, 'billing_total' => 12.4,
        ]);
    }

    private function makeBooking(User $guest, Room $room): Booking
    {
        return Booking::create([
            'room_id' => $room->id, 'user_id' => $guest->id,
            'email' => $guest->email,
            'check_in_date' => now()->addDays(10)->toDateString(),
            'check_out_date' => now()->addDays(12)->toDateString(),
            'adults' => 2, 'status' => 'Confirmed', 'nights' => 2,
            'total_price' => 100, 'payment_status' => 'unpaid',
        ]);
    }
}
