<?php
namespace App\Http\Controllers\Client;
use App\Http\Controllers\Controller;
use App\Mail\OrderPlaced;
use App\Mail\OrderReceived;
use App\Models\Order;
use App\Models\OrderProduct;
use App\Models\OrderProductOption;
use App\Models\Company;
use App\Models\Product;
use App\Services\ProductOptions;
use App\Services\ShopTotals;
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
            'order_comment' => 'nullable|string|max:2000',
        ]);
        $items = Cart::instance('default')->content();
        if ($items->isEmpty()) {
            return redirect()->route('front.companies')->with('warning', __('alerts.noproducts'));
        }

        $orders = DB::transaction(function () use ($data, $items) {
            // Κλείδωμα γραμμών: έλεγχος αποθέματος και μείωση ατομικά.
            $products = Product::where('active', 1)->whereIn('id', $items->pluck('id'))
                ->lockForUpdate()->get()->keyBy('id');
            // Απόθεμα ελέγχεται αθροιστικά ανά προϊόν: το ίδιο προϊόν
            // μπορεί να είναι σε πολλές γραμμές με άλλες επιλογές.
            foreach ($items->groupBy('id') as $productId => $groupItems) {
                $product = $products->get($productId);
                if (!$product) {
                    throw ValidationException::withMessages(['cart' => __('front.product_unavailable')]);
                }
                if (!empty($product->sold_out)) { throw ValidationException::withMessages(['cart' => __('front.product_sold_out', ['title' => $product->title])]); }
                if ((int) $product->stock < (int) $groupItems->sum('qty')) {
                    throw ValidationException::withMessages(['cart' => __('front.not_enough_stock', ['title' => $product->title])]);
                }
            }
            $lines = [];
            foreach ($items as $item) {
                $product = $products->get($item->id);
                // Επιλογές ξαναεπικυρώνονται και η τιμή μονάδας
                // ξαναϋπολογίζεται από τη βάση· ό,τι έχει το session
                // του καλαθιού (τιμή/τίτλοι) αγνοείται.
                $resolved = ProductOptions::resolve(
                    $product, ProductOptions::idsFromCart($item->options));
                $lines[] = [
                    'product' => $product,
                    'qty' => (int) $item->qty,
                    'unit_price' => $resolved['unit_price'],
                    'snapshot' => $resolved['snapshot'],
                    'comment' => ProductOptions::commentFromCart($item->options),
                ];
            }
            $orders = [];
            // Μία παραγγελία ανά εταιρεία, με τον ΙΔΙΟ υπολογισμό που
            // δείχνει η σελίδα checkout (ShopTotals) — καμία απόκλιση.
            $calc = ShopTotals::calculate($lines, $data['delivery_method'], $data['payment_method']);
            foreach ($calc['groups'] as $companyId => $groupTotals) {
                $company = $companyId ? Company::find($companyId) : null;
                if ($company && ((isset($company->orders_open) && !$company->orders_open) || !empty($company->holiday_mode) || ((is_array($company->opening_hours) && $company->opening_hours) || (is_array($company->closed_days) && $company->closed_days)) && !$company->is_open_now)) { throw ValidationException::withMessages(['cart' => __('front.company_closed')]); }
                if ($company && $data['delivery_method'] === 'shipping' && isset($company->delivery_enabled) && !$company->delivery_enabled) { throw ValidationException::withMessages(['cart' => __('efood.delivery_unavailable')]); }
                if ($company && $data['delivery_method'] === 'pickup' && isset($company->pickup_enabled) && !$company->pickup_enabled) { throw ValidationException::withMessages(['cart' => __('efood.pickup_unavailable')]); }
                if ($company && (float)($company->minimum_order ?? 0) > 0 && (float)$groupTotals['subtotal'] < (float)$company->minimum_order) { throw ValidationException::withMessages(['cart' => __('front.minimum_order', ['amount' => number_format((float)$company->minimum_order,2)])]); }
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
                    'comment' => $data['order_comment'] ?? null,
                ]);
                foreach ($group as $line) {
                    $orderLine = OrderProduct::create([
                        'order_id' => $order->id,
                        'product_id' => $line['product']->id,
                        'quantity' => $line['qty'],
                        // Snapshot τελικής τιμής μονάδας (με επιλογές, χωρίς ΦΠΑ).
                        'price' => $line['unit_price'],
                        'title' => $line['product']->title,
                        'sku' => $line['product']->sku,
                        'comment' => $line['comment'],
                    ]);
                    // Snapshot επιλογών: τίτλοι el+en και price_delta.
                    foreach ($line['snapshot'] as $snapshot) {
                        OrderProductOption::create($snapshot + [
                            'order_product_id' => $orderLine->id,
                        ]);
                    }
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

    // Σύνολα για εμφάνιση, υπολογισμένα από τιμές βάσης (όχι session καλαθιού),
    // με τον ίδιο ShopTotals που χρεώνει το store().
    private function totals(string $deliveryMethod = 'pickup', ?string $paymentMethod = null): array
    {
        $items = Cart::instance('default')->content();
        // Μόνο ενεργά προϊόντα, όπως απαιτεί και το store().
        $products = Product::where('active', 1)->whereIn('id', $items->pluck('id'))->get()->keyBy('id');
        $lines = [];
        $cartLines = [];
        foreach ($items as $item) {
            if ($product = $products->get($item->id)) {
                $display = ProductOptions::cartLineDisplay($product, $item->options);
                $cartLines[$item->rowId] = $display;
                $lines[] = ['product' => $product, 'qty' => (int) $item->qty,
                            'unit_price' => $display['unit_price']];
            }
        }
        $calc = ShopTotals::calculate($lines, $deliveryMethod, $paymentMethod);
        // Αποστολή αν επιλεγεί shipping, για την ετικέτα/JS (ανά εταιρεία).
        $shippingCalc = ShopTotals::calculate($lines, 'shipping', $paymentMethod);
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
            'cartLines' => $cartLines,
            'deliveryMethod' => $deliveryMethod,
            'paymentMethod' => $paymentMethod,
            'vatPercent' => (float) config('shop.vat_percent'),
            'depositPercent' => (float) config('shop.deposit_percent'),
            'discount' => 0,
        ];
    }
}
