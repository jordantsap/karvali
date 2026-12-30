<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ένας πίνακας newsletter: newsletters (αυτός που βλέπει το admin).
 * Αντιγράφει τις εγγραφές του subscribers που λείπουν, χωρίς να πειράξει
 * τον subscribers. Διπλά email (case-insensitive) κρατούν την παλαιότερη
 * εγγραφή, ώστε να μπει unique index στο email.
 */
return new class extends Migration {
    public function up() {
        if (!Schema::hasTable('newsletters')) {
            return;
        }

        if (Schema::hasTable('subscribers')) {
            $known = DB::table('newsletters')->pluck('email')
                ->map(fn ($email) => strtolower(trim((string) $email)))->flip();
            foreach (DB::table('subscribers')->orderBy('id')->get() as $row) {
                $email = strtolower(trim((string) $row->email));
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $known->has($email)) {
                    continue;
                }
                DB::table('newsletters')->insert([
                    'name' => trim((string) $row->name) !== '' ? $row->name : '-',
                    'email' => $email,
                    'created_at' => $row->created_at,
                    'updated_at' => $row->updated_at,
                ]);
                $known->put($email, true);
            }
        }

        // Κανονικοποίηση + αφαίρεση διπλών πριν το unique index.
        $seen = [];
        foreach (DB::table('newsletters')->orderBy('id')->get() as $row) {
            $email = strtolower(trim((string) $row->email));
            if (isset($seen[$email])) {
                DB::table('newsletters')->where('id', $row->id)->delete();
                continue;
            }
            $seen[$email] = true;
            if ($email !== $row->email) {
                DB::table('newsletters')->where('id', $row->id)->update(['email' => $email]);
            }
        }

        if (!$this->indexExists('newsletters', 'newsletters_email_unique')) {
            Schema::table('newsletters', function (Blueprint $table) {
                $table->unique('email', 'newsletters_email_unique');
            });
        }
    }

    public function down() {
        if (Schema::hasTable('newsletters') && $this->indexExists('newsletters', 'newsletters_email_unique')) {
            Schema::table('newsletters', function (Blueprint $table) {
                $table->dropUnique('newsletters_email_unique');
            });
        }
        // Οι αντιγραμμένες εγγραφές δεν διαγράφονται στο rollback.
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
