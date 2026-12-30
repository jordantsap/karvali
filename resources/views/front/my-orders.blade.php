@extends('layouts.main')
@section('title', __('front.my_orders'))
@section('content')
<div class="container">
<h1>{{ __('front.my_orders') }}</h1>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<table class="table">
<tr><th>#</th><th>{{ __('panel.company') }}</th><th>{{ __('front.order_products') }}</th><th>{{ __('front.delivery_method') }}</th><th>{{ __('front.total') }}</th><th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th></th></tr>
@forelse($orders as $order)
<tr>
<td>{{ $order->id }}<br>{{ $order->created_at?->format('Y-m-d') }}</td>
<td>{{ $order->company?->title }}</td>
<td>@include('partials.order-lines')</td>
<td>{{ __('front.' . ($order->delivery_method ?? 'pickup')) }}</td>
<td>{{ number_format($order->billing_total,2) }} €</td><td>{{ $order->status }}</td>
<td>{{ $order->payment_method }} · {{ $order->payment_status }}</td>
<td>
@if($order->status === 'Pending')
<form method="POST" action="{{ route('front.my-orders.cancel', $order) }}"
      onsubmit="return confirm('{{ __('front.cancel_order_confirm') }}')">@csrf
<button class="btn btn-sm btn-danger">{{ __('front.cancel_order') }}</button></form>
@endif
</td></tr>
@empty
<tr><td colspan="8">{{ __('front.no_orders') }}</td></tr>
@endforelse
</table>{{ $orders->links() }}
</div>
@endsection
