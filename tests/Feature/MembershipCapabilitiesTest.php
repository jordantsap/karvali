<?php

namespace Tests\Feature;

use App\Models\Accommodation;
use App\Models\AccommodationType;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Event;
use App\Models\Group;
use App\Models\GroupType;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Role;
use App\Models\Room;
use App\Models\RoomType;
use App\Models\User;
use App\Models\Venue;
use App\Services\MembershipCapabilities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

class MembershipCapabilitiesTest extends TestCase
{
    use RefreshDatabase;

    private $companyType;
    private $productType;
    private $accommodationType;
    private $groupType;
    private $roomType;
    private $sequence = 0;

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
        $this->companyType = $this->makeType(CompanyType::class, 'Shop type');
        $this->productType = $this->makeType(ProductType::class, 'Menu');
        $this->accommodationType = $this->makeType(AccommodationType::class, 'House');
        $this->groupType = $this->makeType(GroupType::class, 'Club');
        $this->roomType = $this->translated(new RoomType(), 'Double');
    }

    public function test_company_shop_product_limits_page_and_create_store_guards()
    {
        $plan = $this->plan(['limit_shops' => 1, 'limit_products' => 1,
            'limit_rooms' => 2, 'limit_events' => 2]);
        $user = $this->user('Company/Products Owner', $plan);
        $company = $this->makeCompany($user);
        $this->makeProduct($user, $company);

        $data = MembershipCapabilities::forUser($user);
        $rows = collect($data['capabilities'])->keyBy('key');
        $this->assertFalse($rows['shops']['can']);
        $this->assertSame('limit_full', $rows['shops']['reason_key']);
        $this->assertSame(1, $rows['shops']['used']);
        $this->assertSame(0, $rows['shops']['remaining']);
        $this->assertFalse($rows['products']['can']);
        $this->assertTrue($rows['attributes']['can']);
        $this->assertFalse($rows['accommodations']['can']);
        $this->assertSame('role', $rows['accommodations']['reason_key']);

        $this->actingAs($user)->get('/manage/my-membership')->assertOk()
            ->assertSee(__('panel.limit_created_full', ['used' => 1, 'limit' => 1]), false)
            ->assertSee(__('panel.limit_created_remaining', ['used' => 0, 'limit' => 2, 'remaining' => 2]), false)
            ->assertSee('data-toggle="popover"', false)
            ->assertSee('data-trigger="hover focus click"', false)
            ->assertSee('data-content="' . e(__('panel.limits_help_popup')) . '"', false)
            ->assertDontSee('<td colspan="2">' . __('panel.limits_explanation'), false)
            ->assertDontSee('<p>' . __('panel.limits_explanation'), false)
            ->assertSee(__('panel.capabilities_title'), false)
            ->assertSee('1 / 1', false)
            ->assertSee(__('panel.no'), false);

        $this->actingAs($user)->get('/owner/companies/create')
            ->assertRedirect(route('admin.my-membership'))
            ->assertSessionHas('message', fn ($m) => str_contains($m, '1') && str_contains($m, __('panel.capability_shops')));
        $this->actingAs($user)->post('/owner/companies', [])
            ->assertRedirect(route('admin.my-membership'));
        $this->assertSame(1, Company::count());
        $this->actingAs($user)->get('/owner/products/create')
            ->assertRedirect(route('admin.my-membership'));

        // Under the limit again: form opens, empty store reaches validation.
        $plan->update(['limit_shops' => 2, 'limit_products' => 2]);
        $this->actingAs($user)->get('/owner/companies/create')->assertOk();
        $this->actingAs($user)->post('/owner/companies', [])
            ->assertSessionHasErrors();
    }

    public function test_room_limit_and_shared_events_limit_for_venue_and_club()
    {
        $hostPlan = $this->plan(['limit_rooms' => 1]);
        $host = $this->user('Accommodation/Rooms Owner', $hostPlan);
        $home = $this->makeAccommodation($host);
        $this->makeRoom($home);
        $rows = collect(MembershipCapabilities::forUser($host)['capabilities'])->keyBy('key');
        $this->assertTrue($rows['accommodations']['can']);
        $this->assertSame('no_numeric_limit', $rows['accommodations']['reason_key']);
        $this->assertFalse($rows['rooms']['can']);
        $this->actingAs($host)->get('/owner/rooms/create')
            ->assertRedirect(route('admin.my-membership'));
        $this->actingAs($host)->post('/owner/rooms', ['accommodation_id' => $home->id])
            ->assertRedirect(route('admin.my-membership'));
        $this->assertSame(1, Room::count());

        // One user with both event roles: venue + club events share one limit.
        $eventPlan = $this->plan(['limit_events' => 1]);
        $both = $this->user('Venue/Events Owner', $eventPlan);
        $both->assignRole('Group/Events Owner');
        $venue = $this->makeVenue($both);
        $group = $this->makeGroup($both);
        $this->makeEvent($both, ['venue_id' => $venue->id]);
        $rows = collect(MembershipCapabilities::forUser($both)['capabilities'])->keyBy('key');
        $this->assertFalse($rows['venue_events']['can']);
        $this->assertFalse($rows['club_events']['can']);
        $this->assertTrue($rows['venues']['can']);
        $this->assertTrue($rows['groups']['can']);
        $this->actingAs($both)->get('/owner/events/create')
            ->assertRedirect(route('admin.my-membership'));
        $this->actingAs($both)->post('/owner/clubevents', ['group_id' => $group->id])
            ->assertRedirect(route('admin.my-membership'));
        $this->assertSame(1, Event::count());
    }

    public function test_roles_without_membership_and_admin_blogger_customer_truth()
    {
        $customer = $this->user('Customer');
        $rows = collect(MembershipCapabilities::forUser($customer)['capabilities'])->keyBy('key');
        $this->assertTrue($rows['orders']['can']);
        $this->assertTrue($rows['bookings']['can']);
        $this->assertTrue($rows['profile']['can']);
        $this->assertFalse($rows['shops']['can']);
        $this->actingAs($customer)->get('/manage/my-membership')->assertOk()
            ->assertSee(__('panel.capabilities_title'), false)
            ->assertSee(__('panel.membership_state_none'), false);

        $blogger = $this->user('Blogger');
        $rows = collect(MembershipCapabilities::forUser($blogger)['capabilities'])->keyBy('key');
        $this->assertTrue($rows['posts']['can']);
        $this->assertFalse($rows['shops']['can']);

        $admin = $this->user('Admin');
        $rows = collect(MembershipCapabilities::forUser($admin)['capabilities'])->keyBy('key');
        $this->assertTrue($rows['attributes']['can']);
        $this->assertTrue($rows['posts']['can']);
        $this->assertFalse($rows['shops']['can']);
        $this->assertSame('role', $rows['shops']['reason_key']);

        $ownerNoPlan = $this->user('Company/Products Owner');
        $rows = collect(MembershipCapabilities::forUser($ownerNoPlan)['capabilities'])->keyBy('key');
        $this->assertFalse($rows['shops']['can']);
        $this->assertSame('no_membership', $rows['shops']['reason_key']);
    }

    public function test_expired_pending_payment_and_unlimited_states()
    {
        $plan = $this->plan(['limit_shops' => 1]);
        $expired = $this->user('Company/Products Owner', $plan, now()->subDay());
        $data = MembershipCapabilities::forUser($expired);
        $rows = collect($data['capabilities'])->keyBy('key');
        $this->assertSame('expired', $data['state']);
        $this->assertFalse($rows['shops']['can']);
        $this->assertSame('expired', $rows['shops']['reason_key']);

        // Paid renewal awaiting confirmation: access until grace end_date,
        // creation allowed within limits (existing renewal logic).
        $pending = $this->user('Company/Products Owner', $plan, now()->addDays(7));
        $membership = $pending->memberships()->first();
        Payment::create(['user_id' => $pending->id, 'membership_id' => $membership->id,
            'amount' => 10, 'payment_date' => now(), 'method' => 'cash', 'status' => 'pending']);
        $data = MembershipCapabilities::forUser($pending);
        $rows = collect($data['capabilities'])->keyBy('key');
        $this->assertSame('payment_pending', $data['state']);
        $this->assertTrue($rows['shops']['can']);
        $this->assertSame('payment_pending', $rows['shops']['reason_key']);
        $this->actingAs($pending)->get('/owner/companies/create')->assertOk();
        $this->actingAs($pending)->get('/manage/my-membership')->assertOk()
            ->assertSee(__('panel.membership_state_payment_pending'), false);

        $unlimitedPlan = $this->plan(['limit_shops' => null, 'limit_products' => null,
            'limit_rooms' => null, 'limit_events' => null]);
        $big = $this->user('Company/Products Owner', $unlimitedPlan);
        $this->makeCompany($big);
        $rows = collect(MembershipCapabilities::forUser($big)['capabilities'])->keyBy('key');
        $this->assertTrue($rows['shops']['can']);
        $this->assertTrue($rows['shops']['unlimited']);
        $this->assertSame('unlimited', $rows['shops']['reason_key']);
    }

    public function test_capability_translations_exist_in_greek_and_english()
    {
        foreach (['el', 'en'] as $locale) {
            app()->setLocale($locale);
            foreach (['limits_explanation', 'limits_help_popup', 'limit_created_remaining',
                      'limit_created_full', 'limit_created_over', 'limit_created_unlimited',
                      'capabilities_title', 'capability_shops',
                      'capability_reason_limit_full', 'capability_limit_blocked',
                      'membership_state_payment_pending'] as $key) {
                $this->assertNotSame('panel.' . $key, __('panel.' . $key), "$locale $key");
            }
            $this->assertStringContainsString('0 / 1', __('panel.limits_help_popup'));
        }
    }

    private function plan(array $limits = []): Plan
    {
        $this->sequence++;
        $plan = Plan::create(array_merge([
            'price' => 10, 'yearly_price' => 100, 'duration' => 30,
            'commission_products' => 0, 'commission_rooms' => 0,
            'limit_shops' => 1, 'limit_products' => 10, 'limit_rooms' => 2,
            'limit_events' => 2, 'grace_days' => 7, 'is_active' => true,
            'payment_methods' => ['cash'],
        ], $limits));
        foreach (['el', 'en'] as $locale) {
            $t = $plan->translateOrNew($locale);
            $t->name = 'Plan ' . $this->sequence . ' ' . $locale;
            $t->slug = 'plan-' . $this->sequence . '-' . $locale;
            $t->status = 'Active';
            $t->description = 'Plan';
        }
        $plan->save();
        return $plan;
    }

    private function user(string $role, ?Plan $plan = null, $endDate = null): User
    {
        $this->sequence++;
        $user = User::create([
            'fullname' => 'User ' . $this->sequence,
            'username' => 'capuser' . $this->sequence,
            'email' => 'capuser' . $this->sequence . '@example.test',
            'password' => self::passwordHash(),
        ]);
        $user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
        $user->assignRole($role);
        if ($plan) {
            Membership::create([
                'user_id' => $user->id, 'plan_id' => $plan->id,
                'start_date' => now()->subDays(5),
                'end_date' => $endDate ?: now()->addDays(25),
                'status' => 'active', 'billing_period' => 'monthly',
                'price_snapshot' => 10,
            ]);
        }
        return $user;
    }

    private function makeType(string $class, string $title)
    {
        $type = new $class();
        return $this->translated($type, $title);
    }

    private function translated($model, string $title)
    {
        foreach (['el', 'en'] as $locale) {
            $t = $model->translateOrNew($locale);
            $t->title = $title . ' ' . $locale . ' ' . uniqid();
            $t->slug = Str::slug($title) . '-' . $locale . '-' . uniqid();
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
        $company->forceFill(['user_id' => $owner->id,
            'company_type' => $this->companyType->id,
            'email' => 'shop' . uniqid() . '@example.test', 'active' => 1,
            'delivery' => 'No', 'orders_open' => 1]);
        return $this->translated($company, 'Shop');
    }

    private function makeProduct(User $owner, Company $company): Product
    {
        $product = new Product();
        $product->forceFill(['user_id' => $owner->id, 'company_id' => $company->id,
            'product_type' => $this->productType->id, 'sku' => 'P' . uniqid(),
            'price' => 10, 'stock' => 5, 'active' => 1]);
        return $this->translated($product, 'Product');
    }

    private function makeAccommodation(User $owner): Accommodation
    {
        $item = new Accommodation();
        $item->forceFill(['user_id' => $owner->id,
            'accommodation_type_id' => $this->accommodationType->id,
            'email' => 'home' . uniqid() . '@example.test', 'active' => 1,
            'total_rooms' => 2]);
        return $this->translated($item, 'Home');
    }

    private function makeRoom(Accommodation $home): Room
    {
        $room = new Room();
        $room->forceFill(['accommodation_id' => $home->id,
            'room_type_id' => $this->roomType->id, 'active' => 1,
            'capacity' => 2, 'price' => 50, 'beds' => 1, 'adults' => 2, 'kids' => 0]);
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
        $event->forceFill(array_merge(['user_id' => $owner->id, 'active' => 1,
            'start_date' => now()->addDay()->format('Y-m-d'),
            'end_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '10:00', 'end_time' => '12:00',
            'telephone' => '2500000000', 'entrance' => 'Free',
            'email' => 'event' . uniqid() . '@example.test'], $extra));
        return $this->translated($event, 'Event');
    }
}
