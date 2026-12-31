<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Plan extends Model implements TranslatableContract
{
    use HasFactory, Translatable;

    protected array $translatedAttributes = [
        'name',
        'slug',
        'status',
        'description','badge_text',
    ];
    protected $fillable = [
//        'user_id',
//        'plan_id',
        'price','yearly_price','duration','commission_products','commission_rooms','limit_shops','limit_products','limit_rooms','limit_events','featured','featured_order','founding_discount_percent','founding_discount_months','grace_days','payment_methods','is_active','yearly_duration','trial_days','setup_fee','vat_percent','prices_include_vat','auto_renew_available','sort_order'
    ];

    protected $casts=['featured'=>'boolean','is_active'=>'boolean','payment_methods'=>'array','prices_include_vat'=>'boolean','auto_renew_available'=>'boolean'];
    public function memberships(){return $this->hasMany(Membership::class);}
    public function scopeActive($query){return $query->where('is_active',true);}
    public function scopeForFront($query){return $query->active()->withTranslation()->orderBy('sort_order')->orderBy('price')->orderBy('featured_order');}
    public function slugEn(): ?string { return $this->translate('en')?->slug; }
    public function membership()
    {
        return $this->hasMany(Membership::class);
    }

}
