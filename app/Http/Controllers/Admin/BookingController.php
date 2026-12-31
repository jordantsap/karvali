<?php
namespace App\Http\Controllers\Admin;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
// Όλες οι κρατήσεις, μόνο Super-Admin/Admin (role middleware στα routes + έλεγχος εδώ).
class BookingController extends Controller {
    public function index(Request $request) {
        $this->authorizeAdmin();
        $filters = $request->only(['status', 'from', 'to', 'search']);
        $bookings = Booking::with('room.accommodation.user', 'user', 'extras')
            ->filter($filters)->latest()->paginate(20)->withQueryString();
        return view('admin.bookings.index', compact('bookings', 'filters'));
    }
    public function confirm(Booking $booking) { return $this->setStatus($booking, Status::CONFIRMED); }
    public function reject(Booking $booking) { return $this->setStatus($booking, Status::REJECTED); }
    public function cancel(Booking $booking) { return $this->setStatus($booking, Status::CANCELEDBYADMIN); }
    public function markPaid(Booking $booking) {
        $this->authorizeAdmin();
        $paid = $booking->payment_method === 'deposit_transfer' && $booking->amount_paid < $booking->deposit_amount
            ? $booking->deposit_amount : $booking->total_price;
        $booking->update(['amount_paid' => $paid,
            'payment_status' => $paid >= $booking->total_price ? 'paid' : 'deposit_paid']);
        return back()->with('success', 'Booking #' . $booking->id . ': ' . $booking->payment_status);
    }
    private function setStatus(Booking $booking, string $status) {
        $this->authorizeAdmin();
        if (!$booking->applyStatus($status)) {
            return back()->withErrors(['status' => __('panel.cannot_change_booking_status')]);
        }
        return back()->with('success', 'Booking #' . $booking->id . ': ' . $status);
    }
    private function authorizeAdmin(): void {
        abort_unless(auth()->user()?->hasAnyRole(['Super-Admin', 'Admin']), 403);
    }
}
