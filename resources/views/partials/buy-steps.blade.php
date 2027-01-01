{{-- Front buy-flow demo: 3 βήματα αγοράς, αριθμός + τι σημαίνει. --}}
<div class="row text-center" id="how-to-buy" style="margin:15px 0">
    <div class="col-xs-12"><h2>{{ __('front.how_to_buy') }}</h2></div>
    @foreach([1 => __('front.buy_step_shop'), 2 => __('front.buy_step_product'), 3 => __('front.buy_step_checkout')] as $number => $label)
        <div class="col-xs-4">
            <div class="panel panel-default"><div class="panel-body">
                <strong>{{ __('front.buy_step_label', ['number' => $number]) }}</strong><br>{{ $label }}
            </div></div>
        </div>
    @endforeach
</div>
