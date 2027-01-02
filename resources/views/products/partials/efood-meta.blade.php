<p class="efood-product-meta">
    @if($product->discountIsActive())
        <span class="label label-success">{{ __('efood.discount') }}</span>
        <del>{{ number_format($product->price, 2) }} €</del>
    @endif
    <strong>{{ number_format($product->effectivePrice(), 2) }} €</strong>
    <small>({{ __('efood.without_vat') }}, {{ __('efood.vat_included_rate', ['rate' => rtrim(rtrim(number_format($product->vat_rate ?? 24, 2), '0'), '.')]) }})</small>
    <span>· {{ __('efood.unit_label', ['unit' => __('efood.unit_' . ($product->unit_type ?? 'piece'))]) }}@if($product->weight_or_volume) {{ $product->weight_or_volume }}@endif</span>
    @if($product->preparation_minutes)<span>· {{ __('efood.preparation_label', ['minutes' => $product->preparation_minutes]) }}</span>@endif
    @if($product->calories)<span>· {{ __('efood.calories_label', ['calories' => $product->calories]) }}</span>@endif
    @if($product->ingredients)<br><span><strong>{{ __('efood.ingredients') }}:</strong> {{ $product->ingredients }}</span>@endif
    @if(!empty($product->allergens))<br><span><strong>{{ __('efood.allergens') }}:</strong> {{ collect($product->allergens)->map(fn($a) => __('efood.allergen_' . $a))->implode(', ') }}</span>@endif
</p>
