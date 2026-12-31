<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
class RoomSeasonalPrice extends Model {
    use HasFactory;
    protected $fillable = ['room_id','name','start_date','end_date','price','active'];
    protected $casts = ['start_date'=>'date:Y-m-d','end_date'=>'date:Y-m-d','price'=>'decimal:2','active'=>'boolean'];
    public function room() { return $this->belongsTo(Room::class); }
    // Επικάλυψη με άλλη περίοδο του ίδιου δωματίου (άκρα συμπεριλαμβάνονται).
    public function overlapsExisting(): bool {
        return static::where('room_id', $this->room_id)
            ->when($this->exists, fn ($q) => $q->whereKeyNot($this->getKey()))
            ->whereDate('start_date', '<=', $this->end_date)
            ->whereDate('end_date', '>=', $this->start_date)
            ->exists();
    }
}
