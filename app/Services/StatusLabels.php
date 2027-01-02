<?php

namespace App\Services;

/** Translated status/payment labels for dashboard lists (el/en). */
class StatusLabels
{
    public static function orderStatus(?string $status): string
    {
        return self::label('panel.order_status_' . strtolower((string) $status), $status);
    }

    public static function bookingStatus(?string $status): string
    {
        return self::label('panel.booking_status_' . strtolower((string) $status), $status);
    }

    public static function paymentMethod(?string $method): string
    {
        return self::label('panel.payment_method_' . (string) $method, $method);
    }

    public static function paymentStatus(?string $status): string
    {
        return self::label('panel.payment_status_' . (string) $status, $status);
    }

    private static function label(string $key, ?string $fallback): string
    {
        $translated = __($key);

        return $translated !== $key ? $translated : (string) $fallback;
    }
}
