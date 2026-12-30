<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('bookings', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('room_id')->constrained()->nullOnDelete();
            $table->decimal('total_price', 10, 2)->default(0)->after('status');
            $table->unsignedInteger('nights')->default(0)->after('total_price');
        });
    }
    public function down(): void {
        Schema::table('bookings', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['total_price', 'nights']);
        });
    }
};
