<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderProduct extends Model
{
    protected $table = 'order_product';

    protected $fillable = ['order_id', 'product_id', 'quantity', 'price', 'title', 'sku'];
    public function product()
    {
        return $this->belongsTo('App\Models\Product', 'product_id');
    }
}
