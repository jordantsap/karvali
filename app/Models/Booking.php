<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Astrotomic\Translatable\Contracts\Translatable as TranslatableContract;
use Astrotomic\Translatable\Translatable;
use App\Enums\Status;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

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
        'room_total' => 'decimal:2',
        'extras_total' => 'decimal:2',
        'cancellation_fee_percent' => 'decimal:2',
        'cancellation_fee' => 'decimal:2',
        'cancelled_at' => 'datetime',
//        'check_out_time' => 'date:d-m-Y',
//        'check_in_time' => 'date:d-m-Y',
    ];
    protected $fillable = ['check_in_date', 'check_out_date','room_id','user_id','adults','children', 'status','email','total_price','nights','payment_method','payment_status','amount_paid','deposit_amount','room_total','extras_total','cancellation_free_days','cancellation_fee_percent','cancellation_fee','cancelled_at'];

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
    // Snapshot έξτρα της κράτησης (τίτλος el/en + τιμή όπως κρατήθηκαν).
    public function extras()
    {
        return $this->hasMany(BookingExtra::class);
    }

    // Επιτρεπτή ροή (owner/admin/πελάτης): Pending→Confirmed/Rejected/Cancelled,
    // Confirmed→Cancelled. Rejected/Cancelled είναι τελικές: δεν «ανασταίνονται».
    public function canTransitionTo(string $status): bool
    {
        return match ($status) {
            Status::CONFIRMED, Status::REJECTED => $this->status === Status::PENDING,
            Status::CANCELEDBYADMIN, Status::CANCELEDBYUSER =>
                in_array($this->status, [Status::PENDING, Status::CONFIRMED], true),
            default => false,
        };
    }

    // Αλλαγή κατάστασης με κλείδωμα γραμμής: ο έλεγχος ξαναγίνεται μέσα στο
    // transaction, ώστε δύο ταυτόχρονες ενέργειες να μην περάσουν και οι δύο.
    public function applyStatus(string $status, array $extraAttributes = []): bool
    {
        return DB::transaction(function () use ($status, $extraAttributes) {
            $locked = static::whereKey($this->getKey())->lockForUpdate()->first();
            if (!$locked || !$locked->canTransitionTo($status)) {
                return false;
            }
            $attributes = array_merge($extraAttributes, ['status' => $status]);
            if (in_array($status, [Status::CANCELEDBYADMIN, Status::CANCELEDBYUSER], true)
                && empty($attributes['cancelled_at'])) {
                $attributes['cancelled_at'] = now();
            }
            $locked->update($attributes);
            $this->forceFill($attributes);
            return true;
        });
    }

    // Φίλτρα λίστας: status, from, to, search (email ή όνομα χρήστη).
    public function scopeFilter($query, array $filters)
    {
        return $query
            ->when(!empty($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(!empty($filters['payment_status']), fn ($q) => $q->where('payment_status', $filters['payment_status']))
            ->when(!empty($filters['payment_method']), fn ($q) => $q->where('payment_method', $filters['payment_method']))
            ->when(!empty($filters['from']), fn ($q) => $q->whereDate('check_in_date', '>=', $filters['from']))
            ->when(!empty($filters['to']), fn ($q) => $q->whereDate('check_out_date', '<=', $filters['to']))
            ->when(!empty($filters['search']), function ($q) use ($filters) {
                $term = '%' . $filters['search'] . '%';
                $q->where(function ($w) use ($term) {
                    $w->where('email', 'like', $term)
                      ->orWhereHas('user', fn ($u) => $u->where('fullname', 'like', $term)
                          ->orWhere('username', 'like', $term)->orWhere('email', 'like', $term));
                });
            });
    }
}
