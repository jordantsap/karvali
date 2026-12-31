<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Ομάδα επιλογών ενός προϊόντος (π.χ. «Μέγεθος», «Έξτρα υλικά»).
 * selection_type: single = radio (το πολύ 1), multiple = checkboxes.
 */
class ProductOptionGroup extends Model implements TranslatableContract
{
    use Translatable;

    public const TYPE_SINGLE = 'single';
    public const TYPE_MULTIPLE = 'multiple';

    protected $translatedAttributes = ['title'];

    protected $fillable = [
        'product_id', 'selection_type', 'is_required',
        'min_select', 'max_select', 'active', 'sort_order',
    ];

    protected $casts = [
        'is_required' => 'boolean',
        'active' => 'boolean',
        'min_select' => 'integer',
        'max_select' => 'integer',
        'sort_order' => 'integer',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function options(): HasMany
    {
        return $this->hasMany(ProductOption::class)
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

    // Ελάχιστες επιλογές που πραγματικά απαιτούνται (required => τουλάχιστον 1).
    public function effectiveMin(): int
    {
        return max((int) $this->min_select, $this->is_required ? 1 : 0);
    }

    // Μέγιστες επιλογές: single => 1, αλλιώς max_select (null = χωρίς όριο).
    public function effectiveMax(): ?int
    {
        if ($this->selection_type === self::TYPE_SINGLE) {
            return 1;
        }
        return $this->max_select !== null ? (int) $this->max_select : null;
    }
}
