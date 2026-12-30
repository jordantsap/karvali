<?php
namespace App\Mail;
use App\Models\Booking;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
class BookingCreated extends Mailable implements ShouldQueue {
    use Queueable, SerializesModels;
    public function __construct(public Booking $booking) {}
    public function build() {
        return $this->subject('Νέα κράτηση / New booking #' . $this->booking->id)
            ->view('emails.booking-created');
    }
}
