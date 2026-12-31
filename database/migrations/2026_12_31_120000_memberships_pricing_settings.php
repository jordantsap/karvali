<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema,DB};
return new class extends Migration {
 public function up(){
  Schema::table('plans',function(Blueprint $t){
   if(!Schema::hasColumn('plans','yearly_price'))$t->decimal('yearly_price',10,2)->nullable();
   if(!Schema::hasColumn('plans','commission_products'))$t->decimal('commission_products',5,2)->default(0);
   if(!Schema::hasColumn('plans','commission_rooms'))$t->decimal('commission_rooms',5,2)->default(0);
   foreach(['limit_shops','limit_products','limit_rooms','limit_events','featured_order','founding_discount_percent','founding_discount_months','grace_days'] as $c) if(!Schema::hasColumn('plans',$c))$t->unsignedInteger($c)->nullable();
   if(!Schema::hasColumn('plans','featured'))$t->boolean('featured')->default(false);
   if(!Schema::hasColumn('plans','is_active'))$t->boolean('is_active')->default(true);
   if(!Schema::hasColumn('plans','payment_methods'))$t->text('payment_methods')->nullable();
  });
  Schema::table('memberships',function(Blueprint $t){
   if(!Schema::hasColumn('memberships','billing_period'))$t->string('billing_period')->default('monthly');
   if(!Schema::hasColumn('memberships','price_snapshot'))$t->decimal('price_snapshot',10,2)->nullable();
  });
  Schema::table('payments',function(Blueprint $t){
   if(!Schema::hasColumn('payments','membership_id'))$t->unsignedBigInteger('membership_id')->nullable()->index();
   if(!Schema::hasColumn('payments','method'))$t->string('method')->nullable();
   if(!Schema::hasColumn('payments','status'))$t->string('status')->default('pending');
   if(!Schema::hasColumn('payments','notes'))$t->text('notes')->nullable();
  });
  foreach(['Group/Event Owner'=>'Group/Events Owner','Venue/Event Owner'=>'Venue/Events Owner'] as $old=>$new){
   $o=DB::table('roles')->where('name',$old)->first(); if(!$o)continue;
   $n=DB::table('roles')->where('name',$new)->first();
   if(!$n){DB::table('roles')->where('id',$o->id)->update(['name'=>$new]);continue;}
   foreach(DB::table('model_has_roles')->where('role_id',$o->id)->get() as $r) DB::table('model_has_roles')->insertOrIgnore(['role_id'=>$n->id,'model_type'=>$r->model_type,'model_id'=>$r->model_id]);
   foreach(DB::table('role_has_permissions')->where('role_id',$o->id)->get() as $r) DB::table('role_has_permissions')->insertOrIgnore(['permission_id'=>$r->permission_id,'role_id'=>$n->id]);
   DB::table('model_has_roles')->where('role_id',$o->id)->delete(); DB::table('role_has_permissions')->where('role_id',$o->id)->delete(); DB::table('roles')->where('id',$o->id)->delete();
  }
  DB::table('memberships')->update(['status'=>DB::raw('LOWER(status)')]);
  $rows=DB::table('memberships')->orderBy('end_date')->orderBy('id')->get(); $latest=[];
  foreach($rows as $r)$latest[$r->user_id]=$r->id;
  if($latest)DB::table('memberships')->whereNotIn('id',array_values($latest))->delete();
 }
 public function down(){}
};
