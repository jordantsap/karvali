<?php

namespace Tests\Feature;

use App\Http\Livewire\CategoryField;
use App\Models\Attribute;
use App\Models\AttributeProduct;
use App\Models\AttributeType;
use App\Models\Company;
use App\Models\CompanyType;
use App\Models\Field;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductType;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class EfoodProductAttributeBugfixTest extends TestCase
{
    use RefreshDatabase;

    private $superAdmin;
    private $admin;
    private $owner;
    private $otherOwner;
    private $customer;
    private $company;
    private $productType;
    private $otherProductType;
    private $attributeType;
    private $ingredientsAttribute;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        foreach (['Super-Admin', 'Admin', 'Company/Products Owner', 'Accommodation/Rooms Owner', 'Venue/Events Owner', 'Group/Events Owner', 'Blogger', 'Customer'] as $role) {
            Role::create(['name' => $role]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Plan::create(['price' => 0, 'duration' => 30]);

        $this->superAdmin = $this->makeUser('bugsuper', 'Super-Admin', false);
        $this->admin = $this->makeUser('bugadmin', 'Admin', false);
        $this->owner = $this->makeUser('bugowner', 'Company/Products Owner', true);
        $this->otherOwner = $this->makeUser('bugowner2', 'Company/Products Owner', true);
        $this->customer = $this->makeUser('bugcustomer', 'Customer', true);

        $companyType = new CompanyType();
        foreach (['el' => 'Φαγητό', 'en' => 'Food'] as $locale => $title) {
            $t = $companyType->translateOrNew($locale);
            $t->title = $title;
            $t->slug = 'bug-company-' . $locale;
        }
        $companyType->save();

        $this->productType = $this->makeProductType('Συστατικά', 'Ingredients', 'bug-ingredients');
        $this->otherProductType = $this->makeProductType('Άλλη κατηγορία', 'Other category', 'bug-other');
        $this->attributeType = AttributeType::create(['type' => 'checkbox']);
        $this->ingredientsAttribute = $this->makeAttribute(
            $this->productType,
            'Χωρίς γλουτένη',
            'Gluten free'
        );
        // Decoy: old CategoryField incorrectly read Field rows.
        Field::create(['title' => 'Field Size Decoy', 'product_type_id' => $this->productType->id]);

        $this->company = new Company();
        $this->company->forceFill([
            'user_id' => $this->owner->id,
            'company_type' => $companyType->id,
            'email' => 'bug-shop@example.test',
            'active' => 1,
            'delivery' => 'Yes',
            'orders_open' => 1,
            'minimum_order' => 0,
            'delivery_minutes' => 30,
        ]);
        foreach (['el', 'en'] as $locale) {
            $t = $this->company->translateOrNew($locale);
            $t->title = $locale === 'el' ? 'Κατάστημα bug' : 'Bug Shop';
            $t->slug = 'bug-shop-' . $locale;
            $t->meta_description = $t->title;
            $t->meta_keywords = 'bug';
            $t->manager = 'Manager';
            $t->description = $t->title;
        }
        $this->company->save();
    }

    private function makeUser(string $username, string $role, bool $membership): User
    {
        $user = User::create([
            'fullname' => $username,
            'username' => $username,
            'email' => $username . '@example.test',
            'password' => self::passwordHash(),
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();
        $user->assignRole($role);
        if ($membership) {
            Membership::create([
                'user_id' => $user->id,
                'plan_id' => Plan::first()->id,
                'start_date' => now(),
                'end_date' => now()->addDays(30),
                'status' => 'active',
            ]);
        }
        return $user;
    }

    private function makeProductType(string $el, string $en, string $slug): ProductType
    {
        $type = new ProductType();
        foreach (['el' => $el, 'en' => $en] as $locale => $title) {
            $t = $type->translateOrNew($locale);
            $t->title = $title;
            $t->slug = $slug . '-' . $locale;
        }
        $type->save();
        return $type;
    }

    private function makeAttribute(ProductType $type, string $el, string $en, $createdBy = null): Attribute
    {
        $attribute = Attribute::create([
            'product_type_id' => $type->id,
            'attribute_type_id' => $this->attributeType->id,
            'created_by' => $createdBy,
        ]);
        foreach (['el' => $el, 'en' => $en] as $locale => $title) {
            $t = $attribute->translateOrNew($locale);
            $t->title = $title;
            $t->slug = \Illuminate\Support\Str::slug($title) . '-' . $locale;
        }
        $attribute->save();
        return $attribute;
    }

    private function productPayload(array $extra = []): array
    {
        return array_merge([
            'efood_form' => 1,
            'company_id' => $this->company->id,
            'product_type' => $this->productType->id,
            'sku' => 'BUG-' . uniqid(),
            'price' => 10,
            'stock' => 5,
            'active' => 1,
            'sold_out' => 0,
            'vat_rate' => 24,
            'discount_price' => '',
            'discount_start' => '',
            'discount_end' => '',
            'apply_category_template' => 0,
            'el' => ['title' => 'Προϊόν bug ' . uniqid(), 'ingredients' => 'Αλεύρι'],
            'en' => ['title' => 'Bug product ' . uniqid(), 'ingredients' => 'Flour'],
        ], $extra);
    }

    public function test_owner_empty_or_one_sided_discount_dates_are_allowed_admin_forbidden()
    {
        foreach ([
            [$this->owner, '/owner/products', []],
            [$this->owner, '/owner/products', [
                'discount_price' => 8,
                'discount_start' => now()->addDay()->format('Y-m-d H:i:s'),
                'discount_end' => '',
            ]],
            [$this->owner, '/owner/products', [
                'discount_price' => 8,
                'discount_start' => '',
                'discount_end' => now()->addDay()->format('Y-m-d H:i:s'),
            ]],
        ] as [$user, $url, $extra]) {
            $this->actingAs($user)->post($url, $this->productPayload($extra))
                ->assertRedirect()
                ->assertSessionHasNoErrors();
        }
        $this->assertSame(3, Product::count());
        $this->actingAs($this->admin)->post('/manage/products', $this->productPayload())->assertForbidden();
        $this->assertSame(3, Product::count());
    }

    public function test_discount_validation_messages_are_translated_and_never_raw_keys()
    {
        app()->setLocale('el');
        $response = $this->actingAs($this->owner)->from('/owner/products/create')
            ->post('/owner/products', $this->productPayload([
                'price' => 10,
                'discount_price' => 10,
                'discount_start' => now()->addDays(2)->format('Y-m-d H:i:s'),
                'discount_end' => now()->addDay()->format('Y-m-d H:i:s'),
            ]));
        $response->assertSessionHasErrors(['discount_price', 'discount_end']);
        $errors = session('errors')->all();
        $this->assertContains('Η τιμή προσφοράς πρέπει να είναι μικρότερη από την κανονική τιμή.', $errors);
        $this->assertContains('Η λήξη προσφοράς πρέπει να είναι ίδια ή μετά την έναρξη προσφοράς.', $errors);
        foreach ($errors as $error) {
            $this->assertStringNotContainsString('validation.', $error);
        }

        $this->actingAs($this->owner)->from('/owner/products/create')
            ->post('/owner/products', $this->productPayload([
                'price' => '',
                'discount_price' => 5,
            ]))
            ->assertSessionHasErrors('discount_price');
        $this->assertContains(
            'Βάλε πρώτα κανονική τιμή μεγαλύτερη από 0 για να χρησιμοποιήσεις τιμή προσφοράς.',
            session('errors')->all()
        );
    }

    public function test_greek_comma_decimals_are_normalized_for_owner_admin_forbidden()
    {
        $this->actingAs($this->admin)->post('/manage/products', $this->productPayload())->assertForbidden();
        $this->actingAs($this->owner)->post('/owner/products', $this->productPayload([
            'price' => '10,50',
            'discount_price' => '8,25',
            'weight_or_volume' => '0,500',
            'vat_rate' => '13,00',
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $this->actingAs($this->owner)->post('/owner/products', $this->productPayload([
            'price' => '1.234,56',
            'discount_price' => '999,99',
            'weight_or_volume' => '1,250',
            'vat_rate' => '24,00',
        ]))->assertRedirect()->assertSessionHasNoErrors();

        $products = Product::orderBy('id')->get();
        $this->assertEquals(10.50, (float) $products[0]->price);
        $this->assertEquals(8.25, (float) $products[0]->discount_price);
        $this->assertEquals(0.5, (float) $products[0]->weight_or_volume);
        $this->assertEquals(13, (float) $products[0]->vat_rate);
        $this->assertEquals(1234.56, (float) $products[1]->price);
        $this->assertEquals(999.99, (float) $products[1]->discount_price);
    }

    public function test_category_field_lists_attributes_not_fields_and_preloads_edit_values()
    {
        app()->setLocale('el');
        Livewire::actingAs($this->owner)
            ->test(CategoryField::class)
            ->set('productType', $this->productType->id)
            ->assertSee('Χωρίς γλουτένη')
            ->assertDontSee('Field Size Decoy')
            ->assertSee('Διάλεξε πρώτα κατηγορία μενού')
            ->set('attr', $this->ingredientsAttribute->id)
            ->call('add')
            ->assertSet('attribute_arr', [$this->ingredientsAttribute->id])
            ->set('attr', $this->ingredientsAttribute->id)
            ->call('add')
            ->assertSet('attribute_arr', [$this->ingredientsAttribute->id])
            ->call('remove', $this->ingredientsAttribute->id)
            ->assertSet('attribute_arr', []);

        $this->actingAs($this->owner)->post('/owner/products', $this->productPayload([
            'attributevalue_present' => 1,
            'attributevalue' => [$this->ingredientsAttribute->id => 'Ναι'],
        ]))->assertRedirect()->assertSessionHasNoErrors();
        $product = Product::latest('id')->firstOrFail();
        $this->assertDatabaseHas('attribute_product', [
            'product_id' => $product->id,
            'attribute_id' => $this->ingredientsAttribute->id,
            'value' => 'Ναι',
        ]);

        Livewire::actingAs($this->owner)
            ->test(CategoryField::class, [
                'productType' => $this->productType->id,
                'productId' => $product->id,
            ])
            ->assertSet('attribute_arr', [$this->ingredientsAttribute->id])
            ->assertSet('attribute_values.' . $this->ingredientsAttribute->id, 'Ναι');
    }

    public function test_product_attribute_must_belong_to_selected_category()
    {
        $other = $this->makeAttribute($this->otherProductType, 'Άλλο', 'Other');
        $this->actingAs($this->owner)->from('/owner/products/create')
            ->post('/owner/products', $this->productPayload([
                'attributevalue_present' => 1,
                'attributevalue' => [$other->id => 'Λάθος'],
            ]))
            ->assertSessionHasErrors('attributevalue');
        $this->assertSame(0, AttributeProduct::count());
    }

    public function test_attribute_create_defaults_validation_and_malformed_old_values()
    {
        Attribute::query()->delete();
        AttributeType::query()->delete();
        app()->setLocale('el');

        $this->actingAs($this->admin)->get('/manage/attributes/create')
            ->assertOk()
            ->assertSee('Checkbox')
            ->assertSee('Radio')
            ->assertSee('name="attribute_type"', false);
        $this->assertSame(['checkbox', 'radio'], AttributeType::orderBy('id')->pluck('type')->all());

        $this->actingAs($this->admin)->from('/manage/attributes/create')
            ->post('/manage/attributes', [
                'product_type' => $this->productType->id,
                'el' => ['title' => 'Χωρίς τύπο'],
            ])
            ->assertSessionHasErrors('attribute_type');
        $this->assertContains('Διάλεξε τύπο χαρακτηριστικού.', session('errors')->all());

        $checkbox = AttributeType::where('type', 'checkbox')->firstOrFail();
        $this->actingAs($this->admin)->post('/manage/attributes', [
            // Old malformed form values: "id old".
            'product_type' => $this->productType->id . ' ',
            'attribute_type' => $checkbox->id . ' ',
            'el' => ['title' => 'Νέο χαρακτηριστικό'],
            'en' => ['title' => ''],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $attribute = Attribute::latest('id')->firstOrFail();
        $this->assertSame($checkbox->id, $attribute->attribute_type_id);
        $this->assertSame('Νέο χαρακτηριστικό', $attribute->translate('el', false)->title);

        $this->actingAs($this->admin)->get('/owner/attributes/create')
            ->assertOk()
            ->assertSee('name="attribute_type"', false)
            ->assertDontSee('value="' . $checkbox->id . ' "', false);
        $this->actingAs($this->admin)->post('/owner/attributes', [
            'product_type_id' => $this->productType->id,
            'attribute_type_id' => $checkbox->id,
            'el' => ['title' => 'Δεύτερο χαρακτηριστικό'],
            'en' => ['title' => 'Second attribute'],
        ])->assertRedirect()->assertSessionHasNoErrors();
    }

    public function test_company_owner_creates_and_manages_only_own_attributes()
    {
        $adminAttribute = $this->makeAttribute(
            $this->productType, 'Admin χαρακτηριστικό', 'Admin attribute', $this->admin->id
        );
        $otherOwnerAttribute = $this->makeAttribute(
            $this->productType, 'Άλλου owner', 'Other owner attribute', $this->otherOwner->id
        );

        // Greek-only global attribute must remain visible in English locale;
        // Legacy Admin-created (created_by=admin) and other-owner attributes are hidden.
        $this->ingredientsAttribute->translations()->where('locale', 'en')->delete();
        $this->ingredientsAttribute->unsetRelation('translations');
        $this->actingAs($this->owner)->get('/owner/attributes')
            ->assertOk()
            ->assertSee('/owner/attributes/create', false)
            ->assertSee('Χωρίς γλουτένη')
            ->assertDontSee('Admin attribute')
            ->assertDontSee('Other owner attribute');
        $this->actingAs($this->owner)->get('/owner/attributes/' . $this->ingredientsAttribute->id)
            ->assertOk()
            ->assertSee('Χωρίς γλουτένη');
        $this->actingAs($this->owner)->get('/owner/attributes/create')->assertOk();

        $this->actingAs($this->owner)->post('/owner/attributes', [
            'product_type' => $this->productType->id,
            'attribute_type' => $this->attributeType->id,
            'el' => ['title' => 'Δικό μου χαρακτηριστικό'],
            'en' => ['title' => 'My attribute'],
        ])->assertRedirect(route('owner.attributes.index'))->assertSessionHasNoErrors();
        $own = Attribute::where('created_by', $this->owner->id)->latest('id')->firstOrFail();
        $this->assertSame($this->owner->id, (int) $own->created_by);

        $this->actingAs($this->owner)->get('/owner/attributes/' . $own->id . '/edit')->assertOk();
        $this->actingAs($this->owner)->patch('/owner/attributes/' . $own->id, [
            'product_type' => $this->productType->id,
            'attribute_type' => $this->attributeType->id,
            'el' => ['title' => 'Δικό μου αλλαγμένο'],
            'en' => ['title' => 'My changed attribute'],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('Δικό μου αλλαγμένο', $own->fresh()->translate('el', false)->title);

        foreach ([$this->ingredientsAttribute, $adminAttribute, $otherOwnerAttribute] as $notOwn) {
            $this->actingAs($this->owner)->get('/owner/attributes/' . $notOwn->id . '/edit')
                ->assertForbidden();
            $this->actingAs($this->owner)->patch('/owner/attributes/' . $notOwn->id, [
                'product_type' => $this->productType->id,
                'attribute_type' => $this->attributeType->id,
                'el' => ['title' => 'Δεν επιτρέπεται'],
            ])->assertForbidden();
            $this->actingAs($this->owner)->delete('/owner/attributes/' . $notOwn->id)
                ->assertForbidden();
            $this->assertDatabaseHas('attributes', ['id' => $notOwn->id]);
        }

        $this->actingAs($this->owner)->delete('/owner/attributes/' . $own->id)
            ->assertRedirect(route('owner.attributes.index'));
        $this->assertDatabaseMissing('attributes', ['id' => $own->id]);

        // Empty category in product form links Company Owner to create.
        Livewire::actingAs($this->owner)
            ->test(CategoryField::class)
            ->set('productType', $this->otherProductType->id)
            ->assertSee('/owner/attributes/create', false);
    }

    public function test_only_super_admin_admin_and_company_owner_create_attributes()
    {
        foreach ([
            'Accommodation/Rooms Owner' => 'bugaccommodation',
            'Venue/Events Owner' => 'bugvenue',
            'Group/Events Owner' => 'buggroup',
            'Blogger' => 'bugblogger',
            'Customer' => 'bugcustomer2',
        ] as $role => $username) {
            $user = $this->makeUser($username, $role, true);
            $this->actingAs($user)->get('/owner/attributes')->assertForbidden();
            $this->actingAs($user)->get('/owner/attributes/create')->assertForbidden();
            $this->actingAs($user)->post('/owner/attributes', [
                'product_type' => $this->productType->id,
                'attribute_type' => $this->attributeType->id,
                'el' => ['title' => 'Δεν επιτρέπεται ' . $role],
            ])->assertForbidden();
        }
        $this->actingAs($this->customer)->get('/manage/attributes')->assertForbidden();

        foreach ([$this->superAdmin, $this->admin] as $index => $user) {
            $this->actingAs($user)->get('/manage/attributes/create')->assertOk();
            $this->actingAs($user)->post('/manage/attributes', [
                'product_type' => $this->productType->id,
                'attribute_type' => $this->attributeType->id,
                'el' => ['title' => 'Admin global ' . $index],
            ])->assertRedirect()->assertSessionHasNoErrors();
            $created = Attribute::latest('id')->firstOrFail();
            // Admin/Super-Admin attributes are global system choices.
            $this->assertNull($created->created_by);
            // Global attribute is visible to Company Owner; title may render
            // in English via auto-translation, so assert by slug, not locale.
            $this->actingAs($this->owner)->get('/owner/attributes')->assertOk()
                ->assertSee('admin-global-' . $index, false);

            // Admin/Super can manage Company Owner attributes too.
            $companyAttribute = $this->makeAttribute(
                $this->productType, 'Company ' . $index, 'Company ' . $index, $this->owner->id
            );
            $this->actingAs($user)->get('/owner/attributes/' . $companyAttribute->id . '/edit')
                ->assertOk();
            $this->actingAs($user)->patch('/owner/attributes/' . $companyAttribute->id, [
                'product_type' => $this->productType->id,
                'attribute_type' => $this->attributeType->id,
                'el' => ['title' => 'Company edited ' . $index],
            ])->assertRedirect()->assertSessionHasNoErrors();
            $this->actingAs($user)->delete('/owner/attributes/' . $companyAttribute->id)
                ->assertRedirect();
            $this->assertDatabaseMissing('attributes', ['id' => $companyAttribute->id]);
        }
    }
}
