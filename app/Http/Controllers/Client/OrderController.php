<?php
namespace App\Http\Controllers\Client;

use App\Services\ChangeNotification;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use App\Services\SafeMailer;
// «Οι παραγγελίες μου»: μόνο του συνδεδεμένου πελάτη.
class OrderController extends Controller {
    public function myOrders() {
        $orders = Order::with('company', 'lines')
            ->where('user_id', auth()->id())->latest()->paginate(20);
        return view('front.my-orders', compact('orders'));
    }
    // Ακύρωση από πελάτη: μόνο δική του και μόνο Pending. Επαναφέρει απόθεμα.
    public function cancelMine(Order $order) {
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
}
