<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Mail\BookingCancelled;
use App\Mail\OrderStatusChanged;
use App\Models\Booking;
use App\Models\Order;
use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Services\PersonalAccess;
use App\Services\StatusLabels;
use Illuminate\Http\Request;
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
        // Explicit check (not a role-middleware string): Customer + owners.
        $this->middleware(function ($request, $next) {
            PersonalAccess::authorize(auth()->user());
            return $next($request);
        });
    }

    public function myOrders(Request $request)
    {
        $filters = $request->only(['status', 'payment_status', 'payment_method', 'delivery_method', 'from', 'to', 'search']);
        $query = Order::with('company.translations', 'lines')
            ->where('user_id', auth()->id())->filter($filters)->latest();
        DashboardFilters::applySort($query, ['status' => ['status', 'asc'], 'price_asc' => ['billing_total', 'asc'], 'price_desc' => ['billing_total', 'desc'], 'date_asc' => ['created_at', 'asc'], 'date_desc' => ['created_at', 'desc']]);
        $orders = $query->paginate(DashboardFilters::perPage())->withQueryString();

        return view('admin.customer.my-orders', compact('orders', 'filters'));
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

    public function myBookings(Request $request)
    {
        $filters = $request->only(['status', 'payment_status', 'payment_method', 'from', 'to', 'search']);
        $query = Booking::with('room.translations', 'room.accommodation.translations', 'extras')
            ->where('user_id', auth()->id())->filter($filters)->latest('check_in_date');
        DashboardFilters::applySort($query, ['status' => ['status', 'asc'], 'price_asc' => ['total_price', 'asc'], 'price_desc' => ['total_price', 'desc'], 'date_asc' => ['check_in_date', 'asc'], 'date_desc' => ['check_in_date', 'desc']]);
        $bookings = $query->paginate(DashboardFilters::perPage())->withQueryString();

        return view('admin.customer.my-bookings', compact('bookings', 'filters'));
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
