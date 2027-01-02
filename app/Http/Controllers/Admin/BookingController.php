<?php
namespace App\Http\Controllers\Admin;
use App\Services\ChangeNotification;
use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Models\Booking;
use Illuminate\Http\Request;
// Όλες οι κρατήσεις, μόνο Super-Admin/Admin (role middleware στα routes + έλεγχος εδώ).
class BookingController extends Controller {
    public function index(Request $request) {
        $this->authorizeAdmin();
        $filters = $request->only(['status', 'payment_status', 'payment_method', 'from', 'to', 'search']);
        $query = Booking::with('room.accommodation.user', 'user', 'extras')->filter($filters)->latest();
        \App\Services\DashboardFilters::applySort($query, ['status' => ['status', 'asc'], 'price_asc' => ['total_price', 'asc'], 'price_desc' => ['total_price', 'desc'], 'date_asc' => ['check_in_date', 'asc'], 'date_desc' => ['check_in_date', 'desc']]);
        $bookings = $query->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        return view('admin.bookings.index', compact('bookings', 'filters'));
    }
    public function confirm(Booking $booking) { return $this->setStatus($booking, Status::CONFIRMED); }
    public function reject(Booking $booking) { return $this->setStatus($booking, Status::REJECTED); }
    public function cancel(Booking $booking) { return $this->setStatus($booking, Status::CANCELEDBYADMIN); }
    public function markPaid(Booking $booking) {
        $this->authorizeAdmin();
        $paid = $booking->payment_method === 'deposit_transfer' && $booking->amount_paid < $booking->deposit_amount
            ? $booking->deposit_amount : $booking->total_price;
        $beforeNotification = ChangeNotification::snapshot($booking);
        $booking->update(['amount_paid' => $paid,
            'payment_status' => $paid >= $booking->total_price ? 'paid' : 'deposit_paid']);
        return back()->with(ChangeNotification::updated('booking', $beforeNotification, $booking, ['payment_status','amount_paid']));
    }
    private function setStatus(Booking $booking, string $status) {
        $this->authorizeAdmin();
        $beforeNotification = ChangeNotification::snapshot($booking);
        if (!$booking->applyStatus($status)) {
            return back()->withErrors(['status' => __('panel.cannot_change_booking_status')]);
        }
        return back()->with(ChangeNotification::updated('booking', $beforeNotification, $booking, ['status']));
    }
    private function authorizeAdmin(): void {
        abort_unless(auth()->user()?->hasAnyRole(['Super-Admin', 'Admin']), 403);
    }
}
