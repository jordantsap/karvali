<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration {
    public function up() {
        // Παλιά στήλη integer: το ΦΠΑ 4.80 γινόταν 5. Μόνο MySQL χρειάζεται ALTER
        // (SQLite κρατάει δεκαδικά ούτως ή άλλως), χωρίς εξάρτηση από doctrine/dbal.
        if (Schema::hasColumn('orders', 'billing_tax') && DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE orders MODIFY billing_tax DECIMAL(10,2) NULL');
        }
    }
    public function down() {
        if (Schema::hasColumn('orders', 'billing_tax') && DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE orders MODIFY billing_tax INT NULL');
        }
    }
};
