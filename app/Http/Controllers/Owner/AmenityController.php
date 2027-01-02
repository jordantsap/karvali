<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;

class AmenityController extends Controller
{
    // Κοινές κατηγορίες για όλους: δημιουργία/αλλαγή/διαγραφή μόνο Admin.
    // Οι owners βλέπουν μόνο λίστα/προβολή (index/show).
    public function __construct()
    {
        $this->middleware('role:Super-Admin|Admin|Accommodation/Rooms Owner')
            ->only(['index', 'show']);
        $this->middleware('role:Super-Admin|Admin')
            ->only(['create', 'store', 'edit', 'update', 'destroy']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'from', 'to']);
        $query = Amenity::withTranslation();
        DashboardFilters::search($query, $filters);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $amenities = $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [DashboardFilters::field('search', 'panel.filter_search'), ...DashboardFilters::dateFields()];
        return view('auth.amenities.index', compact('amenities', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
        return view('auth.amenities.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param StoreAmenityRequest $request
     * @return Application|RedirectResponse|Redirector
     */
    public function store(Request $request)
    {
        $amenity = new Amenity();

        $amenity->save();

        foreach (config('translatable.locales') as $locale => $lang) {
            $amenity->translateOrNew($locale)->title = $request->{$locale}['title'];
        }

        $amenity->save();

        $notification = ChangeNotification::created('amenity', $amenity, []);

        return redirect(route('owner.amenities.show', $amenity->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param Amenity $amenity
     * @return Response
     */
    public function show(Amenity $amenity)
    {
//        $amenity = Amenity::find($id);

        return view('auth.amenities.show', compact('amenity'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Amenity $amenity
     * @return Response
     */
    public function edit(Amenity $amenity)
    {
        return view('auth.amenities.edit', compact('amenity'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param UpdateAmenityRequest $request
     * @param Amenity $amenity
     * @return Response
     */
    public function update(Request $request, Amenity $amenity)
    {
        $beforeNotification = ChangeNotification::snapshot($amenity);
        $amenity = Amenity::find($amenity->id);

        foreach (config('translatable.locales') as $locale => $lang) {
            $amenity->translateOrNew($locale)->title = $request->{$locale}['title'];
        }

        $amenity->save();

        $notification = ChangeNotification::updated('amenity', $beforeNotification ?? [], $amenity);

        return redirect(route('owner.amenities.show', $amenity->id))->with($notification);
    }

    /**
     * Remove the specified accommodation from storage.
     *
     * @param  int  $id
     * @return RedirectResponse
     */
    public function destroy($id)
    {
        $amenity = \App\Models\Amenity::find($id); $beforeNotification = ChangeNotification::snapshot($amenity);
//        $this->authorize('delete-products', 'App\Product');
        Amenity::where('id',$id)->delete();
        $notification = ChangeNotification::deleted('amenity', $amenity, $beforeNotification ?? null);
        return redirect(route('owner.amenities.index'))->with($notification);
    }
}
