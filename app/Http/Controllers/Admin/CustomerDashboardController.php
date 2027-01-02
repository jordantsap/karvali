<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Mail\BookingCancelled;
use App\Mail\OrderStatusChanged;
use App\Models\Booking;
use App\Models\Order;
use App\Services\ChangeNotification;
use App\Services\RoomPricing;
use App\Services\SafeMailer;

/**
 * Personal account pages inside the dashboard (Customer + owner roles,
 * same account/email). A signed-in user only ever sees/cancels their own.
 */
class CustomerDashboardController extends Controller
{
    public function __construct()
    {
        // Customer + owner roles; Blogger/Admin/Super-Admin need an eligible role too.
        $this->middleware('role:Customer|Company/Products Owner|Accommodation/Rooms Owner|Venue/Events Owner|Group/Events Owner');
    }

    public function myOrders()
    {
        $orders = Order::with('company.translations', 'lines')
            ->where('user_id', auth()->id())
            ->latest()
            ->paginate(20);

        return view('admin.customer.my-orders', compact('orders'));
    }

    public function cancelOrder(Order $order)
    {
        abort_unless((int) $order->user_id === (int) auth()->id(), 403);

        $beforeNotification = ChangeNotification::snapshot($order);
        if ($order->status !== 'Pending' || !$order->applyStatus('Cancelled')) {
            return back()->withErrors(['cancel' => __('front.cannot_cancel_order')]);
        }

        $sellerEmail = $order->company?->email ?? $order->company?->user?->email ?? null;
        if ($sellerEmail) {
            SafeMailer::queue(new OrderStatusChanged($order, $sellerEmail), ['order_id' => $order->id]);
        }

        return back()->with(ChangeNotification::updated('order', $beforeNotification, $order, ['status']));
    }

    public function myBookings()
    {
        $bookings = Booking::with('room.translations', 'room.accommodation.translations', 'extras')
            ->where('user_id', auth()->id())
            ->latest('check_in_date')
            ->paginate(20);

        return view('admin.customer.my-bookings', compact('bookings'));
    }

    public function cancelBooking(Booking $booking)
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
            SafeMailer::sendTo($recipient, new BookingCancelled($booking), ['booking_id' => $booking->id]);
        }

        return back()->with(ChangeNotification::updated('booking', $beforeNotification, $booking, ['status', 'cancellation_fee']));
    }
}
