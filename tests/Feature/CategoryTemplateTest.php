<?php
namespace Tests\Feature;

use App\Models\{Company, CompanyType, Membership, Plan, Product,
    ProductOption, ProductOptionGroup, ProductType, ProductTypeOption,
    ProductTypeOptionGroup, Role, User};
use App\Services\CategoryOptionTemplates;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** E1b: πρότυπα ερωτήσεων ανά κατηγορία, συνδεδεμένα με το E1 μενού. */
class CategoryTemplateTest extends TestCase
{
    use RefreshDatabase;

    private $admin; private $owner; private $otherOwner;
    private $company; private $productType;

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

        $this->admin = $this->makeUser('catadmin', 'Admin');
        $this->owner = $this->makeUser('catowner', 'Company/Products Owner');
        $this->otherOwner = $this->makeUser('catother', 'Company/Products Owner');

        $companyType = new CompanyType();
        $companyType->translateOrNew('el')->title = 'Φαγητό';
        $companyType->translateOrNew('el')->slug = 'cat-food-el';
        $companyType->translateOrNew('en')->title = 'Food shop';
        $companyType->translateOrNew('en')->slug = 'cat-food-en';
        $companyType->save();

        $this->company = new Company();
        $this->company->forceFill(['user_id' => $this->owner->id,
            'company_type' => $companyType->id, 'email' => 'catshop@example.test',
            'active' => 1, 'delivery' => 'Yes', 'orders_open' => 1,
            'delivery_minutes' => 30, 'minimum_order' => 0]);
        foreach (['el' => 'Πιτσαρία', 'en' => 'Pizza Shop'] as $locale => $title) {
            $t = $this->company->translateOrNew($locale);
            $t->title = $title; $t->slug = 'pizza-shop-' . $locale;
            $t->meta_description = $title; $t->meta_keywords = $title;
            $t->manager = 'Manager'; $t->description = $title;
        }
        $this->company->save();

        $this->productType = new ProductType();
        $this->productType->translateOrNew('el')->title = 'Πίτσα';
        $this->productType->translateOrNew('el')->slug = 'pizza-el';
        $this->productType->translateOrNew('en')->title = 'Pizza';
        $this->productType->translateOrNew('en')->slug = 'pizza-en';
        $this->productType->save();
    }

    private function makeUser(string $username, string $role): User
    {
        $u = User::create(['fullname' => $username, 'username' => $username,
            'email' => $username . '@example.test', 'password' => self::passwordHash()]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }

    /** Πρότυπο κατηγορίας όπως το φτιάχνει ο Admin από το /manage. */
    private function makeCategoryTemplate(): void
    {
        $base = "/manage/product-types/{$this->productType->id}/options";
        $this->actingAs($this->admin)->post($base . '/groups', [
            'title_el' => 'Ζύμη', 'title_en' => 'Dough',
            'selection_type' => 'single', 'is_required' => 1,
            'min_select' => 1, 'max_select' => 1, 'active' => 1, 'sort_order' => 0,
        ])->assertSessionHasNoErrors();
        $dough = ProductTypeOptionGroup::firstOrFail();
        foreach ([['Λεπτή', 'Thin', 0], ['Χοντρή', 'Thick', 1.00]] as $i => $o) {
            $this->actingAs($this->admin)->post($base . "/groups/{$dough->id}/options", [
                'title_el' => $o[0], 'title_en' => $o[1], 'price_delta' => $o[2],
                'is_default' => $i === 0 ? 1 : 0, 'active' => 1, 'sort_order' => $i,
            ])->assertSessionHasNoErrors();
        }
        $this->actingAs($this->admin)->post($base . '/groups', [
            'title_el' => 'Υλικά πίτσας', 'title_en' => 'Pizza toppings',
            'selection_type' => 'multiple', 'is_required' => 0,
            'min_select' => 0, 'active' => 1, 'sort_order' => 1,
        ])->assertSessionHasNoErrors();
        $toppings = ProductTypeOptionGroup::orderByDesc('id')->firstOrFail();
        $this->actingAs($this->admin)->post($base . "/groups/{$toppings->id}/options", [
            'title_el' => 'Τυρί', 'title_en' => 'Cheese', 'price_delta' => 1.50,
            'is_default' => 0, 'active' => 1, 'sort_order' => 0,
        ])->assertSessionHasNoErrors();
    }

    private function ownerProductPayload(array $extra = []): array
    {
        return array_merge([
            'active' => 1, 'sku' => 'PIZZA-1', 'price' => 8, 'stock' => 10,
            'company_id' => $this->company->id,
            'product_type' => $this->productType->id,
            'apply_category_template' => 1,
            'el' => ['title' => 'Πίτσα Μαργαρίτα', 'meta_description' => 'Πίτσα',
                'meta_keywords' => 'πίτσα', 'description' => 'Πίτσα'],
            'en' => ['title' => 'Pizza Margherita', 'meta_description' => 'Pizza',
                'meta_keywords' => 'pizza', 'description' => 'Pizza'],
        ], $extra);
    }

    public function test_admin_manages_category_template_owner_cannot()
    {
        $this->makeCategoryTemplate();
        $this->assertSame(2, ProductTypeOptionGroup::count());
        $this->assertSame(3, ProductTypeOption::count());
        $dough = ProductTypeOptionGroup::with('translations')->get()
            ->first(fn ($g) => $g->translate('el', false)?->title === 'Ζύμη');
        $this->assertSame('Dough', $dough->translate('en', false)->title);
        $this->assertTrue((bool) $dough->is_required);

        // Σελίδα προτύπου ανοίγει για Admin, όχι για ιδιοκτήτη.
        $this->actingAs($this->admin)
            ->get("/manage/product-types/{$this->productType->id}/options")
            ->assertOk()->assertSee('Dough');
        $this->actingAs($this->owner)
            ->get("/manage/product-types/{$this->productType->id}/options")
            ->assertForbidden();
        $this->actingAs($this->owner)
            ->post("/manage/product-types/{$this->productType->id}/options/groups", [
                'title_el' => 'Χακ', 'selection_type' => 'multiple',
            ])->assertForbidden();
        $this->assertSame(2, ProductTypeOptionGroup::count());
    }

    public function test_owner_creates_product_template_copied_and_custom_group()
    {
        $this->makeCategoryTemplate();

        $this->actingAs($this->owner)->get('/owner/products/create')
            ->assertOk()->assertSee('order-questions-box', false);
        $this->actingAs($this->admin)->get('/manage/products/create')
            ->assertOk()->assertSee('order-questions-box', false);

        $this->actingAs($this->owner)->post('/owner/products', $this->ownerProductPayload([
            'custom_groups' => [[
                'title_el' => 'Ψήσιμο', 'title_en' => 'Baking',
                'selection_type' => 'single', 'is_required' => 1,
                'min_select' => 1, 'max_select' => 1,
                'options' => [
                    ['title_el' => 'Κανονικό', 'title_en' => 'Normal', 'price_delta' => 0],
                    ['title_el' => 'Καλοψημένη', 'title_en' => 'Well baked', 'price_delta' => 0],
                ],
            ]],
        ]))->assertSessionHasNoErrors();

        $product = Product::firstOrFail();
        // 2 ομάδες προτύπου + 1 custom, 3 + 2 επιλογές.
        $this->assertSame(3, ProductOptionGroup::where('product_id', $product->id)->count());
        $this->assertSame(5, ProductOption::count());
        $groups = ProductOptionGroup::with('translations')
            ->where('product_id', $product->id)->get()
            ->keyBy(fn ($g) => $g->translate('el', false)?->title);
        $this->assertSame('Dough', $groups['Ζύμη']->translate('en', false)->title);
        $this->assertTrue((bool) $groups['Ζύμη']->is_required);
        $this->assertArrayHasKey('Ψήσιμο', $groups->all());

        // Χωρίς apply: κανένα αντίγραφο προτύπου.
        $this->actingAs($this->owner)->post('/owner/products', $this->ownerProductPayload([
            'sku' => 'PIZZA-2', 'apply_category_template' => 0,
            'el' => ['title' => 'Πίτσα Απλή', 'meta_description' => 'Πίτσα',
                'meta_keywords' => 'πίτσα', 'description' => 'Πίτσα'],
            'en' => ['title' => 'Plain Pizza', 'meta_description' => 'Pizza',
                'meta_keywords' => 'pizza', 'description' => 'Pizza'],
        ]))->assertSessionHasNoErrors();
        $plain = Product::orderByDesc('id')->firstOrFail();
        $this->assertSame(0, ProductOptionGroup::where('product_id', $plain->id)->count());
    }

    public function test_admin_creates_product_template_copied()
    {
        $this->makeCategoryTemplate();

        $this->actingAs($this->admin)->post('/manage/products', [
            'title' => 'Admin Pizza', 'description' => 'Pizza',
            'meta_description' => 'Pizza', 'meta_keywords' => 'pizza',
            'company_id' => $this->company->id, 'active' => 1,
            'product_type' => $this->productType->id, 'sku' => 'PIZZA-A',
            'price' => 9, 'apply_category_template' => 1,
        ])->assertSessionHasNoErrors();

        $product = Product::firstOrFail();
        $this->assertSame(2, ProductOptionGroup::where('product_id', $product->id)->count());
        $this->assertSame(3, ProductOption::count());
    }

    public function test_recopy_idempotent_and_template_change_does_not_change_product()
    {
        $this->makeCategoryTemplate();
        $this->actingAs($this->owner)->post('/owner/products', $this->ownerProductPayload())
            ->assertSessionHasNoErrors();
        $product = Product::firstOrFail();
        $this->assertSame(2, ProductOptionGroup::count());

        // Ξανααντιγραφή: κανένας διπλασιασμός.
        CategoryOptionTemplates::copyToProduct($product, $this->productType);
        $this->assertSame(2, ProductOptionGroup::count());
        $this->assertSame(3, ProductOption::count());

        // Αλλαγή προτύπου μετά: το αντίγραφο του προϊόντος μένει ίδιο.
        $templateCheese = ProductTypeOption::with('translations')->get()
            ->first(fn ($o) => $o->translate('el', false)?->title === 'Τυρί');
        $templateCheese->forceFill(['price_delta' => 9.99])->save();
        $templateCheese->translateOrNew('el')->title = 'Τυρί αλλαγμένο';
        $templateCheese->save();

        $productCheese = ProductOption::with('translations')->get()
            ->first(fn ($o) => $o->translate('el', false)?->title === 'Τυρί');
        $this->assertNotNull($productCheese);
        $this->assertEquals(1.50, (float) $productCheese->price_delta);
    }

    public function test_foreign_owner_cannot_create_product_in_another_shop()
    {
        $this->makeCategoryTemplate();
        $this->actingAs($this->otherOwner)
            ->post('/owner/products', $this->ownerProductPayload())
            ->assertForbidden();
        $this->assertSame(0, Product::count());
        $this->assertSame(0, ProductOptionGroup::count());
    }

    public function test_customer_sees_choose_ingredients_and_cart_server_price()
    {
        $this->makeCategoryTemplate();
        $this->actingAs($this->owner)->post('/owner/products', $this->ownerProductPayload())
            ->assertSessionHasNoErrors();
        $product = Product::firstOrFail();

        // Σύνδεση E1: μενού μαγαζιού δείχνει «διάλεξε υλικά».
        $this->get('/market/pizza-shop-en')->assertOk()
            ->assertSee('Choose ingredients / options')
            ->assertSee('Pizza Margherita');

        $options = ProductOption::with('translations')->get()
            ->keyBy(fn ($o) => $o->translate('el', false)?->title);
        $thick = $options['Χοντρή'];
        $cheese = $options['Τυρί'];

        $this->post('/cart', [
            'id' => $product->id, 'quantity' => 1, 'price' => 0.01,
            'options' => [
                $thick->product_option_group_id => $thick->id,
                $cheese->product_option_group_id => [$cheese->id],
            ],
            'comment' => 'well baked',
        ])->assertSessionHasNoErrors();

        $line = Cart::instance('default')->content()->first();
        $this->assertNotNull($line);
        // 8.00 βάση + 1.00 χοντρή ζύμη + 1.50 τυρί, όχι η τιμή φόρμας.
        $this->assertEquals(10.50, (float) $line->price);
    }
}
