<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (Schema::hasTable('adverts')) {
            return;
        }

        Schema::create('adverts', function (Blueprint $table) {
            $table->increments('id');
            $table->integer('active')->default(0)->nullable();
            $table->string('link_title')->nullable();
            $table->string('banner')->nullable();
            $table->string('banner_alt')->nullable();
            $table->string('url')->nullable();
            $table->unsignedInteger('user_id');
            $table->foreign('user_id')->references('id')->on('users');
            $table->unsignedInteger('advertable_id')->nullable();
            $table->string('advertable_type')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        // Table may have existed before this migration; never drop advert data here.
    }
};
