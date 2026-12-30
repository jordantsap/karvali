<?php

namespace App\Http\Controllers\Client;

use App\Enums\Status;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreBookingRequest;
use App\Models\Booking;
use App\Models\Room;
use App\Services\EventService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class BookingController extends Controller
{
    public function index()
    {
        return Booking::all();
        return view('bookings.index');
    }
//    public function create()
//    {
//        $room = Room::all();
//        return view('bookings.create',compact('room'));
//    }

    public function store(Request $request, $roomId)
    {

//        if (!auth()->user()) {
//
//            toastr()
//                ->persistent()
////                ->closeButton()
//                ->addError(__('alerts.bookunauth'));
//
//            return redirect()->back();
//        }
        $room = Room::findOrFail($roomId); // Assuming you have a Room model

        // Validate the form data
        $request->validate([
            'name' => 'nullable',
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'adults' => 'required|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'email' => 'nullable|email',
            'payment_method' => 'nullable|in:cash_on_arrival,bank_transfer,deposit_transfer',
        ]);

        // Check room availability for the specified dates
        $checkInDate = $request->input('check_in_date');
        $checkOutDate = $request->input('check_out_date');
        $isRoomAvailable = $room->isAvailable($checkInDate, $checkOutDate);

        if (!$isRoomAvailable) {
            return redirect()->back()->withInput()->withErrors(['availability' => 'The room is not available for the selected dates.']);
        }
        else{
            $nights = Carbon::parse($checkInDate)->diffInDays(Carbon::parse($checkOutDate));
            $booking = Booking::create([
                'room_id' => $room->id,
                'user_id' => auth()->id(),
                'name' => $request->input('name'),
                'email' => $request->input('email') ?? auth()->user()?->email,
                'check_in_date' => $checkInDate,
                'check_out_date' => $checkOutDate,
                'adults' => $request->input('adults'),
                'children' => $request->input('children') ?? 0,
                'status' => Status::PENDING,
                'nights' => $nights,
                'total_price' => $nights * $room->price,
                'payment_method' => $request->input('payment_method', 'cash_on_arrival'),
                'payment_status' => $request->input('payment_method', 'cash_on_arrival') === 'cash_on_arrival'
                    ? 'unpaid' : 'awaiting_transfer',
                'deposit_amount' => $request->input('payment_method') === 'deposit_transfer'
                    ? round($nights * $room->price * config('booking.deposit_percent') / 100, 2) : 0,
            ]);

            // Email σε επισκέπτη και ιδιοκτήτη (αν υπάρχει διεύθυνση).
            $recipients = array_filter([
                $booking->email,
                $room->accommodation?->user?->email,
                $room->accommodation?->email,
            ]);
            foreach (array_unique($recipients) as $recipient) {
                \Illuminate\Support\Facades\Mail::to($recipient)
                    ->send(new \App\Mail\BookingCreated($booking));
            }
            toastr()
                ->persistent()
//                ->closeButton()
                ->addSuccess('Booking created successfully!');

            return redirect()->back();
        }

    }

    // JSON για το JavaScript: τιμή και διαθεσιμότητα, πάντα από τον server.
    public function quote(Request $request, $roomId)
    {
        $room = Room::findOrFail($roomId);
        $data = $request->validate([
            'check_in_date' => 'required|date|after_or_equal:today',
            'check_out_date' => 'required|date|after:check_in_date',
            'payment_method' => 'nullable|in:cash_on_arrival,bank_transfer,deposit_transfer',
        ]);
        $nights = Carbon::parse($data['check_in_date'])->diffInDays(Carbon::parse($data['check_out_date']));
        $total = $nights * $room->price;
        return response()->json([
            'available' => $room->isAvailable($data['check_in_date'], $data['check_out_date']),
            'nights' => $nights,
            'total_price' => number_format($total, 2, '.', ''),
            'deposit_amount' => ($data['payment_method'] ?? null) === 'deposit_transfer'
                ? round($total * config('booking.deposit_percent') / 100, 2) : 0,
        ]);
    }
}
