<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderProduct extends Model
{
    protected $table = 'order_product';

    // price = τελική τιμή μονάδας (snapshot, με επιλογές, χωρίς ΦΠΑ).
    // comment = σχόλιο πελάτη για αυτή τη γραμμή.
    protected $fillable = ['order_id', 'product_id', 'quantity', 'price', 'title', 'sku', 'comment'];
    public function product()
    {
        return $this->belongsTo('App\Models\Product', 'product_id');
    }
    public function order()
    {
        return $this->belongsTo('App\Models\Order', 'order_id');
    }
    // Snapshot των επιλογών που διάλεξε ο πελάτης σε αυτή τη γραμμή.
    public function options()
    {
        return $this->hasMany('App\Models\OrderProductOption', 'order_product_id')
            ->orderBy('sort_order')->orderBy('id');
    }
}
