{{--
    Φόρμα προσθήκης στο καλάθι με επιλογές (e-food).
    Στέλνει ΜΟΝΟ id προϊόντος, ids επιλογών, σχόλιο και ποσότητα —
    καμία τιμή. Ο server ξαναϋπολογίζει τα πάντα από τη βάση.
    Το JS εδώ είναι μόνο για εμφάνιση ζωντανού συνόλου.
--}}
@php
    $optionGroups = $product->relationLoaded('activeOptionGroups')
        ? $product->activeOptionGroups
        : $product->activeOptionGroups()->withTranslation()->get();
    $oldOptionIds = collect(old('options', []))->flatten()
        ->map(fn ($id) => (int) $id)->all();
    $hasOldOptions = old('options') !== null;
    $shop = $product->company;
    $shopClosed = $shop && ((isset($shop->orders_open) && !$shop->orders_open) || !empty($shop->holiday_mode)
        || (((is_array($shop->opening_hours) && $shop->opening_hours)
            || (is_array($shop->closed_days) && $shop->closed_days)) && !$shop->is_open_now));
    $cannotBuy = !empty($product->sold_out) || $shopClosed;
@endphp
<form id="cartstore" action="{{ route('cart.store') }}" method="post"
      data-base-price="{{ number_format($product->effectivePrice(), 2, '.', '') }}">
    {{ csrf_field() }}
    <input type="hidden" name="id" value="{{ $product->id }}">

    @foreach($optionGroups as $group)
        @if($group->activeOptions->isNotEmpty())
        <fieldset class="product-option-group text-left" style="margin-bottom:10px">
            <legend style="font-size:16px">
                {{ $group->title }}
                <small>
                    @if($group->effectiveMin() > 0 && $group->effectiveMax())
                        ({{ __('product_options.choose_between', ['min' => $group->effectiveMin(), 'max' => $group->effectiveMax()]) }})
                    @elseif($group->effectiveMin() > 0)
                        ({{ __('product_options.choose_at_least', ['min' => $group->effectiveMin()]) }})
                    @elseif($group->effectiveMax())
                        ({{ __('product_options.choose_up_to', ['max' => $group->effectiveMax()]) }})
                    @endif
                    · {{ $group->effectiveMin() > 0 ? __('product_options.required') : __('product_options.optional') }}
                </small>
            </legend>
            @foreach($group->activeOptions as $option)
                @php
                    $checked = $hasOldOptions
                        ? in_array((int) $option->id, $oldOptionIds, true)
                        : (bool) $option->is_default;
                @endphp
                <label style="display:block; font-weight:normal">
                    <input type="{{ $group->selection_type === 'single' ? 'radio' : 'checkbox' }}"
                           class="product-option"
                           name="options[{{ $group->id }}]{{ $group->selection_type === 'single' ? '' : '[]' }}"
                           value="{{ $option->id }}"
                           data-price-delta="{{ number_format($option->price_delta, 2, '.', '') }}"
                           data-group-max="{{ $group->effectiveMax() ?? '' }}"
                           @checked($checked)
                           @if($group->selection_type === 'single' && $group->effectiveMin() > 0) required @endif>
                    {{ $option->title }}
                    @if((float) $option->price_delta != 0.0)
                        ({{ (float) $option->price_delta > 0 ? '+' : '' }}{{ number_format($option->price_delta, 2) }} €)
                    @endif
                </label>
            @endforeach
        </fieldset>
        @endif
    @endforeach

    <div class="form-group text-left">
        <label for="product-comment">{{ __('product_options.comment') }}</label>
        <textarea id="product-comment" name="comment" class="form-control" rows="2"
                  maxlength="500" placeholder="{{ __('product_options.comment_placeholder') }}">{{ old('comment') }}</textarea>
    </div>

    <div class="form-group text-left">
        <label for="product-quantity">{{ __('product_options.quantity') }}</label>
        <input type="number" id="product-quantity" name="quantity" class="form-control"
               min="1" max="99" value="{{ old('quantity', 1) }}">
    </div>

    <p>
        {{ __('product_options.unit_price') }}:
        <strong><span data-option-unit-price>{{ number_format($product->effectivePrice(), 2) }}</span> €</strong><br>
        {{ __('product_options.total') }}:
        <strong><span data-option-total>{{ number_format($product->effectivePrice(), 2) }}</span> €</strong>
        <small>({{ __('product_options.without_vat') }})</small>
    </p>

    @if($product->sold_out)
        <span class="label label-danger">{{ __('front.sold_out') }}</span>
    @elseif($shopClosed)
        <span class="label label-danger">{{ __('front.shop_closed') }}</span>
    @endif
    <button id="btn" type="submit" class="btn btn-primary btn-block" @disabled($cannotBuy)>{{ $product->sold_out ? __('front.sold_out') : ($shopClosed ? __('front.shop_closed') : __('single.addtocart')) }}</button>
    <div id="sticky-buy-bar" style="position:sticky;bottom:0;z-index:20;background:#fff;border-top:2px solid #337ab7;padding:10px;margin-top:10px">
        <strong>{{ __('product_options.total') }}: <span data-option-total>{{ number_format($product->effectivePrice(), 2) }}</span> €</strong>
        <small>({{ __('product_options.without_vat') }})</small>
        <button type="submit" class="btn btn-success btn-block" @disabled($cannotBuy)>{{ $product->sold_out ? __('front.sold_out') : ($shopClosed ? __('front.shop_closed') : __('single.addtocart')) }}</button>
    </div>
</form>
<script>
(function () {
    var form = document.getElementById('cartstore');
    if (!form) return;
    var base = parseFloat(form.getAttribute('data-base-price')) || 0;
    var quantity = form.querySelector('[name="quantity"]');
    var unitEl = form.querySelector('[data-option-unit-price]');
    var totalEls = form.querySelectorAll('[data-option-total]');
    function update(changed) {
        // Checkbox ομάδες: μην αφήνεις περισσότερες από το max.
        if (changed && changed.type === 'checkbox' && changed.checked && changed.dataset.groupMax) {
            var same = form.querySelectorAll('input[name="' + changed.name + '"]:checked');
            if (same.length > parseInt(changed.dataset.groupMax, 10)) changed.checked = false;
        }
        var unit = base;
        form.querySelectorAll('.product-option:checked').forEach(function (input) {
            unit += parseFloat(input.dataset.priceDelta) || 0;
        });
        if (unit < 0) unit = 0;
        var qty = Math.max(1, parseInt(quantity.value, 10) || 1);
        unitEl.textContent = unit.toFixed(2);
        totalEls.forEach(function (el) { el.textContent = (unit * qty).toFixed(2); });
    }
    form.querySelectorAll('.product-option').forEach(function (input) {
        input.addEventListener('change', function () { update(input); });
    });
    quantity.addEventListener('input', function () { update(null); });
    update(null);
})();
</script>
