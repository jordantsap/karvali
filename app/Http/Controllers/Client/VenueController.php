<?php

namespace App\Http\Controllers\Client;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreVenueRequest;
use App\Http\Requests\UpdateVenueRequest;
use App\Models\Venue;

class VenueController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $venues = Venue::withTranslation()->paginate();

        return view('venues.index', compact('venues'));
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Venue  $venue
     * @return \Illuminate\Http\Response
     */
    public function show($slug)
    {
        // Το route δίνει {slug} (η αρχική δίνει id): ψάχνουμε και τα δύο,
        // αλλιώς το implicit binding έδινε άδειο Venue χωρίς εκδηλώσεις.
        $venue = Venue::where(function ($query) use ($slug) {
            $query->whereTranslation('slug', $slug);
            if (is_numeric($slug)) {
                $query->orWhere('id', $slug);
            }
        })->firstOrFail();

        return view('venues.show', compact('venue'));
    }

}
