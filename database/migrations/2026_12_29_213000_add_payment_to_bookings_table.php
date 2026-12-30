<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up(): void {
        Schema::table('bookings', function (Blueprint $table) {
            $table->string('payment_method')->default('cash_on_arrival')->after('total_price');
            $table->string('payment_status')->default('unpaid')->after('payment_method');
            $table->decimal('amount_paid', 10, 2)->default(0)->after('payment_status');
            $table->decimal('deposit_amount', 10, 2)->default(0)->after('amount_paid');
        });
    }
    public function down(): void {
        Schema::table('bookings', fn (Blueprint $table) =>
            $table->dropColumn(['payment_method','payment_status','amount_paid','deposit_amount']));
    }
};
