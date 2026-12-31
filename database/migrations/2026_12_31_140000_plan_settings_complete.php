<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(){
  Schema::table('plans',function(Blueprint $t){
   if(!Schema::hasColumn('plans','yearly_duration'))$t->unsignedInteger('yearly_duration')->default(365);
   if(!Schema::hasColumn('plans','trial_days'))$t->unsignedInteger('trial_days')->default(0);
   if(!Schema::hasColumn('plans','setup_fee'))$t->decimal('setup_fee',10,2)->default(0);
   if(!Schema::hasColumn('plans','vat_percent'))$t->decimal('vat_percent',5,2)->default(24);
   if(!Schema::hasColumn('plans','prices_include_vat'))$t->boolean('prices_include_vat')->default(false);
   if(!Schema::hasColumn('plans','auto_renew_available'))$t->boolean('auto_renew_available')->default(true);
   if(!Schema::hasColumn('plans','sort_order'))$t->unsignedInteger('sort_order')->default(0);
  });
  Schema::table('plan_translations',function(Blueprint $t){
   if(!Schema::hasColumn('plan_translations','badge_text'))$t->string('badge_text')->nullable();
  });
 }
 public function down(){}
};
