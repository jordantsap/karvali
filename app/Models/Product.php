<?php

namespace App\Models;

use App\Models\unused\Field;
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
        'active','sold_out',
    ];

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
