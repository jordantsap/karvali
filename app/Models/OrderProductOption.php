<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Snapshot επιλογής σε γραμμή παραγγελίας: τίτλοι ομάδας/επιλογής σε
 * el+en και price_delta όπως ήταν στην παραγγελία. Δεν αλλάζει αν η
 * επιλογή επεξεργαστεί ή διαγραφεί μετά (το FK γίνεται null).
 */
class OrderProductOption extends Model
{
    protected $fillable = [
        'order_product_id', 'product_option_group_id', 'product_option_id',
        'group_title_el', 'group_title_en',
        'option_title_el', 'option_title_en',
        'price_delta', 'sort_order',
    ];

    protected $casts = [
        'price_delta' => 'decimal:2',
        'sort_order' => 'integer',
    ];

    public function orderProduct(): BelongsTo
    {
        return $this->belongsTo(OrderProduct::class, 'order_product_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(ProductOption::class, 'product_option_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ProductOptionGroup::class, 'product_option_group_id');
    }

    // Τίτλος στη γλώσσα που βλέπει ο χρήστης, με fallback στην άλλη.
    public function groupTitle(): ?string
    {
        return app()->getLocale() === 'en'
            ? ($this->group_title_en ?: $this->group_title_el)
            : ($this->group_title_el ?: $this->group_title_en);
    }

    public function optionTitle(): ?string
    {
        return app()->getLocale() === 'en'
            ? ($this->option_title_en ?: $this->option_title_el)
            : ($this->option_title_el ?: $this->option_title_en);
    }
}
