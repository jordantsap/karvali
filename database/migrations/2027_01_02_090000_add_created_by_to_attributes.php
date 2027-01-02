<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasTable('attributes') || Schema::hasColumn('attributes', 'created_by')) {
            return;
        }

        Schema::table('attributes', function (Blueprint $table) {
            // Existing rows stay null = global/Admin attributes.
            $table->foreignId('created_by')->nullable()->after('attribute_type_id')
                ->constrained('users')->nullOnDelete();
        });
    }

    public function down()
    {
        if (!Schema::hasTable('attributes') || !Schema::hasColumn('attributes', 'created_by')) {
            return;
        }

        Schema::table('attributes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
        });
    }
};
