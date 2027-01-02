@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.bookings_i_made') }}</h1><p class="text-muted">{{ __('panel.total_label') }}: {{ trans_choice('panel.bookings_i_made_count', $bookings->total(), ['count' => $bookings->total()]) }}</p></section>
  <section class="content">
    <div class="box"><div class="box-body">
      @include('partials.booking-filters', ['action' => route('admin.my-bookings'), 'filterTotal' => $bookings->total()])
      @if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
      <div class="table-responsive"><table class="table table-bordered table-hover">
        <thead><tr>
          <th>#</th><th>{{ __('panel.accommodation') }}</th><th>{{ __('panel.room') }}</th>
          <th>{{ __('front.check_in') }}</th><th>{{ __('front.check_out') }}</th>
          <th>{{ __('front.nights') }}</th><th>{{ __('front.total') }}</th>
          <th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th>{{ __('panel.action') }}</th>
        </tr></thead>
        <tbody>
        @forelse($bookings as $booking)
          <tr>
            <td>{{ $booking->id }}</td>
            <td>{{ \App\Services\TranslationFallback::value($booking->room?->accommodation, 'title') }}</td>
            <td>{{ \App\Services\TranslationFallback::value($booking->room, 'title') }}</td>
            <td>{{ $booking->check_in_date }}</td>
            <td>{{ $booking->check_out_date }}</td>
            <td>{{ $booking->nights }} {{ __('front.nights') }}</td>
            <td>{{ number_format((float) $booking->total_price, 2) }} €@include('partials.booking-extras-summary')</td>
            @php
              $statusKey = 'panel.booking_status_' . strtolower((string) $booking->status);
              $statusLabel = __($statusKey) !== $statusKey ? __($statusKey) : $booking->status;
              $methodKey = 'panel.payment_method_' . $booking->payment_method;
              $methodLabel = __($methodKey) !== $methodKey ? __($methodKey) : $booking->payment_method;
              $paymentKey = 'panel.payment_status_' . $booking->payment_status;
              $paymentLabel = __($paymentKey) !== $paymentKey ? __($paymentKey) : $booking->payment_status;
              $checkInReached = \Carbon\Carbon::parse($booking->check_in_date)->startOfDay()->lte(now()->startOfDay());
            @endphp
            <td>{{ $statusLabel }}</td>
            <td>{{ $methodLabel }} · {{ $paymentLabel }}</td>
            <td>
              @if(in_array($booking->status, ['Pending', 'Confirmed'], true) && \Carbon\Carbon::parse($booking->check_in_date)->isFuture())
                <form method="POST" action="{{ route('admin.my-bookings.cancel', $booking) }}"
                      onsubmit="return confirm('{{ __('front.cancel_booking_confirm') }}')">@csrf
                  <button class="btn btn-sm btn-danger">{{ __('front.cancel_booking') }}</button>
                </form>
              @elseif($booking->status === 'Rejected')
                <span class="text-muted">{{ __('panel.booking_cannot_cancel_rejected') }}</span>
              @elseif(in_array($booking->status, ['CanceledByAdmin', 'CanceledByUser', 'CancelledByAdmin', 'CancelledByUser'], true))
                <span class="text-muted">{{ __('panel.booking_cannot_cancel_already_cancelled') }}</span>
              @elseif($checkInReached)
                <span class="text-muted">{{ __('panel.booking_cannot_cancel_checkin_reached') }}</span>
              @else
                <span class="text-muted">{{ __('panel.booking_cannot_cancel_now', ['status' => $statusLabel]) }}</span>
              @endif
            </td>
          </tr>
        @empty
          <tr><td colspan="10">{{ __('front.no_bookings') }}</td></tr>
        @endforelse
        </tbody>
      </table></div>
      {{ $bookings->links() }}
    </div></div>
  </section>
</div>
@endsection
