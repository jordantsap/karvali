<?php

namespace App\Http\Controllers\Client;

use App\Services\ChangeNotification;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Room;
use App\Services\EventService;
use App\Services\RoomPricing;
use App\Services\SafeMailer;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BookingController extends Controller
{
    public function index()
    {
        return Booking::all();
        return view('bookings.index');
    }
//    public function create()
//    {
//        $room = Room::all();
//        return view('bookings.create',compact('room'));
//    }

    public function store(Request $request, $roomId)
    {
        $room = Room::findOrFail($roomId);

        $data = $request->validate([
            'name' => 'nullable|string|max:255',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'adults' => 'required|integer|min:1|max:100',
            'children' => 'nullable|integer|min:0|max:100',
            'email' => 'nullable|email|max:255',
            'payment_method' => 'nullable|in:cash_on_arrival,bank_transfer,deposit_transfer',
            'extras' => 'nullable|array|max:50',
            'extras.*' => 'integer',
        ]);
        $extraIds = $data['extras'] ?? [];

        $checkInDate = $data['check_in_date'];
        $checkOutDate = $data['check_out_date'];
        $adults = (int) $data['adults'];
        $children = (int) ($data['children'] ?? 0);
        $nights = Carbon::parse($checkInDate)->diffInDays(Carbon::parse($checkOutDate));
        $maxNights = max(1, (int) config('booking.max_nights', 365));
        if ($nights > $maxNights) {
            throw ValidationException::withMessages([
                'check_out_date' => __('front.booking_too_long', ['nights' => $maxNights]),
            ]);
        }
        $paymentMethod = $data['payment_method'] ?? 'cash_on_arrival';

        // Έλεγχος διαθεσιμότητας + δημιουργία ατομικά: κλειδώνουμε τη γραμμή
        // του δωματίου (και τις επικαλυπτόμενες κρατήσεις), ώστε δύο
        // ταυτόχρονα αιτήματα για τις ίδιες ημερομηνίες να μην περάσουν και
        // τα δύο. Το δεύτερο περιμένει, ξαναελέγχει και απορρίπτεται.
        $booking = DB::transaction(function () use (
            $room, $data, $checkInDate, $checkOutDate, $adults, $children, $nights, $paymentMethod, $extraIds
        ) {
            $lockedRoom = Room::whereKey($room->getKey())->lockForUpdate()->firstOrFail();

            if ((int) $lockedRoom->active !== 1) {
                throw ValidationException::withMessages([
                    'availability' => __('front.room_not_available'),
                ]);
            }
            $this->assertCapacity($lockedRoom, $adults, $children);

            $overlaps = $lockedRoom->bookings()
                ->whereIn('status', [Status::PENDING, Status::CONFIRMED])
                ->where('check_in_date', '<', $checkOutDate)
                ->where('check_out_date', '>', $checkInDate)
                ->lockForUpdate()
                ->exists();
            if ($overlaps) {
                throw ValidationException::withMessages([
                    'availability' => __('front.room_not_available'),
                ]);
            }

            // Μία τιμολόγηση για όλα: εποχικές τιμές + έξτρα + προκαταβολή + snapshot πολιτικής.
            $quote = app(RoomPricing::class)->quote($lockedRoom, $checkInDate, $checkOutDate, $extraIds, $paymentMethod);
            if (!$quote['meets_min_nights']) {
                throw ValidationException::withMessages([
                    'check_out_date' => __('front.booking_min_nights', ['nights' => $quote['min_nights']]),
                ]);
            }

            $booking = Booking::create([
                'room_id' => $lockedRoom->id,
                'user_id' => auth()->id(),
                'name' => $data['name'] ?? null,
                'email' => $data['email'] ?? auth()->user()?->email,
                'check_in_date' => $checkInDate,
                'check_out_date' => $checkOutDate,
                'adults' => $adults,
                'children' => $children,
                'status' => Status::PENDING,
                'nights' => $quote['nights'],
                'room_total' => $quote['room_total'],
                'extras_total' => $quote['extras_total'],
                'total_price' => $quote['total'],
                'cancellation_free_days' => $quote['cancellation_free_days'],
                'cancellation_fee_percent' => $quote['cancellation_fee_percent'],
                'payment_method' => $paymentMethod,
                'payment_status' => $paymentMethod === 'cash_on_arrival'
                    ? 'unpaid' : 'awaiting_transfer',
                'deposit_amount' => $quote['deposit_amount'],
            ]);
            foreach ($quote['extras'] as $extra) {
                $booking->extras()->create($extra);
            }
            $booking->load('extras');
            $booking->setRelation('room', $lockedRoom);
            return $booking;
        });

        // Email σε επισκέπτη και ιδιοκτήτη (αν υπάρχει διεύθυνση), μετά το
        // commit: αποτυχία email δεν πρέπει να ακυρώσει την κράτηση.
        $recipients = array_filter([
            $booking->email,
            $booking->room?->accommodation?->user?->email,
            $booking->room?->accommodation?->email,
        ]);
        foreach (array_unique($recipients) as $recipient) {
            SafeMailer::sendTo($recipient, new \App\Mail\BookingCreated($booking),
                ['booking_id' => $booking->id]);
        }
        return redirect()->back()->with(ChangeNotification::created('booking', $booking, ['check_in_date','check_out_date','nights','total_price','status']));
    }

    // Χωρητικότητα: σύνολο επισκεπτών έναντι capacity, και χωριστά όρια
    // adults/kids όταν είναι αριθμητικά συμπληρωμένα (kids=0 = χωρίς παιδιά).
    // capacity=0/κενό θεωρείται «δεν ορίστηκε» και δεν μπλοκάρει.
    private function assertCapacity(Room $room, int $adults, int $children): void
    {
        $exceeded = ((int) $room->capacity > 0 && $adults + $children > (int) $room->capacity)
            || (is_numeric($room->adults) && (int) $room->adults > 0 && $adults > (int) $room->adults)
            || (is_numeric($room->kids) && $children > (int) $room->kids);
        if ($exceeded) {
            throw ValidationException::withMessages([
                'capacity' => __('front.booking_capacity_exceeded'),
            ]);
        }
    }


    // JSON: κλεισμένες ημερομηνίες δωματίου (μόνο Pending/Confirmed).
    public function blockedDates($roomId)
    {
        $room = Room::findOrFail($roomId);
        $ranges = $room->bookings()
            ->whereIn('status', [Status::PENDING, Status::CONFIRMED])
            ->where('check_out_date', '>=', now()->toDateString())
            ->orderBy('check_in_date')
            ->get(['check_in_date', 'check_out_date'])
            ->map(fn ($b) => [
                'start' => \Carbon\Carbon::parse($b->check_in_date)->toDateString(),
                'end' => \Carbon\Carbon::parse($b->check_out_date)->toDateString(),
            ])->values();
        return response()->json(['blocked' => $ranges]);
    }

    // Οι κρατήσεις μου: μόνο του συνδεδεμένου χρήστη.
    public function myBookings()
    {
        $bookings = Booking::with('room.accommodation', 'extras')
            ->where('user_id', auth()->id())
            ->latest('check_in_date')->paginate(20);
        return view('front.my-bookings', compact('bookings'));
    }

    // Ακύρωση από τον πελάτη: μόνο δική του, Pending/Confirmed, πριν το check-in.
    public function cancelMine(Booking $booking)
    {
        abort_unless((int) $booking->user_id === (int) auth()->id(), 403);
        if (!in_array($booking->status, [Status::PENDING, Status::CONFIRMED], true)
            || \Carbon\Carbon::parse($booking->check_in_date)->isPast()) {
            return back()->withErrors(['cancel' => __('front.cannot_cancel_booking')]);
        }
        $beforeNotification = ChangeNotification::snapshot($booking);
        $fee = app(RoomPricing::class)->cancellationFee($booking);
        if (!$booking->applyStatus(Status::CANCELEDBYUSER, ['cancellation_fee' => $fee])) {
            return back()->withErrors(['cancel' => __('front.cannot_cancel_booking')]);
        }
        $booking->load('extras');
        $recipients = array_filter([
            $booking->room?->accommodation?->user?->email,
            $booking->room?->accommodation?->email,
        ]);
        foreach (array_unique($recipients) as $recipient) {
            SafeMailer::sendTo($recipient, new \App\Mail\BookingCancelled($booking),
                ['booking_id' => $booking->id]);
        }
        return back()->with(ChangeNotification::updated('booking', $beforeNotification, $booking, ['status','cancellation_fee']));
    }

    // JSON για το JavaScript: τιμή και διαθεσιμότητα, πάντα από τον server.
    public function quote(Request $request, $roomId)
    {
        $room = Room::findOrFail($roomId);
        // Τα έξτρα έρχονται ως extras[]=1&extras[]=2 ή extras=1,2 (από το JS).
        if (is_string($request->input('extras'))) {
            $request->merge(['extras' => array_filter(explode(',', $request->input('extras')))]);
        }
        $data = $request->validate([
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'payment_method' => 'nullable|in:cash_on_arrival,bank_transfer,deposit_transfer',
            'extras' => 'nullable|array|max:50',
            'extras.*' => 'integer',
        ]);
        try {
            $quote = app(RoomPricing::class)->quote($room, $data['check_in_date'], $data['check_out_date'],
                $data['extras'] ?? [], $data['payment_method'] ?? null);
        } catch (ValidationException $e) {
            return response()->json(['available' => false, 'message' => __('front.extra_not_available')], 422);
        }
        $available = (int) $room->active === 1
            && $quote['meets_min_nights']
            && $quote['nights'] <= max(1, (int) config('booking.max_nights', 365))
            && $room->isAvailable($data['check_in_date'], $data['check_out_date']);
        return response()->json([
            'available' => $available,
            'message' => !$quote['meets_min_nights']
                ? __('front.booking_min_nights', ['nights' => $quote['min_nights']])
                : ($available ? null : __('front.room_not_available')),
            'nights' => $quote['nights'],
            'min_nights' => $quote['min_nights'],
            'nightly' => $quote['nightly'],
            'room_total' => number_format($quote['room_total'], 2, '.', ''),
            'extras' => $quote['extras'],
            'extras_total' => number_format($quote['extras_total'], 2, '.', ''),
            'total_price' => number_format($quote['total'], 2, '.', ''),
            'deposit_amount' => $quote['deposit_amount'],
            'cancellation_free_days' => $quote['cancellation_free_days'],
            'cancellation_fee_percent' => $quote['cancellation_fee_percent'],
        ]);
    }
}
