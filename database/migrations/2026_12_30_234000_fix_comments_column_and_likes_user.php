<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up() {
        // comments.comment: το κείμενο ζει και στη μετάφραση, η στήλη
        // γίνεται TEXT NULL (validation επιτρέπει έως 500 χαρακτήρες).
        if (Schema::hasColumn('comments', 'comment')
            && DB::connection()->getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE comments MODIFY comment TEXT NULL');
        }
        // Ίδιο σχόλιο από δύο χρήστες ήταν αδύνατο λόγω unique στη μετάφραση.
        if (Schema::hasTable('comment_translations')
            && $this->indexExists('comment_translations', 'comment_translations_comment_unique')) {
            Schema::table('comment_translations', function (Blueprint $table) {
                $table->dropUnique('comment_translations_comment_unique');
            });
        }
        // Likes από πραγματικούς λογαριασμούς User (Customer role/social),
        // όχι από τον παλιό πίνακα customers χωρίς login.
        if (Schema::hasTable('likes') && !Schema::hasColumn('likes', 'user_id')) {
            Schema::table('likes', function (Blueprint $table) {
                $table->unsignedInteger('user_id')->nullable()->after('customer_id');
                $table->foreign('user_id')->references('id')->on('users')->nullOnDelete();
            });
        }
        if (Schema::hasTable('likes')
            && !$this->indexExists('likes', 'likes_user_likeable_unique')) {
            Schema::table('likes', function (Blueprint $table) {
                $table->unique(['user_id', 'likeable_type', 'likeable_id'], 'likes_user_likeable_unique');
            });
        }
    }

    public function down() {
        if (Schema::hasTable('likes') && $this->indexExists('likes', 'likes_user_likeable_unique')) {
            Schema::table('likes', function (Blueprint $table) {
                $table->dropUnique('likes_user_likeable_unique');
            });
        }
        if (Schema::hasTable('likes') && Schema::hasColumn('likes', 'user_id')) {
            Schema::table('likes', function (Blueprint $table) {
                $table->dropForeign(['user_id']);
                $table->dropColumn('user_id');
            });
        }
        // Το unique στο comment_translations.comment δεν επαναφέρεται:
        // μπορεί ήδη να υπάρχουν ίδια σχόλια.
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
