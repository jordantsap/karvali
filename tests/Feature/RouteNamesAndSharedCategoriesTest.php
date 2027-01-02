<?php
namespace Tests\Feature;
use App\Models\{Amenity, Attribute, AttributeType, Event, Membership, Plan, Post, PostType,
    ProductType, Role, RoomType, User, Venue};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Http, Route};
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;
// Ευρήματα 9, 12, 13 (FULL-AUDIT-2026-12-30): ανύπαρκτα ονόματα διαδρομών
// (κυρίως χωρίς admin./front. πρόθεμα), κοινές κατηγορίες μόνο από Admin,
// σπασμένες front σελίδες posts/category και venue με εκδηλώσεις.
class RouteNamesAndSharedCategoriesTest extends TestCase {
    use RefreshDatabase;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Http::fake(); // auto-translate observer: ποτέ πραγματικό HTTP στα tests
        foreach (['Super-Admin','Admin','Customer','Blogger','Accommodation/Rooms Owner',
                  'Company/Products Owner','Venue/Events Owner','Group/Events Owner'] as $r) {
            Role::create(['name' => $r]);
        }
        Plan::create(['price' => 0, 'duration' => 30]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
    private function makeUser(string $name, string $role): User {
        $u = User::create(['fullname' => $name, 'username' => $name,
            'email' => $name . '@example.test', 'password' => self::passwordHash()]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now()->subDays(60), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }
    // Γεμίζει el+en ώστε να μη χρειαστεί auto-translate (HTTP) στα tests.
    private function translated($model, array $attrs) {
        foreach (['el', 'en'] as $locale) {
            foreach ($attrs as $key => $value) $model->translateOrNew($locale)->{$key} = $value;
        }
        $model->save();
        return $model;
    }

    public function test_every_route_name_used_in_live_code_exists() {
        $defined = [];
        foreach (Route::getRoutes() as $route) {
            if ($route->getName()) $defined[$route->getName()] = true;
        }
        $missing = [];
        foreach (['app', 'resources'] as $base) {
            $files = new \RecursiveIteratorIterator(
                new \RecursiveDirectoryIterator(base_path($base), \FilesystemIterator::SKIP_DOTS));
            foreach ($files as $file) {
                if (!$file->isFile() || substr($file->getFilename(), -4) !== '.php') continue;
                // Windows: backslashes στα paths, κανονικοποίηση σε '/'.
                $rel = ltrim(str_replace('\\', '/',
                    str_replace(base_path(), '', $file->getPathname())), '/');
                $text = file_get_contents($file->getPathname());
                $text = preg_replace('/\{\{--.*?--\}\}/s', '', $text); // blade σχόλια
                $text = preg_replace('/\/\*.*?\*\//s', '', $text);
                $lines = array_filter(explode("\n", $text),
                    fn ($line) => strpos(ltrim($line), '//') !== 0);
                $text = implode("\n", $lines);
                // route('x') και redirect()->route('x'), όχι $this->route('param')
                if (preg_match_all("/(?:(?<![\\w:>\$])route|redirect\(\)->route)\\s*\\(\\s*'([^']+)'/", $text, $m)) {
                    foreach ($m[1] as $name) {
                        if (!isset($defined[$name])) $missing[] = $rel . " -> route('" . $name . "')";
                    }
                }
                if (preg_match_all('/(?:(?<![\w:>$])route|redirect\(\)->route)\s*\(\s*"([^"]+)"/', $text, $m)) {
                    foreach ($m[1] as $name) {
                        if (!isset($defined[$name])) $missing[] = $rel . ' -> route("' . $name . '")';
                    }
                }
            }
        }
        $this->assertSame([], array_values(array_unique($missing)),
            "Ανύπαρκτα ονόματα διαδρομών:\n" . implode("\n", array_unique($missing)));
    }

    public function test_admin_save_redirects_to_existing_routes() {
        $admin = $this->makeUser('routeadmin', 'Admin');
        $this->actingAs($admin)->post('/manage/newsletters',
                ['name' => 'Test', 'email' => 'test@example.test'])
            ->assertRedirect(route('admin.newsletters.index'));
        $newsletter = \App\Models\Newsletter::first();
        $this->actingAs($admin)->put('/manage/newsletters/' . $newsletter->id,
                ['name' => 'Test2', 'email' => 'test2@example.test'])
            ->assertRedirect(route('admin.newsletters.index'));

        $type = $this->translated(new PostType(), ['title' => 'News', 'slug' => 'news-cat']);
        $this->actingAs($admin)->post('/manage/posts', [
                'title' => 'Hello Karvali', 'meta_description' => 'x', 'meta_keywords' => 'x',
                'post_type' => $type->id, 'description' => 'Body text', 'active' => 1])
            ->assertRedirect(route('admin.posts.index'));
    }

    public function test_shared_categories_write_is_admin_only() {
        $owner = $this->makeUser('catowner', 'Accommodation/Rooms Owner');
        $admin = $this->makeUser('catadmin', 'Admin');

        $amenity = $this->translated(new Amenity(), ['title' => 'Wifi', 'slug' => 'wifi']);
        $productType = $this->translated(new ProductType(), ['title' => 'Food', 'slug' => 'food']);
        $attributeType = AttributeType::create(['type' => 'text']);
        $attribute = new Attribute();
        $attribute->forceFill(['product_type_id' => $productType->id,
            'attribute_type_id' => $attributeType->id]);
        $this->translated($attribute, ['title' => 'Weight', 'slug' => 'weight']);
        $roomType = $this->translated(new RoomType(), ['title' => 'Double', 'slug' => 'double']);

        // Accommodation Owner βλέπει amenities/room-types read-only.
        // Product attributes είναι μόνο Super-Admin/Admin/Company Owner.
        $this->actingAs($owner)->get('/owner/amenities')->assertOk();
        $this->actingAs($owner)->get('/owner/attributes')->assertForbidden();
        $this->actingAs($owner)->get('/owner/room-types')->assertOk();
        $companyOwner = $this->makeUser('catcompany', 'Company/Products Owner');
        $this->actingAs($companyOwner)->get('/owner/attributes')->assertOk();
        $this->actingAs($companyOwner)->get('/owner/attributes/create')->assertOk();
        $this->actingAs($companyOwner)->delete('/owner/attributes/' . $attribute->id)->assertForbidden();
        $this->assertNotNull($attribute->fresh(), 'global attribute διαγράφηκε από company owner');
        foreach (['amenities' => $amenity, 'room-types' => $roomType] as $res => $model) {
            $this->actingAs($owner)->get('/owner/' . $res . '/create')->assertForbidden();
            $this->actingAs($owner)->delete('/owner/' . $res . '/' . $model->id)->assertForbidden();
            $this->assertNotNull($model->fresh(), $res . ' διαγράφηκε από owner');
        }
        $this->actingAs($owner)->post('/owner/amenities',
            ['el' => ['title' => 'X'], 'en' => ['title' => 'X']])->assertForbidden();

        // Ο Admin δημιουργεί και διαγράφει κανονικά.
        $this->actingAs($admin)->post('/owner/amenities',
                ['el' => ['title' => 'Parking'], 'en' => ['title' => 'Parking']])
            ->assertRedirect();
        $this->assertSame(2, Amenity::count());
        foreach (['amenities' => $amenity, 'attributes' => $attribute, 'room-types' => $roomType] as $res => $model) {
            $this->actingAs($admin)->delete('/owner/' . $res . '/' . $model->id)
                ->assertRedirect(route('owner.' . $res . '.index'));
            $this->assertNull($model->fresh(), $res . ' δεν διαγράφηκε από admin');
        }
    }

    public function test_front_posts_category_and_venue_with_events_render() {
        $type = $this->translated(new PostType(), ['title' => 'News', 'slug' => 'news-cat']);
        $author = $this->makeUser('postauthor', 'Blogger');
        $post = new Post();
        $post->forceFill(['active' => 1, 'post_type' => $type->id, 'user_id' => $author->id]);
        $this->translated($post, ['title' => 'Karvali News', 'slug' => 'karvali-news',
            'meta_description' => 'x', 'meta_keywords' => 'x', 'description' => 'Body']);
        $this->get('/news-cat/news-type')->assertOk()->assertSee('Karvali News');

        $owner = $this->makeUser('venueowner', 'Venue/Events Owner');
        $venue = new Venue();
        $venue->forceFill(['active' => 1, 'telephone' => '2510000000', 'user_id' => $owner->id]);
        $this->translated($venue, ['title' => 'Taverna', 'slug' => 'taverna',
            'meta_description' => 'x', 'meta_keywords' => 'x', 'description' => 'x', 'manager' => 'x']);
        $event = new Event();
        // events: start/end date+time, entrance, telephone NOT NULL χωρίς default.
        $event->forceFill(['active' => 1, 'venue_id' => $venue->id, 'user_id' => $owner->id,
            'start_date' => now()->addDay()->toDateString(), 'start_time' => '20:00',
            'end_date' => now()->addDay()->toDateString(), 'end_time' => '23:00',
            'entrance' => 'free', 'telephone' => '2510000000']);
        $this->translated($event, ['title' => 'Live Music', 'slug' => 'live-music',
            'manager' => 'x', 'meta_description' => 'x', 'meta_keywords' => 'x', 'description' => 'x']);
        $this->get('/venue/taverna')->assertOk()->assertSee('Taverna')->assertSee('Live Music');
    }
}
