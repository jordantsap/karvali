<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Order extends Model
{
  protected $table = 'orders';

    protected $fillable = [
        'customer_id', 'user_id', 'company_id', 'status', 'payment_method', 'payment_status', 'amount_paid', 'deposit_amount', 'delivery_method', 'shipping_cost', 'billing_email', 'billing_name', 'billing_address', 'billing_city', 'billing_province', 'billing_postalcode', 'billing_phone', 'billing_subtotal', 'billing_tax', 'billing_total', 'billing_other_info', 'comment','prep_minutes','accepted_at','estimated_ready_at',
    ];


    public function products(): BelongsToMany
    {
        return $this->belongsToMany('App\Models\Product')->withPivot('quantity', 'price', 'title', 'sku');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo('App\Models\User', 'user_id');
    }

    public function company(): BelongsTo
    {
        return $this->belongsTo('App\Models\Company', 'company_id');
    }

    public function lines()
    {
        return $this->hasMany('App\Models\OrderProduct', 'order_id')->with('options');
    }

    public const STATUSES = ['Pending', 'Confirmed', 'Shipped', 'ReadyForPickup', 'Completed', 'Rejected', 'Cancelled'];

    protected $casts = [
        'billing_subtotal' => 'decimal:2', 'billing_total' => 'decimal:2',
        'shipping_cost' => 'decimal:2', 'amount_paid' => 'decimal:2', 'deposit_amount' => 'decimal:2','accepted_at'=>'datetime','estimated_ready_at'=>'datetime',
    ];

    // Φίλτρα λίστας: status, from, to (ημερομηνία παραγγελίας), search (αγοραστής).
    public function scopeFilter($query, array $filters)
    {
        return $query
            ->when(!empty($filters['company_id']), fn ($q) => $q->where('company_id', $filters['company_id']))
            ->when(!empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(!empty($filters['payment_status']), fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when(!empty($filters['payment_method']), fn ($q) => $q->where('payment_method', $filters['payment_method']))
            ->when(!empty($filters['delivery_method']), fn ($q) => $q->where('delivery_method', $filters['delivery_method']))
            ->when(!empty($filters['from']), fn ($q) => $q->whereDate('created_at', '>=', $filters['from']))
            ->when(!empty($filters['to']), fn ($q) => $q->whereDate('created_at', '<=', $filters['to']))
            ->when(!empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('billing_name', 'like', $term)
                      ->orWhere('billing_email', 'like', $term)
                      ->orWhere('billing_phone', 'like', $term)
                      ->orWhereHas('user', fn ($u) => $u->where('fullname', 'like', $term)
                          ->orWhere('username', 'like', $term)->orWhere('email', 'like', $term));
                });
            });
    }

    // Επιτρεπτή ροή: Pending→Confirmed→Shipped/ReadyForPickup→Completed.
    public function canTransitionTo(string $status): bool
    {
        return match ($status) {
            'Confirmed' => $this->status === 'Pending',
            'Shipped' => $this->status === 'Confirmed' && $this->delivery_method === 'shipping',
            'ReadyForPickup' => $this->status === 'Confirmed' && $this->delivery_method !== 'shipping',
            'Completed' => in_array($this->status, ['Shipped', 'ReadyForPickup'], true),
            'Rejected', 'Cancelled' => in_array($this->status, ['Pending', 'Confirmed'], true),
            default => false,
        };
    }

    // Αλλαγή κατάστασης. Απόρριψη/ακύρωση επαναφέρει το απόθεμα μία φορά.
    public function applyStatus(string $status): bool
    {
        if (!$this->canTransitionTo($status)) return false;
        \Illuminate\Support\Facades\DB::transaction(function () use ($status) {
            if (in_array($status, ['Rejected', 'Cancelled'], true)) {
                foreach ($this->lines as $line) {
                    $line->product?->increment('stock', $line->quantity);
                }
            }
            $this->update(['status' => $status]);
        });
        return true;
    }

    // Σημείωση πληρωμής: πρώτα προκαταβολή, μετά όλο το ποσό (όπως booking).
    public function markPaid(): void
    {
        $paid = $this->payment_method === 'deposit_transfer' && $this->amount_paid < $this->deposit_amount
            ? $this->deposit_amount : $this->billing_total;
        $this->update(['amount_paid' => $paid,
            'payment_status' => $paid >= $this->billing_total ? 'paid' : 'deposit_paid']);
    }

    // public function companies()
    // {
    //     return $this->hasManyThrough('App\Company', 'App\Product');
    // }
}
