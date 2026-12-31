<?php
namespace Tests\Feature;

use App\Models\{Company, CompanyType, Membership, Plan, Product,
    ProductOption, ProductOptionGroup, ProductType, Role, User};
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** E1: μενού μαγαζιού e-food + πρότυπα τύπου καταστήματος. */
class EfoodShopMenuTest extends TestCase
{
    use RefreshDatabase;

    private $owner; private $otherOwner; private $company; private $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        foreach (['Super-Admin', 'Admin', 'Company/Products Owner', 'Customer'] as $r) {
            Role::create(['name' => $r]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Plan::create(['price' => 0, 'duration' => 30]);
        $this->owner = $this->makeUser('shopowner');
        $this->otherOwner = $this->makeUser('otherowner');

        $companyType = new CompanyType();
        $companyType->translateOrNew('el')->title = 'Φαγητό';
        $companyType->translateOrNew('el')->slug = 'food-el';
        $companyType->translateOrNew('en')->title = 'Food shop';
        $companyType->translateOrNew('en')->slug = 'food-en';
        $companyType->save();

        $this->company = new Company();
        $this->company->forceFill(['user_id' => $this->owner->id,
            'company_type' => $companyType->id, 'email' => 'shop@example.test',
            'active' => 1, 'delivery' => 'Yes', 'orders_open' => 1,
            'delivery_minutes' => 45, 'minimum_order' => 10]);
        foreach (['el' => 'Σαντουιτσάδικο', 'en' => 'Sandwich Shop'] as $locale => $title) {
            $t = $this->company->translateOrNew($locale);
            $t->title = $title; $t->slug = 'sandwich-shop-' . $locale;
            $t->meta_description = $title; $t->meta_keywords = $title;
            $t->manager = 'Manager'; $t->description = $title;
        }
        $this->company->save();

        $productType = new ProductType();
        $productType->translateOrNew('el')->title = 'Σάντουιτς';
        $productType->translateOrNew('el')->slug = 'sandwiches-el';
        $productType->translateOrNew('en')->title = 'Sandwiches';
        $productType->translateOrNew('en')->slug = 'sandwiches-en';
        $productType->save();

        $this->product = $this->makeProduct('club-sandwich', 5, $productType->id);
        $this->makeProduct('sold-out-soup', 4, $productType->id, ['sold_out' => 1]);
        $this->makeProduct('plain-water', 1, $productType->id);
    }

    private function makeUser(string $username): User
    {
        $u = User::create(['fullname' => $username, 'username' => $username,
            'email' => $username . '@example.test', 'password' => self::passwordHash()]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole('Company/Products Owner');
        Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }

    private function makeProduct(string $slug, float $price, int $typeId, array $extra = []): Product
    {
        $p = new Product();
        $p->forceFill(array_merge(['company_id' => $this->company->id,
            'user_id' => $this->owner->id, 'product_type' => $typeId,
            'active' => 1, 'price' => $price, 'sku' => strtoupper($slug),
            'stock' => 10], $extra));
        foreach (['el', 'en'] as $locale) {
            $t = $p->translateOrNew($locale);
            $t->title = $slug . ' ' . $locale; $t->slug = $slug . '-' . $locale;
            $t->meta_description = $slug; $t->meta_keywords = $slug;
            $t->description = $slug;
        }
        $p->save();
        return $p;
    }

    public function test_shop_list_and_menu_show_open_delivery_minimum_categories_sold_out()
    {
        $this->actingAs($this->owner)
            ->post("/owner/products/{$this->product->id}/options/template",
                ['template' => 'food'])->assertSessionHasNoErrors();

        $this->get('/markets')->assertOk()
            ->assertSee('Open for orders')
            ->assertSee('45 minutes delivery')
            ->assertSee('Minimum order 10.00')
            ->assertSee('Food shop');

        $this->get('/market/sandwich-shop-en')->assertOk()
            ->assertSee('Open for orders')
            ->assertSee('45 minutes delivery')
            ->assertSee('Sandwiches')
            ->assertSee('club-sandwich en')
            ->assertSee('Choose ingredients / options')
            ->assertSee('Sold out')
            ->assertSee('Quick add to cart')
            ->assertSee('shop-menu-search', false);
    }

    public function test_food_template_creates_groups_options_idempotently_with_el_en()
    {
        $url = "/owner/products/{$this->product->id}/options/template";
        $this->actingAs($this->owner)->post($url, ['template' => 'food'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, ProductOptionGroup::count());
        $this->assertSame(15, ProductOption::count());

        $bread = ProductOptionGroup::with('translations')->get()
            ->first(fn ($g) => $g->translate('el', false)?->title === 'Ψωμί');
        $this->assertNotNull($bread);
        $this->assertSame('Bread', $bread->translate('en', false)->title);
        $this->assertTrue((bool) $bread->is_required);
        $sauce = ProductOptionGroup::with('translations')->get()
            ->first(fn ($g) => $g->translate('el', false)?->title === 'Σάλτσα');
        $this->assertSame(2, (int) $sauce->max_select);

        // Ξαναπάτημα: κανένας διπλασιασμός.
        $this->actingAs($this->owner)->post($url, ['template' => 'food'])
            ->assertSessionHasNoErrors();
        $this->assertSame(4, ProductOptionGroup::count());
        $this->assertSame(15, ProductOption::count());

        // Γενικό πρότυπο: τίποτα νέο.
        $plain = Product::whereTranslation('slug', 'plain-water-en')->first();
        $this->actingAs($this->owner)
            ->post("/owner/products/{$plain->id}/options/template",
                ['template' => 'general'])->assertSessionHasNoErrors();
        $this->assertSame(4, ProductOptionGroup::count());
    }

    public function test_foreign_owner_cannot_apply_template()
    {
        $this->actingAs($this->otherOwner)
            ->post("/owner/products/{$this->product->id}/options/template",
                ['template' => 'food'])->assertForbidden();
        $this->assertSame(0, ProductOptionGroup::count());
    }

    public function test_customer_adds_templated_product_with_choices_at_server_price()
    {
        $this->actingAs($this->owner)
            ->post("/owner/products/{$this->product->id}/options/template",
                ['template' => 'food'])->assertSessionHasNoErrors();

        $options = ProductOption::with('translations')->get()
            ->keyBy(fn ($o) => $o->translate('el', false)?->title);
        $bread = $options['Λευκό'];
        $cheese = $options['Τυρί'];
        $bacon = $options['Μπέικον'];

        $this->post('/cart', [
            'id' => $this->product->id, 'quantity' => 1, 'price' => 0.01,
            'options' => [
                $bread->product_option_group_id => $bread->id,
                $cheese->product_option_group_id => [$cheese->id, $bacon->id],
            ],
            'comment' => 'no onion',
        ])->assertSessionHasNoErrors();

        $line = Cart::instance('default')->content()->first();
        $this->assertNotNull($line);
        // 5.00 βάση + 0.50 τυρί + 1.00 μπέικον, όχι η τιμή της φόρμας.
        $this->assertEquals(6.50, (float) $line->price);
    }
}
