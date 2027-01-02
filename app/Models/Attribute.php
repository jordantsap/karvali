<?php

namespace App\Models;

use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Attribute extends Model implements TranslatableContract
{
    use HasFactory, Translatable;

    protected array $translatedAttributes = [
        'title',
        'slug',
    ];

    protected $fillable = [
        'product_type_id',
        'attribute_type_id',
        'created_by',
    ];

    public function productType(): BelongsTo
    {
        return $this->belongsTo(ProductType::class);
    }

    public function attributeType(): BelongsTo
    {
        return $this->belongsTo(AttributeType::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function canBeManagedBy(?User $user): bool
    {
        return (bool) ($user && (
            $user->hasAnyRole(['Super-Admin', 'Admin'])
            || ($this->created_by !== null && (int) $this->created_by === (int) $user->id)
        ));
    }
    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class)
            ->withPivot('value');
    }

}
