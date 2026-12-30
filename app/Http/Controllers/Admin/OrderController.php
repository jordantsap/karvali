<?php
namespace App\Http\Controllers\Admin;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Services\SafeMailer;
// Όλες οι παραγγελίες, μόνο Super-Admin/Admin (role middleware στα routes + έλεγχος εδώ).
class OrderController extends Controller {
    public function index(Request $request) {
        $this->authorizeAdmin();
        $filters = $request->only(['status', 'from', 'to', 'search']);
        $orders = Order::with('company.user', 'user', 'lines')
            ->filter($filters)->latest()->paginate(20)->withQueryString();
        return view('admin.orders.index', compact('orders', 'filters'));
    }
    public function confirm(Order $order) { return $this->setStatus($order, 'Confirmed'); }
    public function ship(Order $order) { return $this->setStatus($order, 'Shipped'); }
    public function ready(Order $order) { return $this->setStatus($order, 'ReadyForPickup'); }
    public function complete(Order $order) { return $this->setStatus($order, 'Completed'); }
    public function reject(Order $order) { return $this->setStatus($order, 'Rejected'); }
    public function cancel(Order $order) { return $this->setStatus($order, 'Cancelled'); }
    public function markPaid(Order $order) {
        $this->authorizeAdmin();
        $order->markPaid();
        return back()->with('success', __('panel.order') . ' #' . $order->id . ': ' . $order->payment_status);
    }
    private function setStatus(Order $order, string $status) {
        $this->authorizeAdmin();
        if (!$order->applyStatus($status)) {
            return back()->withErrors(['status' => __('panel.cannot_change_order_status')]);
        }
        if ($order->billing_email) {
            SafeMailer::queue(new OrderStatusChanged($order, $order->billing_email), ['order_id' => $order->id]);
        }
        return back()->with('success', __('panel.order') . ' #' . $order->id . ': ' . $status);
    }
    private function authorizeAdmin(): void {
        abort_unless(auth()->user()?->hasAnyRole(['Super-Admin', 'Admin']), 403);
    }
}
