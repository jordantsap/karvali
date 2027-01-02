<?php

namespace Tests\Feature;

use App\Http\Livewire\CategoryField;
use App\Http\Livewire\ShopTypeField;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Attribute;
use App\Models\AttributeType;
use App\Models\Membership;
use App\Models\Order;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\ProductTypeOption;
use App\Models\ProductTypeOptionGroup;
use App\Models\Role;
use App\Models\User;
use App\Services\ProductOptions;
use App\Services\ShopTotals;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * E-food Admin + Owner κοινά πεδία προϊόντος/καταστήματος:
 * additive defaults, ίδια validation, Livewire dependent dropdowns,
 * front εμφάνιση χωρίς IBAN, discount/VAT/delivery totals.
 */
class EfoodAdminFieldsTest extends TestCase
{
    use RefreshDatabase;

    private $admin;
    private $owner;
    private $otherOwner;
    private $customer;
    private $companyType;
    private $productType;
    private $company;
    private $product;

    private const IBAN = 'GR1601101250000000012300695';

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        foreach (['Super-Admin', 'Admin', 'Company/Products Owner', 'Customer'] as $role) {
            Role::create(['name' => $role]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Plan::create(['price' => 0, 'duration' => 30]);

        $this->admin = $this->makeUser('efadmin', 'Admin', false);
        $this->owner = $this->makeUser('efowner', 'Company/Products Owner', true);
        $this->otherOwner = $this->makeUser('efother', 'Company/Products Owner', true);
        $this->customer = $this->makeUser('efcustomer', 'Customer', true);

        $this->companyType = new CompanyType();
        foreach (['el' => ['Φαγητό', 'ef-food-el'], 'en' => ['Food shop', 'ef-food-en']] as $locale => $v) {
            $this->companyType->translateOrNew($locale)->title = $v[0];
            $this->companyType->translateOrNew($locale)->slug = $v[1];
        }
        $this->companyType->save();

        $this->productType = new ProductType();
        foreach (['el' => ['Πίτσα', 'ef-pizza-el'], 'en' => ['Pizza', 'ef-pizza-en']] as $locale => $v) {
            $this->productType->translateOrNew($locale)->title = $v[0];
            $this->productType->translateOrNew($locale)->slug = $v[1];
        }
        $this->productType->save();

        $attributeType = AttributeType::create(['type' => 'checkbox']);
        $sizeAttribute = Attribute::create([
            'product_type_id' => $this->productType->id,
            'attribute_type_id' => $attributeType->id,
        ]);
        foreach (['el' => 'Μέγεθος', 'en' => 'Size'] as $locale => $title) {
            $t = $sizeAttribute->translateOrNew($locale);
            $t->title = $title;
            $t->slug = 'ef-size-' . $locale;
        }
        $sizeAttribute->save();

        $group = new ProductTypeOptionGroup([
            'product_type_id' => $this->productType->id,
            'selection_type' => 'single', 'is_required' => 1,
            'min_select' => 1, 'max_select' => 1, 'active' => 1, 'sort_order' => 0,
        ]);
        $group->translateOrNew('el')->title = 'Ζύμη';
        $group->translateOrNew('en')->title = 'Dough';
        $group->save();
        $option = new ProductTypeOption([
            'product_type_option_group_id' => $group->id,
            'price_delta' => 0, 'is_default' => 1, 'active' => 1, 'sort_order' => 0,
        ]);
        $option->translateOrNew('el')->title = 'Λεπτή';
        $option->translateOrNew('en')->title = 'Thin';
        $option->save();

        $this->company = $this->makeCompany($this->owner, 'ef-shop', 'Efood Shop');
        $this->product = $this->makeProduct($this->company, 'ef-product', 'Efood Product');
    }

    private function makeUser(string $username, string $role, bool $membership): User
    {
        $user = User::create([
            'fullname' => $username, 'username' => $username,
            'email' => $username . '@example.test', 'password' => self::passwordHash(),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role);
        if ($membership) {
            Membership::create([
                'user_id' => $user->id, 'plan_id' => Plan::first()->id,
                'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active',
            ]);
        }
        return $user;
    }

    private function makeCompany(User $owner, string $slug, string $title): Company
    {
        $company = new Company();
        $company->forceFill([
            'user_id' => $owner->id, 'company_type' => $this->companyType->id,
            'email' => $slug . '@example.test', 'active' => 1, 'delivery' => 'Yes',
            'orders_open' => 1, 'minimum_order' => 0, 'delivery_minutes' => 30,
        ]);
        foreach (['el', 'en'] as $locale) {
            $t = $company->translateOrNew($locale);
            $t->title = $locale === 'el' ? 'Κατάστημα ' . $slug : $title;
            $t->slug = $slug . '-' . $locale;
            $t->meta_description = $t->title;
            $t->meta_keywords = $slug;
            $t->manager = 'Manager';
            $t->description = $t->title;
        }
        $company->save();
        return $company;
    }

    private function makeProduct(Company $company, string $slug, string $title): Product
    {
        $product = new Product();
        $product->forceFill([
            'company_id' => $company->id, 'user_id' => $company->user_id,
            'product_type' => $this->productType->id, 'active' => 1,
            'price' => 10, 'sku' => strtoupper($slug), 'stock' => 10,
        ]);
        foreach (['el', 'en'] as $locale) {
            $t = $product->translateOrNew($locale);
            $t->title = $locale === 'el' ? 'Προϊόν ' . $slug : $title;
            $t->slug = $slug . '-' . $locale;
            $t->meta_description = $t->title;
            $t->meta_keywords = $slug;
            $t->description = $t->title;
        }
        $product->save();
        return $product;
    }

    private function productPayload(array $extra = []): array
    {
        return array_merge([
            'efood_form' => 1,
            'company_id' => $this->company->id,
            'product_type' => $this->productType->id,
            'sku' => 'EF-NEW', 'price' => 10, 'stock' => 7,
            'active' => 1, 'sold_out' => 0, 'menu_sort_order' => 3,
            'preparation_minutes' => 20, 'unit_type' => 'portion',
            'weight_or_volume' => 0.5, 'vat_rate' => 13,
            'discount_price' => 8,
            'discount_start' => now()->subDay()->format('Y-m-d H:i:s'),
            'discount_end' => now()->addDay()->format('Y-m-d H:i:s'),
            'allergens' => ['gluten', 'milk'], 'calories' => 650,
            'apply_category_template' => 0,
            'el' => [
                'title' => 'Νέο προϊόν efood', 'meta_description' => 'Περιγραφή',
                'meta_keywords' => 'efood', 'description' => 'Περιγραφή προϊόντος',
                'ingredients' => 'Αλεύρι, τυρί',
            ],
            'en' => [
                'title' => 'New efood product', 'meta_description' => 'Description',
                'meta_keywords' => 'efood', 'description' => 'Product description',
                'ingredients' => 'Flour, cheese',
            ],
        ], $extra);
    }

    private function companyPayload(array $extra = []): array
    {
        $hours = [];
        foreach (['monday', 'tuesday', 'wednesday', 'thursday', 'friday', 'saturday', 'sunday'] as $day) {
            $hours[$day] = ['open' => 1, 'from' => '09:00', 'to' => '23:00'];
        }
        return array_merge([
            'efood_form' => 1,
            'company_type' => $this->companyType->id,
            'menu_template' => 'food',
            'active' => 1, 'orders_open' => 1, 'holiday_mode' => 0,
            'address' => 'Main Street 1', 'area' => 'Nea Karvali', 'postcode' => '64006',
            'latitude' => 40.95, 'longitude' => 24.5,
            'telephone' => '6900000000', 'email' => 'newshop@example.test',
            'website' => 'example.test', 'facebook' => 'facebook.example', 'twitter' => 'twitter.example',
            'opening_hours' => $hours, 'closed_days' => ['sunday'],
            'delivery_enabled' => 1, 'pickup_enabled' => 1,
            'delivery_fee' => 2.50, 'free_delivery_threshold' => 20,
            'minimum_order' => 5, 'delivery_minutes' => 35, 'preparation_minutes' => 15,
            'iban' => 'GR16 0110 1250 0000 0001 2300 695',
            'beneficiary' => 'Secret Beneficiary', 'bank_name' => 'Secret Bank',
            'payment_cash' => 1, 'payment_card' => 1, 'payment_pos' => 1,
            'payment_bank_transfer' => 1,
            'el' => [
                'title' => 'Νέο κατάστημα efood', 'manager' => 'Υπεύθυνος',
                'meta_description' => 'Κατάστημα', 'meta_keywords' => 'efood',
                'description' => 'Περιγραφή καταστήματος',
            ],
            'en' => [
                'title' => 'New efood shop', 'manager' => 'Manager',
                'meta_description' => 'Shop', 'meta_keywords' => 'efood',
                'description' => 'Shop description',
            ],
        ], $extra);
    }

    public function test_migration_defaults_keep_old_product_and_company_safe()
    {
        foreach (['menu_sort_order', 'preparation_minutes', 'unit_type', 'weight_or_volume',
                  'vat_rate', 'discount_price', 'discount_start', 'discount_end',
                  'allergens', 'calories'] as $column) {
            $this->assertTrue(Schema::hasColumn('products', $column), $column);
        }
        $this->assertTrue(Schema::hasColumn('product_translations', 'ingredients'));
        foreach (['menu_template', 'address', 'area', 'postcode', 'latitude', 'longitude',
                  'opening_hours', 'closed_days', 'holiday_mode', 'delivery_enabled',
                  'pickup_enabled', 'delivery_fee', 'free_delivery_threshold',
                  'preparation_minutes', 'iban', 'beneficiary', 'bank_name',
                  'payment_cash', 'payment_card', 'payment_pos', 'payment_bank_transfer'] as $column) {
            $this->assertTrue(Schema::hasColumn('companies', $column), $column);
        }

        $product = $this->product->fresh();
        $this->assertSame('piece', $product->unit_type);
        $this->assertEquals(24, (float) $product->vat_rate);
        $this->assertSame(0, (int) $product->menu_sort_order);
        $this->assertFalse((bool) $product->sold_out);

        $company = $this->company->fresh();
        $this->assertTrue((bool) $company->delivery_enabled);
        $this->assertTrue((bool) $company->pickup_enabled);
        $this->assertFalse((bool) $company->holiday_mode);
        $this->assertTrue((bool) $company->payment_cash);
        $this->assertTrue((bool) $company->payment_bank_transfer);
        $this->assertFalse((bool) $company->payment_card);
        $this->assertFalse((bool) $company->payment_pos);
        // Κενό = παλιά γενική χρέωση αποστολής, όχι ξαφνικά δωρεάν.
        $this->assertNull($company->delivery_fee);
    }

    public function test_owner_creates_and_edits_product_efood_fields_admin_forbidden()
    {
        app()->setLocale('en');
        $this->actingAs($this->admin)->post('/manage/products', $this->productPayload())->assertForbidden();
        $this->actingAs($this->owner)->post('/owner/products', $this->productPayload())
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'New efood product')
                && str_contains($m, 'price 10.00€')
                && str_contains($m, 'discount price 8.00€'));

        $product = Product::where('sku', 'EF-NEW')->firstOrFail();
        $this->assertSame($this->owner->id, (int) $product->user_id);
        $this->assertSame('portion', $product->unit_type);
        $this->assertEquals(13, (float) $product->vat_rate);
        $this->assertEquals(8, $product->effectivePrice());
        $this->assertSame(['gluten', 'milk'], $product->allergens);
        $this->assertSame('Flour, cheese', $product->translate('en', false)->ingredients);
        $this->assertSame('Αλεύρι, τυρί', $product->translate('el', false)->ingredients);

        $payload = $this->productPayload([
            'price' => 12, 'discount_price' => 9, 'unit_type' => 'kg',
            'allergens' => ['eggs'], 'calories' => 700,
        ]);
        $this->actingAs($this->admin)->put('/manage/products/' . $product->id, $payload)->assertForbidden();
        $this->actingAs($this->owner)->put('/owner/products/' . $product->id, $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'price 10.00€ → 12.00€')
                && str_contains($m, 'discount price 8.00€ → 9.00€'));

        $product->refresh();
        $this->assertSame('kg', $product->unit_type);
        $this->assertSame(['eggs'], $product->allergens);
        $this->assertSame(700, (int) $product->calories);
    }

    public function test_owner_product_validation_matches_and_other_owner_blocked()
    {
        app()->setLocale('en');
        $this->actingAs($this->owner)->post('/owner/products', $this->productPayload([
            'discount_price' => 10,
            'unit_type' => 'box',
            'vat_rate' => 101,
            'allergens' => ['unknown-allergen'],
            'discount_start' => now()->addDay()->format('Y-m-d H:i:s'),
            'discount_end' => now()->format('Y-m-d H:i:s'),
        ]))->assertSessionHasErrors([
            'discount_price', 'unit_type', 'vat_rate', 'allergens.0', 'discount_end',
        ]);
        $this->assertSame(1, Product::count());

        $this->actingAs($this->owner)->post('/owner/products', $this->productPayload([
            'sku' => 'EF-OWNER',
            'el' => ['title' => 'Προϊόν ιδιοκτήτη', 'ingredients' => 'Ντομάτα'],
            'en' => ['title' => 'Owner efood product', 'ingredients' => 'Tomato'],
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $product = Product::where('sku', 'EF-OWNER')->firstOrFail();
        $this->assertSame($this->owner->id, (int) $product->user_id);

        $this->actingAs($this->otherOwner)->get('/owner/products/' . $product->id . '/edit')
            ->assertForbidden();
        $this->actingAs($this->otherOwner)->put('/owner/products/' . $product->id, $this->productPayload())
            ->assertForbidden();
        $this->actingAs($this->customer)->get('/manage/products/create')->assertForbidden();
        $this->actingAs($this->customer)->post('/manage/companies', $this->companyPayload())
            ->assertForbidden();
    }

    public function test_owner_company_fields_iban_never_in_toast_admin_forbidden()
    {
        app()->setLocale('en');
        $this->actingAs($this->admin)->post('/manage/companies', $this->companyPayload())->assertForbidden();
        $this->actingAs($this->owner)->post('/owner/companies', $this->companyPayload())
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('message', function ($m) {
                return str_contains($m, 'New efood shop')
                    && !str_contains($m, self::IBAN)
                    && !str_contains($m, 'Secret Beneficiary')
                    && !str_contains($m, 'Secret Bank');
            });

        $company = Company::where('email', 'newshop@example.test')->firstOrFail();
        $this->assertSame(self::IBAN, $company->iban);
        $this->assertSame('food', $company->menu_template);
        $this->assertSame('Nea Karvali', $company->area);
        $this->assertSame(['sunday'], $company->closed_days);
        $this->assertSame('09:00', $company->opening_hours['monday']['from']);
        $this->assertSame('Yes', $company->delivery);
        $this->assertSame('card,pos', $company->creditcard);
        $this->assertArrayNotHasKey('iban', $company->toArray());

        $this->company->forceFill(['delivery_fee' => 2.50])->save();
        $payload = $this->companyPayload([
            'email' => 'ef-shop@example.test',
            'delivery_fee' => 3.50,
            'el' => ['title' => 'Κατάστημα ef-shop', 'manager' => 'Manager'],
            'en' => ['title' => 'Efood Shop', 'manager' => 'Manager'],
        ]);
        $this->actingAs($this->admin)->put('/manage/companies/' . $this->company->id, $payload)->assertForbidden();
        $this->actingAs($this->owner)->put('/owner/companies/' . $this->company->id, $payload)
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionHas('message', function ($m) {
                return str_contains($m, 'delivery fee 2.50€ → 3.50€')
                    && !str_contains($m, self::IBAN)
                    && !str_contains($m, 'Secret Beneficiary')
                    && !str_contains($m, 'Secret Bank');
            });
        $this->assertSame($this->owner->id, (int) $this->company->fresh()->user_id);
    }

    public function test_owner_company_validation_and_ownership()
    {
        app()->setLocale('en');
        $payload = $this->companyPayload([
            'iban' => 'GR0001101250000000012300695',
            'latitude' => 100,
            'opening_hours' => ['monday' => ['open' => 1, 'from' => '25:00', 'to' => '23:00']],
        ]);
        $this->actingAs($this->owner)->put('/owner/companies/' . $this->company->id, $payload)
            ->assertSessionHasErrors(['iban', 'latitude', 'opening_hours.monday.from']);

        $payload = $this->companyPayload([
            'email' => 'ef-shop@example.test',
            'el' => ['title' => 'Κατάστημα ef-shop', 'manager' => 'Manager'],
            'en' => ['title' => 'Efood Shop', 'manager' => 'Manager'],
        ]);
        $this->actingAs($this->owner)->put('/owner/companies/' . $this->company->id, $payload)
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(self::IBAN, $this->company->fresh()->iban);

        $this->actingAs($this->otherOwner)->get('/owner/companies/' . $this->company->id . '/edit')
            ->assertForbidden();
        $this->actingAs($this->otherOwner)->put('/owner/companies/' . $this->company->id, $payload)
            ->assertForbidden();
    }

    public function test_livewire_dependent_dropdowns_change_preview_without_reload()
    {
        app()->setLocale('en');
        Livewire::actingAs($this->admin)
            ->test(CategoryField::class)
            ->set('productType', $this->productType->id)
            ->assertSet('templateGroups.0.title', 'Dough')
            ->assertSee('Size')
            ->assertSee('Thin');

        Livewire::actingAs($this->admin)
            ->test(ShopTypeField::class)
            ->set('menuTemplate', 'coffee')
            ->assertSet('templateGroups.0.title', 'Sugar')
            ->assertSee('Sugar')
            ->set('menuTemplate', 'food')
            ->assertSet('templateGroups.0.title', 'Bread')
            ->assertSee('Bread');
    }

    public function test_front_display_and_totals_use_discount_vat_and_company_delivery()
    {
        app()->setLocale('en');
        $this->company->forceFill([
            'address' => 'Main Street 1', 'area' => 'Nea Karvali', 'postcode' => '64006',
            'delivery_enabled' => 1, 'pickup_enabled' => 1,
            'delivery_fee' => 2.50, 'free_delivery_threshold' => 20,
            'minimum_order' => 5, 'preparation_minutes' => 15,
            'iban' => self::IBAN, 'beneficiary' => 'Secret Beneficiary',
            'bank_name' => 'Secret Bank',
        ])->save();
        $this->product->forceFill([
            'price' => 10, 'discount_price' => 8,
            'discount_start' => now()->subDay(), 'discount_end' => now()->addDay(),
            'unit_type' => 'portion', 'weight_or_volume' => 0.5, 'vat_rate' => 13,
            'preparation_minutes' => 20, 'calories' => 650,
            'allergens' => ['gluten', 'milk'],
        ])->save();
        $this->product->translateOrNew('en')->ingredients = 'Flour, cheese';
        $this->product->save();

        $this->get('/market/ef-shop-en')->assertOk()
            ->assertSee('8.00')
            ->assertSee('10.00')
            ->assertSee('Flour, cheese')
            ->assertSee('Gluten')
            ->assertSee('650 calories')
            ->assertSee('Delivery 2.50')
            ->assertSee('Pickup available')
            ->assertDontSee(self::IBAN)
            ->assertDontSee('Secret Beneficiary')
            ->assertDontSee('Secret Bank');

        $this->get('/ef-product-en/product')->assertOk()
            ->assertSee('8.00')
            ->assertSee('Flour, cheese')
            ->assertDontSee(self::IBAN);

        $this->assertEquals(8, ProductOptions::resolve($this->product->fresh(), [])['unit_price']);
        $totals = ShopTotals::calculate([
            ['product' => $this->product->fresh(), 'qty' => 2],
        ], 'shipping', 'cash_on_delivery');
        $this->assertEquals(16, $totals['subtotal']);
        $this->assertEquals(2.08, $totals['vat']);
        $this->assertEquals(2.50, $totals['shipping']);
        $this->assertEquals(20.58, $totals['total']);

        $free = ShopTotals::calculate([
            ['product' => $this->product->fresh(), 'qty' => 3],
        ], 'shipping', 'cash_on_delivery');
        $this->assertEquals(0, $free['shipping']);
        $pickup = ShopTotals::calculate([
            ['product' => $this->product->fresh(), 'qty' => 2],
        ], 'pickup', 'cash_on_delivery');
        $this->assertEquals(0, $pickup['shipping']);
    }

    public function test_admin_orders_company_filter_and_translations()
    {
        app()->setLocale('en');
        $otherCompany = $this->makeCompany($this->otherOwner, 'ef-other-shop', 'Other Efood Shop');
        $mine = Order::create([
            'company_id' => $this->company->id, 'status' => 'Pending',
            'payment_method' => 'cash_on_delivery', 'payment_status' => 'pay_on_delivery',
            'delivery_method' => 'pickup', 'billing_name' => 'Buyer One',
            'billing_email' => 'one@example.test', 'billing_phone' => '690',
            'billing_subtotal' => 10, 'billing_tax' => 2.4, 'billing_total' => 12.4,
        ]);
        $theirs = Order::create([
            'company_id' => $otherCompany->id, 'status' => 'Pending',
            'payment_method' => 'cash_on_delivery', 'payment_status' => 'pay_on_delivery',
            'delivery_method' => 'pickup', 'billing_name' => 'Buyer Two',
            'billing_email' => 'two@example.test', 'billing_phone' => '690',
            'billing_subtotal' => 10, 'billing_tax' => 2.4, 'billing_total' => 12.4,
        ]);

        $this->actingAs($this->admin)->get('/manage/orders?company_id=' . $this->company->id)
            ->assertOk()
            ->assertSee('<td>' . $mine->id . '<br>', false)
            ->assertDontSee('<td>' . $theirs->id . '<br>', false);

        $el = require base_path('lang/el/efood.php');
        $en = require base_path('lang/en/efood.php');
        $this->assertSame(array_keys($el), array_keys($en));
        $this->assertSame('Τιμή προσφοράς χωρίς ΦΠΑ €', __('efood.discount_price', [], 'el'));
        $this->assertSame('Discount price without VAT €', __('efood.discount_price', [], 'en'));
        $this->assertSame('Χρέωση παράδοσης €', __('efood.delivery_fee', [], 'el'));
        $this->assertSame('Delivery fee €', __('efood.delivery_fee', [], 'en'));
    }

    public function test_owner_create_pages_render_shared_fields_el_en_admin_forbidden()
    {
        app()->setLocale('el');
        $this->actingAs($this->admin)->get('/manage/products/create')->assertForbidden();
        $this->actingAs($this->admin)->get('/manage/companies/create')->assertForbidden();
        $this->actingAs($this->owner)->get('/owner/products/create')->assertOk()
            ->assertSee('Κατηγορία μενού')
            ->assertSee('Συστατικά και αλλεργιογόνα')
            ->assertSee('Τιμή προσφοράς χωρίς ΦΠΑ');
        $this->actingAs($this->owner)->get('/owner/companies/create')->assertOk()
            ->assertSee('Πρότυπο μενού')
            ->assertSee('Χρέωση παράδοσης')
            ->assertSee('IBAN');

        app()->setLocale('en');
        $this->actingAs($this->owner)->get('/owner/products/create')->assertOk()
            ->assertSee('Menu category')
            ->assertSee('Ingredients and allergens')
            ->assertSee('Discount price without VAT');
        $this->actingAs($this->owner)->get('/owner/companies/create')->assertOk()
            ->assertSee('Menu template')
            ->assertSee('Delivery fee')
            ->assertSee('IBAN');
    }
}
