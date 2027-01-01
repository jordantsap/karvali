<?php
namespace Tests\Feature;

use App\Models\{Company, Membership, Plan, Product, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExactChangeNotificationTest extends TestCase
{
    use RefreshDatabase;
    private $owner; private $company; private $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        Role::create(['name' => 'Company/Products Owner']);
        Plan::create(['price' => 0, 'duration' => 30]);
        $this->owner = User::create(['fullname' => 'Owner', 'username' => 'notifyowner',
            'email' => 'notify@example.test', 'password' => self::passwordHash()]);
        $this->owner->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
        $this->owner->assignRole('Company/Products Owner');
        Membership::create(['user_id' => $this->owner->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);

        $this->company = new Company();
        $this->company->forceFill(['user_id' => $this->owner->id,
            'email' => 'shop@example.test', 'active' => 1, 'delivery' => 'Yes',
            'orders_open' => 1, 'minimum_order' => 0, 'delivery_minutes' => 30]);
        foreach (['el' => 'Πιτσαρία', 'en' => 'Pizza Shop'] as $locale => $title) {
            $t = $this->company->translateOrNew($locale);
            $t->title = $title; $t->slug = 'notify-shop-' . $locale;
            $t->meta_description = $title; $t->meta_keywords = $title;
            $t->manager = 'Manager'; $t->description = $title;
        }
        $this->company->save();

        $this->product = new Product();
        $this->product->forceFill(['company_id' => $this->company->id,
            'user_id' => $this->owner->id, 'active' => 1, 'price' => 8,
            'stock' => 10, 'sku' => 'PIZZA-N']);
        foreach (['el' => 'Πίτσα', 'en' => 'Pizza'] as $locale => $title) {
            $t = $this->product->translateOrNew($locale);
            $t->title = $title; $t->slug = 'notify-pizza-' . $locale;
            $t->meta_description = $title; $t->meta_keywords = $title;
            $t->description = $title;
        }
        $this->product->save();
    }

    public function test_product_update_message_lists_exact_old_to_new_values_el()
    {
        app()->setLocale('el');
        $this->actingAs($this->owner)
            ->put('/owner/products/' . $this->product->id, [
                'price' => 9, 'stock' => 12, 'active' => 1, 'sku' => 'PIZZA-N',
                'company_id' => $this->company->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'Πίτσα') && str_contains($m, 'τιμή 8.00€ → 9.00€')
                && str_contains($m, 'απόθεμα 10 → 12'));
    }

    public function test_product_update_message_english()
    {
        app()->setLocale('en');
        $this->actingAs($this->owner)
            ->put('/owner/products/' . $this->product->id, [
                'price' => 9.5, 'stock' => 10, 'active' => 1, 'sku' => 'PIZZA-N',
                'company_id' => $this->company->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'Changed product "Pizza"')
                && str_contains($m, 'price 8.00€ → 9.50€'));
    }

    public function test_product_create_message_is_exact()
    {
        app()->setLocale('en');
        $this->actingAs($this->owner)->post('/owner/products', [
            'active' => 1, 'sku' => 'NEW-1', 'price' => 5, 'stock' => 3,
            'company_id' => $this->company->id, 'apply_category_template' => 0,
            'el' => ['title' => 'Νέο', 'meta_description' => 'Νέο',
                'meta_keywords' => 'νέο', 'description' => 'Νέο'],
            'en' => ['title' => 'New Product', 'meta_description' => 'New',
                'meta_keywords' => 'new', 'description' => 'New'],
        ])->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'Created product') && str_contains($m, 'price 5.00€')
                && str_contains($m, 'stock 3'));
    }

    public function test_product_delete_message_names_deleted_product()
    {
        app()->setLocale('en');
        $this->actingAs($this->owner)
            ->delete('/owner/products/' . $this->product->id)
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'Deleted product "Pizza"'));
        $this->assertDatabaseMissing('products', ['id' => $this->product->id]);
    }

    public function test_no_change_save_says_no_changes()
    {
        app()->setLocale('en');
        $this->actingAs($this->owner)
            ->put('/owner/products/' . $this->product->id, [
                'price' => 8, 'stock' => 10, 'active' => 1, 'sku' => 'PIZZA-N',
                'company_id' => $this->company->id,
            ])
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'No changes were made to product "Pizza"'))
            ->assertSessionHas('alert-type', 'info');
    }

    public function test_pro_order_settings_message_lists_exact_settings()
    {
        app()->setLocale('en');
        $this->actingAs($this->owner)
            ->put('/owner/pro-orders/companies/' . $this->company->id . '/settings', [
                'orders_open' => 0, 'minimum_order' => 15, 'delivery_minutes' => 45,
            ])
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'open for orders yes → no')
                && str_contains($m, 'minimum order 0.00€ → 15.00€')
                && str_contains($m, 'delivery minutes 30 → 45'));
    }

    public function test_password_change_message_never_leaks_password()
    {
        app()->setLocale('en');
        // passwordHash() in TestCase corresponds to password123.
        $this->actingAs($this->owner)
            ->put('/manage/profile/password', [
                'current_password' => 'password123',
                'password' => 'brandnewpass1',
                'password_confirmation' => 'brandnewpass1',
            ])
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                $m === 'Password changed.' && !str_contains($m, 'brandnewpass1'));
    }

    public function test_company_update_via_pro_settings_and_sold_out_exact()
    {
        app()->setLocale('el');
        $this->actingAs($this->owner)
            ->post('/owner/pro-orders/products/' . $this->product->id . '/sold-out')
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'Πίτσα') && str_contains($m, 'εξαντλημένο όχι → ναι'));
    }

    public function test_exact_toast_is_centered_in_dashboard_and_front_not_corner()
    {
        $partial = file_get_contents(resource_path('views/partials/centered-toast.blade.php'));
        $dashboard = file_get_contents(resource_path('views/admin/layouts/app.blade.php'));
        $front = file_get_contents(resource_path('views/partials/footer.blade.php'));
        $this->assertStringContainsString('toast-center-center', $partial);
        $this->assertStringContainsString('top:50%', $partial);
        $this->assertStringContainsString('left:50%', $partial);
        $this->assertStringContainsString('translate(-50%,-50%)', $partial);
        $this->assertStringContainsString('karvali-toast', $partial);
        $this->assertStringContainsString('partials.centered-toast', $dashboard);
        $this->assertStringContainsString('partials.centered-toast', $front);
        $this->assertStringNotContainsString('toast-bottom-left', $partial . $dashboard . $front);
    }
}
