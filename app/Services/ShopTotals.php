<?php
namespace App\Services;

/**
 * Μοναδικός υπολογισμός συνόλων παραγγελίας, ανά εταιρεία (μία
 * παραγγελία/εταιρεία): υποσύνολο από τιμές μονάδας χωρίς ΦΠΑ
 * (βασική τιμή + επιλογές), ΦΠΑ στο τέλος, αποστολή ανά εταιρεία
 * (παραλαβή 0), προκαταβολή ανά παραγγελία.
 * Τον χρησιμοποιούν καλάθι, checkout ΚΑΙ αποθήκευση παραγγελίας,
 * ώστε τα ποσά να μην αποκλίνουν ποτέ μεταξύ τους.
 */
class ShopTotals
{
    /**
     * @param array $lines [['product' => Product, 'qty' => int,
     *                       'unit_price' => float (χωρίς ΦΠΑ)], ...]
     */
    public static function calculate(array $lines, string $deliveryMethod, ?string $paymentMethod): array
    {
        $groups = [];
        foreach (collect($lines)->groupBy(fn ($l) => $l['product']->company_id ?? 0) as $companyId => $group) {
            $subtotal = round($group->sum(
                fn ($l) => ($l['unit_price'] ?? (float) $l['product']->price) * $l['qty']
            ), 2);
            $vat = round($subtotal * config('shop.vat_percent') / 100, 2);
            $shipping = self::shippingCost($deliveryMethod, $subtotal);
            $total = round($subtotal + $vat + $shipping, 2);
            $deposit = $paymentMethod === 'deposit_transfer'
                ? round($total * config('shop.deposit_percent') / 100, 2) : 0;
            $groups[$companyId] = [
                'company_id' => $companyId ?: null,
                'subtotal' => $subtotal,
                'vat' => $vat,
                'shipping' => $shipping,
                'total' => $total,
                'deposit' => $deposit,
            ];
        }
        $sum = fn ($key) => round(collect($groups)->sum($key), 2);
        return [
            'groups' => $groups,
            'subtotal' => $sum('subtotal'),
            'vat' => $sum('vat'),
            'shipping' => $sum('shipping'),
            'total' => $sum('total'),
            'deposit' => $sum('deposit'),
        ];
    }

    private static function shippingCost(string $method, float $subtotal): float
    {
        if ($method !== 'shipping') return 0;
        $threshold = (float) config('shop.free_shipping_threshold');
        if ($threshold > 0 && $subtotal >= $threshold) return 0;
        return (float) config('shop.shipping_cost');
    }
}
