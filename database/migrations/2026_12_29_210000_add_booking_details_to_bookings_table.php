<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('bookings', function (Blueprint $table) {
            // users.id is increments() (unsigned int), so user_id must match that type.
            $table->unsignedInteger('user_id')->nullable()->after('room_id');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->decimal('total_price', 10, 2)->default(0)->after('status');
            $table->unsignedInteger('nights')->default(0)->after('total_price');
        });
    }
    public function down(): void {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropColumn(['user_id', 'total_price', 'nights']);
        });
    }
};
