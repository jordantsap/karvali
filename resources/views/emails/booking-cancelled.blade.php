<p>{{ __('front.booking_cancelled') }} #{{ $booking->id }} — {{ __('front.status') }}: {{ $booking->status }}</p>
<p>{{ __('front.check_in') }}: {{ $booking->check_in_date }} · {{ __('front.check_out') }}: {{ $booking->check_out_date }}</p>
<p>{{ __('front.nights') }}: {{ $booking->nights }} · {{ __('front.total') }}: {{ number_format($booking->total_price, 2) }} €</p>
@include('partials.booking-extras-summary')
