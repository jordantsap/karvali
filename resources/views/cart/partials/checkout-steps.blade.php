{{-- Βήματα checkout: Καλάθι -> Στοιχεία -> Ολοκληρώθηκε. --}}
@php $activeStep = $activeStep ?? 1; @endphp
<div class="row text-center" id="checkout-steps" style="margin:15px 0">
    @foreach([1 => __('front.cart_step'), 2 => __('front.details_step'), 3 => __('front.done_step')] as $number => $label)
        <div class="col-xs-4">
            <span class="label {{ $activeStep >= $number ? 'label-primary' : 'label-default' }}" style="font-size:14px">
                {{ __('front.buy_step_label', ['number' => $number]) }}: {{ $label }}
            </span>
        </div>
    @endforeach
</div>
