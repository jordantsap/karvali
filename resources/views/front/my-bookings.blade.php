@extends('layouts.main')
@section('title', __('front.my_bookings'))
@section('content')
<div class="container">
<h1>{{ __('front.my_bookings') }}</h1>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<table class="table">
<tr><th>#</th><th>{{ __('panel.accommodation') }}</th><th>{{ __('panel.room') }}</th><th>{{ __('front.check_in') }}</th><th>{{ __('front.check_out') }}</th><th>{{ __('front.nights') }}</th><th>{{ __('front.total') }}</th><th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th></th></tr>
@forelse($bookings as $booking)
<tr>
<td>{{ $booking->id }}</td>
<td>{{ $booking->room?->accommodation?->title }}</td>
<td>{{ $booking->room?->title }}</td>
<td>{{ $booking->check_in_date }}</td><td>{{ $booking->check_out_date }}</td>
<td>{{ $booking->nights }}</td><td>{{ number_format($booking->total_price,2) }} €@include('partials.booking-extras-summary')</td><td>{{ $booking->status }}</td>
<td>{{ $booking->payment_method }} · {{ $booking->payment_status }}</td>
<td>
@if(in_array($booking->status, ['Pending','Confirmed']) && \Carbon\Carbon::parse($booking->check_in_date)->isFuture())
<form method="POST" action="{{ route('front.my-bookings.cancel', $booking) }}"
      onsubmit="return confirm('{{ __('front.cancel_booking_confirm') }}')">@csrf
<button class="btn btn-sm btn-danger">{{ __('front.cancel_booking') }}</button></form>
@endif
</td></tr>
@empty
<tr><td colspan="10">{{ __('front.no_bookings') }}</td></tr>
@endforelse
</table>{{ $bookings->links() }}
</div>
@endsection
