<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Επιλογές προϊόντος τύπου e-food (π.χ. μέγεθος, έξτρα υλικά) για ΚΑΘΕ προϊόν.
 *
 * Τύποι FK: products.id / orders.id / order_product.id είναι increments
 * (unsigned int), οπότε όλες οι αναφορές εδώ είναι unsignedInteger.
 * Οι πίνακες μεταφράσεων ακολουθούν το μοτίβο του product_translations
 * (bigIncrements id + unsignedInteger FK + unique [fk, locale]).
 *
 * ΟΛΑ τα FK/index ονόματα είναι ρητά και σύντομα: το αυτόματο όνομα του
 * product_option_group_translations FK ήταν 65 χαρακτήρες (unique 71) και
 * το MySQL δέχεται το πολύ 64 (σφάλμα 1059).
 *
 * Resumable: αν προηγούμενη εκτέλεση έσπασε στη μέση (π.χ. πίνακας
 * δημιουργήθηκε αλλά το FK απέτυχε), οι ελλιπείς νέοι πίνακες (και όσοι
 * εξαρτώνται από αυτούς) διαγράφονται και ξαναφτιάχνονται. Πλήρεις
 * πίνακες με δεδομένα δεν αγγίζονται. Οι στήλες comment προστίθενται
 * μόνο αν λείπουν.
 */
return new class extends Migration {
    /** Ορισμοί νέων πινάκων με σειρά εξάρτησης (γονείς πρώτα). */
    private function definitions(): array {
        return [
            'product_option_groups' => [
                'columns' => ['id', 'product_id', 'selection_type', 'is_required',
                    'min_select', 'max_select', 'active', 'sort_order'],
                'fk_names' => ['fk_pog_product'],
                'fk_pairs' => [['product_id', 'products']],
                'indexes' => [],
                'create' => function (Blueprint $table) {
                    $table->increments('id');
                    $table->unsignedInteger('product_id');
                    $table->foreign('product_id', 'fk_pog_product')->references('id')
                        ->on('products')->cascadeOnDelete();
                    // single = radio (το πολύ 1), multiple = checkboxes.
                    $table->string('selection_type')->default('multiple');
                    $table->boolean('is_required')->default(false);
                    $table->unsignedInteger('min_select')->default(0);
                    // null = χωρίς ανώτατο όριο (για single ισχύει πάντα το πολύ 1).
                    $table->unsignedInteger('max_select')->nullable();
                    $table->boolean('active')->default(true);
                    $table->integer('sort_order')->default(0);
                    $table->timestamps();
                },
            ],
            'product_option_group_translations' => [
                'columns' => ['id', 'product_option_group_id', 'locale', 'title'],
                'fk_names' => ['fk_pogt_group'],
                'fk_pairs' => [['product_option_group_id', 'product_option_groups']],
                'indexes' => ['idx_pogt_locale', 'uq_pogt_group_locale'],
                'create' => function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->unsignedInteger('product_option_group_id');
                    $table->foreign('product_option_group_id', 'fk_pogt_group')->references('id')
                        ->on('product_option_groups')->cascadeOnDelete();
                    $table->string('locale')->index('idx_pogt_locale');
                    $table->string('title');
                    $table->unique(['product_option_group_id', 'locale'], 'uq_pogt_group_locale');
                    $table->timestamps();
                },
            ],
            'product_options' => [
                'columns' => ['id', 'product_option_group_id', 'price_delta',
                    'is_default', 'active', 'sort_order'],
                'fk_names' => ['fk_po_group'],
                'fk_pairs' => [['product_option_group_id', 'product_option_groups']],
                'indexes' => [],
                'create' => function (Blueprint $table) {
                    $table->increments('id');
                    $table->unsignedInteger('product_option_group_id');
                    $table->foreign('product_option_group_id', 'fk_po_group')->references('id')
                        ->on('product_option_groups')->cascadeOnDelete();
                    // Διαφορά τιμής χωρίς ΦΠΑ. Επιτρέπεται αρνητική (π.χ. μικρότερο μέγεθος).
                    $table->decimal('price_delta', 10, 2)->default(0);
                    $table->boolean('is_default')->default(false);
                    $table->boolean('active')->default(true);
                    $table->integer('sort_order')->default(0);
                    $table->timestamps();
                },
            ],
            'product_option_translations' => [
                'columns' => ['id', 'product_option_id', 'locale', 'title'],
                'fk_names' => ['fk_pot_option'],
                'fk_pairs' => [['product_option_id', 'product_options']],
                'indexes' => ['idx_pot_locale', 'uq_pot_option_locale'],
                'create' => function (Blueprint $table) {
                    $table->bigIncrements('id');
                    $table->unsignedInteger('product_option_id');
                    $table->foreign('product_option_id', 'fk_pot_option')->references('id')
                        ->on('product_options')->cascadeOnDelete();
                    $table->string('locale')->index('idx_pot_locale');
                    $table->string('title');
                    $table->unique(['product_option_id', 'locale'], 'uq_pot_option_locale');
                    $table->timestamps();
                },
            ],
            // Snapshot επιλογών ανά γραμμή: τίτλοι el+en και price_delta όπως
            // ήταν τη στιγμή της παραγγελίας. Αν η επιλογή/ομάδα διαγραφεί
            // αργότερα, το FK γίνεται null και το snapshot μένει άθικτο.
            'order_product_options' => [
                'columns' => ['id', 'order_product_id', 'product_option_group_id',
                    'product_option_id', 'group_title_el', 'group_title_en',
                    'option_title_el', 'option_title_en', 'price_delta', 'sort_order'],
                'fk_names' => ['fk_opo_order_product', 'fk_opo_group', 'fk_opo_option'],
                'fk_pairs' => [['order_product_id', 'order_product'],
                    ['product_option_group_id', 'product_option_groups'],
                    ['product_option_id', 'product_options']],
                'indexes' => [],
                'create' => function (Blueprint $table) {
                    $table->increments('id');
                    $table->unsignedInteger('order_product_id');
                    $table->foreign('order_product_id', 'fk_opo_order_product')->references('id')
                        ->on('order_product')->cascadeOnDelete();
                    $table->unsignedInteger('product_option_group_id')->nullable();
                    $table->foreign('product_option_group_id', 'fk_opo_group')->references('id')
                        ->on('product_option_groups')->nullOnDelete();
                    $table->unsignedInteger('product_option_id')->nullable();
                    $table->foreign('product_option_id', 'fk_opo_option')->references('id')
                        ->on('product_options')->nullOnDelete();
                    $table->string('group_title_el')->nullable();
                    $table->string('group_title_en')->nullable();
                    $table->string('option_title_el')->nullable();
                    $table->string('option_title_en')->nullable();
                    $table->decimal('price_delta', 10, 2)->default(0);
                    $table->integer('sort_order')->default(0);
                    $table->timestamps();
                },
            ],
        ];
    }

    /** Εξαρτήσεις: πίνακας => πίνακες που τον αναφέρουν με FK. */
    private function dependents(): array {
        return [
            'product_option_groups' => ['product_option_group_translations',
                'product_options', 'order_product_options'],
            'product_options' => ['product_option_translations', 'order_product_options'],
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
        $definitions = $this->definitions();

        // Ποιοι νέοι πίνακες λείπουν ή είναι ελλιπείς από προηγούμενη
        // μερική εκτέλεση; Μαζί τους ξαναφτιάχνονται και οι εξαρτώμενοι.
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

        // Διαγραφή ελλιπών με αντίστροφη σειρά (παιδιά πρώτα, αλλιώς τα FK
        // μπλοκάρουν), δημιουργία με κανονική σειρά (γονείς πρώτα).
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

        // Σχόλιο ανά γραμμή παραγγελίας (το order_product.price είναι ήδη
        // το snapshot της τελικής τιμής μονάδας, με τις επιλογές μέσα).
        if (!Schema::hasColumn('order_product', 'comment')) {
            Schema::table('order_product', function (Blueprint $table) {
                $table->text('comment')->nullable()->after('sku');
            });
        }
        // Σχόλιο για όλη την παραγγελία (ξεχωριστό από το billing_other_info).
        if (!Schema::hasColumn('orders', 'comment')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->text('comment')->nullable()->after('billing_other_info');
            });
        }
    }

    public function down(): void {
        Schema::dropIfExists('order_product_options');
        if (Schema::hasColumn('orders', 'comment')) {
            Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('comment'));
        }
        if (Schema::hasColumn('order_product', 'comment')) {
            Schema::table('order_product', fn (Blueprint $t) => $t->dropColumn('comment'));
        }
        Schema::dropIfExists('product_option_translations');
        Schema::dropIfExists('product_options');
        Schema::dropIfExists('product_option_group_translations');
        Schema::dropIfExists('product_option_groups');
    }
};
