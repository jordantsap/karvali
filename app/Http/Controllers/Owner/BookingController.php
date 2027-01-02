<?php
namespace App\Http\Controllers\Owner;
use App\Services\ChangeNotification;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Booking;
class BookingController extends Controller {
    public function __construct()
    {
        $this->middleware('role:Accommodation/Rooms Owner');
    }

    public function index(\Illuminate\Http\Request $request) {
        $filters = $request->only(['status', 'payment_status', 'payment_method', 'from', 'to', 'search']);
        $query = Booking::with('room.accommodation', 'user', 'extras')
            ->whereHas('room.accommodation', fn ($q) => $q->where('user_id', auth()->id()))
            ->filter($filters)->latest();
        \App\Services\DashboardFilters::applySort($query, ['status' => ['status', 'asc'], 'price_asc' => ['total_price', 'asc'], 'price_desc' => ['total_price', 'desc'], 'date_asc' => ['check_in_date', 'asc'], 'date_desc' => ['check_in_date', 'desc']]);
        $bookings = $query->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        return view('auth.bookings.index', compact('bookings', 'filters'));
    }
    public function confirm(Booking $booking) { return $this->setStatus($booking, Status::CONFIRMED); }
    public function reject(Booking $booking) { return $this->setStatus($booking, Status::REJECTED); }
    public function cancel(Booking $booking) { return $this->setStatus($booking, Status::CANCELEDBYADMIN); }
    public function markPaid(Booking $booking) {
        $this->authorizeOwnership($booking->room?->accommodation?->user_id);
        $paid = $booking->payment_method === 'deposit_transfer' && $booking->amount_paid < $booking->deposit_amount
            ? $booking->deposit_amount : $booking->total_price;
        $beforeNotification = ChangeNotification::snapshot($booking);
        $booking->update(['amount_paid' => $paid,
            'payment_status' => $paid >= $booking->total_price ? 'paid' : 'deposit_paid']);
        return back()->with(ChangeNotification::updated('booking', $beforeNotification, $booking, ['payment_status','amount_paid']));
    }
    private function setStatus(Booking $booking, string $status) {
        $this->authorizeOwnership($booking->room?->accommodation?->user_id);
        $beforeNotification = ChangeNotification::snapshot($booking);
        if (!$booking->applyStatus($status)) {
            return back()->withErrors(['status' => __('panel.cannot_change_booking_status')]);
        }
        return back()->with(ChangeNotification::updated('booking', $beforeNotification, $booking, ['status']));
    }
}
