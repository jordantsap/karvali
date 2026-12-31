{{-- Snapshot έξτρα + πολιτική ακύρωσης μιας κράτησης. Χρειάζεται $booking. --}}
@if($booking->relationLoaded('extras') ? $booking->extras->count() : $booking->extras()->exists())
<br><small>{{ __('front.room_extras') }}:
@foreach($booking->extras as $extra)
{{ $extra->titleFor() }} ({{ number_format($extra->total, 2) }} €)@if(!$loop->last), @endif
@endforeach</small>
@endif
@if(($booking->cancellation_fee_percent ?? 0) > 0)
<br><small>{{ __('front.cancellation_policy') }}: {{ __('front.cancellation_free', ['days' => $booking->cancellation_free_days ?? 0, 'percent' => rtrim(rtrim(number_format($booking->cancellation_fee_percent, 2), '0'), '.')]) }}</small>
@endif
@if(!is_null($booking->cancellation_fee) && $booking->cancellation_fee > 0)
<br><small><strong>{{ __('front.cancellation_fee') }}: {{ number_format($booking->cancellation_fee, 2) }} €</strong></small>
@endif
