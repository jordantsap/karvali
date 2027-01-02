<?php namespace Tests\Feature;
use App\Models\{Membership,Payment,Plan,User}; use Illuminate\Foundation\Testing\RefreshDatabase; use Spatie\Permission\Models\Role; use Tests\TestCase;
class MembershipPricingTest extends TestCase{use RefreshDatabase;
 protected function setUp():void{parent::setUp();$this->withoutMiddleware(\App\Http\Middleware\Language::class);foreach(['Super-Admin','Admin','Company/Products Owner','Accommodation/Rooms Owner','Venue/Events Owner','Group/Events Owner','Blogger','Customer'] as $r)Role::create(['name'=>$r]);}
 private function user($role){static $n=0;$n++;$u=User::create(['fullname'=>'User'.$n,'username'=>'user'.$n,'email'=>'user'.$n.'@example.test','password'=>self::passwordHash()]);$u->forceFill(['email_verified_at'=>now(),'active'=>1])->save();$u->assignRole($role);return $u;}
 private function plan($slug='main',$price=10){$p=Plan::create(['price'=>$price,'yearly_price'=>$price*10,'duration'=>30,'commission_products'=>$slug==='free'?5:0,'commission_rooms'=>$slug==='free'?8:0,'grace_days'=>7,'is_active'=>true,'payment_methods'=>['cash']]);foreach(['en','el'] as $l){$t=$p->translateOrNew($l);$t->name=ucfirst($slug);$t->slug=$l==='en'?$slug:$slug.'-el';$t->status='Active';$t->description='x';}$p->save();return $p;}
 public function test_super_admin_pricing_only_and_update(){$p=$this->plan();$this->actingAs($this->user('Admin'))->get('/manage/plan-settings')->assertForbidden();$this->actingAs($this->user('Super-Admin'))->put('/manage/plan-settings',['plans'=>[$p->id=>['price'=>12,'yearly_price'=>120,'duration'=>30,'commission_products'=>0,'commission_rooms'=>0,'is_active'=>1,'payment_methods'=>['cash']]]])->assertRedirect();$this->assertEquals(12,$p->fresh()->price);}
 public function test_group_manager_menu_create_links(){$u=$this->user('Group/Events Owner');Membership::create(['user_id'=>$u->id,'plan_id'=>$this->plan()->id,'start_date'=>now(),'end_date'=>now()->addDays(30),'status'=>'active']);$this->actingAs($u)->get('/manage/dashboard')->assertOk()->assertSee('/owner/groups')->assertSee('/owner/groups/create')->assertSee('/owner/clubevents')->assertSee('/owner/clubevents/create');}
 public function test_renew_paid_pending_then_admin_confirm_extends(){$p=$this->plan();$u=$this->user('Company/Products Owner');$this->actingAs($u)->post('/manage/my-membership/renew',['plan_id'=>$p->id,'billing_period'=>'monthly','payment_method'=>'cash'])->assertRedirect();$pay=Payment::first();$this->assertEquals('pending',$pay->status);$this->actingAs($this->user('Admin'))->post('/manage/membership-payments/'.$pay->id.'/confirm')->assertRedirect();$this->assertEquals('paid',$pay->fresh()->status);$this->assertTrue(Membership::first()->end_date->isFuture());}
 public function test_expired_owner_redirects_renewal_not_home(){$u=$this->user('Group/Events Owner');Membership::create(['user_id'=>$u->id,'plan_id'=>$this->plan()->id,'start_date'=>now()->subDays(40),'end_date'=>now()->subDay(),'status'=>'active']);$this->actingAs($u)->get('/owner/groups')->assertRedirect(route('admin.my-membership'));}
 public function test_my_membership_details_cancel_auto_renew_and_invoice(){$p=$this->plan();$p->update(['limit_products'=>50]);$u=$this->user('Company/Products Owner');$m=Membership::create(['user_id'=>$u->id,'plan_id'=>$p->id,'start_date'=>now()->subDays(5),'end_date'=>now()->addDays(25),'status'=>'active','billing_period'=>'monthly','price_snapshot'=>10]);$pay=Payment::create(['user_id'=>$u->id,'membership_id'=>$m->id,'amount'=>10,'payment_date'=>now()->subDays(5),'method'=>'cash','status'=>'pending']);$this->actingAs($u)->get('/manage/my-membership')->assertOk()->assertSee(__('panel.payment_history'),false)->assertSee(__('panel.next_billing'),false)->assertSee(__('panel.limits_usage'),false)->assertSee('10.00',false);$this->actingAs($u)->post('/manage/my-membership/auto-renew',['auto_renew'=>1])->assertRedirect();$this->assertTrue((bool)$m->fresh()->auto_renew);$this->actingAs($u)->post('/manage/my-membership/cancel')->assertRedirect();$this->assertNotNull($m->fresh()->cancelled_at);$this->assertFalse((bool)$m->fresh()->auto_renew);$this->actingAs($this->user('Admin'))->post('/manage/membership-payments/'.$pay->id.'/confirm')->assertRedirect();$this->assertNotEmpty($pay->fresh()->invoice_number);}

 public function test_super_admin_plan_settings_complete_fields(){
  $p=$this->plan();
  $this->actingAs($this->user('Super-Admin'))->get('/manage/plan-settings')->assertOk()
   ->assertSee(__('panel.plan_name_el'),false)->assertSee(__('panel.badge_text'),false)
   ->assertSee(__('panel.trial_days'),false)->assertSee(__('panel.setup_fee'),false)
   ->assertSee(__('panel.pricing_help'),false);
  $this->actingAs($this->user('Super-Admin'))->put('/manage/plan-settings',['plans'=>[$p->id=>[
   'price'=>15,'yearly_price'=>150,'duration'=>30,'yearly_duration'=>365,'trial_days'=>14,'setup_fee'=>20,
   'vat_percent'=>24,'prices_include_vat'=>1,'auto_renew_available'=>1,'sort_order'=>2,
   'commission_products'=>3,'commission_rooms'=>4,'limit_shops'=>2,'limit_products'=>100,'limit_rooms'=>10,'limit_events'=>null,
   'featured'=>1,'featured_order'=>1,'founding_discount_percent'=>50,'founding_discount_months'=>3,'grace_days'=>7,'is_active'=>1,
   'payment_methods'=>['cash','bank_transfer'],
   'translations'=>['el'=>['name'=>'Κύριο Νέο','slug'=>'main-el','status'=>'Active','description'=>'Περιγραφή','badge_text'=>'Δημοφιλές'],
                    'en'=>['name'=>'Main New','slug'=>'main','status'=>'Active','description'=>'Description','badge_text'=>'Popular']],
  ]]])->assertRedirect()->assertSessionHasNoErrors();
  $fresh=$p->fresh();
  $this->assertEquals(15,$fresh->price); $this->assertEquals(14,$fresh->trial_days);
  $this->assertEquals(20,$fresh->setup_fee); $this->assertTrue((bool)$fresh->prices_include_vat);
  $this->assertEquals('Popular',$fresh->translate('en')->badge_text);
  $this->assertEquals('Κύριο Νέο',$fresh->translate('el')->name);
  // invalid slug / commission rejected
  $this->actingAs($this->user('Super-Admin'))->put('/manage/plan-settings',['plans'=>[$p->id=>['price'=>15,'duration'=>30,'commission_products'=>101,'commission_rooms'=>0,'translations'=>['en'=>['slug'=>'bad slug!']]]]])
   ->assertSessionHasErrors();
 }

 public function test_admin_block_unblock_delete_cancel_user_actions(){
  $admin=$this->user('Admin'); $super=$this->user('Super-Admin'); $owner=$this->user('Company/Products Owner');
  $m=Membership::create(['user_id'=>$owner->id,'plan_id'=>$this->plan()->id,'start_date'=>now(),'end_date'=>now()->addDays(30),'status'=>'active']);
  // Admin: extend + view remain, destructive buttons hidden, routes forbidden.
  $this->actingAs($admin)->get('/manage/memberships')->assertOk()
   ->assertSee('name="plan_id"',false)->assertSee('value="'.$m->plan_id.'"',false)->assertSee('Main',false)
   ->assertSee(__('panel.extend'),false)->assertSee(__('panel.view_user'),false)
   ->assertDontSee(__('panel.block_user'),false)->assertDontSee(__('panel.delete_user'),false)
   ->assertDontSee(__('panel.cancel_membership'),false);
  $this->actingAs($admin)->post('/manage/membership-users/'.$owner->id.'/block')->assertForbidden();
  $this->actingAs($admin)->post('/manage/membership-users/'.$owner->id.'/unblock')->assertForbidden();
  $this->actingAs($admin)->delete('/manage/membership-users/'.$owner->id)->assertForbidden();
  $this->actingAs($admin)->post('/manage/memberships/'.$m->id.'/cancel')->assertForbidden();
  $this->assertTrue((bool)$owner->fresh()->active);
  $this->assertEquals('active',$m->fresh()->status);
  // Super-Admin sees and can use all four actions.
  $this->actingAs($super)->get('/manage/memberships')->assertOk()
   ->assertSee(__('panel.block_user'),false)->assertSee(__('panel.delete_user'),false)
   ->assertSee(__('panel.cancel_membership'),false);
  $this->actingAs($super)->post('/manage/membership-users/'.$owner->id.'/block')->assertRedirect();
  $this->assertFalse((bool)$owner->fresh()->active); $this->assertNotNull($owner->fresh()->blocked_at);
  auth()->logout();
  $this->post('/login',['email'=>$owner->email,'password'=>'password123'])->assertSessionHasErrors();
  $this->assertGuest();
  $this->actingAs($super)->post('/manage/membership-users/'.$owner->id.'/unblock')->assertRedirect();
  $this->assertTrue((bool)$owner->fresh()->active);
  // Safeguards still apply to Super-Admin: not self, not another Super-Admin.
  $super2=$this->user('Super-Admin');
  $this->actingAs($super)->post('/manage/membership-users/'.$super->id.'/block')->assertForbidden();
  $this->actingAs($super)->post('/manage/membership-users/'.$super2->id.'/block')->assertForbidden();
  $this->actingAs($super)->delete('/manage/membership-users/'.$super2->id)->assertForbidden();
  $this->actingAs($super)->post('/manage/memberships/'.$m->id.'/cancel')->assertRedirect();
  $this->assertEquals('cancelled',$m->fresh()->status);
  $this->actingAs($super)->delete('/manage/membership-users/'.$owner->id)->assertRedirect();
  $this->assertDatabaseMissing('users',['id'=>$owner->id]);
 }

}
