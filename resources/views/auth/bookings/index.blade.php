@extends('admin.layouts.app')
@section('content')
<div class="card"><div class="card-body">
<h3>{{ __('panel.bookings') }}</h3>
<table class="table">
<tr><th>#</th><th>{{ __('front.check_in') }}</th><th>{{ __('front.check_out') }}</th><th>{{ __('front.nights') }}</th><th>{{ __('front.total') }}</th><th>{{ __('panel.status') }}</th><th>{{ __('front.payment') }}</th><th></th></tr>
@foreach($bookings as $booking)
<tr>
<td>{{ $booking->id }}</td><td>{{ $booking->check_in_date }}</td><td>{{ $booking->check_out_date }}</td>
<td>{{ $booking->nights }}</td><td>{{ number_format($booking->total_price,2) }} €</td><td>{{ $booking->status }}</td><td>{{ $booking->payment_method }} · {{ $booking->payment_status }} · {{ number_format($booking->amount_paid,2) }}/{{ number_format($booking->total_price,2) }} €</td>
<td>
@foreach(['confirm'=>'Επιβεβαίωση','reject'=>'Απόρριψη','cancel'=>'Ακύρωση','mark-paid'=>'Πληρώθηκε'] as $action=>$label)
<form method="POST" action="{{ route('owner.bookings.'.$action, $booking) }}" style="display:inline">@csrf
<button class="btn btn-sm btn-outline-primary">{{ $label }}</button></form>
@endforeach
</td></tr>
@endforeach
</table>{{ $bookings->links() }}
</div></div>
@endsection
