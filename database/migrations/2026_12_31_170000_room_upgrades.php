<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
// B1-B3: εποχικές τιμές, ελάχιστες νύχτες, πολιτική ακύρωσης ανά δωμάτιο,
// έξτρα (ανά νύχτα/διαμονή) με snapshot στην κράτηση.
//
// ΟΛΑ τα FK/index ονόματα είναι ρητά και σύντομα (όριο MySQL 64 χαρακτήρες,
// βλ. product options migration που έσπασε με αυτόματο όνομα 65).
// Resumable: ελλιπείς νέοι πίνακες από μερική εκτέλεση διαγράφονται και
// ξαναφτιάχνονται μαζί με τους εξαρτώμενους· πλήρεις δεν αγγίζονται.
// Οι στήλες σε rooms/bookings προστίθενται μόνο αν λείπουν.
return new class extends Migration {
    /** Ορισμοί νέων πινάκων με σειρά εξάρτησης (γονείς πρώτα). */
    private function definitions(): array {
        return [
            'room_seasonal_prices' => [
                'columns' => ['id', 'room_id', 'name', 'start_date', 'end_date',
                    'price', 'active'],
                'fk_names' => ['fk_rsp_room'],
                'fk_pairs' => [['room_id', 'rooms']],
                'indexes' => ['idx_rsp_room_dates'],
                'create' => function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('room_id');
                    $table->foreign('room_id', 'fk_rsp_room')->references('id')
                        ->on('rooms')->cascadeOnDelete();
                    $table->string('name')->nullable();
                    // Συμπεριλαμβάνονται και οι δύο ημερομηνίες (νύχτες).
                    $table->date('start_date');
                    $table->date('end_date');
                    $table->decimal('price', 10, 2)->default(0);
                    $table->boolean('active')->default(1);
                    $table->timestamps();
                    $table->index(['room_id', 'start_date', 'end_date'], 'idx_rsp_room_dates');
                },
            ],
            'room_extras' => [
                'columns' => ['id', 'room_id', 'price', 'charge_type', 'active'],
                'fk_names' => ['fk_re_room'],
                'fk_pairs' => [['room_id', 'rooms']],
                'indexes' => [],
                'create' => function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('room_id');
                    $table->foreign('room_id', 'fk_re_room')->references('id')
                        ->on('rooms')->cascadeOnDelete();
                    $table->decimal('price', 10, 2)->default(0);
                    $table->string('charge_type')->default('per_stay'); // per_night|per_stay
                    $table->boolean('active')->default(1);
                    $table->timestamps();
                },
            ],
            'room_extra_translations' => [
                'columns' => ['id', 'room_extra_id', 'locale', 'title', 'description'],
                'fk_names' => ['fk_ret_extra'],
                'fk_pairs' => [['room_extra_id', 'room_extras']],
                'indexes' => ['idx_ret_locale', 'uq_ret_extra_locale'],
                'create' => function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('room_extra_id');
                    $table->foreign('room_extra_id', 'fk_ret_extra')->references('id')
                        ->on('room_extras')->cascadeOnDelete();
                    $table->string('locale')->index('idx_ret_locale');
                    $table->string('title');
                    $table->text('description')->nullable();
                    $table->unique(['room_extra_id', 'locale'], 'uq_ret_extra_locale');
                    $table->timestamps();
                },
            ],
            'booking_extras' => [
                'columns' => ['id', 'booking_id', 'room_extra_id', 'title_el',
                    'title_en', 'price', 'charge_type', 'nights', 'total'],
                'fk_names' => ['fk_be_booking', 'fk_be_extra'],
                'fk_pairs' => [['booking_id', 'bookings'], ['room_extra_id', 'room_extras']],
                'indexes' => ['uq_be_booking_extra'],
                'create' => function (Blueprint $table) {
                    $table->id();
                    $table->unsignedBigInteger('booking_id');
                    $table->foreign('booking_id', 'fk_be_booking')->references('id')
                        ->on('bookings')->cascadeOnDelete();
                    $table->unsignedBigInteger('room_extra_id')->nullable();
                    $table->foreign('room_extra_id', 'fk_be_extra')->references('id')
                        ->on('room_extras')->nullOnDelete();
                    // Snapshot: τίτλος el+en, τιμή και τρόπος χρέωσης όπως ήταν στην κράτηση.
                    $table->string('title_el')->nullable();
                    $table->string('title_en')->nullable();
                    $table->decimal('price', 10, 2)->default(0);
                    $table->string('charge_type')->default('per_stay');
                    $table->unsignedInteger('nights')->default(1);
                    $table->decimal('total', 10, 2)->default(0);
                    $table->timestamps();
                    $table->unique(['booking_id', 'room_extra_id'], 'uq_be_booking_extra');
                },
            ],
        ];
    }

    /** Εξαρτήσεις: πίνακας => πίνακες που τον αναφέρουν με FK. */
    private function dependents(): array {
        return [
            'room_extras' => ['room_extra_translations', 'booking_extras'],
        ];
    }

    /** Πλήρης = υπάρχει με όλες τις στήλες, FK και index που περιμένουμε. */
    private function isComplete(string $table, array $def): bool {
        if (!Schema::hasTable($table)) {
            return false;
        }
        foreach ($def['columns'] as $column) {
            if (!Schema::hasColumn($table, $column)) {
                return false;
            }
        }
        $driver = DB::connection()->getDriverName();
        if ($driver === 'mysql') {
            $fkNames = array_map(fn ($row) => $row->name, DB::select(
                'SELECT CONSTRAINT_NAME AS name FROM information_schema.REFERENTIAL_CONSTRAINTS'
                . ' WHERE CONSTRAINT_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]));
            foreach ($def['fk_names'] as $name) {
                if (!in_array($name, $fkNames, true)) {
                    return false;
                }
            }
            $indexNames = array_map(fn ($row) => $row->name, DB::select(
                'SELECT INDEX_NAME AS name FROM information_schema.STATISTICS'
                . ' WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?', [$table]));
            foreach ($def['indexes'] as $name) {
                if (!in_array($name, $indexNames, true)) {
                    return false;
                }
            }
        } elseif ($driver === 'sqlite') {
            $pairs = [];
            foreach (DB::select("PRAGMA foreign_key_list({$table})") as $fk) {
                $pairs[] = [$fk->from, $fk->table];
            }
            foreach ($def['fk_pairs'] as $pair) {
                if (!in_array($pair, $pairs, true)) {
                    return false;
                }
            }
            $indexNames = [];
            foreach (DB::select("PRAGMA index_list({$table})") as $index) {
                $indexNames[] = $index->name;
            }
            foreach ($def['indexes'] as $name) {
                if (!in_array($name, $indexNames, true)) {
                    return false;
                }
            }
        }
        return true;
    }

    public function up(): void {
        Schema::table('rooms', function (Blueprint $table) {
            if (!Schema::hasColumn('rooms', 'min_nights')) $table->unsignedInteger('min_nights')->default(1);
            if (!Schema::hasColumn('rooms', 'cancellation_free_days')) $table->unsignedInteger('cancellation_free_days')->default(0);
            if (!Schema::hasColumn('rooms', 'cancellation_fee_percent')) $table->decimal('cancellation_fee_percent', 5, 2)->default(0);
        });
        Schema::table('bookings', function (Blueprint $table) {
            if (!Schema::hasColumn('bookings', 'room_total')) $table->decimal('room_total', 10, 2)->default(0);
            if (!Schema::hasColumn('bookings', 'extras_total')) $table->decimal('extras_total', 10, 2)->default(0);
            if (!Schema::hasColumn('bookings', 'cancellation_free_days')) $table->unsignedInteger('cancellation_free_days')->default(0);
            if (!Schema::hasColumn('bookings', 'cancellation_fee_percent')) $table->decimal('cancellation_fee_percent', 5, 2)->default(0);
            if (!Schema::hasColumn('bookings', 'cancellation_fee')) $table->decimal('cancellation_fee', 10, 2)->nullable();
            if (!Schema::hasColumn('bookings', 'cancelled_at')) $table->timestamp('cancelled_at')->nullable();
        });

        $definitions = $this->definitions();
        $rebuild = [];
        foreach ($definitions as $table => $def) {
            if (!$this->isComplete($table, $def)) {
                $rebuild[$table] = true;
            }
        }
        $dependents = $this->dependents();
        $expanded = true;
        while ($expanded) {
            $expanded = false;
            foreach ($dependents as $parent => $children) {
                if (!isset($rebuild[$parent])) {
                    continue;
                }
                foreach ($children as $child) {
                    if (!isset($rebuild[$child])) {
                        $rebuild[$child] = true;
                        $expanded = true;
                    }
                }
            }
        }
        foreach (array_reverse(array_keys($definitions)) as $table) {
            if (isset($rebuild[$table])) {
                Schema::dropIfExists($table);
            }
        }
        foreach ($definitions as $table => $def) {
            if (isset($rebuild[$table])) {
                Schema::create($table, $def['create']);
            }
        }
    }

    public function down(): void {
        Schema::dropIfExists('booking_extras');
        Schema::dropIfExists('room_extra_translations');
        Schema::dropIfExists('room_extras');
        Schema::dropIfExists('room_seasonal_prices');
        $bookingColumns = array_values(array_filter(
            ['room_total', 'extras_total', 'cancellation_free_days',
                'cancellation_fee_percent', 'cancellation_fee', 'cancelled_at'],
            fn ($column) => Schema::hasColumn('bookings', $column)));
        if ($bookingColumns) {
            Schema::table('bookings', fn (Blueprint $table) => $table->dropColumn($bookingColumns));
        }
        $roomColumns = array_values(array_filter(
            ['min_nights', 'cancellation_free_days', 'cancellation_fee_percent'],
            fn ($column) => Schema::hasColumn('rooms', $column)));
        if ($roomColumns) {
            Schema::table('rooms', fn (Blueprint $table) => $table->dropColumn($roomColumns));
        }
    }
};
