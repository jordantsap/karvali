@extends('admin.layouts.app')
@section('content')
<div class="card"><div class="card-body">
<h3>{{ __('panel.all_orders') }}</h3>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@include('partials.order-filters', ['action' => route('admin.orders.index')])
<table class="table">
<tr><th>#</th><th>{{ __('panel.buyer') }}</th><th>{{ __('panel.owner') }}</th><th>{{ __('panel.company') }}</th><th>{{ __('front.order_products') }}</th><th>{{ __('front.delivery_method') }}</th><th>{{ __('front.total') }}</th><th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th></th></tr>
@forelse($orders as $order)
<tr>
<td>{{ $order->id }}<br>{{ $order->created_at?->format('Y-m-d') }}</td>
<td>{{ $order->billing_name }}<br>{{ $order->billing_email }}</td>
<td>{{ $order->company?->user?->username }}</td>
<td>{{ $order->company?->title }}</td>
<td>@include('partials.order-lines')</td>
<td>{{ __('front.' . ($order->delivery_method ?? 'pickup')) }}</td>
<td>{{ number_format($order->billing_total,2) }} €</td><td>{{ $order->status }}</td>
<td>{{ $order->payment_method }} · {{ $order->payment_status }} · {{ number_format($order->amount_paid,2) }}/{{ number_format($order->billing_total,2) }} €</td>
<td>@include('partials.order-actions', ['routePrefix' => 'admin.orders'])</td></tr>
@empty
<tr><td colspan="10">{{ __('front.no_orders') }}</td></tr>
@endforelse
</table>{{ $orders->links() }}
</div></div>
@endsection
