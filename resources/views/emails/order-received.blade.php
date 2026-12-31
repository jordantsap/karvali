@component('mail::message')
# {{ __('front.new_order_seller_subject') }}

**{{ __('front.order_code') }}** {{ $order->id }}

**{{ __('front.order_name') }}** {{ $order->billing_name }} ({{ $order->billing_email }}, {{ $order->billing_phone }})

**{{ __('front.delivery_method') }}** {{ __('front.' . ($order->delivery_method ?? 'pickup')) }}

**{{ __('front.payment_method') }}** {{ __('front.' . ($order->payment_method ?? 'cash_on_delivery')) }}

@foreach ($order->lines as $line)
{{ $line->title }} × {{ $line->quantity }} — {{ number_format($line->price, 2) }} €<br>
@include('emails.partials.order-line-options')
@endforeach
@if($order->comment)
**{{ __('product_options.order_comment') }}** {{ $order->comment }}
@endif

**{{ __('front.order_total') }}** {{ number_format($order->billing_total, 2) }} €

{{ __('front.kind_regards') }}<br>
{{ config('app.name') }}
@endcomponent
