<?php

namespace App\Http\Controllers\Client;

use App\Services\ChangeNotification;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use App\Http\Controllers\Controller;
use Gloudemans\Shoppingcart\Facades\Cart;
use App\Models\Product;
use App\Services\ProductOptions;
use App\Services\ShopTotals;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
//      if (auth()->user()) {
//        $notification = array(
//          'message' => __('alerts.login'),
//          'alert-type' => 'warning'
//        );
//        return redirect()->back()->with($notification);
//      }

      $items = Cart::instance('default')->content();
      if ($items->isEmpty()) {
          return view('cart.cart', ['cartLines' => [], 'productsById' => collect(),
              'subtotal' => 0, 'vat' => 0, 'total' => 0, 'shippingCost' => 0,
              'groups' => [], 'vatPercent' => (float) config('shop.vat_percent')]);
      }
      // Τιμές/επιλογές ξαναδιαβάζονται από τη βάση (όχι από session),
      // με τον ίδιο υπολογισμό συνόλων που χρεώνει το checkout.
      $products = Product::where('active', 1)->whereIn('id', $items->pluck('id'))->get()->keyBy('id');
      $cartLines = [];
      $lines = [];
      foreach ($items as $item) {
          $product = $products->get($item->id);
          $display = $product
              ? ProductOptions::cartLineDisplay($product, $item->options)
              : ['options' => [], 'unit_price' => 0, 'comment' => null];
          $cartLines[$item->rowId] = $display;
          if ($product) {
              $lines[] = ['product' => $product, 'qty' => (int) $item->qty,
                          'unit_price' => $display['unit_price']];
          }
      }
      $calc = ShopTotals::calculate($lines, 'pickup', 'cash_on_delivery');
      $shippingCalc = ShopTotals::calculate($lines, 'shipping', 'cash_on_delivery');
      return view('cart.cart', [
          'cartLines' => $cartLines,
          'productsById' => $products,
          'newSubtotal' => $calc['subtotal'], 'newTax' => $calc['vat'], 'newTotal' => $calc['total'],
          'subtotal' => $calc['subtotal'], 'vat' => $calc['vat'],
          'shipping' => $calc['shipping'], 'total' => $calc['total'], 'deposit' => $calc['deposit'],
          'shippingCost' => $shippingCalc['shipping'],
          'groups' => array_values($shippingCalc['groups']),
          'deliveryMethod' => 'pickup', 'paymentMethod' => 'cash_on_delivery',
          'vatPercent' => (float) config('shop.vat_percent'),
          'depositPercent' => (float) config('shop.deposit_percent'),
          'discount' => 0,
      ]);
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Ο πελάτης στέλνει μόνο id προϊόντος, ids επιλογών, σχόλιο και
        // ποσότητα. Τυχόν price/title στη φόρμα αγνοούνται εντελώς:
        // τιμή και επιλογές επικυρώνονται/υπολογίζονται από τη βάση.
        $data = $request->validate([
            'id' => 'required|integer',
            'quantity' => 'nullable|integer|min:1|max:99',
            'options' => 'nullable|array',
            'comment' => 'nullable|string|max:500',
        ]);
        $product = Product::where('active', 1)->with('company')->findOrFail($data['id']);
        if (!empty($product->sold_out)) {
            throw ValidationException::withMessages(['cart' => __('front.product_sold_out', ['title' => $product->title])]);
        }
        $company = $product->company;
        if ($company && ((isset($company->orders_open) && !$company->orders_open) || !empty($company->holiday_mode)
            || (((is_array($company->opening_hours) && $company->opening_hours)
                || (is_array($company->closed_days) && $company->closed_days)) && !$company->is_open_now))) {
            throw ValidationException::withMessages(['cart' => __('front.company_closed')]);
        }
        // options έρχεται ανά ομάδα: options[group_id] (radio) ή
        // options[group_id][] (checkbox). Τα κλειδιά αγνοούνται.
        $optionIds = collect($data['options'] ?? [])->flatten()
            ->map(fn ($id) => (int) $id)->filter(fn ($id) => $id > 0)->all();
        $resolved = ProductOptions::resolve($product, $optionIds);
        // Ίδιο προϊόν με άλλες επιλογές/σχόλιο = ξεχωριστή γραμμή
        // (το rowId του καλαθιού βγαίνει από id + options).
        Cart::instance('default')->add(
            $product->id,
            $product->title ?? 'Product',
            (int) ($data['quantity'] ?? 1),
            $resolved['unit_price'],
            0,
            ProductOptions::cartPayload($resolved['option_ids'], $data['comment'] ?? null)
        )->associate('App\\Models\\Product');
        $notification = ChangeNotification::payload(__('notifications.cart_added', ['name' => $product->title ?? ('#' . $product->id), 'quantity' => (int) ($data['quantity'] ?? 1)]));

        return redirect()->back()->with($notification);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $request->validate(['quantity' => 'required|integer|min:1']);
        $cartItem = Cart::instance('default')->get($id);
        $oldQuantity = $cartItem ? (int) $cartItem->qty : 0;
        Cart::instance('default')->update($id, max(1, (int) $request->quantity));

        // $notification = array(
        //   'message' => 'Η ποσότητα του προϊόντος ανανεώθηκε!',
        //   'alert-type' => 'info'
        // );
        session()->flash('message', __('notifications.cart_quantity', ['name' => $cartItem->name ?? $id, 'old' => $oldQuantity, 'new' => max(1, (int) $request->quantity)])); session()->flash('alert-type', 'success');
        return response()->json(['success' => true]);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $cartItem = Cart::instance('default')->get($id);
        Cart::instance('default')->remove($id);
        $notification = ChangeNotification::payload(__('notifications.cart_removed', ['name' => $cartItem->name ?? $id]));
        return redirect()->back()->with($notification);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function clean()
    {
      $cartCount = Cart::instance('default')->count();
      Cart::instance('default')->destroy();
      $notification = ChangeNotification::payload(__('notifications.cart_cleared', ['count' => $cartCount]));
      return redirect()->back()->with($notification);
    }


    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }
}
