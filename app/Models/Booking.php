<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @method static create(array $array)
 */
class Booking extends Model implements TranslatableContract
{
    use HasFactory, Translatable;

    protected $dates = ['check_in_date', 'check_out_date'];
    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'check_in_date' => 'date:Y-m-d',
        'check_out_date' => 'date:Y-m-d',
        'total_price' => 'decimal:2',
//        'check_out_time' => 'date:d-m-Y',
//        'check_in_time' => 'date:d-m-Y',
    ];
    protected $fillable = ['check_in_date', 'check_out_date','room_id','user_id','adults','children', 'status','email','total_price','nights','payment_method','payment_status','amount_paid','deposit_amount'];

    protected array $translatedAttributes = [
        'name',
        'slug',
    ];

//    public function getRouteKeyName(): string
//    {
//        return 'slug';
//    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
