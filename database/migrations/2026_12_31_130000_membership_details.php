<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(){
  Schema::table('memberships',function(Blueprint $t){
   if(!Schema::hasColumn('memberships','auto_renew'))$t->boolean('auto_renew')->default(false);
   if(!Schema::hasColumn('memberships','cancelled_at'))$t->timestamp('cancelled_at')->nullable();
  });
  Schema::table('payments',function(Blueprint $t){
   if(!Schema::hasColumn('payments','invoice_number'))$t->string('invoice_number')->nullable();
  });
 }
 public function down(){}
};
