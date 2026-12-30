<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
return new class extends Migration {
    public function up(): void {
        Schema::table('products', function (Blueprint $table) {
            // Το απόθεμα ξεκινά από 1, ποτέ 0.
            $table->unsignedInteger('stock')->default(1)->after('price');
        });
        // Υπάρχοντα προϊόντα χωρίς απόθεμα ξεκινούν με 1.
        DB::table('products')->where('stock', 0)->update(['stock' => 1]);
        Schema::table('orders', function (Blueprint $table) {
            // users.id/companies.id είναι increments (unsigned int): ίδιος τύπος εδώ.
            $table->unsignedInteger('user_id')->nullable()->after('customer_id');
            $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            $table->unsignedInteger('company_id')->nullable()->after('user_id');
            $table->foreign('company_id')->references('id')->on('companies')->nullOnDelete();
            // Παλιές παραγγελίες: Completed. Νέες γράφονται ρητά Pending.
            $table->string('status')->default('Completed')->after('company_id');
            $table->string('payment_method')->nullable();
            $table->string('payment_status')->default('unpaid');
            $table->decimal('amount_paid', 10, 2)->default(0);
            $table->decimal('deposit_amount', 10, 2)->default(0);
            $table->string('delivery_method')->nullable();
            $table->decimal('shipping_cost', 10, 2)->default(0);
        });
        Schema::table('order_product', function (Blueprint $table) {
            $table->decimal('price', 10, 2)->nullable()->after('quantity');
            $table->string('title')->nullable()->after('price');
            $table->string('sku')->nullable()->after('title');
        });
    }
    public function down(): void {
        Schema::table('order_product', fn (Blueprint $t) => $t->dropColumn(['price', 'title', 'sku']));
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->dropForeign(['company_id']);
            $table->dropColumn(['user_id', 'company_id', 'status', 'payment_method', 'payment_status', 'amount_paid', 'deposit_amount', 'delivery_method', 'shipping_cost']);
        });
        Schema::table('products', fn (Blueprint $t) => $t->dropColumn('stock'));
    }
};
