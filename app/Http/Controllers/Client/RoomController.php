<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Accommodation;
use App\Models\Booking;
use App\Models\Room;
use App\Models\RoomType;

class RoomController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return
     * */

    public function index()
    {
        $rooms = Room::all();
        $accommodations = Accommodation::all();
        $roomTypes = RoomType::all();

        return view('rooms.index',compact('rooms','accommodations','roomTypes'));
    }

    public function show($slug)
    {
        $room = Room::with(['roomType', 'accommodation', 'extras.translations', 'seasonalPrices'])
            ->whereTranslation('slug', $slug)
            ->when(is_numeric($slug), fn ($q) => $q->orWhere('id', $slug))
            ->firstOrFail();
        // $bookings = Booking::where('room_id', $room)->get();

        return view('rooms.show', compact('room'));
    }
}
