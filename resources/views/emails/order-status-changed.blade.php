@component('mail::message')
# {{ __('front.order_status_subject') }}

**{{ __('front.order_code') }}** {{ $order->id }}

**{{ __('panel.status') }}** {{ $order->status }}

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
