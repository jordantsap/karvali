<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(): void {
  if (!Schema::hasColumn('companies','orders_open')) Schema::table('companies',function(Blueprint $t){$t->boolean('orders_open')->default(1);$t->decimal('minimum_order',10,2)->default(0);$t->unsignedInteger('delivery_minutes')->default(30);});
  if (!Schema::hasColumn('products','sold_out')) Schema::table('products',fn(Blueprint $t)=>$t->boolean('sold_out')->default(0));
  if (!Schema::hasColumn('orders','prep_minutes')) Schema::table('orders',function(Blueprint $t){$t->unsignedInteger('prep_minutes')->nullable();$t->timestamp('accepted_at')->nullable();$t->timestamp('estimated_ready_at')->nullable();});
 }
 public function down(): void {
  Schema::table('orders',fn(Blueprint $t)=>$t->dropColumn(['prep_minutes','accepted_at','estimated_ready_at']));
  Schema::table('products',fn(Blueprint $t)=>$t->dropColumn('sold_out'));
  Schema::table('companies',fn(Blueprint $t)=>$t->dropColumn(['orders_open','minimum_order','delivery_minutes']));
 }
};
