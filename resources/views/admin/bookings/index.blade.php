@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
  <section class="content-header"><h1>{{ __('panel.all_bookings') }}</h1></section>
  <section class="content">
    <div class="box"><div class="box-body">
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@include('partials.booking-filters', ['action' => route('admin.bookings.index'), 'filterTotal' => $bookings->total()])
<div class="table-responsive"><table class="table table-bordered table-hover">
<thead><tr><th>#</th><th>{{ __('panel.guest') }}</th><th>{{ __('panel.owner') }}</th><th>{{ __('panel.accommodation') }}</th><th>{{ __('panel.room') }}</th><th>{{ __('front.check_in') }}</th><th>{{ __('front.check_out') }}</th><th>{{ __('front.total') }}</th><th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th></th></tr></thead>
<tbody>
@forelse($bookings as $booking)
<tr>
<td>{{ $booking->id }}</td>
<td>{{ $booking->user?->fullname ?? $booking->user?->username }}<br>{{ $booking->email }}</td>
<td>{{ $booking->room?->accommodation?->user?->username }}</td>
<td>{{ $booking->room?->accommodation?->title }}</td>
<td>{{ $booking->room?->title }}</td>
<td>{{ $booking->check_in_date }}</td><td>{{ $booking->check_out_date }}</td>
<td>{{ number_format($booking->total_price,2) }} €@include('partials.booking-extras-summary')</td><td>{{ \App\Services\StatusLabels::bookingStatus($booking->status) }}</td>
<td>{{ \App\Services\StatusLabels::paymentMethod($booking->payment_method) }} · {{ \App\Services\StatusLabels::paymentStatus($booking->payment_status) }} · {{ number_format($booking->amount_paid,2) }}/{{ number_format($booking->total_price,2) }} €</td>
<td>@include('partials.booking-actions', ['routePrefix' => 'admin.bookings'])</td></tr>
@empty
<tr><td colspan="11">{{ __('front.no_bookings') }}</td></tr>
@endforelse
</tbody></table></div>{{ $bookings->links() }}
    </div></div>
  </section>
</div>
@endsection
