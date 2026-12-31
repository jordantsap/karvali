<?php
namespace App\Models;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class RoomExtra extends Model implements TranslatableContract {
    use HasFactory, Translatable;
    public const PER_NIGHT = 'per_night';
    public const PER_STAY = 'per_stay';
    protected $translatedAttributes = ['title','description'];
    protected $fillable = ['room_id','price','charge_type','active'];
    protected $casts = ['price'=>'decimal:2','active'=>'boolean'];
    public function room() { return $this->belongsTo(Room::class); }
    public function bookingExtras() { return $this->hasMany(BookingExtra::class); }
    public function titleFor(string $locale): ?string {
        return $this->translate($locale)?->title ?? $this->translate('el')?->title ?? $this->translate('en')?->title;
    }
}
