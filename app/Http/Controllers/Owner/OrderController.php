<?php
namespace App\Http\Controllers\Owner;
use App\Services\ChangeNotification;
use App\Http\Controllers\Controller;
use App\Mail\OrderStatusChanged;
use App\Models\Order;
use Illuminate\Http\Request;
use App\Services\SafeMailer;
// Παραγγελίες πωλητή: μόνο των δικών του εταιρειών.
class OrderController extends Controller {
    public function __construct()
    {
        $this->middleware('role:Company/Products Owner');
    }

    public function index(Request $request) {
        $filters = $request->only(['status', 'payment_status', 'payment_method', 'delivery_method', 'from', 'to', 'search']);
        $query = Order::with('company', 'user', 'lines')
            ->whereHas('company', fn ($q) => $q->where('user_id', auth()->id()))
            ->filter($filters)->latest();
        \App\Services\DashboardFilters::applySort($query, ['status' => ['status', 'asc'], 'price_asc' => ['billing_total', 'asc'], 'price_desc' => ['billing_total', 'desc'], 'date_asc' => ['created_at', 'asc'], 'date_desc' => ['created_at', 'desc']]);
        $orders = $query->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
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
        $beforeNotification = ChangeNotification::snapshot($order);
        $order->markPaid();
        return back()->with(ChangeNotification::updated('order', $beforeNotification, $order, ['payment_status','amount_paid']));
    }
    private function setStatus(Order $order, string $status) {
        $this->authorizeOwnership($order->company?->user_id);
        $beforeNotification = ChangeNotification::snapshot($order);
        if (!$order->applyStatus($status)) {
            return back()->withErrors(['status' => __('panel.cannot_change_order_status')]);
        }
        if ($order->billing_email) {
            SafeMailer::queue(new OrderStatusChanged($order, $order->billing_email), ['order_id' => $order->id]);
        }
        return back()->with(ChangeNotification::updated('order', $beforeNotification, $order, ['status']));
    }
}
