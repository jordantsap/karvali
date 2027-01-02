<?php
namespace Tests\Feature;

use App\Models\{Accommodation, AccommodationType, Company, CompanyType, Event, Group, GroupType, Plan, Post, PostType, Product, ProductType, Role, Room, RoomType, User, Venue};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** Homepage live search + removed home buy button. */
class HomeLiveSearchTest extends TestCase
{
    use RefreshDatabase;
    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        Role::create(['name' => 'Customer']);
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $this->user = User::create([
            'fullname' => 'Search User', 'username' => 'searchuser',
            'email' => 'searchuser@example.test', 'password' => self::passwordHash(),
        ]);
        $this->user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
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

    private function type(string $class, string $title)
    {
        return $this->translated(new $class(), $title);
    }

    public function test_homepage_has_live_search_and_no_home_buy_button()
    {
        $this->get('/')->assertOk()
            ->assertDontSee('home-buy-products', false)
            ->assertDontSee('buy-products-link', false)
            ->assertDontSee(__('front.buy_products'))
            ->assertSee('data-live-search', false)
            ->assertSee('data-live-search-input', false)
            ->assertSee('data-live-search-results', false)
            ->assertSee('js/home-live-search.js', false)
            ->assertSee(route('search.suggestions'), false)
            ->assertSee('karvali-social-share', false)
            ->assertSee('data-social-share="facebook"', false)
            ->assertSee('data-social-share="twitter"', false)
            ->assertSee('data-social-share="linkedin"', false)
            ->assertSee('data-social-follow="instagram"', false)
            ->assertSee('facebook.com/sharer/sharer.php?u=', false)
            ->assertSee('twitter.com/intent/tweet?url=', false)
            ->assertSee('linkedin.com/sharing/share-offsite/?url=', false)
            ->assertSee('instagram.com/nea_karvali_gr', false)
            ->assertDontSee('fab fa-facebook-square', false)
            ->assertDontSee('fab fa-twitter', false)
            ->assertDontSee('fab fa-linkedin', false)
            ->assertDontSee('fab fa-instagram', false);
    }

    public function test_suggestions_group_public_active_items_with_detail_links_only()
    {
        app()->setLocale('el');
        $companyType = $this->type(CompanyType::class, 'Food Type');
        $productType = $this->type(ProductType::class, 'Menu Type');
        $accommodationType = $this->type(AccommodationType::class, 'House Type');
        $roomType = $this->type(RoomType::class, 'Double Type');
        $groupType = $this->type(GroupType::class, 'Club Type');
        $postType = $this->type(PostType::class, 'News Type');

        $company = new Company();
        $company->forceFill(['user_id' => $this->user->id, 'company_type' => $companyType->id,
            'email' => 'shop@example.test', 'active' => 1, 'delivery' => 'No', 'area' => 'Nea Karvali']);
        $this->translated($company, 'AlphaSearch Shop');

        $product = new Product();
        $product->forceFill(['user_id' => $this->user->id, 'company_id' => $company->id,
            'product_type' => $productType->id, 'sku' => 'ALPHA1', 'price' => 4.5,
            'stock' => 5, 'active' => 1, 'logo' => 'images/products/alpha.jpg']);
        $this->translated($product, 'AlphaSearch Bread');

        $hiddenProduct = new Product();
        $hiddenProduct->forceFill(['user_id' => $this->user->id, 'company_id' => $company->id,
            'product_type' => $productType->id, 'sku' => 'ALPHA2', 'price' => 1,
            'stock' => 5, 'active' => 0]);
        $this->translated($hiddenProduct, 'AlphaSearch Hidden');

        $accommodation = new Accommodation();
        $accommodation->forceFill(['user_id' => $this->user->id,
            'accommodation_type_id' => $accommodationType->id,
            'email' => 'home@example.test', 'active' => 1, 'total_rooms' => 2]);
        $this->translated($accommodation, 'AlphaSearch Home');

        $room = new Room();
        $room->forceFill(['accommodation_id' => $accommodation->id, 'room_type_id' => $roomType->id,
            'active' => 1, 'capacity' => 2, 'price' => 50, 'beds' => 1, 'adults' => 2, 'kids' => 0]);
        $this->translated($room, 'AlphaSearch Room');

        $venue = new Venue();
        $venue->forceFill(['user_id' => $this->user->id, 'active' => 1, 'entrance' => 'Free',
            'telephone' => '2500000000', 'email' => 'venue@example.test']);
        $this->translated($venue, 'AlphaSearch Venue');

        $group = new Group();
        $group->forceFill(['user_id' => $this->user->id, 'group_type' => $groupType->id,
            'active' => 1, 'telephone' => '2500000000', 'email' => 'group@example.test']);
        $this->translated($group, 'AlphaSearch Club');

        $event = new Event();
        $event->forceFill(['user_id' => $this->user->id, 'venue_id' => $venue->id, 'active' => 1,
            'start_date' => now()->addDay()->format('Y-m-d'), 'end_date' => now()->addDays(2)->format('Y-m-d'),
            'start_time' => '10:00', 'end_time' => '12:00', 'telephone' => '2500000000',
            'entrance' => 'Free', 'email' => 'event@example.test']);
        $this->translated($event, 'AlphaSearch Event');

        $post = new Post();
        $post->forceFill(['user_id' => $this->user->id, 'post_type' => $postType->id,
            'active' => 1, 'image' => 'images/posts/alpha.jpg']);
        $this->translated($post, 'AlphaSearch News');

        $response = $this->getJson('/search/suggestions?query=AlphaSearch')->assertOk();
        $groups = collect($response->json('groups'));
        $this->assertSame(
            ['products', 'companies', 'accommodations', 'rooms', 'events', 'posts', 'venues', 'groups'],
            $groups->pluck('type')->all()
        );
        $this->assertSame(8, $response->json('total'));
        $this->assertStringNotContainsString('AlphaSearch Hidden', $response->getContent());
        foreach ($groups as $groupData) {
            $this->assertSame(1, $groupData['count'], $groupData['type']);
            $this->assertNotEmpty($groupData['label']);
            $this->assertStringContainsString('alphasearch-', $groupData['items'][0]['url']);
        }
        $productItem = $groups->firstWhere('type', 'products')['items'][0];
        $this->assertStringContainsString('/product', $productItem['url']);
        $this->assertStringContainsString('4.50', $productItem['subtitle']);
        $this->assertStringContainsString('images/products/alpha.jpg', $productItem['image']);

        $this->getJson('/search/suggestions?query=A')->assertOk()
            ->assertJson(['total' => 0, 'groups' => []]);
    }
}
