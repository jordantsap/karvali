<?php
namespace App\Http\Controllers\Owner;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Services\SafeMailer;
// Παραγγελίες πωλητή: μόνο των δικών του εταιρειών.
class OrderController extends Controller {
    public function index(Request $request) {
        $filters = $request->only(['status', 'from', 'to', 'search']);
        $orders = Order::with('company', 'user', 'lines')
            ->whereHas('company', fn ($q) => $q->where('user_id', auth()->id()))
            ->filter($filters)->latest()->paginate(20)->withQueryString();
        return view('auth.orders.index', compact('orders', 'filters'));
    }
    public function confirm(Order $order) { return $this->setStatus($order, 'Confirmed'); }
    public function ship(Order $order) { return $this->setStatus($order, 'Shipped'); }
    public function ready(Order $order) { return $this->setStatus($order, 'ReadyForPickup'); }
    public function complete(Order $order) { return $this->setStatus($order, 'Completed'); }
    public function reject(Order $order) { return $this->setStatus($order, 'Rejected'); }
    public function cancel(Order $order) { return $this->setStatus($order, 'Cancelled'); }
    public function markPaid(Order $order) {
        $this->authorizeOwnership($order->company?->user_id);
        $order->markPaid();
        return back()->with('success', __('panel.order') . ' #' . $order->id . ': ' . $order->payment_status);
    }
    private function setStatus(Order $order, string $status) {
        $this->authorizeOwnership($order->company?->user_id);
        if (!$order->applyStatus($status)) {
            return back()->withErrors(['status' => __('panel.cannot_change_order_status')]);
        }
        if ($order->billing_email) {
            SafeMailer::queue(new OrderStatusChanged($order, $order->billing_email), ['order_id' => $order->id]);
        }
        return back()->with('success', __('panel.order') . ' #' . $order->id . ': ' . $status);
    }
}
