<!doctype html><html lang="{{ app()->getLocale() }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>{{ __('panel.pro_orders') }}</title><style>body{font-family:Arial,sans-serif;background:#111;color:#fff;margin:0;padding:20px}h1{font-size:42px}.card{background:#222;border-radius:16px;padding:20px;margin:16px 0;font-size:22px}.pending{border:6px solid #f5c518}.flash{animation:f .6s infinite alternate}@keyframes f{from{background:#222}to{background:#7a5b00}}button,input,select{font-size:22px;padding:14px;border-radius:10px}button{background:#28a745;color:#fff;border:0}.reject{background:#dc3545}.grey{background:#555}a{color:#8ecbff}.grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(340px,1fr));gap:16px}</style></head>
<body><h1>{{ __('panel.pro_orders') }} <span id="pending"></span></h1>
<button onclick="enableSound()">{{ __('panel.enable_sound') }}</button>
<a href="{{ route('owner.pro-orders.report') }}">{{ __('panel.csv_report') }}</a>
@if(session('success'))<p>{{ session('success') }}</p>@endif @if($errors->any())<p>{{ $errors->first() }}</p>@endif
@foreach($companies as $company)<div class="card"><h2>{{ $company->title }}</h2>
<form method="post" action="{{ route('owner.pro-orders.settings',$company) }}">@csrf @method('PUT')
<label><input type="checkbox" name="orders_open" value="1" @checked($company->orders_open)> {{ __('panel.orders_open') }}</label>
<label>{{ __('panel.minimum_order') }} <input name="minimum_order" type="number" step="0.01" min="0" value="{{ $company->minimum_order }}"></label>
<label>{{ __('panel.delivery_minutes') }} <input name="delivery_minutes" type="number" min="1" value="{{ $company->delivery_minutes }}"></label>
<button>{{ __('panel.save') }}</button></form>
@foreach($company->products as $product)<form method="post" action="{{ route('owner.pro-orders.sold-out',$product) }}" style="display:inline">@csrf
<button class="{{ $product->sold_out?'reject':'grey' }}">{{ $product->title }}: {{ $product->sold_out?__('panel.sold_out'):__('panel.available') }}</button></form>@endforeach</div>@endforeach
<div class="grid">@foreach($orders as $order)<div class="card {{ $order->status=='Pending'?'pending':'' }}" data-order="{{ $order->id }}">
<h2>#{{ $order->id }} {{ $order->status }} — {{ number_format($order->billing_total,2) }}€</h2>
<p>{{ $order->billing_name }} · {{ $order->billing_phone }} · {{ $order->delivery_method }} · {{ $order->created_at }}</p>
@if($order->estimated_ready_at)<p>{{ __('panel.ready_at') }}: {{ $order->estimated_ready_at }}</p>@endif
<ul>@foreach($order->lines as $line)<li>{{ $line->quantity }} × {{ $line->title }} @foreach($line->options as $op) [{{ app()->getLocale()=='el'?$op->group_title_el:$op->group_title_en }}: {{ app()->getLocale()=='el'?$op->option_title_el:$op->option_title_en }}] @endforeach @if($line->comment)({{ $line->comment }})@endif</li>@endforeach</ul>
@if($order->comment)<p>{{ $order->comment }}</p>@endif
<a target="_blank" href="{{ route('owner.pro-orders.print',$order) }}">{{ __('panel.print_80') }}</a>
@if($order->status=='Pending')<form method="post" action="{{ route('owner.pro-orders.accept',$order) }}">@csrf
<input name="prep_minutes" type="number" value="20" min="1" max="480"> {{ __('panel.minutes') }} <button>{{ __('panel.accept') }}</button></form>
<form method="post" action="{{ route('owner.pro-orders.status',$order) }}">@csrf<input type="hidden" name="status" value="Rejected"><button class="reject">{{ __('panel.reject') }}</button></form>@endif
@foreach(['Shipped','ReadyForPickup','Completed','Cancelled'] as $st)<form method="post" action="{{ route('owner.pro-orders.status',$order) }}" style="display:inline">@csrf<input type="hidden" name="status" value="{{ $st }}"><button class="grey">{{ $st }}</button></form>@endforeach
</div>@endforeach</div>
<script>let last={{ $orders->max('id') ?? 0 }},audio=null;function enableSound(){audio=new(window.AudioContext||window.webkitAudioContext)();beep();}
function beep(){if(!audio)return;let o=audio.createOscillator(),g=audio.createGain();o.frequency.value=880;o.connect(g);g.connect(audio.destination);o.start();setTimeout(()=>o.stop(),700);}
setInterval(async()=>{let r=await fetch("{{ route('owner.pro-orders.poll') }}?after="+last);let d=await r.json();document.getElementById('pending').textContent='('+d.pending+')';
if(d.new.length){last=Math.max(...d.new.map(x=>x.id));beep();document.body.classList.add('flash');setTimeout(()=>location.reload(),1500);}},10000);</script>
</body></html>
