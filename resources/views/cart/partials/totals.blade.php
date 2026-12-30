{{-- Σύνολα από βάση (ίδιος υπολογισμός με την παραγγελία), όχι από session καλαθιού. --}}
<table class="table checkout-totals">
    <tbody>
        <tr>
            <td>{{ __('cart.subtotal') }}:</td>
            <td class="text-right"><span data-checkout-subtotal>{{ number_format($subtotal ?? 0, 2) }}</span> €</td>
        </tr>
        <tr>
            <td>{{ __('cart.tax') }} {{ rtrim(rtrim(number_format($vatPercent ?? 24, 2), '0'), '.') }}%:</td>
            <td class="text-right"><span data-checkout-vat>{{ number_format($vat ?? 0, 2) }}</span> €</td>
        </tr>
        <tr>
            <td>{{ __('front.shipping') }}:</td>
            <td class="text-right"><span data-checkout-shipping>{{ number_format($shipping ?? 0, 2) }}</span> €</td>
        </tr>
        <tr>
            <td><strong>{{ __('cart.finaltotal') }}:</strong></td>
            <td class="text-right"><strong><span data-checkout-total>{{ number_format($total ?? 0, 2) }}</span> €</strong></td>
        </tr>
        <tr data-checkout-deposit-row style="{{ ($paymentMethod ?? null) === 'deposit_transfer' ? '' : 'display:none' }}">
            <td>{{ __('front.deposit') }}:</td>
            <td class="text-right"><span data-checkout-deposit>{{ number_format($deposit ?? 0, 2) }}</span> €</td>
        </tr>
    </tbody>
</table>
