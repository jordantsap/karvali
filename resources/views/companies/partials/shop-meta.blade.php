<p class="shop-meta">
    @if($company->holiday_mode)
        <span class="label label-danger">{{ __('efood.shop_closed_holiday') }}</span>
    @elseif($company->orders_open)
        <span class="label label-success">{{ __('front.shop_open') }}</span>
    @else
        <span class="label label-danger">{{ __('front.shop_closed') }}</span>
    @endif
    @if(is_array($company->opening_hours) && $company->opening_hours)
        <span>· {{ $company->is_open_now ? __('efood.open_now') : __('efood.closed_now') }}</span>
    @endif
    <span>· {{ __('front.delivery_minutes_label', ['minutes' => (int) ($company->delivery_minutes ?? 30)]) }}</span>
    @if($company->preparation_minutes)<span>· {{ __('efood.preparation_label', ['minutes' => $company->preparation_minutes]) }}</span>@endif
    @if((float) ($company->minimum_order ?? 0) > 0)
        <span>· {{ __('front.minimum_order', ['amount' => number_format((float) $company->minimum_order, 2)]) }}</span>
    @endif
    <span>· {{ $company->delivery_enabled ? __('efood.delivery_available') : __('efood.delivery_unavailable') }}</span>
    <span>· {{ $company->pickup_enabled ? __('efood.pickup_available') : __('efood.pickup_unavailable') }}</span>
    @if($company->delivery_enabled)
        <span>· {{ __('efood.delivery_fee_label', ['amount' => number_format((float) ($company->delivery_fee ?? config('shop.shipping_cost')), 2)]) }}</span>
        @if((float) ($company->free_delivery_threshold ?? config('shop.free_shipping_threshold')) > 0)
            <span>· {{ __('efood.free_delivery_from', ['amount' => number_format((float) ($company->free_delivery_threshold ?? config('shop.free_shipping_threshold')), 2)]) }}</span>
        @endif
    @endif
    @if($company->address || $company->area)
        <span>· {{ trim(($company->address ?? '') . ' ' . ($company->area ?? '') . ' ' . ($company->postcode ?? '')) }}</span>
    @endif
    @if($company->category?->title)
        <span>· {{ __('front.shop_type') }}: {{ $company->category->title }}</span>
    @endif
</p>
