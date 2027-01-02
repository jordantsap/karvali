<?php
namespace Tests\Feature;

use App\Models\{Company, CompanyType, Membership, Plan, Product, ProductType, Role, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

/** Front buy-flow demo: Buy link, 3 steps, sticky buy, grouped cart. */
class BuyFlowFrontTest extends TestCase
{
    use RefreshDatabase;
    private $company; private $product;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutMiddleware(\App\Http\Middleware\Language::class);
        config(['auto_translate.enabled' => false]);
        foreach (['Super-Admin','Admin','Company/Products Owner','Customer'] as $r) Role::create(['name'=>$r]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        Plan::create(['price'=>0,'duration'=>30]);
        $owner = User::create(['fullname'=>'owner','username'=>'buyowner','email'=>'buyowner@example.test','password'=>self::passwordHash()]);
        $owner->assignRole('Company/Products Owner');
        Membership::create(['user_id'=>$owner->id,'plan_id'=>Plan::first()->id,'start_date'=>now(),'end_date'=>now()->addDays(30),'status'=>'active']);

        $ct = new CompanyType();
        foreach (['el'=>['Φαγητό','food-el'],'en'=>['Food shop','food-en']] as $loc=>[$t,$s]) {
            $ct->translateOrNew($loc)->title=$t; $ct->translateOrNew($loc)->slug=$s;
        } $ct->save();

        $this->company = new Company();
        $this->company->forceFill(['user_id'=>$owner->id,'company_type'=>$ct->id,'email'=>'shop@example.test','active'=>1,'delivery'=>'Yes','orders_open'=>1,'delivery_minutes'=>45,'minimum_order'=>10]);
        foreach (['el'=>'Σαντουιτσάδικο','en'=>'Sandwich Shop'] as $loc=>$t) {
            $tr=$this->company->translateOrNew($loc); $tr->title=$t; $tr->slug='sandwich-shop-'.$loc;
            $tr->meta_description=$t; $tr->meta_keywords=$t; $tr->manager='Manager'; $tr->description=$t;
        } $this->company->save();

        $pt = new ProductType();
        foreach (['el'=>['Σάντουιτς','sandwiches-el'],'en'=>['Sandwiches','sandwiches-en']] as $loc=>[$t,$s]) {
            $pt->translateOrNew($loc)->title=$t; $pt->translateOrNew($loc)->slug=$s;
        } $pt->save();

        $this->product = new Product();
        $this->product->forceFill(['company_id'=>$this->company->id,'user_id'=>$owner->id,'product_type'=>$pt->id,'active'=>1,'price'=>5,'sku'=>'CLUB','stock'=>10]);
        foreach (['el','en'] as $loc) {
            $tr=$this->product->translateOrNew($loc); $tr->title='club-sandwich '.$loc; $tr->slug='club-sandwich-'.$loc;
            $tr->meta_description='club'; $tr->meta_keywords='club'; $tr->description='club';
        } $this->product->save();
    }

    public function test_guest_sees_how_to_buy_steps_on_markets_without_duplicate_buy_link()
    {
        $this->get('/markets')->assertOk()
            ->assertDontSee('Buy products')->assertDontSee('buy-products-link', false)
            ->assertSee('How to buy')->assertSee('Step 1')->assertSee('Choose a shop')
            ->assertSee('Step 2')->assertSee('Choose product and ingredients')
            ->assertSee('Step 3')->assertSee('Cart and checkout');
    }

    public function test_product_page_has_sticky_buy_bar()
    {
        $this->get('/club-sandwich-en/product')->assertOk()
            ->assertSee('sticky-buy-bar', false)->assertSee('data-option-total', false);
    }

    public function test_empty_cart_shows_buy_products_link()
    {
        $this->get('/cart')->assertOk()
            ->assertSee('empty-cart', false)->assertSee('Your cart is empty')
            ->assertSee('Buy products');
    }

    public function test_cart_grouped_by_shop_minimum_missing_and_checkout_button()
    {
        $this->post('/cart', ['id'=>$this->product->id,'quantity'=>1])->assertSessionHasNoErrors();
        $this->get('/cart')->assertOk()
            ->assertSee('cart-shop-groups', false)->assertSee('Sandwich Shop')
            ->assertSee('Shop subtotal')->assertSee('5.00')
            ->assertSee('You need 5.00 € more for the minimum order')
            ->assertSee('Continue to checkout')->assertSee('go-checkout', false)
            ->assertSee('Step 1')->assertSee('Step 2')->assertSee('Order details');
    }
}
