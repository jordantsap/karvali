<?php
return [
    // Ποσοστό προκαταβολής για deposit_transfer.
    'deposit_percent' => env('BOOKING_DEPOSIT_PERCENT', 30),
    // Μέγιστες νύχτες ανά κράτηση (λογικό όριο, όχι ανοιχτή ημερομηνία).
    'max_nights' => env('BOOKING_MAX_NIGHTS', 365),
    // Στοιχεία τραπεζικής μεταφοράς (στο .env, ποτέ στον κώδικα).
    'bank_iban' => env('BOOKING_BANK_IBAN'),
    'bank_beneficiary' => env('BOOKING_BANK_BENEFICIARY'),
    'bank_name' => env('BOOKING_BANK_NAME'),
];
