<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AttributeType extends Model
{
    use HasFactory;

    protected $fillable = [
        'type',
    ];

    public function attributes()
    {
        return $this->hasMany(Attribute::class);
    }

    /**
     * Βασικοί τύποι χωρίς truncate: αν ο πίνακας είναι άδειος, η φόρμα
     * δημιουργίας χαρακτηριστικού έχει πάντα checkbox/radio επιλογές.
     */
    public static function ensureDefaults()
    {
        foreach (['checkbox', 'radio'] as $type) {
            static::firstOrCreate(['type' => $type]);
        }
        return static::orderBy('id')->get();
    }
}
