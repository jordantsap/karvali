<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Μία επιλογή προτύπου κατηγορίας (E1b). Το price_delta είναι η
 * προεπιλεγμένη διαφορά τιμής χωρίς ΦΠΑ, μπορεί να είναι αρνητική.
 */
class ProductTypeOption extends Model implements TranslatableContract
{
    use Translatable;

    protected $translatedAttributes = ['title'];

    protected $fillable = [
        'product_type_option_group_id', 'price_delta',
        'is_default', 'active', 'sort_order',
    ];

    protected $casts = [
        'price_delta' => 'decimal:2',
        'is_default' => 'boolean',
        'active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function group(): BelongsTo
    {
        return $this->belongsTo(ProductTypeOptionGroup::class, 'product_type_option_group_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }
}
