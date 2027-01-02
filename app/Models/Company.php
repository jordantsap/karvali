<?php

namespace App\Models;

use App\Models\unused\CompanyShift;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Company extends Model implements TranslatableContract
  {
    use Translatable, HasFactory;

    protected array $translatedAttributes = [
      'title',
      'slug',
      'meta_description',
      'meta_keywords',
      'manager',
      'description',
    ];
//    public function getRouteKeyName(): string
//    {
//        return 'slug';
//    }

    protected $fillable = [
    'company_type',
    'delivery',
    'header',
    'logo',
    'image1',
    'image2',
    'image3',
    'telephone',
    'website',
    'email',
    'facebook',
    'twitter',
    'active',
    'creditcard','orders_open','minimum_order','delivery_minutes','menu_template','address','area','postcode','latitude','longitude','opening_hours','closed_days','holiday_mode','delivery_enabled','pickup_enabled','delivery_fee','free_delivery_threshold','preparation_minutes','iban','beneficiary','bank_name','payment_cash','payment_card','payment_pos','payment_bank_transfer',
    // 'description',
  ];

    protected $appends = ['is_open_now'];
    protected $hidden = ['iban'];

    // Η στήλη delivery είναι NOT NULL χωρίς default στη βάση.
    protected $attributes = ['delivery' => 'No'];

    public function user(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo('App\Models\User');
    }


    public function category(): \Illuminate\Database\Eloquent\Relations\BelongsTo
    {
        return $this->belongsTo('App\Models\CompanyType', 'company_type');
    }


    public function products()
    {
        return $this->hasMany('App\Models\Product');
    }

    public function images(): \Illuminate\Database\Eloquent\Relations\MorphMany
    {
        return $this->morphMany(Image::class, 'imageable');
    }

    public function comments()
    {
        return $this->morphMany('App\Models\Comment', 'commentable');
    }


    public function likes()
    {
        return $this->morphMany('App\Models\Like', 'likeable');
    }



    public function adverts()
    {
        return $this->morphMany(\App\Models\unused\Advert::class, 'advertable');
    }

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }

//    public function periods() {
//        return $this->belongsToMany(DayPeriod::class);
//    }

    protected $casts = [
'orders_open'=>'boolean','minimum_order'=>'decimal:2','opening_hours'=>'array','closed_days'=>'array','holiday_mode'=>'boolean','delivery_enabled'=>'boolean','pickup_enabled'=>'boolean','delivery_fee'=>'decimal:2','free_delivery_threshold'=>'decimal:2','latitude'=>'decimal:7','longitude'=>'decimal:7','payment_cash'=>'boolean','payment_card'=>'boolean','payment_pos'=>'boolean','payment_bank_transfer'=>'boolean',
    ];


    /**
     * Get Shifts of Specified Company
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function shifts() {
        return $this->hasMany(CompanyShift::class, 'company_id');
    }


    /**
     * Check if Company is Open Now or Not
     * @return bool
     */
    public function getIsOpenNowAttribute() {
        if ($this->holiday_mode) return false;
        $today = strtolower(Carbon::now()->dayName);
        if (in_array($today, (array) $this->closed_days, true)) return false;
        $hours = is_array($this->opening_hours) ? ($this->opening_hours[$today] ?? null) : null;
        if (is_array($hours) && array_key_exists('open', $hours)) {
            if (empty($hours['open']) || empty($hours['from']) || empty($hours['to'])) return false;
            $now = Carbon::now()->format('H:i');
            return $hours['from'] <= $hours['to']
                ? ($now >= $hours['from'] && $now <= $hours['to'])
                : ($now >= $hours['from'] || $now <= $hours['to']);
        }
        if (!\Illuminate\Support\Facades\Schema::hasTable('company_shifts')) {
            return (bool) ($this->orders_open ?? true);
        }
        $timeNow = Date('H:i:s');

        $today_shift = $this->shifts()->where('day',$today)
            ->where(function ($q) use ($timeNow) {
                $q->where(function ($q) use ($timeNow) {
                    $q->where('morning_opening_time', '<=', $timeNow)
                        ->where('morning_closing_time', '>=', $timeNow);
                })
                ->orWhere(function ($q) use ($timeNow) {
                    $q->where('afternoon_opening_time', '<=', $timeNow)
                        ->where('afternoon_closing_time', '>=', $timeNow);
                })
                ->orWhere(function ($q) use ($timeNow) {
                    $q->where('evening_opening_time', '<=', $timeNow)
                        ->where('evening_closing_time', '>=', $timeNow);
                });
            })
            ->exists();
        /**
         * If record exist return true otherwise false
         */
        return $today_shift;
    }

}
