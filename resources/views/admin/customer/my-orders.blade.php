@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.orders_i_placed') }}</h1><p class="text-muted">{{ __('panel.total_label') }}: {{ trans_choice('panel.orders_i_placed_count', $orders->total(), ['count' => $orders->total()]) }}</p></section>
  <section class="content">
    <div class="box"><div class="box-body">
      @include('partials.order-filters', ['action' => route('admin.my-orders'), 'filterTotal' => $orders->total()])
      @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
      <div class="table-responsive"><table class="table table-bordered table-hover">
        <thead><tr>
          <th>#</th><th>{{ __('panel.company') }}</th><th>{{ __('front.order_products') }}</th>
          <th>{{ __('front.delivery_method') }}</th><th>{{ __('front.total') }}</th>
          <th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th>{{ __('panel.action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($orders as $order)
          <tr>
            <td>{{ $order->id }}<br>{{ $order->created_at?->format('Y-m-d') }}</td>
            <td>{{ \App\Services\TranslationFallback::value($order->company, 'title') }}</td>
            <td>@include('partials.order-lines')</td>
            <td>{{ __('front.' . ($order->delivery_method ?? 'pickup')) }}</td>
            <td>{{ number_format((float) $order->billing_total, 2) }} €</td>
            @php
              $statusKey = 'panel.order_status_' . strtolower((string) $order->status);
              $statusLabel = __($statusKey) !== $statusKey ? __($statusKey) : $order->status;
              $methodKey = 'panel.payment_method_' . $order->payment_method;
              $methodLabel = __($methodKey) !== $methodKey ? __($methodKey) : $order->payment_method;
              $paymentKey = 'panel.payment_status_' . $order->payment_status;
              $paymentLabel = __($paymentKey) !== $paymentKey ? __($paymentKey) : $order->payment_status;
            @endphp
            <td>{{ $statusLabel }}</td>
            <td>{{ $methodLabel }} · {{ $paymentLabel }}</td>
            <td>
              @if($order->status === 'Pending')
                <form method="POST" action="{{ route('admin.my-orders.cancel', $order) }}"
                      onsubmit="return confirm('{{ __('front.cancel_order_confirm') }}')">@csrf
                  <button class="btn btn-sm btn-danger">{{ __('front.cancel_order') }}</button>
                </form>
              @else
                <span class="text-muted">{{ __('panel.order_cannot_cancel_now', ['status' => $statusLabel]) }}</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="8">{{ __('front.no_orders') }}</td></tr>
        @endforelse
        </tbody>
      </table></div>
      {{ $orders->links() }}
    </div></div>
  </section>
</div>
@endsection
