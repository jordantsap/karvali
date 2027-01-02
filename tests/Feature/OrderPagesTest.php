<?php
namespace Tests\Feature;
use App\Mail\OrderStatusChanged;
use App\Models\{Company, Membership, Order, OrderProduct, Plan, Product, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Hash, Mail};
use Tests\TestCase;
class OrderPagesTest extends TestCase {
    use RefreshDatabase;
    private $seller; private $otherSeller; private $customer; private $other; private $company; private $otherCompany; private $product;
    protected function setUp(): void {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        foreach (['Company/Products Owner', 'Customer', 'Super-Admin', 'Admin'] as $r) Role::create(['name' => $r]);
        Plan::create(['price' => 0, 'duration' => 30]);
        $this->seller = $this->makeUser('opseller', 'Company/Products Owner', true);
        $this->otherSeller = $this->makeUser('opother', 'Company/Products Owner', true);
        $this->customer = $this->makeUser('opcustomer', 'Customer');
        $this->other = $this->makeUser('opothercustomer', 'Customer');
        $this->company = $this->makeCompany($this->seller, 'op-shop-a');
        $this->otherCompany = $this->makeCompany($this->otherSeller, 'op-shop-b');
        $this->product = $this->makeProduct($this->company, 'op-prod-a', 10, 5);
    }
    private function makeUser(string $name, string $role, bool $membership = false): User {
        $u = User::create(['fullname' => $name, 'username' => $name, 'email' => $name.'@example.test', 'password' => self::passwordHash()]);
        $u->forceFill(['email_verified_at' => now()])->save();
        $u->assignRole($role);
        if ($membership) Membership::create(['user_id' => $u->id, 'plan_id' => Plan::first()->id,
            'start_date' => now(), 'end_date' => now()->addDays(30), 'status' => 'active']);
        return $u;
    }
    private function makeCompany(User $owner, string $slug): Company {
        $c = new Company();
        $c->forceFill(['user_id' => $owner->id, 'email' => $slug.'@example.test', 'active' => 1, 'delivery' => 'Yes']);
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
        $p->forceFill(['company_id' => $company->id, 'user_id' => $company->user_id,
            'active' => 1, 'price' => $price, 'sku' => strtoupper($slug), 'stock' => $stock]);
        $p->translateOrNew('el')->title = $slug;
        $p->translateOrNew('el')->slug = $slug;
        $p->translateOrNew('el')->meta_description = $slug;
        $p->translateOrNew('el')->meta_keywords = $slug;
        $p->translateOrNew('el')->description = $slug;
        $p->save();
        return $p;
    }
    private function makeOrder(Company $company, $userId = null, string $status = 'Pending', string $delivery = 'shipping', int $qty = 2): Order {
        $order = Order::create(['user_id' => $userId, 'company_id' => $company->id, 'status' => $status,
            'payment_method' => 'deposit_transfer', 'payment_status' => 'awaiting_transfer',
            'amount_paid' => 0, 'deposit_amount' => 9, 'delivery_method' => $delivery,
            'shipping_cost' => $delivery === 'shipping' ? 5 : 0,
            'billing_name' => 'Buyer '.($userId ?? 'guest'), 'billing_email' => 'buyer'.($userId ?? 'guest').'@example.test',
            'billing_phone' => '6900000000', 'billing_subtotal' => 20, 'billing_tax' => 4.8,
            'billing_total' => $delivery === 'shipping' ? 29.8 : 24.8]);
        OrderProduct::create(['order_id' => $order->id, 'product_id' => $this->product->id,
            'quantity' => $qty, 'price' => 10, 'title' => 'op-prod-a', 'sku' => 'OP-PROD-A']);
        return $order;
    }
    public function test_seller_sees_only_own_orders_and_filter_works() {
        $mine = $this->makeOrder($this->company, $this->customer->id);
        $theirs = $this->makeOrder($this->otherCompany, $this->customer->id, 'Confirmed');
        // assertSee αντί assertViewHas: η απόκριση δεν είναι View object εδώ.
        $this->actingAs($this->seller)->get('/owner/orders')->assertOk()
            ->assertSee('<td>'.$mine->id.'<br>', false)
            ->assertDontSee('<td>'.$theirs->id.'<br>', false);
        $this->actingAs($this->seller)->get('/owner/orders?status=Confirmed')->assertOk()
            ->assertDontSee('<td>'.$mine->id.'<br>', false);
        $this->actingAs($this->seller)->get('/owner/orders?search=buyer'.$this->customer->id)->assertOk()
            ->assertSee('<td>'.$mine->id.'<br>', false);
    }
    public function test_seller_status_flow_and_buyer_emailed() {
        Mail::fake();
        $order = $this->makeOrder($this->company, $this->customer->id);
        // Δεν πάει κατευθείαν Shipped από Pending.
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/ship')
            ->assertSessionHasErrors('status');
        $this->assertSame('Pending', $order->fresh()->status);
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/confirm');
        $this->assertSame('Confirmed', $order->fresh()->status);
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/ship');
        $this->assertSame('Shipped', $order->fresh()->status);
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/complete');
        $this->assertSame('Completed', $order->fresh()->status);
        Mail::assertQueued(OrderStatusChanged::class, fn ($m) => $m->hasTo('buyer'.$this->customer->id.'@example.test'));
    }
    public function test_seller_reject_restores_stock_and_other_seller_forbidden() {
        Mail::fake();
        $order = $this->makeOrder($this->company, $this->customer->id, 'Pending', 'shipping', 2);
        $this->product->forceFill(['stock' => 3])->save(); // σαν να μειώθηκε στην παραγγελία
        $this->actingAs($this->otherSeller)->post('/owner/orders/'.$order->id.'/reject')->assertForbidden();
        $this->assertSame('Pending', $order->fresh()->status);
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/reject');
        $this->assertSame('Rejected', $order->fresh()->status);
        $this->assertSame(5, (int) $this->product->fresh()->stock);
        // Δεύτερη απόρριψη δεν ξανανεβάζει απόθεμα.
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/reject')
            ->assertSessionHasErrors('status');
        $this->assertSame(5, (int) $this->product->fresh()->stock);
    }
    public function test_seller_mark_paid_deposit_then_full() {
        $order = $this->makeOrder($this->company, $this->customer->id);
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/mark-paid');
        $this->assertSame('deposit_paid', $order->fresh()->payment_status);
        $this->assertEquals(9, (float) $order->fresh()->amount_paid);
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/mark-paid');
        $this->assertSame('paid', $order->fresh()->payment_status);
        $this->assertEquals(29.8, (float) $order->fresh()->amount_paid);
    }
    public function test_my_orders_shows_only_own() {
        $mine = $this->makeOrder($this->company, $this->customer->id);
        $theirs = $this->makeOrder($this->company, $this->other->id);
        $this->get('/manage/my-orders')->assertRedirect();
        $this->actingAs($this->customer)->get('/my-orders')->assertRedirect('/manage/my-orders');
        $this->actingAs($this->customer)->get('/manage/my-orders')->assertOk()
            ->assertSee('content-wrapper', false)
            ->assertSee(__('panel.orders_i_placed'))->assertSee(__('panel.total_label').': '.trans_choice('panel.orders_i_placed_count', 1, ['count' => 1]))
            ->assertSee('<td>'.$mine->id.'<br>', false)
            ->assertDontSee('<td>'.$theirs->id.'<br>', false);
    }
    public function test_customer_cancels_pending_restores_stock_seller_emailed() {
        Mail::fake();
        $order = $this->makeOrder($this->company, $this->customer->id, 'Pending', 'shipping', 2);
        $this->product->forceFill(['stock' => 3])->save();
        $this->actingAs($this->customer)->post('/manage/my-orders/'.$order->id.'/cancel')
            ->assertSessionHas('message', fn ($m) => str_contains($m, 'Pending') && str_contains($m, 'Cancelled'));
        $this->assertSame('Cancelled', $order->fresh()->status);
        $this->assertSame(5, (int) $this->product->fresh()->stock);
        Mail::assertQueued(OrderStatusChanged::class, fn ($m) => $m->hasTo('op-shop-a@example.test'));
    }
    public function test_customer_cannot_cancel_others_or_confirmed_order() {
        Mail::fake();
        $others = $this->makeOrder($this->company, $this->other->id);
        $this->actingAs($this->customer)->post('/manage/my-orders/'.$others->id.'/cancel')->assertForbidden();
        $this->assertSame('Pending', $others->fresh()->status);
        $confirmed = $this->makeOrder($this->company, $this->customer->id, 'Confirmed');
        $this->actingAs($this->customer)->post('/manage/my-orders/'.$confirmed->id.'/cancel')
            ->assertSessionHasErrors('cancel');
        $this->assertSame('Confirmed', $confirmed->fresh()->status);
    }
    public function test_admin_sees_all_orders_customer_blocked() {
        Mail::fake();
        $first = $this->makeOrder($this->company, $this->customer->id);
        $second = $this->makeOrder($this->otherCompany, $this->other->id, 'Confirmed');
        $admin = $this->makeUser('opadmin', 'Admin');
        $this->actingAs($admin)->get('/manage/orders')->assertOk()
            ->assertSee('<td>'.$first->id.'<br>', false)
            ->assertSee('<td>'.$second->id.'<br>', false);
        $this->actingAs($this->customer)->get('/manage/orders')->assertForbidden();
        $this->actingAs($this->customer)->post('/manage/orders/'.$second->id.'/cancel')->assertForbidden();
        $this->actingAs($admin)->post('/manage/orders/'.$second->id.'/cancel');
        $this->assertSame('Cancelled', $second->fresh()->status);
    }
    public function test_order_status_change_succeeds_when_mail_fails() {
        $order = $this->makeOrder($this->company, $this->customer->id);
        Mail::shouldReceive('queue')->andThrow(new \RuntimeException('SMTP down'));
        $this->actingAs($this->seller)->post('/owner/orders/'.$order->id.'/confirm')
            ->assertRedirect();
        $this->assertSame('Confirmed', $order->fresh()->status);
    }
}
