<?php
namespace App\Mail;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
class OrderStatusChanged extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    public $order;
    private $recipientEmail;
    public function __construct(Order $order, string $recipientEmail)
    {
        $this->order = $order;
        $this->recipientEmail = $recipientEmail;
        // Παραλήπτης από τον constructor, όχι μόνο στο build(): αλλιώς
        // το queued mailable δεν έχει 'to' μέχρι να σταλεί (hasTo αποτυγχάνει).
        $this->to($recipientEmail);
    }
    public function build()
    {
        return $this->from('orders@karvali.gr')
            ->subject(__('front.order_status_subject') . ' #' . $this->order->id . ': ' . $this->order->status)
            ->markdown('emails.order-status-changed');
    }
}
