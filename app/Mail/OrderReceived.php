<?php
namespace App\Mail;
use App\Models\Order;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
class OrderReceived extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;
    public $order;
    private $sellerEmail;
    public function __construct(Order $order, string $sellerEmail)
    {
        $this->order = $order;
        $this->sellerEmail = $sellerEmail;
        // Παραλήπτης από τον constructor, όχι μόνο στο build(): αλλιώς
        // το queued mailable δεν έχει 'to' μέχρι να σταλεί (hasTo αποτυγχάνει).
        $this->to($sellerEmail);
    }
    public function build()
    {
        return $this->from('orders@karvali.gr')
            ->subject(__('front.new_order_seller_subject'))
            ->markdown('emails.order-received');
    }
}
