<?php
namespace Tests\Feature;

use App\Models\{AccommodationType, Plan, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** Regression guard for the whole-code unused-files cleanup. */
class UnusedCleanupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        foreach (['Super-Admin', 'Admin', 'Customer'] as $role) {
            Role::create(['name' => $role]);
        }
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function superAdmin(): User
    {
        $user = User::create([
            'fullname' => 'Super', 'username' => 'cleanupsuper',
            'email' => 'cleanupsuper@example.test', 'password' => self::passwordHash(),
        ]);
        $user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
        $user->assignRole('Super-Admin');

        return $user;
    }

    public function test_live_public_pages_still_work()
    {
        $this->get('/')->assertOk()->assertDontSee('home-buy-products', false)
            ->assertDontSee('buy-products-link', false)->assertDontSee(__('front.buy_products'))
            ->assertSee('data-live-search', false);
        $this->get('/markets')->assertOk()->assertDontSee('buy-products-link', false)
            ->assertDontSee('Buy products')->assertSee('How to buy');
        $this->get('/login')->assertOk()->assertSee(__('front.login'));
        $this->get('/customer/register')->assertOk()->assertSee(__('front.customer_register'));
        $this->get('/register')->assertOk()->assertSee(__('front.admin_register'));
    }

    public function test_deleted_feature_routes_are_404_not_500()
    {
        $this->get('/test')->assertNotFound();
        $this->post('/open-hours')->assertNotFound();

        $admin = $this->superAdmin();
        foreach (['/manage/albums', '/manage/photos'] as $url) {
            $this->actingAs($admin)->get($url)->assertNotFound();
        }
        foreach (['admin.albums.index', 'admin.photos.index'] as $name) {
            $this->assertFalse(Route::has($name), $name);
        }
        // Adverts + top partial restored by owner request: live for Super-Admin.
        $this->assertTrue(Route::has('admin.adverts.index'));
        $this->actingAs($admin)->get('/manage/adverts')->assertOk()->assertSee(__('panel.adverts'));
        $this->assertTrue(view()->exists('partials.top'));
        $this->assertTrue(view()->exists('home.advert'));
        $this->assertTrue(class_exists('App\\Models\\unused\\Advert'));
    }

    public function test_dashboard_assets_kept_and_old_theme_assets_deleted()
    {
        $kept = [
            'admin/bootstrap/css/bootstrap.min.css',
            'admin/bootstrap/js/bootstrap.min.js',
            'admin/bootstrap/fonts/glyphicons-halflings-regular.woff2',
            'admin/dist/css/AdminLTE.min.css',
            'admin/dist/css/skins/_all-skins.min.css',
            'admin/dist/img/boxed-bg.jpg',
            'admin/dist/img/user2-160x160.jpg',
            'admin/dist/js/app.min.js',
            'admin/plugins/jQuery/jquery-2.2.3.min.js',
            'admin/plugins/datatables/jquery.dataTables.min.js',
            'admin/plugins/datatables/dataTables.bootstrap.min.js',
            'admin/plugins/datatables/dataTables.bootstrap.css',
        ];
        foreach ($kept as $asset) {
            $this->assertFileExists(public_path($asset), $asset);
        }
        $this->assertDirectoryDoesNotExist(public_path('admin/plugins/ckeditor'));
        $this->assertDirectoryDoesNotExist(public_path('admin/plugins/CKEditor'));
        $this->assertFileDoesNotExist(public_path('admin/dist/css/skins/skin-blue.min.css'));
    }

    public function test_comebacksoon_page_is_kept()
    {
        $this->assertFileExists(base_path('comebacksoon/index.php'));
        $this->assertDirectoryExists(public_path('comebacksoon'));
        $this->assertFileExists(public_path('comebacksoon/assets/css/main.css'));
    }

    public function test_root_lang_kept_and_duplicate_resources_lang_deleted()
    {
        foreach (['el', 'en'] as $locale) {
            $front = require base_path("lang/{$locale}/front.php");
            $options = require base_path("lang/{$locale}/product_options.php");
            $this->assertArrayHasKey('buy_products', $front);
            $this->assertArrayHasKey('choose_ingredients', $front);
            $this->assertArrayHasKey('category_template', $options);
        }
        $this->assertDirectoryDoesNotExist(resource_path('lang'));
    }

    public function test_accommodation_type_policy_and_buttons_still_work()
    {
        $type = new AccommodationType();
        foreach (['el' => ['Δωμάτια', 'domatia'], 'en' => ['Rooms', 'rooms']] as $locale => [$title, $slug]) {
            $translation = $type->translateOrNew($locale);
            $translation->title = $title;
            $translation->slug = $slug;
        }
        $type->save();

        $this->actingAs($this->superAdmin())
            ->get('/manage/accommodation-types')->assertOk()
            ->assertSee(route('admin.accommodation-types.create'), false)
            ->assertSee(route('admin.accommodation-types.destroy', $type->id), false)
            ->assertSee(__('panel.delete'));
    }

    public function test_buy_flow_routes_and_views_still_exist()
    {
        foreach (['front.companies', 'front.company', 'cart.index', 'checkout.index'] as $name) {
            $this->assertTrue(Route::has($name), $name);
        }
        foreach ([
            'companies.index', 'companies.show', 'companies.partials.shop-menu',
            'partials.buy-steps', 'cart.cart', 'cart.partials.shop-groups',
        ] as $view) {
            $this->assertTrue(view()->exists($view), $view);
        }
        $this->get('/cart')->assertOk()->assertSee('Buy products');
    }

    public function test_deleted_classes_absent_and_live_unused_folder_classes_kept()
    {
        foreach ([
            'App\\Models\\unused\\Album',
            'App\\Models\\Category',
            'App\\Models\\Customer',
            'App\\Models\\Subscriber',
            'App\\Providers\\TelescopeServiceProvider',
            'App\\Http\\Controllers\\CategoryController',
            'App\\Policies\\CategoryPolicy',
        ] as $class) {
            $this->assertFalse(class_exists($class), $class);
        }
        $this->assertTrue(class_exists('App\\Http\\Controllers\\unused\\CalendarController'));
        $this->assertTrue(class_exists('App\\Models\\unused\\CompanyShift'));
        $this->assertTrue(class_exists('App\\Policies\\AccommodationTypePolicy'));
    }

    public function test_dead_configs_deleted_and_live_configs_kept()
    {
        foreach (['telescope', 'openai', 'breadcrumbs', 'laravel-share', 'laravel-page-speed', 'auto-translate', 'purifier'] as $config) {
            $this->assertFileDoesNotExist(config_path($config . '.php'), $config);
        }
        foreach (['app', 'auth', 'shop', 'booking', 'auto_translate', 'permission'] as $config) {
            $this->assertFileExists(config_path($config . '.php'), $config);
        }
    }
}
