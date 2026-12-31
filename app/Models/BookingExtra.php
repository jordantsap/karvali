<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class BookingExtra extends Model {
    use HasFactory;
    protected $fillable = ['booking_id','room_extra_id','title_el','title_en','price','charge_type','nights','total'];
    protected $casts = ['price'=>'decimal:2','total'=>'decimal:2'];
    public function booking() { return $this->belongsTo(Booking::class); }
    public function roomExtra() { return $this->belongsTo(RoomExtra::class); }
    public function titleFor(?string $locale = null): ?string {
        $locale = $locale ?: app()->getLocale();
        return $locale === 'en' ? ($this->title_en ?? $this->title_el) : ($this->title_el ?? $this->title_en);
    }
}
