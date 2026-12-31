<p>{{ __('front.booking_new') }} #{{ $booking->id }} — {{ __('front.status') }}: {{ $booking->status }}</p>
<p>{{ __('front.check_in') }}: {{ $booking->check_in_date }} · {{ __('front.check_out') }}: {{ $booking->check_out_date }}</p>
<p>{{ __('front.nights') }}: {{ $booking->nights }} · {{ __('front.total') }}: {{ number_format($booking->total_price, 2) }} €</p>
<p>{{ __('front.adults_label') }}: {{ $booking->adults }} · {{ __('front.children_label') }}: {{ $booking->children }}</p>

<p>{{ __('front.payment') }}: {{ $booking->payment_method }} ({{ $booking->payment_status }})</p>
@if($booking->deposit_amount > 0)<p>{{ __('front.deposit') }}: {{ number_format($booking->deposit_amount,2) }} €</p>@endif
@if(in_array($booking->payment_method, ['bank_transfer','deposit_transfer']) && config('booking.bank_iban'))
<p>{{ __('front.bank') }}: {{ config('booking.bank_name') }} · IBAN: {{ config('booking.bank_iban') }} · {{ __('front.beneficiary') }}: {{ config('booking.bank_beneficiary') }} · {{ __('front.reason') }}: Booking #{{ $booking->id }}</p>
@endif
@if(($booking->extras_total ?? 0) > 0)<p>{{ __('front.room_total') }}: {{ number_format($booking->room_total, 2) }} € · {{ __('front.extras_total') }}: {{ number_format($booking->extras_total, 2) }} €</p>@endif
@include('partials.booking-extras-summary')
