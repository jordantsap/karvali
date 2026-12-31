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
@foreach ($order->lines as $line)
{{ __('front.product_label') }} {{ $line->title }} <br>
{{ __('front.price_label') }} {{ number_format($line->price, 2) }} €<br>
{{ __('front.quantity_label') }} {{ $line->quantity }} <br>
@include('emails.partials.order-line-options')
<hr>
@endforeach
@if($order->comment)
**{{ __('product_options.order_comment') }}** {{ $order->comment }}
@endif
@if (($order->shipping_cost ?? 0) > 0)
**{{ __('front.shipping') }}** {{ number_format($order->shipping_cost, 2) }} €
@endif
@if (in_array($order->payment_method, ['bank_transfer', 'deposit_transfer']) && config('shop.bank_iban'))
**{{ __('front.bank_transfer_instructions') }}**
{{ config('shop.bank_name') }} — {{ config('shop.bank_beneficiary') }} — {{ config('shop.bank_iban') }}
@if ($order->payment_method === 'deposit_transfer')
**{{ __('front.deposit_amount') }}** {{ number_format($order->deposit_amount, 2) }} €
@endif
@endif

{{ __('front.more_details_site') }}

@component('mail::button', ['url' => config('app.url'), 'color' => 'green'])
{{ __('front.to_website') }}
@endcomponent

{{ __('front.thanks_again') }}

{{ __('front.kind_regards') }}<br>
{{ config('app.name') }}
@endcomponent
