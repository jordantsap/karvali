@foreach($order->lines as $line)
{{ $line->title }} × {{ $line->quantity }} — {{ number_format($line->price, 2) }} €<br>
@endforeach
