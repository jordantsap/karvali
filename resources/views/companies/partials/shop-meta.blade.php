{{-- Κατάσταση παραγγελιών μαγαζιού: ανοιχτό/κλειστό, χρόνος, ελάχιστη, τύπος. --}}
<p class="shop-meta">
    @if($company->orders_open)
        <span class="label label-success">{{ __('front.shop_open') }}</span>
    @else
        <span class="label label-danger">{{ __('front.shop_closed') }}</span>
    @endif
    <span>{{ __('front.delivery_minutes_label', ['minutes' => (int) ($company->delivery_minutes ?? 30)]) }}</span>
    @if((float) ($company->minimum_order ?? 0) > 0)
        <span>· {{ __('front.minimum_order', ['amount' => number_format((float) $company->minimum_order, 2)]) }}</span>
    @endif
    @if($company->category?->title)
        <span>· {{ __('front.shop_type') }}: {{ $company->category->title }}</span>
    @endif
</p>
