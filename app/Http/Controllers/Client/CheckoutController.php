<?php
namespace App\Http\Controllers\Client;
use App\Http\Controllers\Controller;
use App\Mail\OrderPlaced;
use App\Mail\OrderReceived;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\Product;
use Gloudemans\Shoppingcart\Facades\Cart;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Services\SafeMailer;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CheckoutController extends Controller
{
    public function index(Request $request)
    {
        if (Cart::instance('default')->count() == 0) {
            return redirect()->route('front.companies')->with('warning', __('alerts.noproducts'));
        }
        $delivery = in_array($request->query('delivery_method'), ['pickup', 'shipping'], true)
            ? $request->query('delivery_method') : 'pickup';
        $payment = in_array($request->query('payment_method'), ['cash_on_delivery', 'bank_transfer', 'deposit_transfer'], true)
            ? $request->query('payment_method') : 'cash_on_delivery';
        return view('cart.checkout', $this->totals($delivery, $payment));
    }

    // Ένας δρόμος παραγγελίας: επισκέπτης ή συνδεδεμένος, τιμές πάντα από τη βάση.
    public function store(Request $request)
    {
        // Παγίδα για robots: κρυφό πεδίο που άνθρωπος δεν συμπληρώνει ποτέ.
        if (filled($request->input('website'))) {
            return redirect()->route('confirmation.index');
        }
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'phone' => 'required|string|max:50',
            'delivery_method' => ['required', Rule::in(['pickup', 'shipping'])],
            'payment_method' => ['required', Rule::in(['cash_on_delivery', 'bank_transfer', 'deposit_transfer'])],
            'address' => 'required_if:delivery_method,shipping|nullable|string|max:255',
            'city' => 'required_if:delivery_method,shipping|nullable|string|max:255',
            'province' => 'nullable|string|max:255',
            'postalcode' => 'required_if:delivery_method,shipping|nullable|string|max:20',
            'otherinfo' => 'nullable|string|max:2000',
        ]);
        $items = Cart::instance('default')->content();
        if ($items->isEmpty()) {
            return redirect()->route('front.companies')->with('warning', __('alerts.noproducts'));
        }

        $orders = DB::transaction(function () use ($data, $items) {
            // Κλείδωμα γραμμών: έλεγχος αποθέματος και μείωση ατομικά.
            $products = Product::where('active', 1)->whereIn('id', $items->pluck('id'))
                ->lockForUpdate()->get()->keyBy('id');
            $lines = [];
            foreach ($items as $item) {
                $product = $products->get($item->id);
                if (!$product) {
                    throw ValidationException::withMessages(['cart' => __('front.product_unavailable')]);
                }
                if ((int) $product->stock < (int) $item->qty) {
                    throw ValidationException::withMessages(['cart' => __('front.not_enough_stock', ['title' => $product->title])]);
                }
                $lines[] = ['product' => $product, 'qty' => (int) $item->qty];
            }
            $orders = [];
            // Μία παραγγελία ανά εταιρεία, με τον ΙΔΙΟ υπολογισμό που
            // δείχνει η σελίδα checkout (calculateTotals) — καμία απόκλιση.
            $calc = $this->calculateTotals($lines, $data['delivery_method'], $data['payment_method']);
            foreach ($calc['groups'] as $companyId => $groupTotals) {
                $group = collect($lines)->filter(fn ($l) => ($l['product']->company_id ?? 0) == $companyId);
                $subtotal = $groupTotals['subtotal'];
                $vat = $groupTotals['vat'];
                $shipping = $groupTotals['shipping'];
                $total = $groupTotals['total'];
                $deposit = $groupTotals['deposit'];
                $order = Order::create([
                    'user_id' => auth()->id(),
                    'company_id' => $companyId ?: null,
                    'status' => 'Pending',
                    'payment_method' => $data['payment_method'],
                    'payment_status' => $data['payment_method'] === 'cash_on_delivery' ? 'pay_on_delivery' : 'awaiting_transfer',
                    'amount_paid' => 0,
                    'deposit_amount' => $deposit,
                    'delivery_method' => $data['delivery_method'],
                    'shipping_cost' => $shipping,
                    'billing_email' => $data['email'],
                    'billing_name' => $data['name'],
                    'billing_phone' => $data['phone'],
                    'billing_address' => $data['address'] ?? null,
                    'billing_city' => $data['city'] ?? null,
                    'billing_province' => $data['province'] ?? null,
                    'billing_postalcode' => $data['postalcode'] ?? null,
                    'billing_subtotal' => $subtotal,
                    'billing_tax' => $vat,
                    'billing_total' => $total,
                    'billing_other_info' => $data['otherinfo'] ?? null,
                ]);
                foreach ($group as $line) {
                    OrderProduct::create([
                        'order_id' => $order->id,
                        'product_id' => $line['product']->id,
                        'quantity' => $line['qty'],
                        'price' => $line['product']->price,
                        'title' => $line['product']->title,
                        'sku' => $line['product']->sku,
                    ]);
                    $line['product']->decrement('stock', $line['qty']);
                }
                $orders[] = $order;
            }
            return $orders;
        });

        foreach ($orders as $order) {
            // Αποτυχία email δεν ρίχνει 500: η παραγγελία έχει ήδη γίνει.
            SafeMailer::queue(new OrderPlaced($order), ['order_id' => $order->id]);
            $sellerEmail = $order->company->email ?? $order->company->user->email ?? null;
            if ($sellerEmail) {
                SafeMailer::queue(new OrderReceived($order, $sellerEmail), ['order_id' => $order->id]);
            }
        }
        Cart::instance('default')->destroy();
        return redirect()->route('confirmation.index')
            ->with(['message' => __('front.order_thanks'), 'alert-type' => 'success']);
    }

    private function shippingCost(string $method, float $subtotal): float
    {
        if ($method !== 'shipping') return 0;
        $threshold = (float) config('shop.free_shipping_threshold');
        if ($threshold > 0 && $subtotal >= $threshold) return 0;
        return (float) config('shop.shipping_cost');
    }

    /**
     * Μοναδικός υπολογισμός συνόλων, ανά εταιρεία (μία παραγγελία/εταιρεία):
     * υποσύνολο από τιμές βάσης, ΦΠΑ, αποστολή ανά εταιρεία (παραλαβή 0),
     * προκαταβολή ανά παραγγελία. Τον χρησιμοποιούν ΚΑΙ η εμφάνιση
     * checkout ΚΑΙ η αποθήκευση παραγγελίας, ώστε να μην αποκλίνουν ποτέ.
     *
     * @param array $lines [['product' => Product, 'qty' => int], ...]
     */
    private function calculateTotals(array $lines, string $deliveryMethod, ?string $paymentMethod): array
    {
        $groups = [];
        foreach (collect($lines)->groupBy(fn ($l) => $l['product']->company_id ?? 0) as $companyId => $group) {
            $subtotal = round($group->sum(fn ($l) => $l['product']->price * $l['qty']), 2);
            $vat = round($subtotal * config('shop.vat_percent') / 100, 2);
            $shipping = $this->shippingCost($deliveryMethod, $subtotal);
            $total = round($subtotal + $vat + $shipping, 2);
            $deposit = $paymentMethod === 'deposit_transfer'
                ? round($total * config('shop.deposit_percent') / 100, 2) : 0;
            $groups[$companyId] = [
                'company_id' => $companyId ?: null,
                'subtotal' => $subtotal,
                'vat' => $vat,
                'shipping' => $shipping,
                'total' => $total,
                'deposit' => $deposit,
            ];
        }
        $sum = fn ($key) => round(collect($groups)->sum($key), 2);
        return [
            'groups' => $groups,
            'subtotal' => $sum('subtotal'),
            'vat' => $sum('vat'),
            'shipping' => $sum('shipping'),
            'total' => $sum('total'),
            'deposit' => $sum('deposit'),
        ];
    }

    // Σύνολα για εμφάνιση, υπολογισμένα από τιμές βάσης (όχι session καλαθιού),
    // με τον ίδιο calculateTotals που χρεώνει το store().
    private function totals(string $deliveryMethod = 'pickup', ?string $paymentMethod = null): array
    {
        $items = Cart::instance('default')->content();
        // Μόνο ενεργά προϊόντα, όπως απαιτεί και το store().
        $products = Product::where('active', 1)->whereIn('id', $items->pluck('id'))->get()->keyBy('id');
        $lines = [];
        foreach ($items as $item) {
            if ($product = $products->get($item->id)) {
                $lines[] = ['product' => $product, 'qty' => (int) $item->qty];
            }
        }
        $calc = $this->calculateTotals($lines, $deliveryMethod, $paymentMethod);
        // Αποστολή αν επιλεγεί shipping, για την ετικέτα/JS (ανά εταιρεία).
        $shippingCalc = $this->calculateTotals($lines, 'shipping', $paymentMethod);
        return [
            'newSubtotal' => $calc['subtotal'],
            'newTax' => $calc['vat'],
            'newTotal' => $calc['total'],
            'subtotal' => $calc['subtotal'],
            'vat' => $calc['vat'],
            'shipping' => $calc['shipping'],
            'total' => $calc['total'],
            'deposit' => $calc['deposit'],
            'shippingCost' => $shippingCalc['shipping'],
            'groups' => array_values($shippingCalc['groups']),
            'productsById' => $products,
            'deliveryMethod' => $deliveryMethod,
            'paymentMethod' => $paymentMethod,
            'vatPercent' => (float) config('shop.vat_percent'),
            'depositPercent' => (float) config('shop.deposit_percent'),
            'discount' => 0,
        ];
    }
}
