<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Πρότυπα ερωτήσεων παραγγελίας ανά κατηγορία προϊόντος (E1b).
 *
 * Super-Admin/Admin ορίζει για κάθε product type τις προεπιλεγμένες
 * ομάδες/επιλογές (υλικά κ.λπ.). Στη δημιουργία προϊόντος το πρότυπο
 * ΑΝΤΙΓΡΑΦΕΤΑΙ στις ομάδες του προϊόντος, οπότε μεταγενέστερη αλλαγή
 * προτύπου δεν πειράζει υπάρχοντα προϊόντα/παραγγελίες.
 *
 * Τύποι FK: product_types.id είναι increments (unsigned int), όπως και
 * τα ids των νέων πινάκων ομάδων/επιλογών, άρα unsignedInteger παντού.
 * Όλα τα FK/index ονόματα ρητά και σύντομα (<= 20 χαρακτήρες).
 * Resumable: ελλιπείς νέοι πίνακες από μερική εκτέλεση ξαναφτιάχνονται
 * μαζί με τους εξαρτώμενους· πλήρεις πίνακες δεν αγγίζονται.
 */
return new class extends Migration {
    private function definitions(): array {
        return [
            'product_type_option_groups' => [
                'columns' => ['id', 'product_type_id', 'selection_type', 'is_required',
                    'min_select', 'max_select', 'active', 'sort_order'],
                'fk_names' => ['fk_ptog_type'],
                'fk_pairs' => [['product_type_id', 'product_types']],
                'indexes' => [],
                'create' => function (Blueprint $table) {
                    $table->increments('id');
                    $table->unsignedInteger('product_type_id');
                    $table->foreign('product_type_id', 'fk_ptog_type')->references('id')
                        ->on('product_types')->cascadeOnDelete();
                    $table->string('selection_type')->default('multiple');
                    $table->boolean('is_required')->default(false);
                    $table->unsignedInteger('min_select')->default(0);
                    $table->unsignedInteger('max_select')->nullable();
                    $table->boolean('active')->default(true);
                    $table->integer('sort_order')->default(0);
                    $table->timestamps();
                },
            ],
            'product_type_option_group_translations' => [
                'columns' => ['id', 'product_type_option_group_id', 'locale', 'title'],
                'fk_names' => ['fk_ptogt_group'],
                'fk_pairs' => [['product_type_option_group_id', 'product_type_option_groups']],
                'indexes' => ['idx_ptogt_locale', 'uq_ptogt_grp_loc'],
                'create' => function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->unsignedInteger('product_type_option_group_id');
                    $table->foreign('product_type_option_group_id', 'fk_ptogt_group')->references('id')
                        ->on('product_type_option_groups')->cascadeOnDelete();
                    $table->string('locale')->index('idx_ptogt_locale');
                    $table->string('title');
                    $table->unique(['product_type_option_group_id', 'locale'], 'uq_ptogt_grp_loc');
                    $table->timestamps();
                },
            ],
            'product_type_options' => [
                'columns' => ['id', 'product_type_option_group_id', 'price_delta',
                    'is_default', 'active', 'sort_order'],
                'fk_names' => ['fk_pto_group'],
                'fk_pairs' => [['product_type_option_group_id', 'product_type_option_groups']],
                'indexes' => [],
                'create' => function (Blueprint $table) {
                    $table->increments('id');
                    $table->unsignedInteger('product_type_option_group_id');
                    $table->foreign('product_type_option_group_id', 'fk_pto_group')->references('id')
                        ->on('product_type_option_groups')->cascadeOnDelete();
                    $table->decimal('price_delta', 10, 2)->default(0);
                    $table->boolean('is_default')->default(false);
                    $table->boolean('active')->default(true);
                    $table->integer('sort_order')->default(0);
                    $table->timestamps();
                },
            ],
            'product_type_option_translations' => [
                'columns' => ['id', 'product_type_option_id', 'locale', 'title'],
                'fk_names' => ['fk_ptot_option'],
                'fk_pairs' => [['product_type_option_id', 'product_type_options']],
                'indexes' => ['idx_ptot_locale', 'uq_ptot_opt_loc'],
                'create' => function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->unsignedInteger('product_type_option_id');
                    $table->foreign('product_type_option_id', 'fk_ptot_option')->references('id')
                        ->on('product_type_options')->cascadeOnDelete();
                    $table->string('locale')->index('idx_ptot_locale');
                    $table->string('title');
                    $table->unique(['product_type_option_id', 'locale'], 'uq_ptot_opt_loc');
                    $table->timestamps();
                },
            ],
        ];
    }

    private function dependents(): array {
        return [
            'product_type_option_groups' => ['product_type_option_group_translations',
                'product_type_options'],
            'product_type_options' => ['product_type_option_translations'],
        ];
    }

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
        Schema::dropIfExists('product_type_option_translations');
        Schema::dropIfExists('product_type_options');
        Schema::dropIfExists('product_type_option_group_translations');
        Schema::dropIfExists('product_type_option_groups');
    }
};
