@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.all_orders') }}</h1></section>
  <section class="content">
    <div class="box"><div class="box-body">
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="get" class="form-inline" style="margin-bottom:10px"><select name="company_id" class="form-control"><option value="">{{ __('efood.all_companies') }}</option>@foreach($companies as $company)<option value="{{ $company->id }}" @selected(($filters['company_id'] ?? '') == $company->id)>{{ $company->title }}</option>@endforeach</select> <button class="btn btn-info">{{ __('efood.filter') }}</button></form>
@include('partials.order-filters', ['action' => route('admin.orders.index'), 'filterTotal' => $orders->total()])
<div class="table-responsive"><table class="table table-bordered table-hover">
<thead><tr><th>#</th><th>{{ __('panel.buyer') }}</th><th>{{ __('panel.owner') }}</th><th>{{ __('panel.company') }}</th><th>{{ __('front.order_products') }}</th><th>{{ __('front.delivery_method') }}</th><th>{{ __('front.total') }}</th><th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th></th></tr></thead>
<tbody>
@forelse($orders as $order)
<tr>
<td>{{ $order->id }}<br>{{ $order->created_at?->format('Y-m-d') }}</td>
<td>{{ $order->billing_name }}<br>{{ $order->billing_email }}</td>
<td>{{ $order->company?->user?->username }}</td>
<td>{{ $order->company?->title }}</td>
<td>@include('partials.order-lines')</td>
<td>{{ __('front.' . ($order->delivery_method ?? 'pickup')) }}</td>
<td>{{ number_format($order->billing_total,2) }} €</td><td>{{ \App\Services\StatusLabels::orderStatus($order->status) }}</td>
<td>{{ \App\Services\StatusLabels::paymentMethod($order->payment_method) }} · {{ \App\Services\StatusLabels::paymentStatus($order->payment_status) }} · {{ number_format($order->amount_paid,2) }}/{{ number_format($order->billing_total,2) }} €</td>
<td>@include('partials.order-actions', ['routePrefix' => 'admin.orders'])</td></tr>
@empty
<tr><td colspan="10">{{ __('front.no_orders') }}</td></tr>
@endforelse
</tbody></table></div>{{ $orders->links() }}
    </div></div>
  </section>
</div>
@endsection
