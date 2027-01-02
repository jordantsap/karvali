<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * attributes.created_by -> users.id.
     *
     * users.id is increments() (INT UNSIGNED), so created_by must be
     * unsignedInteger, NOT foreignId() (BIGINT UNSIGNED): MySQL rejects
     * the foreign key as incompatible (error 3780).
     *
     * A failed first attempt may already have added the BIGINT column
     * without the foreign key and without recording this migration, so
     * an existing column is repaired in place instead of skipped.
     * Existing rows keep their values; null = global/Admin attribute.
     */
    public function up()
    {
        if (!Schema::hasTable('attributes')) {
            return;
        }

        if (!Schema::hasColumn('attributes', 'created_by')) {
            Schema::table('attributes', function (Blueprint $table) {
                $table->unsignedInteger('created_by')->nullable()
                    ->after('attribute_type_id');
            });
        } elseif (DB::connection()->getDriverName() === 'mysql') {
            // Repair a column left behind by the failed BIGINT attempt.
            DB::statement('ALTER TABLE `attributes` MODIFY `created_by` INT UNSIGNED NULL');
        }

        if (DB::connection()->getDriverName() !== 'sqlite'
            && !$this->foreignKeyExists()) {
            Schema::table('attributes', function (Blueprint $table) {
                $table->foreign('created_by')->references('id')->on('users')
                    ->nullOnDelete();
            });
        }
    }

    public function down()
    {
        if (!Schema::hasTable('attributes')
            || !Schema::hasColumn('attributes', 'created_by')) {
            return;
        }

        if (DB::connection()->getDriverName() !== 'sqlite'
            && $this->foreignKeyExists()) {
            Schema::table('attributes', function (Blueprint $table) {
                $table->dropForeign(['created_by']);
            });
        }

        Schema::table('attributes', function (Blueprint $table) {
            $table->dropColumn('created_by');
        });
    }

    private function foreignKeyExists(): bool
    {
        if (DB::connection()->getDriverName() !== 'mysql') {
            return false;
        }

        return DB::selectOne(
            'SELECT COUNT(*) AS c FROM information_schema.key_column_usage
             WHERE table_schema = DATABASE() AND table_name = ?
               AND column_name = ? AND referenced_table_name = ?',
            ['attributes', 'created_by', 'users']
        )->c > 0;
    }
};
