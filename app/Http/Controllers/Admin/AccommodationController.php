<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Models\User;
use Illuminate\Http\Request;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccommodationRequest;
use App\Http\Requests\UpdateAccommodationRequest;
use App\Models\Accommodation;
use App\Models\AccommodationType;

class AccommodationController extends Controller
{
    public function __construct()
    {
        $this->forbidAdminOwnerItemBeforeValidation();
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'active', 'accommodation_type_id', 'user_id', 'from', 'to']);
        $query = Accommodation::with(['translations', 'accommodationType.translations', 'user']);
        DashboardFilters::search($query, $filters, ['email', 'telephone']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['accommodation_type_id' => 'accommodation_type_id', 'user_id' => 'user_id']);
        DashboardFilters::dateRange($query, $filters);
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('accommodation_type_id', 'panel.type', 'select', DashboardFilters::titleOptions(AccommodationType::with('translations')->get())),
            DashboardFilters::field('user_id', 'panel.owner', 'select', DashboardFilters::userOptions(User::orderBy('username')->get())),
            ...DashboardFilters::dateFields(),
        ];
        \App\Services\DashboardFilters::applySort($query);
        return view('admin.accommodations.index', [
            'accommodations' => $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString(),
            'filters' => $filters, 'filterFields' => $filterFields,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->forbidAdminOwnerItem();
        $accommodationType = AccommodationType::withTranslatioin()->get();

        return view('admin.accommodations.create', compact('accommodationType'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreAccommodationRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreAccommodationRequest $request,  Accommodation $accommodation)
    {
        $this->forbidAdminOwnerItem();
        $accommodation = new Accommodation();

        $accommodation->user_id = $request->user_id;
        $accommodation->active = $request->active;
        $accommodation->accommodation_type_id = $request->accommodation_type_id;
        $accommodation->website = $request->website;
        $accommodation->telephone = $request->telephone;
        $accommodation->facebook = $request->facebook;
        $accommodation->twitter = $request->twitter;
        $accommodation->email = $request->email;
        $accommodation->total_rooms = $request->total_rooms;
        $accommodation->header = $request->header;
        $accommodation->logo = $request->logo;
        $accommodation->image1 = $request->image1;
        $accommodation->image2 = $request->image2;
        $accommodation->image3 = $request->image3;
        $accommodation->imgfile = $request->imgfile;

        $accommodation->save();

        foreach (config('translatable.locales') as $locale => $lang) {
            $accommodation->translateOrNew($locale)->title = $request->{$locale}['title'];
            $accommodation->translateOrNew($locale)->meta_description = $request->{$locale}['meta_description'];
            $accommodation->translateOrNew($locale)->meta_keywords = $request->{$locale}['meta_keywords'];
            $accommodation->translateOrNew($locale)->manager = $request->{$locale}['manager'];
            $accommodation->translateOrNew($locale)->description = $request->{$locale}['description'];
        }

        $accommodation->save();

        $notification = ChangeNotification::created('accommodation', $accommodation, ['active']);

        return redirect(route('admin.accommodations.show', $accommodation->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Accommodation  $accommodation
     * @return \Illuminate\Http\Response
     */
    public function show(Accommodation $accommodation)
    {
        $accommodation->load(['translations', 'accommodationType.translations', 'user']);

        return view('admin.accommodations.show', compact('accommodation'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Accommodation  $accommodation
     * @return \Illuminate\Http\Response
     */
    public function edit(Accommodation $accommodation)
    {
        $this->forbidAdminOwnerItem();
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateAccommodationRequest  $request
     * @param  \App\Models\Accommodation  $accommodation
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateAccommodationRequest $request, Accommodation $accommodation)
    {
        $this->forbidAdminOwnerItem();
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Accommodation  $accommodation
     * @return \Illuminate\Http\Response
     */
    public function destroy(Accommodation $accommodation)
    {
        //
    }
}
