<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

/**
 * Πεδίο που η αυτόματη μετάφραση απέτυχε (quota/σφάλμα) και αποθηκεύτηκε
 * προσωρινά αντίγραφο της πηγής, για να ικανοποιούνται τα NOT NULL των
 * translation πινάκων. Το translations:fill-missing το ξαναδοκιμάζει.
 * placeholder_hash = hash της προσωρινής τιμής: αν ο άνθρωπος την αλλάξει,
 * η τιμή θεωρείται δική του και δεν αντικαθίσταται ποτέ.
 */
class PendingTranslation extends Model
{
    protected $fillable = [
        'model_type', 'model_id', 'source_locale', 'locale', 'field',
        'placeholder_hash', 'attempts', 'last_error',
    ];

    protected $casts = ['attempts' => 'integer', 'model_id' => 'integer'];
}
