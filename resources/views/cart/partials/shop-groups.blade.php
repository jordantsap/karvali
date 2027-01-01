{{-- Καλάθι ομαδοποιημένο ανά κατάστημα: υποσύνολο, ελάχιστη παραγγελία. --}}
@php
    $buyGroups = [];
    foreach (Cart::content() as $item) {
        $dbProduct = ($productsById ?? collect())->get($item->id);
        $company = $dbProduct?->company ?? $item->model->company ?? null;
        $key = $company?->id ?? 0;
        $unit = ($cartLines ?? [])[$item->rowId]['unit_price'] ?? $item->price;
        $buyGroups[$key]['company'] = $company;
        $buyGroups[$key]['subtotal'] = ($buyGroups[$key]['subtotal'] ?? 0) + $unit * $item->qty;
        $buyGroups[$key]['items'][] = $item;
    }
@endphp
@if($buyGroups)
<div id="cart-shop-groups">
    @foreach($buyGroups as $group)
        @php
            $company = $group['company'];
            $minimum = (float) ($company->minimum_order ?? 0);
            $missing = max(0, $minimum - $group['subtotal']);
            $percent = $minimum > 0 ? min(100, (int) round($group['subtotal'] / $minimum * 100)) : 100;
        @endphp
        <div class="panel panel-default cart-shop-group">
            <div class="panel-heading">
                <strong>{{ $company?->title }}</strong>
                @if($company) @include('companies.partials.shop-meta', ['company' => $company]) @endif
            </div>
            <div class="panel-body">
                <p>{{ __('front.shop_subtotal') }}: <strong>{{ number_format($group['subtotal'], 2) }} €</strong>
                   <small>({{ __('product_options.without_vat') }})</small></p>
                @if($minimum > 0)
                    <div class="progress"><div class="progress-bar" role="progressbar"
                        aria-valuenow="{{ $percent }}" aria-valuemin="0" aria-valuemax="100"
                        style="width:{{ $percent }}%">{{ $percent }}%</div></div>
                    @if($missing > 0)
                        <p class="text-warning">{{ __('front.minimum_missing', ['amount' => number_format($missing, 2)]) }}</p>
                    @else
                        <p class="text-success">{{ __('front.minimum_reached') }}</p>
                    @endif
                @endif
                <p>{{ __('front.delivery_or_pickup_note') }}</p>
            </div>
        </div>
    @endforeach
    <a href="#checkout-form" class="btn btn-success btn-lg btn-block" id="go-checkout">{{ __('front.go_checkout') }}</a>
</div>
@endif
