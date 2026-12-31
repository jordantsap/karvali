@foreach($order->lines as $line)
{{ $line->title }} × {{ $line->quantity }} — {{ number_format($line->price, 2) }} €<br>
@foreach($line->options as $chosen)
<small>{{ $chosen->groupTitle() }}: {{ $chosen->optionTitle() }}@if((float) $chosen->price_delta != 0.0) ({{ (float) $chosen->price_delta > 0 ? '+' : '' }}{{ number_format($chosen->price_delta, 2) }} €)@endif</small><br>
@endforeach
@if($line->comment)<small><em>{{ __('product_options.comment') }}: {{ $line->comment }}</em></small><br>@endif
@endforeach
@if($order->comment)<small><em>{{ __('product_options.order_comment') }}: {{ $order->comment }}</em></small><br>@endif
