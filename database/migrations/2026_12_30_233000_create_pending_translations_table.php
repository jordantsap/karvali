<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Εκκρεμείς αυτόματες μεταφράσεις: πεδία όπου το MyMemory απέτυχε
 * (quota/σφάλμα) και μπήκε προσωρινό αντίγραφο. Ξαναδοκιμάζονται με
 * php artisan translations:fill-missing και σβήνονται όταν πετύχουν.
 */
return new class extends Migration {
    public function up() {
        if (Schema::hasTable('pending_translations')) {
            return;
        }
        Schema::create('pending_translations', function (Blueprint $table) {
            $table->id();
            $table->string('model_type', 191);
            $table->unsignedBigInteger('model_id');
            $table->string('source_locale', 10);
            $table->string('locale', 10);
            $table->string('field', 64);
            $table->string('placeholder_hash', 64)->nullable();
            $table->unsignedInteger('attempts')->default(0);
            $table->text('last_error')->nullable();
            $table->timestamps();
            $table->unique(['model_type', 'model_id', 'locale', 'field'], 'pending_translations_unique');
            $table->index(['model_type', 'model_id']);
        });
    }

    public function down() {
        Schema::dropIfExists('pending_translations');
    }
};
