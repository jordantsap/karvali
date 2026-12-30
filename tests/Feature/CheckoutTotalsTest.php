<?php
namespace Tests\Feature;
use App\Models\{Company, Order, Product, User};
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Http, Mail};
use Tests\TestCase;
// Εύρημα 15: σύνολα εμφάνισης checkout != χρέωσης (session χωρίς αποστολή).
class CheckoutTotalsTest extends TestCase {
    use RefreshDatabase;
    private $seller; private $companyA; private $companyB; private $productA; private $productB;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        Http::fake();
        $this->seller = User::create(['fullname' => 'Seller', 'username' => 'seller9',
            'email' => 'seller9@example.test', 'password' => Hash::make('password123')]);
        $this->companyA = $this->makeCompany('shop-a9', 'shopa9@example.test');
        $this->companyB = $this->makeCompany('shop-b9', 'shopb9@example.test');
        $this->productA = $this->makeProduct($this->companyA, 'prod-a9', 10, 5);
        $this->productB = $this->makeProduct($this->companyB, 'prod-b9', 20, 3);
    }
    private function makeCompany(string $slug, string $email): Company {
        $c = new Company();
        $c->forceFill(['user_id' => $this->seller->id, 'email' => $email, 'active' => 1, 'delivery' => 'Yes']);
        foreach (['el', 'en'] as $locale) {
            $c->translateOrNew($locale)->title = $slug;
            $c->translateOrNew($locale)->slug = $slug;
            $c->translateOrNew($locale)->meta_description = $slug;
            $c->translateOrNew($locale)->meta_keywords = $slug;
            $c->translateOrNew($locale)->manager = 'Manager';
            $c->translateOrNew($locale)->description = $slug;
        }
        $c->save();
        return $c;
    }
    private function makeProduct(Company $company, string $slug, float $price, int $stock): Product {
        $p = new Product();
        $p->forceFill(['company_id' => $company->id, 'user_id' => $this->seller->id,
            'active' => 1, 'price' => $price, 'sku' => strtoupper($slug), 'stock' => $stock]);
        foreach (['el', 'en'] as $locale) {
            $p->translateOrNew($locale)->title = $slug;
            $p->translateOrNew($locale)->slug = $slug;
            $p->translateOrNew($locale)->meta_description = $slug;
            $p->translateOrNew($locale)->meta_keywords = $slug;
            $p->translateOrNew($locale)->description = $slug;
        }
        $p->save();
        return $p;
    }
    public function test_checkout_display_totals_match_charged_order_totals() {
        Mail::fake();
        // Πειραγμένη τιμή session: η εμφάνιση πρέπει να δείχνει τιμές βάσης.
        Cart::instance('default')->add($this->productA->id, 'A', 2, 0.01)->associate('App\\Models\\Product');
        Cart::instance('default')->add($this->productB->id, 'B', 1, 0.01)->associate('App\\Models\\Product');

        // 2 εταιρείες: υποσύνολο 40, ΦΠΑ 24% = 9.60, αποστολή 5+5 = 10,
        // σύνολο 59.60, προκαταβολή 30% ανά παραγγελία = 8.94+8.94 = 17.88.
        $this->get('/checkout?delivery_method=shipping&payment_method=deposit_transfer')
            ->assertOk()
            ->assertSee('40.00')->assertSee('9.60')->assertSee('10.00')
            ->assertSee('59.60')->assertSee('17.88');

        // Παραλαβή: αποστολή 0, σύνολο 49.60.
        $this->get('/checkout?delivery_method=pickup')->assertOk()->assertSee('49.60');

        $this->post('/checkout', [
            'name' => 'Guest Buyer', 'email' => 'guest9@example.test', 'phone' => '6900000000',
            'delivery_method' => 'shipping', 'payment_method' => 'deposit_transfer',
            'address' => 'Main 1', 'city' => 'Nea Karvali', 'postalcode' => '64006',
        ])->assertRedirect(route('confirmation.index'));

        $this->assertSame(2, Order::count());
        $this->assertEquals(40, (float) Order::sum('billing_subtotal'));
        $this->assertEquals(9.6, (float) Order::sum('billing_tax'));
        $this->assertEquals(10, (float) Order::sum('shipping_cost'));
        $this->assertEquals(59.6, (float) Order::sum('billing_total'));
        $this->assertEquals(17.88, (float) Order::sum('deposit_amount'));
    }
}
