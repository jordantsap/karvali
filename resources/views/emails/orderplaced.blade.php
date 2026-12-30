@component('mail::message')
# {{ __('front.order_received') }}

**{{ __('front.order_code') }}** {{ $order->id }}

**{{ __('front.order_email') }}** {{ $order->billing_email }}

**{{ __('front.order_name') }}** {{ $order->billing_name }}

**{{ __('front.subtotal') }}** ${{ round($order->billing_subtotal, 2) }}

**{{ __('front.order_total') }}** ${{ number_format($order->billing_total, 2) }}
<hr>
**{{ __('front.order_products') }}**
<hr>
@foreach ($order->products as $product)
{{ __('front.product_label') }} {{ $product->title }} <br>
{{ __('front.shop_label') }} {{ $product->company->title}} <br>
{{ __('front.price_label') }} ${{ round($product->price, 2)}}<br>
{{ __('front.quantity_label') }} {{ $product->pivot->quantity }} <br>
<hr>
@endforeach

{{ __('front.more_details_site') }}

@component('mail::button', ['url' => config('app.url'), 'color' => 'green'])
{{ __('front.to_website') }}
@endcomponent

{{ __('front.thanks_again') }}

{{ __('front.kind_regards') }}<br>
{{ config('app.name') }}
@endcomponent
