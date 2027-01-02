<?php

namespace Tests\Feature;

use App\Http\Livewire\CategoryOptionTemplateManager;
use App\Http\Livewire\ProductOptionsManager;
use App\Models\Company;
use App\Models\Membership;
use App\Models\Plan;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Models\ProductType;
use App\Models\ProductTypeOption;
use App\Models\ProductTypeOptionGroup;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Livewire product/category option managers: add/edit/delete/template
 * without browser reload, validation inline, ownership on every action.
 */
class ProductOptionsLivewireTest extends TestCase
{
    use RefreshDatabase;

    private $owner;
    private $otherOwner;
    private $admin;
    private $company;
    private $product;
    private $productType;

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

        $this->owner = $this->makeUser('lwowner', 'Company/Products Owner', true);
        $this->otherOwner = $this->makeUser('lwother', 'Company/Products Owner', true);
        $this->admin = $this->makeUser('lwadmin', 'Admin', false);

        $this->company = new Company();
        $this->company->forceFill([
            'user_id' => $this->owner->id, 'email' => 'lwshop@example.test',
            'active' => 1, 'delivery' => 'Yes',
        ]);
        foreach (['el' => 'Κατάστημα', 'en' => 'Shop'] as $locale => $title) {
            $t = $this->company->translateOrNew($locale);
            $t->title = $title;
            $t->slug = 'lw-shop-' . $locale;
            $t->meta_description = $title;
            $t->meta_keywords = $title;
            $t->manager = 'Manager';
            $t->description = $title;
        }
        $this->company->save();

        $this->product = new Product();
        $this->product->forceFill([
            'company_id' => $this->company->id, 'user_id' => $this->owner->id,
            'active' => 1, 'price' => 10, 'sku' => 'LW-1', 'stock' => 10,
        ]);
        foreach (['el' => 'Μπέργκερ', 'en' => 'Burger'] as $locale => $title) {
            $t = $this->product->translateOrNew($locale);
            $t->title = $title;
            $t->slug = 'lw-burger-' . $locale;
            $t->meta_description = $title;
            $t->meta_keywords = $title;
            $t->description = $title;
        }
        $this->product->save();

        $this->productType = new ProductType();
        foreach (['el' => ['Πίτσα', 'lw-pizza-el'], 'en' => ['Pizza', 'lw-pizza-en']] as $locale => $v) {
            $t = $this->productType->translateOrNew($locale);
            $t->title = $v[0];
            $t->slug = $v[1];
        }
        $this->productType->save();
    }

    private function makeUser(string $username, string $role, bool $membership): User
    {
        $u = User::create([
            'fullname' => $username, 'username' => $username,
            'email' => $username . '@example.test', 'password' => self::passwordHash(),
        ]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($membership) {
            Membership::create([
                'user_id' => $u->id, 'plan_id' => Plan::first()->id,
                'start_date' => now(), 'end_date' => now()->addDays(30),
                'status' => 'active',
            ]);
        }

        return $u;
    }

    public function test_owner_adds_edits_and_deletes_group_and_option_without_reload()
    {
        app()->setLocale('el');
        $component = Livewire::actingAs($this->owner)
            ->test(ProductOptionsManager::class, ['productId' => $this->product->id])
            ->set('newGroup.title_el', 'Μέγεθος')
            ->set('newGroup.title_en', 'Size')
            ->set('newGroup.selection_type', 'single')
            ->set('newGroup.is_required', true)
            ->set('newGroup.min_select', 1)
            ->call('addGroup')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('karvali-toast');
        $group = ProductOptionGroup::firstOrFail();
        $this->assertSame('Μέγεθος', $group->translate('el')->title);
        $this->assertSame(1, (int) $group->max_select);

        $component->set('newOptions.' . $group->id . '.title_el', 'Μεγάλο')
            ->set('newOptions.' . $group->id . '.title_en', 'Large')
            ->set('newOptions.' . $group->id . '.price_delta', '2.50')
            ->call('addOption', $group->id)
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('karvali-toast');
        $option = ProductOption::firstOrFail();
        $this->assertEquals(2.50, (float) $option->price_delta);

        $component->set('optionForms.' . $option->id . '.price_delta', '3.00')
            ->call('updateOption', $option->id)
            ->assertHasNoErrors();
        $this->assertEquals(3.00, (float) $option->fresh()->price_delta);

        $component->set('groupForms.' . $group->id . '.title_el', 'Μέγεθος πίτσας')
            ->call('updateGroup', $group->id)
            ->assertHasNoErrors();
        $this->assertSame('Μέγεθος πίτσας', $group->fresh()->translate('el')->title);

        $component->call('deleteOption', $option->id)->assertHasNoErrors();
        $this->assertSame(0, ProductOption::count());
        $component->call('deleteGroup', $group->id)->assertHasNoErrors();
        $this->assertSame(0, ProductOptionGroup::count());
    }

    public function test_validation_errors_stay_inline_and_nothing_is_saved()
    {
        Livewire::actingAs($this->owner)
            ->test(ProductOptionsManager::class, ['productId' => $this->product->id])
            ->set('newGroup.title_el', '')
            ->set('newGroup.title_en', '')
            ->set('newGroup.selection_type', 'multiple')
            ->set('newGroup.min_select', 3)
            ->set('newGroup.max_select', 2)
            ->call('addGroup')
            ->assertHasErrors(['newGroup.title_el', 'newGroup.title_en']);
        $this->assertSame(0, ProductOptionGroup::count());
    }

    public function test_other_owner_and_admin_are_blocked_owner_can_manage()
    {
        Livewire::actingAs($this->otherOwner)
            ->test(ProductOptionsManager::class, ['productId' => $this->product->id])
            ->assertStatus(403);

        Livewire::actingAs($this->admin)
            ->test(ProductOptionsManager::class, ['productId' => $this->product->id])
            ->assertStatus(403);

        Livewire::actingAs($this->owner)
            ->test(ProductOptionsManager::class, ['productId' => $this->product->id])
            ->set('newGroup.title_el', 'Έξτρα')
            ->set('newGroup.title_en', 'Extras')
            ->call('addGroup')
            ->assertHasNoErrors();
        $this->assertSame(1, ProductOptionGroup::count());
    }

    public function test_apply_shop_template_creates_groups_and_options_once()
    {
        $component = Livewire::actingAs($this->owner)
            ->test(ProductOptionsManager::class, ['productId' => $this->product->id])
            ->call('applyTemplate', 'food')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('karvali-toast');
        $groups = ProductOptionGroup::count();
        $options = ProductOption::count();
        $this->assertGreaterThan(0, $groups);
        $this->assertGreaterThan(0, $options);

        $component->call('applyTemplate', 'food')->assertHasNoErrors();
        $this->assertSame($groups, ProductOptionGroup::count());
        $this->assertSame($options, ProductOption::count());
    }

    public function test_admin_manages_category_template_and_owner_is_blocked()
    {
        Livewire::actingAs($this->owner)
            ->test(CategoryOptionTemplateManager::class, ['productTypeId' => $this->productType->id])
            ->assertStatus(403);

        $component = Livewire::actingAs($this->admin)
            ->test(CategoryOptionTemplateManager::class, ['productTypeId' => $this->productType->id])
            ->set('newGroup.title_el', 'Ζύμη')
            ->set('newGroup.title_en', 'Dough')
            ->set('newGroup.selection_type', 'single')
            ->set('newGroup.is_required', true)
            ->call('addGroup')
            ->assertHasNoErrors()
            ->assertDispatchedBrowserEvent('karvali-toast');
        $group = ProductTypeOptionGroup::firstOrFail();

        $component->set('newOptions.' . $group->id . '.title_el', 'Λεπτή')
            ->set('newOptions.' . $group->id . '.title_en', 'Thin')
            ->call('addOption', $group->id)
            ->assertHasNoErrors();
        $option = ProductTypeOption::firstOrFail();

        $component->set('optionForms.' . $option->id . '.price_delta', '1.00')
            ->call('updateOption', $option->id)
            ->assertHasNoErrors();
        $this->assertEquals(1.00, (float) $option->fresh()->price_delta);

        $component->call('deleteOption', $option->id)->assertHasNoErrors();
        $component->call('deleteGroup', $group->id)->assertHasNoErrors();
        $this->assertSame(0, ProductTypeOption::count());
        $this->assertSame(0, ProductTypeOptionGroup::count());
    }

    public function test_options_pages_mount_livewire_managers()
    {
        $this->actingAs($this->owner)
            ->get('/owner/products/' . $this->product->id . '/options')
            ->assertOk()
            ->assertSee('wire:click="addGroup"', false);
        $this->actingAs($this->admin)
            ->get('/manage/products/' . $this->product->id . '/options')
            ->assertForbidden();
        $this->actingAs($this->admin)
            ->get('/manage/product-types/' . $this->productType->id . '/options')
            ->assertOk()
            ->assertSee('wire:click="addGroup"', false);
    }
}
