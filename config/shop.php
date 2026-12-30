<?php
return [
    // ΦΠΑ που προστίθεται στο τέλος (οι τιμές προϊόντων είναι χωρίς ΦΠΑ).
    'vat_percent' => env('SHOP_VAT_PERCENT', 24),
    // Σταθερό κόστος αποστολής ανά παραγγελία/εταιρεία. 0 = δωρεάν.
    'shipping_cost' => env('SHOP_SHIPPING_COST', 5),
    // Δωρεάν αποστολή πάνω από αυτό το υποσύνολο (χωρίς ΦΠΑ). 0 = απενεργοποιημένο.
    'free_shipping_threshold' => env('SHOP_FREE_SHIPPING_THRESHOLD', 0),
    // Ποσοστό προκαταβολής για deposit_transfer.
    'deposit_percent' => env('SHOP_DEPOSIT_PERCENT', 30),
    // Στοιχεία τράπεζας: ίδια με το booking (.env BOOKING_BANK_*).
    'bank_iban' => env('BOOKING_BANK_IBAN'),
    'bank_beneficiary' => env('BOOKING_BANK_BENEFICIARY'),
    'bank_name' => env('BOOKING_BANK_NAME'),
];
