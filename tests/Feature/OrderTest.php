<?php
namespace Tests\Feature;
use App\Mail\{OrderPlaced, OrderReceived};
use App\Models\{Company, Order, Product, User};
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail};
use Tests\TestCase;
class OrderTest extends TestCase {
    use RefreshDatabase;
    private $seller; private $companyA; private $companyB; private $productA; private $productB;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        $this->seller = User::create(['fullname' => 'Seller', 'username' => 'seller1',
            'email' => 'seller@example.test', 'password' => Hash::make('password123')]);
        $this->companyA = $this->makeCompany('shop-a', 'shopa@example.test');
        $this->companyB = $this->makeCompany('shop-b', 'shopb@example.test');
        $this->productA = $this->makeProduct($this->companyA, 'prod-a', 10, 5);
        $this->productB = $this->makeProduct($this->companyB, 'prod-b', 20, 3);
    }
    private function makeCompany(string $slug, string $email): Company {
        $c = new Company();
        $c->forceFill(['user_id' => $this->seller->id, 'email' => $email, 'active' => 1, 'delivery' => 'Yes']);
        $c->translateOrNew('el')->title = $slug;
        $c->translateOrNew('el')->slug = $slug;
        $c->translateOrNew('el')->meta_description = $slug;
        $c->translateOrNew('el')->meta_keywords = $slug;
        $c->translateOrNew('el')->manager = 'Manager';
        $c->translateOrNew('el')->description = $slug;
        $c->save();
        return $c;
    }
    private function makeProduct(Company $company, string $slug, float $price, int $stock): Product {
        $p = new Product();
        $p->forceFill(['company_id' => $company->id, 'user_id' => $this->seller->id,
            'active' => 1, 'price' => $price, 'sku' => strtoupper($slug), 'stock' => $stock]);
        $p->translateOrNew('el')->title = $slug;
        $p->translateOrNew('el')->slug = $slug;
        $p->translateOrNew('el')->meta_description = $slug;
        $p->translateOrNew('el')->meta_keywords = $slug;
        $p->translateOrNew('el')->description = $slug;
        $p->save();
        return $p;
    }
    private function addToCart(Product $p, int $qty, float $cartPrice = null): void {
        Cart::instance('default')->add($p->id, $p->title ?? 'Product', $qty, $cartPrice ?? $p->price)
            ->associate('App\Models\Product');
    }
    private function checkout(array $extra = []) {
        return $this->post('/checkout', array_merge([
            'name' => 'Guest Buyer', 'email' => 'guest@example.test', 'phone' => '6900000000',
            'delivery_method' => 'shipping', 'payment_method' => 'bank_transfer',
            'address' => 'Main 1', 'city' => 'Nea Karvali', 'postalcode' => '64006',
        ], $extra));
    }
    public function test_guest_checkout_splits_per_company_with_snapshot_vat_shipping() {
        Mail::fake();
        $this->addToCart($this->productA, 2);
        $this->addToCart($this->productB, 1);
        $this->checkout()->assertRedirect(route('confirmation.index'));
        $this->assertSame(2, Order::count());
        $a = Order::where('company_id', $this->companyA->id)->first();
        // 2x10=20, VAT 4.80, shipping 5 => 29.80
        $this->assertEquals(20, (float) $a->billing_subtotal);
        $this->assertEquals(4.8, (float) $a->billing_tax);
        $this->assertEquals(5, (float) $a->shipping_cost);
        $this->assertEquals(29.8, (float) $a->billing_total);
        $this->assertSame('Pending', $a->status);
        $this->assertNull($a->user_id);
        $line = $a->lines->first();
        $this->assertEquals(10, (float) $line->price);
        $this->assertSame('PROD-A', $line->sku);
        // Snapshot μένει μετά από αλλαγή τιμής.
        $this->productA->forceFill(['price' => 99])->save();
        $this->assertEquals(10, (float) $line->fresh()->price);
    }
    public function test_stock_decrements_and_oversell_blocked() {
        Mail::fake();
        $this->addToCart($this->productA, 2);
        $this->checkout();
        $this->assertSame(3, (int) $this->productA->fresh()->stock);
        Cart::instance('default')->destroy();
        $this->addToCart($this->productA, 4);
        $this->checkout()->assertSessionHasErrors('cart');
        $this->assertSame(1, Order::count());
        $this->assertSame(3, (int) $this->productA->fresh()->stock);
    }
    public function test_cart_price_tampering_ignored() {
        Mail::fake();
        $this->addToCart($this->productA, 1, 0.01);
        $this->checkout(['delivery_method' => 'pickup']);
        $order = Order::first();
        $this->assertEquals(10, (float) $order->billing_subtotal);
        $this->assertEquals(12.4, (float) $order->billing_total);
    }
    public function test_buyer_and_seller_emailed() {
        Mail::fake();
        $this->addToCart($this->productA, 1);
        $this->checkout();
        Mail::assertQueued(OrderPlaced::class);
        Mail::assertQueued(OrderReceived::class, fn ($m) => $m->hasTo('shopa@example.test'));
    }
    public function test_pickup_has_no_shipping_cost() {
        Mail::fake();
        $this->addToCart($this->productA, 1);
        $this->checkout(['delivery_method' => 'pickup', 'address' => null, 'city' => null, 'postalcode' => null]);
        $this->assertEquals(0, (float) Order::first()->shipping_cost);
    }
    public function test_honeypot_blocks_bot() {
        Mail::fake();
        $this->addToCart($this->productA, 1);
        $this->checkout(['website' => 'http://spam.example']);
        $this->assertSame(0, Order::count());
        Mail::assertNothingQueued();
    }
    public function test_new_product_stock_starts_at_one() {
        $product = new Product();
        $product->forceFill(['company_id' => $this->companyA->id, 'user_id' => $this->seller->id,
            'active' => 1, 'price' => 10, 'sku' => 'NEWSTOCK'])->save();
        $this->assertSame(1, (int) $product->fresh()->stock);
    }
    public function test_checkout_succeeds_when_mail_queue_fails() {
        $this->addToCart($this->productA, 1);
        Mail::shouldReceive('queue')->andThrow(new \RuntimeException('SMTP down'));
        $this->checkout()->assertRedirect(route('confirmation.index'));
        $this->assertSame(1, Order::count());
        $this->assertSame(4, (int) $this->productA->fresh()->stock);
        $this->assertSame(0, Cart::instance('default')->count());
    }
    public function test_jobs_and_failed_jobs_tables_exist() {
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('jobs'));
        $this->assertTrue(\Illuminate\Support\Facades\Schema::hasTable('failed_jobs'));
    }
}
