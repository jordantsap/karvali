<?php
namespace App\Services;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomExtra;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
/**
 * Μία πηγή αλήθειας για τιμή δωματίου: quote, αποθήκευση κράτησης και
 * προκαταβολή περνούν από εδώ, ώστε να μην αποκλίνουν ποτέ.
 * Εποχική τιμή ισχύει για κάθε νύχτα μέσα στο [start_date, end_date].
 */
class RoomPricing {
    /**
     * @param array<int|string> $extraIds επιλεγμένα έξτρα του δωματίου
     * @return array{nights:int,min_nights:int,meets_min_nights:bool,nightly:array,room_total:float,
     *   extras:array,extras_total:float,total:float,deposit_amount:float,
     *   cancellation_free_days:int,cancellation_fee_percent:float}
     */
    public function quote(Room $room, $checkIn, $checkOut, array $extraIds = [], ?string $paymentMethod = null): array {
        $in = Carbon::parse($checkIn)->startOfDay();
        $out = Carbon::parse($checkOut)->startOfDay();
        $nights = max(0, (int) $in->diffInDays($out, false));
        $minNights = max(1, (int) ($room->min_nights ?? 1));

        $seasonal = $nights > 0 ? $room->seasonalPrices()->where('active', 1)
            ->whereDate('start_date', '<=', $out->copy()->subDay()->toDateString())
            ->whereDate('end_date', '>=', $in->toDateString())
            ->orderBy('start_date')->get() : collect();

        $nightly = []; $roomTotal = 0.0;
        for ($i = 0; $i < $nights; $i++) {
            $date = $in->copy()->addDays($i);
            $season = $seasonal->first(fn ($s) =>
                $date->betweenIncluded(Carbon::parse($s->start_date)->startOfDay(), Carbon::parse($s->end_date)->startOfDay()));
            $price = round((float) ($season?->price ?? $room->price), 2);
            $roomTotal += $price;
            $nightly[] = ['date' => $date->toDateString(), 'price' => $price,
                'seasonal_price_id' => $season?->id, 'seasonal_name' => $season?->name];
        }
        $roomTotal = round($roomTotal, 2);

        $extras = []; $extrasTotal = 0.0;
        $ids = array_values(array_unique(array_filter(array_map('intval', $extraIds))));
        if ($ids) {
            $found = $room->extras()->where('active', 1)->whereIn('id', $ids)
                ->with('translations')->get()->keyBy('id');
            if ($found->count() !== count($ids)) {
                throw ValidationException::withMessages(['extras' => __('front.extra_not_available')]);
            }
            foreach ($ids as $id) {
                $extra = $found[$id];
                $total = round((float) $extra->price * ($extra->charge_type === RoomExtra::PER_NIGHT ? $nights : 1), 2);
                $extrasTotal += $total;
                $extras[] = ['room_extra_id' => $extra->id,
                    'title_el' => $extra->titleFor('el'), 'title_en' => $extra->titleFor('en'),
                    'price' => round((float) $extra->price, 2), 'charge_type' => $extra->charge_type,
                    'nights' => $nights, 'total' => $total];
            }
        }
        $extrasTotal = round($extrasTotal, 2);
        $total = round($roomTotal + $extrasTotal, 2);

        return [
            'nights' => $nights,
            'min_nights' => $minNights,
            'meets_min_nights' => $nights >= $minNights,
            'nightly' => $nightly,
            'room_total' => $roomTotal,
            'extras' => $extras,
            'extras_total' => $extrasTotal,
            'total' => $total,
            'deposit_amount' => $paymentMethod === 'deposit_transfer'
                ? round($total * (float) config('booking.deposit_percent', 30) / 100, 2) : 0.0,
            'cancellation_free_days' => max(0, (int) ($room->cancellation_free_days ?? 0)),
            'cancellation_fee_percent' => round((float) ($room->cancellation_fee_percent ?? 0), 2),
        ];
    }

    // Χρέωση ακύρωσης από το snapshot της κράτησης (όχι από τη σημερινή πολιτική).
    // Δωρεάν όταν η ακύρωση γίνεται τουλάχιστον cancellation_free_days πριν το check-in.
    public function cancellationFee(Booking $booking, $when = null): float {
        $percent = (float) ($booking->cancellation_fee_percent ?? 0);
        if ($percent <= 0) return 0.0;
        $daysBefore = (int) Carbon::parse($when ?? now())->startOfDay()
            ->diffInDays(Carbon::parse($booking->check_in_date)->startOfDay(), false);
        if ($daysBefore >= (int) ($booking->cancellation_free_days ?? 0)) return 0.0;
        return round((float) $booking->total_price * $percent / 100, 2);
    }
}
