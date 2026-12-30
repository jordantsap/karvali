<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Πίνακες ουράς για QUEUE_CONNECTION=database (mail παραγγελιών/κρατήσεων).
 * Το jobs έλειπε. Το failed_jobs υπάρχει ήδη σε παλιά migration· εδώ
 * δημιουργείται μόνο αν λείπει, για βάσεις που το έχασαν.
 * Μετά το migrate χρειάζεται worker: php artisan queue:work
 */
return new class extends Migration {
    public function up() {
        if (!Schema::hasTable('jobs')) {
            Schema::create('jobs', function (Blueprint $table) {
                $table->bigIncrements('id');
                $table->string('queue')->index();
                $table->longText('payload');
                $table->unsignedTinyInteger('attempts');
                $table->unsignedInteger('reserved_at')->nullable();
                $table->unsignedInteger('available_at');
                $table->unsignedInteger('created_at');
            });
        }
        if (!Schema::hasTable('failed_jobs')) {
            Schema::create('failed_jobs', function (Blueprint $table) {
                $table->id();
                $table->string('uuid')->unique();
                $table->text('connection');
                $table->text('queue');
                $table->longText('payload');
                $table->longText('exception');
                $table->timestamp('failed_at')->useCurrent();
            });
        }
    }

    public function down() {
        Schema::dropIfExists('jobs');
        // Το failed_jobs δεν διαγράφεται εδώ: έχει δική του migration και
        // μπορεί να κρατά αποτυχημένα jobs για έλεγχο.
    }
};
