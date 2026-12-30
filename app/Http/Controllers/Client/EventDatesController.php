<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Models\Event;
use Carbon\Carbon;

class EventDatesController extends Controller
{
    // Οι ημερομηνίες εκδηλώσεων αποθηκεύονται ως Y-m-d (start_date/end_date).
    // Σύγκριση με toDateString(): σωστή σειρά και σε MySQL και σε SQLite,
    // χωρίς εξάρτηση από τον τύπο της στήλης.
    private function baseQuery()
    {
        return Event::with(['likes', 'comments'])->where('active', 1);
    }

    public function pastevents()
    {
        $events = $this->baseQuery()
            ->where('end_date', '<', Carbon::today()->toDateString())
            ->orderBy('start_date', 'desc')
            ->paginate(10);
        return view('events.index', ['events' => $events])->with('success', 'Προηγούμενες Εκδηλώσεις');
    }

    public function todayevents()
    {
        // Σημερινές: ξεκίνησαν το αργότερο σήμερα και δεν έχουν τελειώσει.
        // (Πριν: whereDay μόνο ημέρα μήνα, έφερνε π.χ. 30 του επόμενου μήνα.)
        $today = Carbon::today()->toDateString();
        $events = $this->baseQuery()
            ->where('start_date', '<=', $today)
            ->where('end_date', '>=', $today)
            ->orderBy('start_date', 'asc')
            ->paginate(10);
        return view('events.index', ['events' => $events])->with('success', 'Σημερινές Εκδηλώσεις');
    }

    public function weekevents()
    {
        // Επικάλυψη με [σήμερα, τέλος εβδομάδας]: πιάνει και πολυήμερες
        // που ξεκίνησαν νωρίτερα αλλά συνεχίζονται αυτή την εβδομάδα.
        $events = $this->baseQuery()
            ->where('start_date', '<=', Carbon::now()->endOfWeek()->toDateString())
            ->where('end_date', '>=', Carbon::today()->toDateString())
            ->orderBy('start_date', 'asc')
            ->paginate(10);
        return view('events.index', ['events' => $events])->with('success', 'Εκδηλώσεις της εβδομάδας');
    }

    public function monthevents()
    {
        $events = $this->baseQuery()
            ->where('start_date', '<=', Carbon::today()->endOfMonth()->toDateString())
            ->where('end_date', '>=', Carbon::today()->toDateString())
            ->orderBy('start_date', 'asc')
            ->paginate(10);
        return view('events.index', ['events' => $events])->with('success', 'Εκδηλώσεις του μήνα');
    }

    public function upcomingevents()
    {
        // Επόμενες: όσες δεν έχουν τελειώσει ακόμη (και οι σημερινές/σε εξέλιξη).
        $events = $this->baseQuery()
            ->where('end_date', '>=', Carbon::today()->toDateString())
            ->orderBy('start_date', 'asc')
            ->paginate(10);
        return view('events.index', ['events' => $events])->with('success', 'Επόμενες Εκδηλώσεις');
    }
}
