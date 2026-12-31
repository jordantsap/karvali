@foreach($line->options as $chosen)
{{ $chosen->groupTitle() }}: {{ $chosen->optionTitle() }}@if((float) $chosen->price_delta != 0.0) ({{ (float) $chosen->price_delta > 0 ? '+' : '' }}{{ number_format($chosen->price_delta, 2) }} €)@endif<br>
@endforeach
@if($line->comment){{ __('product_options.comment') }}: {{ $line->comment }}<br>@endif
