<?php
namespace Tests\Feature;

use App\Models\{Company, Membership, Order, Plan, Product, ProductOption,
    ProductOptionGroup, Role, User};
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail};
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/**
 * Επιλογές προϊόντος τύπου e-food: ομάδες/επιλογές από owner, επικύρωση
 * required/min/max στον server, αρνητικό price_delta, snapshot στην
 * παραγγελία και ξεχωριστές γραμμές καλαθιού ανά επιλογές.
 */
class ProductOptionsTest extends TestCase
{
    use RefreshDatabase;

    private $owner; private $otherOwner; private $admin;
    private $company; private $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        // Καμία κλήση MyMemory στα τεστ: η γλώσσα που λείπει αντιγράφεται.
        config(['auto_translate.enabled' => false]);
        foreach (['Super-Admin', 'Admin', 'Company/Products Owner', 'Customer'] as $r) {
            Role::create(['name' => $r]);
        }
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Plan::create(['price' => 0, 'duration' => 30]);

        $this->owner = $this->makeUser('owner1', 'Company/Products Owner', true);
        $this->otherOwner = $this->makeUser('owner2', 'Company/Products Owner', true);
        $this->admin = $this->makeUser('admin1', 'Admin', false);

        $this->company = new Company();
        $this->company->forceFill(['user_id' => $this->owner->id,
            'email' => 'shop@example.test', 'active' => 1, 'delivery' => 'Yes']);
        foreach (['el' => 'Κατάστημα', 'en' => 'Shop'] as $locale => $title) {
            $t = $this->company->translateOrNew($locale);
            $t->title = $title; $t->slug = 'shop-' . $locale;
            $t->meta_description = $title; $t->meta_keywords = $title;
            $t->manager = 'Manager'; $t->description = $title;
        }
        $this->company->save();

        $this->product = $this->makeProduct('burger', 10, 10);
    }

    private function makeUser(string $username, string $role, bool $membership): User
    {
        $u = User::create(['fullname' => $username, 'username' => $username,
            'email' => $username . '@example.test', 'password' => self::passwordHash()]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($membership) {
            Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
                'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        }
        return $u;
    }

    private function makeProduct(string $slug, float $price, int $stock): Product
    {
        $p = new Product();
        $p->forceFill(['company_id' => $this->company->id, 'user_id' => $this->owner->id,
            'active' => 1, 'price' => $price, 'sku' => strtoupper($slug), 'stock' => $stock]);
        foreach (['el' => $slug . ' ελληνικά', 'en' => $slug . ' english'] as $locale => $title) {
            $t = $p->translateOrNew($locale);
            $t->title = $title; $t->slug = $slug . '-' . $locale;
            $t->meta_description = $title; $t->meta_keywords = $title;
            $t->description = $title;
        }
        $p->save();
        return $p;
    }

    private function makeGroup(array $attrs = [], string $el = 'Μέγεθος', string $en = 'Size'): ProductOptionGroup
    {
        $g = new ProductOptionGroup(array_merge([
            'product_id' => $this->product->id, 'selection_type' => 'single',
            'is_required' => true, 'min_select' => 1, 'max_select' => 1, 'active' => 1,
        ], $attrs));
        $g->translateOrNew('el')->title = $el;
        $g->translateOrNew('en')->title = $en;
        $g->save();
        return $g;
    }

    private function makeOption(ProductOptionGroup $group, float $delta,
        string $el, string $en, array $attrs = []): ProductOption
    {
        $o = new ProductOption(array_merge([
            'product_option_group_id' => $group->id, 'price_delta' => $delta, 'active' => 1,
        ], $attrs));
        $o->translateOrNew('el')->title = $el;
        $o->translateOrNew('en')->title = $en;
        $o->save();
        return $o;
    }

    private function checkout(array $extra = [])
    {
        return $this->post('/checkout', array_merge([
            'name' => 'Guest Buyer', 'email' => 'guest@example.test', 'phone' => '6900000000',
            'delivery_method' => 'pickup', 'payment_method' => 'cash_on_delivery',
        ], $extra));
    }

    // ---------- Owner CRUD + ιδιοκτησία ----------

    public function test_owner_creates_group_and_option_with_el_en_titles()
    {
        $this->actingAs($this->owner)
            ->post("/owner/products/{$this->product->id}/options/groups", [
                'title_el' => 'Μέγεθος', 'title_en' => 'Size',
                'selection_type' => 'single', 'is_required' => 1,
                'min_select' => 1, 'max_select' => 1, 'active' => 1,
            ])->assertSessionHasNoErrors();
        $group = ProductOptionGroup::first();
        $this->assertNotNull($group);
        $this->assertSame('Μέγεθος', $group->translate('el')->title);
        $this->assertSame('Size', $group->translate('en')->title);

        $this->actingAs($this->owner)
            ->post("/owner/products/{$this->product->id}/options/groups/{$group->id}/options", [
                'title_el' => 'Μικρό', 'title_en' => 'Small',
                'price_delta' => -2, 'active' => 1,
            ])->assertSessionHasNoErrors();
        $option = ProductOption::first();
        $this->assertEquals(-2, (float) $option->price_delta);
        $this->assertSame('Small', $option->translate('en')->title);

        // Επεξεργασία + διαγραφή επιλογής και ομάδας.
        $this->actingAs($this->owner)
            ->put("/owner/products/{$this->product->id}/options/{$option->id}", [
                'title_el' => 'Πολύ μικρό', 'title_en' => 'Extra small',
                'price_delta' => -3.5, 'active' => 1,
            ])->assertSessionHasNoErrors();
        $this->assertEquals(-3.5, (float) $option->fresh()->price_delta);
        $this->actingAs($this->owner)
            ->delete("/owner/products/{$this->product->id}/options/{$option->id}");
        $this->assertSame(0, ProductOption::count());
        $this->actingAs($this->owner)
            ->delete("/owner/products/{$this->product->id}/options/groups/{$group->id}");
        $this->assertSame(0, ProductOptionGroup::count());
    }

    public function test_other_owner_and_admin_cannot_manage_options()
    {
        $group = $this->makeGroup();
        $option = $this->makeOption($group, 1, 'Μεγάλο', 'Large');

        $this->actingAs($this->otherOwner)
            ->get("/owner/products/{$this->product->id}/options")->assertForbidden();
        $this->actingAs($this->otherOwner)
            ->post("/owner/products/{$this->product->id}/options/groups", [
                'title_el' => 'Χ', 'selection_type' => 'multiple',
            ])->assertForbidden();
        $this->actingAs($this->otherOwner)
            ->delete("/owner/products/{$this->product->id}/options/{$option->id}")
            ->assertForbidden();
        $this->assertSame(1, ProductOption::count());

        // Admin βλέπει προϊόν για έλεγχο, δεν αλλάζει επιλογές άλλου.
        $this->actingAs($this->admin)
            ->get("/manage/products/{$this->product->id}/options")->assertForbidden();
        $this->actingAs($this->admin)
            ->post("/manage/products/{$this->product->id}/options/groups", [
                'title_el' => 'Έξτρα', 'title_en' => 'Extras',
                'selection_type' => 'multiple', 'active' => 1,
            ])->assertForbidden();
        $this->assertSame(1, ProductOptionGroup::count());
    }

    public function test_group_min_cannot_exceed_max_and_single_forces_max_one()
    {
        $this->actingAs($this->owner)
            ->post("/owner/products/{$this->product->id}/options/groups", [
                'title_el' => 'Έξτρα', 'selection_type' => 'multiple',
                'min_select' => 3, 'max_select' => 2,
            ])->assertSessionHasErrors('min_select');
        $this->actingAs($this->owner)
            ->post("/owner/products/{$this->product->id}/options/groups", [
                'title_el' => 'Μέγεθος', 'selection_type' => 'single',
                'is_required' => 1, 'min_select' => 5, 'max_select' => 9,
            ])->assertSessionHasNoErrors();
        $group = ProductOptionGroup::first();
        $this->assertSame(1, (int) $group->max_select);
        $this->assertSame(1, (int) $group->min_select);
    }

    // ---------- Καλάθι: επικύρωση required/min/max ----------

    public function test_required_group_must_be_selected_to_add_to_cart()
    {
        $group = $this->makeGroup();
        $this->makeOption($group, 0, 'Κανονικό', 'Regular');

        // Χωρίς επιλογή (π.χ. γρήγορη προσθήκη από λίστα) απορρίπτεται.
        $this->post('/cart', ['id' => $this->product->id])
            ->assertSessionHasErrors('options');
        $this->assertSame(0, Cart::instance('default')->count());
    }

    public function test_min_and_max_selections_enforced()
    {
        $extras = $this->makeGroup(['selection_type' => 'multiple',
            'is_required' => false, 'min_select' => 1, 'max_select' => 2], 'Έξτρα', 'Extras');
        $a = $this->makeOption($extras, 1, 'Τυρί', 'Cheese');
        $b = $this->makeOption($extras, 1, 'Μπέικον', 'Bacon');
        $c = $this->makeOption($extras, 1, 'Αυγό', 'Egg');

        $this->post('/cart', ['id' => $this->product->id, 'options' => [$extras->id => []]])
            ->assertSessionHasErrors('options'); // κάτω από min=1
        $this->post('/cart', ['id' => $this->product->id,
            'options' => [$extras->id => [$a->id, $b->id, $c->id]]])
            ->assertSessionHasErrors('options'); // πάνω από max=2
        $this->post('/cart', ['id' => $this->product->id,
            'options' => [$extras->id => [$a->id, $b->id]]])
            ->assertSessionHasNoErrors();
        $this->assertSame(1, Cart::instance('default')->content()->count());
    }

    public function test_option_of_other_product_or_inactive_rejected()
    {
        $group = $this->makeGroup(['is_required' => false, 'min_select' => 0]);
        $inactive = $this->makeOption($group, 1, 'Κρυφό', 'Hidden', ['active' => 0]);

        $other = $this->makeProduct('pizza', 12, 5);
        $otherGroup = new ProductOptionGroup(['product_id' => $other->id,
            'selection_type' => 'multiple', 'active' => 1]);
        $otherGroup->translateOrNew('el')->title = 'Άλλη ομάδα';
        $otherGroup->translateOrNew('en')->title = 'Other group';
        $otherGroup->save();
        $foreign = $this->makeOption($otherGroup, 1, 'Ξένο', 'Foreign');

        $this->post('/cart', ['id' => $this->product->id, 'options' => [1 => [$inactive->id]]])
            ->assertSessionHasErrors('options');
        $this->post('/cart', ['id' => $this->product->id, 'options' => [1 => [$foreign->id]]])
            ->assertSessionHasErrors('options');
        $this->assertSame(0, Cart::instance('default')->count());
    }

    // ---------- Τιμές: αρνητικό delta, tampering, ξεχωριστές γραμμές ----------

    public function test_negative_delta_and_tampered_price_ignored()
    {
        Mail::fake();
        $group = $this->makeGroup();
        $small = $this->makeOption($group, -2, 'Μικρό', 'Small');

        // Ο πελάτης στέλνει και ψεύτικη τιμή 0.01: αγνοείται.
        $this->post('/cart', ['id' => $this->product->id, 'price' => 0.01,
            'title' => 'Hacked', 'quantity' => 2,
            'options' => [$group->id => $small->id], 'comment' => 'χωρίς κρεμμύδι'])
            ->assertSessionHasNoErrors();
        $item = Cart::instance('default')->content()->first();
        $this->assertEquals(8, (float) $item->price); // 10 - 2

        $this->checkout(['order_comment' => 'κουδούνι χαλασμένο'])
            ->assertRedirect(route('confirmation.index'));
        $order = Order::first();
        // 2 x 8 = 16, ΦΠΑ 24% = 3.84, παραλαβή 0 => 19.84
        $this->assertEquals(16, (float) $order->billing_subtotal);
        $this->assertEquals(3.84, (float) $order->billing_tax);
        $this->assertEquals(19.84, (float) $order->billing_total);
        $this->assertSame('κουδούνι χαλασμένο', $order->comment);
        $line = $order->lines->first();
        $this->assertEquals(8, (float) $line->price);
        $this->assertSame('χωρίς κρεμμύδι', $line->comment);
        $snapshot = $line->options->first();
        $this->assertSame('Μέγεθος', $snapshot->group_title_el);
        $this->assertSame('Size', $snapshot->group_title_en);
        $this->assertSame('Μικρό', $snapshot->option_title_el);
        $this->assertSame('Small', $snapshot->option_title_en);
        $this->assertEquals(-2, (float) $snapshot->price_delta);
    }

    public function test_unit_price_floors_at_zero()
    {
        $group = $this->makeGroup();
        $free = $this->makeOption($group, -50, 'Δωρεάν', 'Free');
        $this->post('/cart', ['id' => $this->product->id,
            'options' => [$group->id => $free->id]])->assertSessionHasNoErrors();
        $this->assertEquals(0, (float) Cart::instance('default')->content()->first()->price);
    }

    public function test_same_product_different_options_are_distinct_cart_lines()
    {
        $group = $this->makeGroup();
        $small = $this->makeOption($group, -2, 'Μικρό', 'Small');
        $large = $this->makeOption($group, 3, 'Μεγάλο', 'Large');

        $this->post('/cart', ['id' => $this->product->id, 'options' => [$group->id => $small->id]]);
        $this->post('/cart', ['id' => $this->product->id, 'options' => [$group->id => $large->id]]);
        // Ίδια επιλογή ξανά: συγχωνεύεται στην ίδια γραμμή (ποσότητα 2).
        $this->post('/cart', ['id' => $this->product->id, 'options' => [$group->id => $small->id]]);
        // Ίδια επιλογή αλλά άλλο σχόλιο: ξεχωριστή γραμμή.
        $this->post('/cart', ['id' => $this->product->id,
            'options' => [$group->id => $small->id], 'comment' => 'πικάντικο']);

        $content = Cart::instance('default')->content();
        $this->assertSame(3, $content->count());
        $this->assertSame(4, (int) $content->sum('qty'));
    }

    // ---------- Checkout: snapshot και επανεπικύρωση ----------

    public function test_snapshot_survives_option_edit_and_delete()
    {
        Mail::fake();
        $group = $this->makeGroup();
        $large = $this->makeOption($group, 3, 'Μεγάλο', 'Large');
        $this->post('/cart', ['id' => $this->product->id,
            'options' => [$group->id => $large->id]]);
        $this->checkout()->assertRedirect(route('confirmation.index'));

        // Αλλαγή τίτλου/τιμής και μετά διαγραφή επιλογής + ομάδας.
        $large->forceFill(['price_delta' => 99])->save();
        $large->translateOrNew('el')->title = 'Αλλαγμένο';
        $large->save();
        $group->delete();
        $this->assertSame(0, ProductOption::count());

        $line = Order::first()->lines->first();
        $this->assertEquals(13, (float) $line->price);
        $snapshot = $line->options->first();
        $this->assertNotNull($snapshot);
        $this->assertSame('Μεγάλο', $snapshot->option_title_el);
        $this->assertSame('Large', $snapshot->option_title_en);
        $this->assertEquals(3, (float) $snapshot->price_delta);
        $this->assertNull($snapshot->product_option_id);
    }

    public function test_checkout_revalidates_options_changed_after_cart()
    {
        Mail::fake();
        $group = $this->makeGroup();
        $large = $this->makeOption($group, 3, 'Μεγάλο', 'Large');
        $this->post('/cart', ['id' => $this->product->id,
            'options' => [$group->id => $large->id]]);

        // Η επιλογή απενεργοποιείται πριν το checkout: η παραγγελία κόβεται.
        $large->forceFill(['active' => 0])->save();
        $this->checkout()->assertSessionHasErrors('options');
        $this->assertSame(0, Order::count());
    }

    public function test_checkout_uses_current_delta_not_cart_session_price()
    {
        Mail::fake();
        $group = $this->makeGroup();
        $large = $this->makeOption($group, 3, 'Μεγάλο', 'Large');
        // Γραμμή καλαθιού με πειραγμένη τιμή session.
        // Υπογραφή πακέτου: add(id, name, qty, price, weight, options).
        Cart::instance('default')->add($this->product->id, 'x', 1, 0.01, 0,
            ['option_ids' => [$large->id], 'comment' => null])
            ->associate('App\Models\Product');
        $this->checkout()->assertRedirect(route('confirmation.index'));
        $order = Order::first();
        $this->assertEquals(13, (float) $order->billing_subtotal);
        $this->assertEquals(16.12, (float) $order->billing_total); // +24% ΦΠΑ
    }

    public function test_product_without_options_still_orders_normally()
    {
        Mail::fake();
        $this->post('/cart', ['id' => $this->product->id, 'quantity' => 1])
            ->assertSessionHasNoErrors();
        $this->checkout()->assertRedirect(route('confirmation.index'));
        $line = Order::first()->lines->first();
        $this->assertEquals(10, (float) $line->price);
        $this->assertSame(0, $line->options->count());
        $this->assertNull($line->comment);
    }

    public function test_stock_checked_across_lines_of_same_product()
    {
        Mail::fake();
        $this->product->forceFill(['stock' => 3])->save();
        $group = $this->makeGroup();
        $small = $this->makeOption($group, -2, 'Μικρό', 'Small');
        $large = $this->makeOption($group, 3, 'Μεγάλο', 'Large');
        $this->post('/cart', ['id' => $this->product->id, 'quantity' => 2,
            'options' => [$group->id => $small->id]]);
        $this->post('/cart', ['id' => $this->product->id, 'quantity' => 2,
            'options' => [$group->id => $large->id]]);
        // 2 + 2 > απόθεμα 3, παρότι κάθε γραμμή μόνη της χωράει.
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertSame(0, Order::count());
    }
}
