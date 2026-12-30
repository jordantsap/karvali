<?php
use App\Support\MorphType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        // Παλιά ονόματα (App\Company) -> κανονικά (App\Models\Company),
        // αλλιώς οι morphMany σχέσεις δεν τα βρίσκουν ποτέ.
        // Σημείωση: παλιά likes που γράφτηκαν ως Event από άλλες σελίδες
        // δεν μπορούν να διορθωθούν εκ των υστέρων (δεν ξέρουμε την πηγή).
        foreach ([['comments', 'commentable_type'], ['likes', 'likeable_type']] as [$table, $column]) {
            if (!Schema::hasTable($table)) {
                continue;
            }
            foreach (DB::table($table)->distinct()->pluck($column) as $type) {
                $normalized = MorphType::normalize($type);
                if ($normalized && $normalized !== $type) {
                    DB::table($table)->where($column, $type)->update([$column => $normalized]);
                }
            }
        }

        if (!Schema::hasTable('likes')) {
            return;
        }
        // Διπλά likes ίδιου πελάτη στο ίδιο αντικείμενο: κρατάμε το παλαιότερο,
        // αλλιώς το unique index παρακάτω θα αποτύχει σε υπάρχουσα βάση.
        $keepIds = DB::table('likes')
            ->selectRaw('MIN(id) as id')
            ->groupBy('customer_id', 'likeable_type', 'likeable_id')
            ->pluck('id');
        DB::table('likes')->whereNotIn('id', $keepIds)->delete();

        if (!$this->indexExists('likes', 'likes_customer_likeable_unique')) {
            Schema::table('likes', function (Blueprint $table) {
                $table->unique(['customer_id', 'likeable_type', 'likeable_id'], 'likes_customer_likeable_unique');
            });
        }
    }

    public function down() {
        if (Schema::hasTable('likes') && $this->indexExists('likes', 'likes_customer_likeable_unique')) {
            Schema::table('likes', function (Blueprint $table) {
                $table->dropUnique('likes_customer_likeable_unique');
            });
        }
        // Η κανονικοποίηση τύπων και η διαγραφή διπλών likes δεν αντιστρέφονται.
    }

    private function indexExists(string $table, string $index): bool {
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            return DB::selectOne(
                'SELECT COUNT(*) AS c FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ?',
                [$table, $index]
            )->c > 0;
        }
        if ($driver === 'sqlite') {
            foreach (DB::select("PRAGMA index_list('{$table}')") as $row) {
                if ($row->name === $index) {
                    return true;
                }
            }
        }
        return false;
    }
};
