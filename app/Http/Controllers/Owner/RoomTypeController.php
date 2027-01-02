<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;

class RoomTypeController extends Controller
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
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'from', 'to']);
        $query = RoomType::withTranslation();
        DashboardFilters::search($query, $filters);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $roomTypes = $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [DashboardFilters::field('search', 'panel.filter_search'), ...DashboardFilters::dateFields()];
        return view('auth.roomtypes.index', compact('roomTypes', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        return view('auth.roomtypes.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $roomType = new RoomType();

        $roomType->save();

        foreach (config('translatable.locales') as $locale => $lang) {
            $roomType->translateOrNew($locale)->title = $request->{$locale}['title'];
        }

        $roomType->save();

        $notification = ChangeNotification::created('room_type', $roomType, []);

        return redirect(route('owner.room-types.show', $roomType->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\RoomType  $roomType
     * @return \Illuminate\Http\Response
     */
    public function show($id = null)
    {
        $roomType = RoomType::find($id);

        return view('auth.roomtypes.show', compact('roomType'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\RoomType  $roomType
     * @return \Illuminate\Http\Response
     */
    public function edit(RoomType $roomType)
    {
        return view('auth.roomtypes.edit', compact('roomType'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\RoomType  $roomType
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function update(Request $request, RoomType $roomType)
    {
        $beforeNotification = ChangeNotification::snapshot($roomType);
        $roomType = RoomType::find($roomType->id);

        foreach (config('translatable.locales') as $locale => $lang) {
            $roomType->translateOrNew($locale)->title = $request->{$locale}['title'];
        }

        $roomType->save();

        $notification = ChangeNotification::updated('room_type', $beforeNotification ?? [], $roomType);

        return redirect(route('owner.room-types.show', $roomType->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\RoomType  $roomType
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $roomType = \App\Models\RoomType::find($id); $beforeNotification = ChangeNotification::snapshot($roomType);
//        $this->authorize('delete-products', 'App\Product');
        RoomType::where('id',$id)->delete();
        $notification = ChangeNotification::deleted('room_type', $roomType, $beforeNotification ?? null);
        return redirect(route('owner.room-types.index'))->with($notification);
    }
}
