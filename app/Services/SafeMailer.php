<?php
namespace App\Services;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Αποστολή/ουρά email που δεν ρίχνει 500 μετά από παραγγελία/κράτηση.
 * Με QUEUE_CONNECTION=database το email μπαίνει στον πίνακα jobs και το
 * στέλνει ο worker (php artisan queue:work). Με sync, αποτυχία SMTP
 * καταγράφεται στο log και η παραγγελία/κράτηση μένει αποθηκευμένη,
 * ώστε ο πελάτης να μην ξαναπατήσει και γίνει διπλή.
 */
class SafeMailer {
    public static function queue(Mailable $mailable, array $context = []): bool {
        try {
            Mail::queue($mailable);
            return true;
        } catch (\Throwable $e) {
            self::logFailure($mailable, $context, $e);
            return false;
        }
    }

    public static function sendTo(string $recipient, Mailable $mailable, array $context = []): bool {
        try {
            // Τα booking mailables είναι ShouldQueue: με database queue
            // μπαίνουν στα jobs, με sync στέλνονται αμέσως (με try/catch).
            Mail::to($recipient)->send($mailable);
            return true;
        } catch (\Throwable $e) {
            self::logFailure($mailable, $context, $e);
            return false;
        }
    }

    private static function logFailure(Mailable $mailable, array $context, \Throwable $e): void {
        Log::warning('Mail failed; order/booking kept', array_merge($context, [
            'mailable' => get_class($mailable),
            'error' => $e->getMessage(),
        ]));
    }
}
