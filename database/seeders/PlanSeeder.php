<?php
namespace Database\Seeders; use App\Models\Plan; use Illuminate\Database\Seeder;
class PlanSeeder extends Seeder{public function run(){
 $plans=[
  ['free','Free','Δωρεάν',0,0,5,8,1,10,2,2,false,4],
  ['main','Main','Κύριο',10,100,0,0,1,50,5,10,false,3],
  ['medium','Medium','Μεσαίο',20,200,0,0,2,200,10,null,true,2],
  ['big','Big','Μεγάλο',30,300,0,0,3,null,null,null,true,1],
 ];
 foreach($plans as [$slug,$en,$el,$price,$yearly,$cp,$cr,$ls,$lp,$lr,$le,$feat,$ord]){
  $plan=Plan::whereTranslation('slug',$slug,'en')->first() ?: new Plan;
  $plan->fill(['price'=>$price,'yearly_price'=>$yearly,'duration'=>30,'commission_products'=>$cp,'commission_rooms'=>$cr,'limit_shops'=>$ls,'limit_products'=>$lp,'limit_rooms'=>$lr,'limit_events'=>$le,'featured'=>$feat,'featured_order'=>$ord,'founding_discount_percent'=>50,'founding_discount_months'=>3,'grace_days'=>7,'payment_methods'=>['cash','bank_transfer','deposit_transfer'],'is_active'=>true,'sort_order'=>$ord]);
  $plan->save();
  foreach(['en'=>[$en,$slug],'el'=>[$el,$slug.'-el']] as $loc=>[$name,$s]){$t=$plan->translateOrNew($loc);$t->name=$name;$t->slug=$s;$t->status='Active';$t->description=$name;} $plan->save();
 }
}}
