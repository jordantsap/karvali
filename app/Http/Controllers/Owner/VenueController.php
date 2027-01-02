<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use App\Helpers\GetInputsHelper;
use App\Http\Controllers\Controller;
use App\Models\Amenity;
use App\Models\GroupType;
use App\Models\Image as ImageModel;
use App\Models\Venue;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class VenueController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Venue/Events Owner');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'active', 'from', 'to']);
        $query = Venue::where('user_id', auth()->id())->withTranslation();
        DashboardFilters::search($query, $filters, ['email', 'telephone']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $venues = $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [DashboardFilters::field('search', 'panel.filter_search'), DashboardFilters::activeField(), ...DashboardFilters::dateFields()];
        return view('auth.venues.index', compact('venues', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $companyTypes = Amenity::all();
//        $groupTypes = GroupType::all();

        return view('auth.venues.create', compact(['companyTypes']));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Http\RedirectResponse|\Illuminate\Routing\Redirector
     */
    public function store(Request $request)
    {
        $venue = new Venue();
        $venue->user_id = auth()->id();
        $venue->active = $request->active;
//        $venue->accommodation_type_id = $request->accommodation_type_id;
        $venue->website = $request->website;
        $venue->telephone = $request->telephone;
        $venue->facebook = $request->facebook;
        $venue->twitter = $request->twitter;
        $venue->email = $request->email;
        $venue->entrance = $request->entrance;
//        $venue->start_date = $request->start_date;
//        $venue->end_date = $request->end_date;
//        $venue->start_time = $request->start_time;
//        $venue->end_time = $request->end_time;


        $imageFields = GetInputsHelper::imageFields();

        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/venues', $imageName);
                $location = public_path("images/venues/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $venue->{$fieldName} = $imagePath;
            }
        }

        $venue->save();

        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/venues', $imageName); // You can specify a custom directory
                $location = public_path("images/venues/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $venue->images()->save($upload);

            }
        }

        foreach (config('translatable.locales') as $locale => $lang) {
            $venue->translateOrNew($locale)->title = $request->{$locale}['title'];
            $venue->translateOrNew($locale)->slug = \Str::slug($request->{$locale}['title'], '-');
            $venue->translateOrNew($locale)->meta_description = $request->{$locale}['meta_description'];
            $venue->translateOrNew($locale)->meta_keywords = $request->{$locale}['meta_keywords'];
            $venue->translateOrNew($locale)->manager = $request->{$locale}['manager'];
            $venue->translateOrNew($locale)->description = $request->{$locale}['description'];
        }

        $venue->save();

        $notification = ChangeNotification::created('venue', $venue, ['active']);

        return redirect(route('owner.venues.show', $venue->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param \App\Models\Venue $venue
     * @return \Illuminate\Http\Response
     */
    public function show(Venue $venue)
    {
        $this->authorizeOwnership($venue->user_id);
        $venue = Venue::with(['events' => fn ($q) => $q->where('user_id', auth()->id())])->withTranslation()->findOrFail($venue->id);

        return view('auth.venues.show', compact('venue'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param \App\Models\Venue $venue
     * @return \Illuminate\Http\Response
     */
    public function edit(Venue $venue)
    {
        $this->authorizeOwnership($venue->user_id);
//        $venue = Venue::withTranslation()->whereTranslation('slug', $venue->slug)->first();

        return view('auth.venues.edit', compact('venue'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param \Illuminate\Http\Request $request
     * @param \App\Models\Venue $venue
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Venue $venue)
    {
        $beforeNotification = ChangeNotification::snapshot($venue);
        $this->authorizeOwnership($venue->user_id);
        $imageFields = GetInputsHelper::imageFields();

        $venue->update($request->except(array_merge($imageFields, ['user_id', '_token', '_method'])));


        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/venues', $imageName);
                $location = public_path("images/venues/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $venue->{$fieldName} = $imagePath;
            }
        }
        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $venue->images()->delete();
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/venues', $imageName); // You can specify a custom directory
                $location = public_path("images/venues/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $venue->images()->save($upload);
//                $image->sync([$upload]);

            }
        }
        $venue->save();

        $notification = ChangeNotification::updated('venue', $beforeNotification ?? [], $venue);

        return redirect(route('owner.venues.show', $venue->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param \App\Models\Venue $venue
     * @return \Illuminate\Http\Response
     */
    public function destroy(Venue $venue)
    {
        $this->authorizeOwnership($venue->user_id);
        $beforeNotification = ChangeNotification::snapshot($venue);
        $venue->delete();
        $notification = ChangeNotification::deleted('venue', $venue, $beforeNotification);
        return redirect(route('owner.venues.index'))->with($notification);
    }
}
