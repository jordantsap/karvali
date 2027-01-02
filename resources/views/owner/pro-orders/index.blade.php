@extends('admin.layouts.app')
@section('content')
<div class="content-wrapper">
    <section class="content-header">
        <h1>
            {{ __('panel.pro_orders') }}
            <small id="pending" data-label="{{ __('panel.pending_orders') }}"></small>
        </h1>
    </section>

    <section class="content">
        @if($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="box box-primary">
            <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $orders->count()])
                <button type="button" class="btn btn-primary btn-lg" onclick="enableSound()">
                    <i class="fas fa-volume-up"></i> {{ __('panel.enable_sound') }}
                </button>
                <a class="btn btn-default btn-lg" href="{{ route('owner.pro-orders.report') }}">
                    <i class="fas fa-file-csv"></i> {{ __('panel.csv_report') }}
                </a>
            </div>
        </div>

        @foreach($companies as $company)
            <div class="box box-primary">
                <div class="box-header with-border">
                    <h3 class="box-title">{{ $company->title }}</h3>
                </div>
                <div class="box-body">
                    <form method="post" action="{{ route('owner.pro-orders.settings', $company) }}" class="row">
                        @csrf
                        @method('PUT')
                        <div class="col-md-3">
                            <div class="checkbox">
                                <label>
                                    <input type="checkbox" name="orders_open" value="1" @checked($company->orders_open)>
                                    {{ __('panel.orders_open') }}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ __('panel.minimum_order') }}</label>
                                <input class="form-control" name="minimum_order" type="number" step="0.01" min="0" value="{{ $company->minimum_order }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>{{ __('panel.delivery_minutes') }}</label>
                                <input class="form-control" name="delivery_minutes" type="number" min="1" value="{{ $company->delivery_minutes }}">
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="form-group">
                                <label>&nbsp;</label><br>
                                <button class="btn btn-primary">{{ __('panel.save') }}</button>
                            </div>
                        </div>
                    </form>

                    @foreach($company->products as $product)
                        <form method="post" action="{{ route('owner.pro-orders.sold-out', $product) }}" style="display:inline-block;margin:0 6px 6px 0">
                            @csrf
                            <button class="btn btn-sm {{ $product->sold_out ? 'btn-danger' : 'btn-default' }}">
                                {{ $product->title }}: {{ $product->sold_out ? __('panel.sold_out') : __('panel.available') }}
                            </button>
                        </form>
                    @endforeach
                </div>
            </div>
        @endforeach

        <div class="row" data-pro-orders-list data-max-order="{{ $orders->max('id') ?? 0 }}">
            @forelse($orders as $order)
                <div class="col-md-6 col-lg-4">
                    <div class="box {{ $order->status == 'Pending' ? 'box-warning pro-order-pending' : 'box-primary' }}" data-order="{{ $order->id }}">
                        <div class="box-header with-border">
                            <h3 class="box-title">
                                #{{ $order->id }}
                                {{ __('panel.order_status_' . strtolower($order->status)) }}
                                — {{ number_format($order->billing_total, 2) }}€
                            </h3>
                        </div>
                        <div class="box-body" style="font-size:18px">
                            <p>
                                {{ $order->billing_name }} · {{ $order->billing_phone }} ·
                                {{ __('front.' . ($order->delivery_method ?? 'pickup')) }} ·
                                {{ $order->created_at }}
                            </p>
                            @if($order->estimated_ready_at)
                                <p>{{ __('panel.ready_at') }}: {{ $order->estimated_ready_at }}</p>
                            @endif
                            <ul>
                                @foreach($order->lines as $line)
                                    <li>
                                        {{ $line->quantity }} × {{ $line->title }}
                                        @foreach($line->options as $op)
                                            [{{ app()->getLocale() == 'el' ? $op->group_title_el : $op->group_title_en }}: {{ app()->getLocale() == 'el' ? $op->option_title_el : $op->option_title_en }}]
                                        @endforeach
                                        @if($line->comment)
                                            ({{ $line->comment }})
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                            @if($order->comment)
                                <p>{{ $order->comment }}</p>
                            @endif

                            <p>
                                <a class="btn btn-default" target="_blank" href="{{ route('owner.pro-orders.print', $order) }}">
                                    <i class="fas fa-print"></i> {{ __('panel.print_80') }}
                                </a>
                            </p>

                            @if($order->status == 'Pending')
                                <form method="post" action="{{ route('owner.pro-orders.accept', $order) }}" class="form-inline" style="margin-bottom:8px">
                                    @csrf
                                    <div class="form-group">
                                        <input class="form-control input-lg" name="prep_minutes" type="number" value="20" min="1" max="480" style="width:110px">
                                        {{ __('panel.minutes') }}
                                    </div>
                                    <button class="btn btn-success btn-lg">{{ __('panel.accept') }}</button>
                                </form>
                                <form method="post" action="{{ route('owner.pro-orders.status', $order) }}" style="display:inline-block;margin:0 6px 6px 0">
                                    @csrf
                                    <input type="hidden" name="status" value="Rejected">
                                    <button class="btn btn-danger">{{ __('panel.reject') }}</button>
                                </form>
                            @endif

                            @foreach(['Shipped' => 'panel.ship', 'ReadyForPickup' => 'panel.ready_for_pickup', 'Completed' => 'panel.complete', 'Cancelled' => 'panel.cancel'] as $st => $label)
                                <form method="post" action="{{ route('owner.pro-orders.status', $order) }}" style="display:inline-block;margin:0 6px 6px 0">
                                    @csrf
                                    <input type="hidden" name="status" value="{{ $st }}">
                                    <button class="btn btn-default">{{ __($label) }}</button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-xs-12">
                    <div class="box box-primary">
                        <div class="box-body">{{ __('front.no_orders') }}</div>
                    </div>
                </div>
            @endforelse
        </div>
    </section>
</div>

<style>
    .pro-order-pending { border-top: 6px solid #f39c12; }
    .pro-orders-flash .content-wrapper { animation: proOrdersFlash .6s infinite alternate; }
    @keyframes proOrdersFlash { from { background-color: #ecf0f5; } to { background-color: #fcf8e3; } }
</style>
<script>
    let last = {{ $orders->max('id') ?? 0 }}, audio = null;
    function enableSound() {
        audio = new (window.AudioContext || window.webkitAudioContext)();
        beep();
    }
    function beep() {
        if (!audio) return;
        let o = audio.createOscillator(), g = audio.createGain();
        o.frequency.value = 880;
        o.connect(g);
        g.connect(audio.destination);
        o.start();
        setTimeout(() => o.stop(), 700);
    }
    document.addEventListener('karvali:list-updated', () => {
        let list = document.querySelector('[data-pro-orders-list]');
        if (list) last = Math.max(last, parseInt(list.dataset.maxOrder || '0', 10));
    });
    setInterval(async () => {
        let r = await fetch("{{ route('owner.pro-orders.poll') }}?after=" + last);
        let d = await r.json();
        let pending = document.getElementById('pending');
        pending.textContent = '(' + d.pending + ' ' + pending.dataset.label + ')';
        if (d.new.length) {
            last = Math.max(...d.new.map(x => x.id));
            beep();
            document.body.classList.add('pro-orders-flash');
            setTimeout(() => document.dispatchEvent(new CustomEvent('karvali:filter-refresh')), 1500);
        }
    }, 10000);
</script>
@endsection
