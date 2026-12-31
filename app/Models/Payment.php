<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    use HasFactory;
    protected $casts=['payment_date'=>'datetime','amount'=>'decimal:2'];
    protected $fillable = ['user_id','membership_id','amount','payment_date','method','status','notes','invoice_number'];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function membership()
    {
        return $this->belongsTo(Membership::class);
    }

}
