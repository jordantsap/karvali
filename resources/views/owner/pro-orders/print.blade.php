<!doctype html><html><head><meta charset="utf-8"><style>@page{size:80mm auto;margin:3mm}body{width:74mm;font-family:monospace;font-size:14px}h1{font-size:20px;text-align:center}.r{text-align:right}</style></head>
<body onload="window.print()"><h1>{{ $order->company?->title }}</h1><p>#{{ $order->id }} {{ $order->created_at }}<br>{{ $order->billing_name }} {{ $order->billing_phone }}<br>{{ $order->delivery_method }} @if($order->billing_address){{ $order->billing_address }} {{ $order->billing_city }}@endif</p><hr>
@foreach($order->lines as $line)<p>{{ $line->quantity }} × {{ $line->title }} <span class="r">{{ number_format($line->quantity*$line->price,2) }}€</span>
@foreach($line->options as $op)<br>&nbsp;&nbsp;{{ $op->group_title_el }}: {{ $op->option_title_el }} {{ number_format($op->price_delta,2) }}€@endforeach
@if($line->comment)<br>&nbsp;&nbsp;{{ $line->comment }}@endif</p>@endforeach<hr>
<p>{{ __('panel.subtotal') }} {{ number_format($order->billing_subtotal,2) }}€<br>VAT {{ number_format($order->billing_tax,2) }}€<br>{{ __('panel.shipping') }} {{ number_format($order->shipping_cost,2) }}€<br><b>{{ __('panel.total') }} {{ number_format($order->billing_total,2) }}€</b><br>{{ $order->payment_method }} {{ $order->payment_status }}</p>
@if($order->comment)<p>{{ $order->comment }}</p>@endif</body></html>
