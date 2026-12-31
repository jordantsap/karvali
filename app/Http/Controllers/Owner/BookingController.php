<?php
namespace App\Http\Controllers\Owner;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Booking;
class BookingController extends Controller {
    public function index(\Illuminate\Http\Request $request) {
        $filters = $request->only(['status', 'from', 'to', 'search']);
        $bookings = Booking::with('room.accommodation', 'user', 'extras')
            ->whereHas('room.accommodation', fn ($q) => $q->where('user_id', auth()->id()))
            ->filter($filters)
            ->latest()->paginate(20)->withQueryString();
        return view('auth.bookings.index', compact('bookings', 'filters'));
    }
    public function confirm(Booking $booking) { return $this->setStatus($booking, Status::CONFIRMED); }
    public function reject(Booking $booking) { return $this->setStatus($booking, Status::REJECTED); }
    public function cancel(Booking $booking) { return $this->setStatus($booking, Status::CANCELEDBYADMIN); }
    public function markPaid(Booking $booking) {
        $this->authorizeOwnership($booking->room?->accommodation?->user_id);
        $paid = $booking->payment_method === 'deposit_transfer' && $booking->amount_paid < $booking->deposit_amount
            ? $booking->deposit_amount : $booking->total_price;
        $booking->update(['amount_paid' => $paid,
            'payment_status' => $paid >= $booking->total_price ? 'paid' : 'deposit_paid']);
        return back()->with('success', 'Booking #' . $booking->id . ': ' . $booking->payment_status);
    }
    private function setStatus(Booking $booking, string $status) {
        $this->authorizeOwnership($booking->room?->accommodation?->user_id);
        if (!$booking->applyStatus($status)) {
            return back()->withErrors(['status' => __('panel.cannot_change_booking_status')]);
        }
        return back()->with('success', 'Booking #' . $booking->id . ': ' . $status);
    }
}
