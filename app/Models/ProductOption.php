<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Μία επιλογή μέσα σε ομάδα (π.χ. «Μεγάλο +2,00€», «Χωρίς κρεμμύδι»).
 * Το price_delta είναι χωρίς ΦΠΑ και μπορεί να είναι αρνητικό.
 */
class ProductOption extends Model implements TranslatableContract
{
    use Translatable;

    protected $translatedAttributes = ['title'];

    protected $fillable = [
        'product_option_group_id', 'price_delta',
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
        return $this->belongsTo(ProductOptionGroup::class, 'product_option_group_id');
    }

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }
}
