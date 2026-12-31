<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ομάδα προτύπου ερωτήσεων παραγγελίας μιας κατηγορίας προϊόντος (E1b).
 * Αντιγράφεται σε ProductOptionGroup κατά τη δημιουργία προϊόντος.
 */
class ProductTypeOptionGroup extends Model implements TranslatableContract
{
    use Translatable;

    public const TYPE_SINGLE = 'single';
    public const TYPE_MULTIPLE = 'multiple';

    protected $translatedAttributes = ['title'];

    protected $fillable = [
        'product_type_id', 'selection_type', 'is_required',
        'min_select', 'max_select', 'active', 'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'active' => 'boolean',
        'min_select' => 'integer',
        'max_select' => 'integer',
        'sort_order' => 'integer',
    ];

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductTypeOption::class)
            ->orderBy('sort_order')->orderBy('id');
    }

    public function activeOptions(): HasMany
    {
        return $this->options()->where('active', 1);
    }

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }

    public function effectiveMin(): int
    {
        return max((int) $this->min_select, $this->is_required ? 1 : 0);
    }

    public function effectiveMax(): ?int
    {
        if ($this->selection_type === self::TYPE_SINGLE) {
            return 1;
        }
        return $this->max_select !== null ? (int) $this->max_select : null;
    }
}
