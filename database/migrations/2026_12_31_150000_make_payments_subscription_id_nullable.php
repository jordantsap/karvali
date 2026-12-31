<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
 public function up(){ if(Schema::hasTable('payments')&&Schema::hasColumn('payments','subscription_id')&&DB::getDriverName()==='mysql'){ DB::statement('ALTER TABLE `payments` MODIFY `subscription_id` BIGINT UNSIGNED NULL'); } }
 public function down(){}
};
