<?php
namespace Tests\Feature;
use App\Models\{Membership,Plan,User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;
class PackagesFrontTest extends TestCase{
 use RefreshDatabase;
 protected function setUp():void{parent::setUp();$this->withoutMiddleware(\App\Http\Middleware\Language::class);
  foreach(['Super-Admin','Admin','Company/Products Owner','Accommodation/Rooms Owner','Venue/Events Owner','Group/Events Owner','Blogger','Customer'] as $r)Role::create(['name'=>$r]);}
 private function plan($slug,$price,$active=true){$p=Plan::create(['price'=>$price,'yearly_price'=>$price*10,'duration'=>30,'commission_products'=>$slug==='free'?5:0,'commission_rooms'=>$slug==='free'?8:0,'limit_shops'=>1,'limit_products'=>10,'limit_rooms'=>2,'limit_events'=>2,'featured'=>$slug==='medium','grace_days'=>7,'is_active'=>$active,'payment_methods'=>['cash']]);
  foreach(['en','el'] as $l){$t=$p->translateOrNew($l);$t->name=ucfirst($slug);$t->slug=$l==='en'?$slug:$slug.'-el';$t->status='Active';$t->description='x';}$p->save();return $p;}
 private function user($name,$role){$u=User::create(['fullname'=>$name,'username'=>$name,'email'=>$name.'@example.test','password'=>self::passwordHash()]);$u->forceFill(['email_verified_at'=>now(),'active'=>1])->save();$u->assignRole($role);return $u;}
 public function test_homepage_and_pricing_page_use_super_admin_plan_settings(){
  $this->plan('free',0);$main=$this->plan('main',12.5);$this->plan('hidden',99,false);
  $this->get('/')->assertOk()->assertSee('12.50')->assertSee('/register/main')->assertDontSee('99.00');
  $this->get('/information-guides/advertisement-packages')->assertOk()->assertSee('12.50')->assertSee(__('packages.compare'),false);
  $main->update(['price'=>15]);$this->get('/')->assertOk()->assertSee('15.00');
 }
 public function test_register_page_preselects_and_honors_plan(){
  $this->plan('free',0);$main=$this->plan('main',10);
  $this->get('/register/main')->assertOk()->assertSee('name="plan_id"',false)->assertSee('value="'.$main->id.'"',false);
  $role=Role::where('name','Company/Products Owner')->first();
  $this->post('/register',['fullname'=>'Owner','username'=>'ownerplan','email'=>'ownerplan@example.test','password'=>'password123','password_confirmation'=>'password123','role'=>$role->id,'plan_id'=>$main->id,'membership_title'=>'free'])->assertRedirect(route('admin.dashboard'));
  $this->assertEquals($main->id,Membership::first()->plan_id);
 }
 public function test_membership_ui_and_create_links_per_role(){
  $plan=$this->plan('main',10);
  $cases=['Company/Products Owner'=>['/owner/companies/create','/owner/products/create'],'Accommodation/Rooms Owner'=>['/owner/accommodations/create','/owner/rooms/create'],'Venue/Events Owner'=>['/owner/venues/create','/owner/events/create'],'Group/Events Owner'=>['/owner/groups/create','/owner/clubevents/create'],'Blogger'=>['/manage/posts/create']];
  $i=0;foreach($cases as $role=>$links){$u=$this->user('create'.$i++,$role);Membership::create(['user_id'=>$u->id,'plan_id'=>$plan->id,'start_date'=>now(),'end_date'=>now()->addDays(30),'status'=>'active']);
   $r=$this->actingAs($u)->get('/manage/dashboard')->assertOk();foreach($links as $link)$r->assertSee($link);
   if($role!=='Blogger')$this->actingAs($u)->get('/manage/my-membership')->assertOk()->assertSee(__('panel.choose_renewal'),false);}
  $super=$this->user('superui','Super-Admin');$this->actingAs($super)->get('/manage/plan-settings')->assertOk()->assertSee(__('panel.unlimited_blank'),false);
  $admin=$this->user('adminui','Admin');$this->actingAs($admin)->get('/manage/memberships')->assertOk()->assertSee(__('panel.payments'),false)
   ->assertSee('name="plan_id"',false)->assertSee('value="'.$plan->id.'"',false)->assertSee('Main',false);
  $this->actingAs($admin)->get('/manage/memberships?plan_id='.$plan->id)->assertOk()->assertSee('Main',false);
 }
}
