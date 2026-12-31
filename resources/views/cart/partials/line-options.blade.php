{{-- Επιλογές + σχόλιο γραμμής καλαθιού. $display από ProductOptions::cartLineDisplay(). --}}
@if(!empty($display['options']))
<ul class="list-unstyled" style="margin:4px 0">
    @foreach($display['options'] as $chosen)
    <li><small>{{ $chosen['group'] }}: {{ $chosen['title'] }}
        @if((float) $chosen['price_delta'] != 0.0)
            ({{ (float) $chosen['price_delta'] > 0 ? '+' : '' }}{{ number_format($chosen['price_delta'], 2) }} €)
        @endif</small></li>
    @endforeach
</ul>
@endif
@if(!empty($display['comment']))
<div><small><em>{{ __('product_options.comment') }}: {{ $display['comment'] }}</em></small></div>
@endif
