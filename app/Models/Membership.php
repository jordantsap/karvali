<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Membership extends Model
{
    use HasFactory;

    protected $fillable = ['user_id','plan_id','start_date','end_date','status','billing_period','price_snapshot','auto_renew','cancelled_at'];

    public function user(){return $this->belongsTo(User::class);}

    protected $casts=['start_date'=>'date','end_date'=>'date','auto_renew'=>'boolean','cancelled_at'=>'datetime'];
    public function isActive(){return strtolower((string)$this->status)==='active' && $this->end_date && $this->end_date->copy()->endOfDay()->isFuture();}
    public function plan()
    {
        return $this->belongsTo(Plan::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

//    protected static function boot()
//    {
//        parent::boot();
//
//        static::retrieved(function ($membership) {
//            if ($membership->end_date < now() && $membership->status == 'active') {
//                $membership->status = 'inactive';
//                $membership->save();
//            }
//        });
//    }
}
