{{-- Έξτρα δωματίου (checkbox) + ελάχιστες νύχτες + πολιτική ακύρωσης. Χρειάζεται $room. --}}
@php $activeExtras = $room->relationLoaded('extras') ? $room->extras->where('active', 1) : $room->activeExtras()->get(); @endphp
@if($activeExtras->count())
<div class="form-group">
    <label>{{ __('front.room_extras') }}</label>
    @foreach($activeExtras as $extra)
    <div class="checkbox">
        <label>
            <input type="checkbox" name="extras[]" value="{{ $extra->id }}" data-booking-extra>
            {{ $extra->title }}
            @if($extra->description) — {{ $extra->description }} @endif
            ({{ number_format($extra->price, 2) }} € {{ $extra->charge_type === 'per_night' ? __('front.extra_per_night') : __('front.extra_per_stay') }})
        </label>
    </div>
    @endforeach
</div>
@endif
@if(($room->min_nights ?? 1) > 1)
<p>{{ __('front.min_nights', ['nights' => $room->min_nights]) }}</p>
@endif
@if(($room->cancellation_fee_percent ?? 0) > 0)
<p><strong>{{ __('front.cancellation_policy') }}:</strong>
{{ __('front.cancellation_free', ['days' => $room->cancellation_free_days ?? 0, 'percent' => rtrim(rtrim(number_format($room->cancellation_fee_percent, 2), '0'), '.')]) }}</p>
@endif
