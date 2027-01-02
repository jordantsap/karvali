<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\MorphMany;

class Product extends Model implements TranslatableContract
{
    use Translatable, HasFactory;

    protected $translatedAttributes = [
        'meta_description',
        'meta_keywords',
        'title',
        'slug',
        'description',
        'ingredients',
    ];
//    public function getRouteKeyName()
//    {
//        return 'slug';
//    }

    // Νέο προϊόν ξεκινά με απόθεμα 1, ποτέ 0.
    protected $attributes = ['stock' => 1];

    protected $fillable = [
        'company_id',
        'title',
        'product_type',
        'header',
        'logo',
        'image1',
        'image2',
        'image3',
        'sku',
        'price',
        'stock',
        'active','sold_out','menu_sort_order','preparation_minutes','unit_type','weight_or_volume','vat_rate','discount_price','discount_start','discount_end','allergens','calories',
    ];

    protected $casts = [
        'active' => 'boolean', 'sold_out' => 'boolean',
        'menu_sort_order' => 'integer', 'preparation_minutes' => 'integer',
        'weight_or_volume' => 'decimal:3', 'vat_rate' => 'decimal:2',
        'discount_price' => 'decimal:2', 'discount_start' => 'datetime',
        'discount_end' => 'datetime', 'allergens' => 'array',
        'calories' => 'integer',
    ];

    public function discountIsActive(): bool
    {
        if ($this->discount_price === null || (float) $this->discount_price < 0
            || (float) $this->discount_price >= (float) $this->price) {
            return false;
        }
        $now = now();
        return (!$this->discount_start || $this->discount_start->lte($now))
            && (!$this->discount_end || $this->discount_end->gte($now));
    }

    public function effectivePrice(): float
    {
        return round($this->discountIsActive()
            ? (float) $this->discount_price : (float) $this->price, 2);
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class)
            ->withPivot('value');
    }


    public function company()
    {
        return $this->belongsTo('App\Models\Company', 'company_id');
    }

    public function user()
    {
        return $this->belongsTo('App\Models\User');
    }

    public function category()
    {
        return $this->belongsTo('App\Models\ProductType', 'product_type')->withDefault();
    }

    public function orders()
    {
        return $this->belongsToMany('App\Models\Order');
    }

    public function images(): MorphMany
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

    // Ομάδες επιλογών (e-food) του προϊόντος, με σειρά εμφάνισης.
    public function optionGroups(): HasMany
    {
        return $this->hasMany(ProductOptionGroup::class)
            ->orderBy('sort_order')->orderBy('id');
    }

    // Μόνο ενεργές ομάδες με ενεργές επιλογές: ό,τι βλέπει/διαλέγει ο πελάτης.
    // Φορτώνουμε ΟΛΕΣ τις μεταφράσεις (όχι withTranslation = μόνο τρέχουσα
    // γλώσσα), αλλιώς το snapshot el/en στο checkout παίρνει fallback en.
    public function activeOptionGroups(): HasMany
    {
        return $this->optionGroups()->where('active', 1)
            ->with(['translations', 'activeOptions.translations']);
    }

    public function scopeActive($query)
    {
        return $query->where('active', 1);
    }
}
