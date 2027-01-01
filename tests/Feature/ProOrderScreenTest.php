<?php
namespace Tests\Feature;
use App\Models\{Company,Membership,Order,Plan,Product,Role,User};
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class ProOrderScreenTest extends TestCase {
 use RefreshDatabase; private $seller,$other,$company,$product,$order;
 protected function setUp():void{parent::setUp();$this->withoutMiddleware(\App\Http\Middleware\Language::class);
  Role::create(['name'=>'Company/Products Owner']);Plan::create(['price'=>0,'duration'=>30]);
  $this->seller=$this->user('pros');$this->other=$this->user('proo');
  $this->company=$this->company($this->seller,'pro-shop');$this->product=$this->product($this->company);
  $this->order=Order::create(['company_id'=>$this->company->id,'status'=>'Pending','payment_method'=>'cash_on_delivery','payment_status'=>'pay_on_delivery','delivery_method'=>'pickup','billing_name'=>'Nikos','billing_email'=>'n@example.test','billing_phone'=>'690','billing_subtotal'=>10,'billing_tax'=>2.4,'billing_total'=>12.4]);}
 private function user($n){$u=User::create(['fullname'=>$n,'username'=>$n,'email'=>$n.'@example.test','password'=>self::passwordHash()]);$u->forceFill(['email_verified_at'=>now()])->save();$u->assignRole('Company/Products Owner');Membership::create(['user_id'=>$u->id,'plan_id'=>Plan::first()->id,'start_date'=>now(),'end_date'=>now()->addDays(30),'status'=>'active']);return $u;}
 private function company($o,$slug){$c=new Company();$c->forceFill(['user_id'=>$o->id,'email'=>$slug.'@example.test','active'=>1,'delivery'=>'Yes']);foreach(['title','slug','meta_description','meta_keywords','manager','description'] as $f)$c->translateOrNew('el')->$f=$slug;$c->save();return $c;}
 private function product($c){$p=new Product();$p->forceFill(['company_id'=>$c->id,'user_id'=>$c->user_id,'active'=>1,'price'=>10,'sku'=>'PRO1','stock'=>5]);foreach(['title','slug','meta_description','meta_keywords','description'] as $f)$p->translateOrNew('el')->$f='pro-prod';$p->save();return $p;}
 public function test_screen_poll_accept_prep_and_ownership(){
  $this->actingAs($this->seller)->get('/owner/pro-orders')->assertOk()->assertSee('#'.$this->order->id)->assertSee('skin-purple')->assertSee('content-wrapper')->assertDontSee('background:#111');
  $this->actingAs($this->seller)->getJson('/owner/pro-orders/poll?after=0')->assertOk()->assertJsonPath('pending',1);
  $this->actingAs($this->other)->post('/owner/pro-orders/'.$this->order->id.'/accept',['prep_minutes'=>25])->assertForbidden();
  $this->actingAs($this->seller)->post('/owner/pro-orders/'.$this->order->id.'/accept',['prep_minutes'=>25])->assertRedirect();
  $this->order->refresh();$this->assertSame('Confirmed',$this->order->status);$this->assertSame(25,(int)$this->order->prep_minutes);$this->assertNotNull($this->order->estimated_ready_at);}
 public function test_print_settings_soldout_and_csv(){
  $this->actingAs($this->seller)->get('/owner/pro-orders/'.$this->order->id.'/print')->assertOk()->assertSee('12.40');
  $this->actingAs($this->seller)->put('/owner/pro-orders/companies/'.$this->company->id.'/settings',['orders_open'=>0,'minimum_order'=>15,'delivery_minutes'=>45])->assertRedirect();
  $this->company->refresh();$this->assertFalse((bool)$this->company->orders_open);$this->assertEquals(15,(float)$this->company->minimum_order);
  $this->actingAs($this->seller)->post('/owner/pro-orders/products/'.$this->product->id.'/sold-out')->assertRedirect();$this->assertTrue((bool)$this->product->fresh()->sold_out);
  $r=$this->actingAs($this->seller)->get('/owner/pro-orders/report');$r->assertOk();$this->assertStringContainsString('Nikos',$r->streamedContent());}
 public function test_checkout_blocked_closed_soldout_minimum(){
  $payload=['name'=>'N','email'=>'n@example.test','phone'=>'690','delivery_method'=>'pickup','payment_method'=>'cash_on_delivery'];
  $this->company->forceFill(['orders_open'=>0])->save();Cart::instance('default')->add($this->product->id,'x',1,10,0,[]);
  $this->post('/checkout',$payload)->assertSessionHasErrors('cart');Cart::instance('default')->destroy();
  $this->company->forceFill(['orders_open'=>1,'minimum_order'=>50])->save();Cart::instance('default')->add($this->product->id,'x',1,10,0,[]);
  $this->post('/checkout',$payload)->assertSessionHasErrors('cart');Cart::instance('default')->destroy();
  $this->company->forceFill(['minimum_order'=>0])->save();$this->product->forceFill(['sold_out'=>1])->save();Cart::instance('default')->add($this->product->id,'x',1,10,0,[]);
  $this->post('/checkout',$payload)->assertSessionHasErrors('cart');}
}
