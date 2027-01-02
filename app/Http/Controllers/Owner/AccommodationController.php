<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use App\Helpers\GetInputs;
use App\Helpers\GetInputsHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAccommodationRequest;
use App\Models\Accommodation;
use App\Models\AccommodationType;
use App\Models\Amenity;
use App\Models\Image as ImageModel;
use App\Models\Room;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class AccommodationController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Accommodation/Rooms Owner');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */


    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'active', 'accommodation_type_id', 'from', 'to']);
        $query = Accommodation::where('user_id', auth()->id())->withTranslation();
        DashboardFilters::search($query, $filters, ['email', 'telephone']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['accommodation_type_id' => 'accommodation_type_id']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $accommodations = $query->orderByDesc('created_at')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('accommodation_type_id', 'panel.type', 'select', DashboardFilters::titleOptions(AccommodationType::with('translations')->get())),
            ...DashboardFilters::dateFields(),
        ];
        return view('auth.accommodations.index', compact('accommodations', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Application|Factory|View
     */
    public function create()
    {
        $types = AccommodationType::withTranslation()->get();
        $amenities = Amenity::withTranslation()->get();

        return view('auth.accommodations.create', compact('types','amenities'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Application|RedirectResponse|Redirector
     */
    public function store(StoreAccommodationRequest $request, Accommodation $accommodation)
    {
//        dd($request->all());

        $accommodation = new Accommodation();
        $accommodation->user_id = auth()->id();
        $accommodation->active = $request->active;
        $accommodation->accommodation_type_id = $request->accommodation_type_id;
        $accommodation->website = $request->website;
        $accommodation->telephone = $request->telephone;
        $accommodation->facebook = $request->facebook;
        $accommodation->twitter = $request->twitter;
        $accommodation->email = $request->email;
        $accommodation->total_rooms = $request->total_rooms;

        $imageFields = GetInputsHelper::imageFields();

        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/accommodations', $imageName);
                $location = public_path("images/accommodations/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $accommodation->{$fieldName} = $imagePath;
            }
        }

        $accommodation->save();

        $accommodation->amenities()->sync($request->input('amenities', []));

        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
        $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/accommodations', $imageName); // You can specify a custom directory
                $location = public_path("images/accommodations/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $accommodation->images()->save($upload);

            }
        }

        foreach (config('translatable.locales') as $locale => $lang) {
            $accommodation->translateOrNew($locale)->title = $request->{$locale}['title'];
            $accommodation->translateOrNew($locale)->slug = Str::slug($request->{$locale}['title']);
            $accommodation->translateOrNew($locale)->meta_description = $request->{$locale}['meta_description'];
            $accommodation->translateOrNew($locale)->meta_keywords = $request->{$locale}['meta_keywords'];
            $accommodation->translateOrNew($locale)->manager = $request->{$locale}['manager'];
            $accommodation->translateOrNew($locale)->description = $request->{$locale}['description'];
        }

        $accommodation->save();

//        return $accommodation->uploads();
        $notification = ChangeNotification::created('accommodation', $accommodation, ['active']);

        return redirect(route('owner.accommodations.index'))->with($notification);

    }

    /**
     * Display the specified resource.
     *
     * @param Accommodation $accommodation
     * @return Application|Factory|View
     */
    public function show(Accommodation $accommodation)
    {
        $this->authorizeOwnership($accommodation->user_id);
        $accommodation = Accommodation::with('accommodationType','amenities')
            ->whereKey($accommodation->id)->where('user_id', auth()->id())
            ->firstOrFail();

//        $room = $accommodation->has('rooms');

        return view('auth.accommodations.show', compact(['accommodation']));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Accommodation $accommodation
     * @return Application|Factory|View
     */
    public function edit(Accommodation $accommodation)
    {
        $this->authorizeOwnership($accommodation->user_id);
//        $accommodation = Accommodation::withTranslation()
//            ->whereTranslation('slug', $slug)->first();
        $accommodationTypes = AccommodationType::withTranslation()->get();
        $amenities = Amenity::withTranslation()->get();

        return view('auth.accommodations.edit', compact(['accommodation', 'accommodationTypes','amenities']));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param Accommodation $accommodation
     * @return Application|RedirectResponse|Redirector
     */
    public function update(Request $request, Accommodation $accommodation)
    {
        $beforeNotification = ChangeNotification::snapshot($accommodation);
        $this->authorizeOwnership($accommodation->user_id);
        $imageFields = GetInputsHelper::imageFields();

        $accommodation->update($request->except(array_merge($imageFields, ['user_id', '_token', '_method'])));

        $accommodation->amenities()->sync($request->input('amenities', []));


        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/accommodations', $imageName);
                $location = public_path("images/accommodations/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $accommodation->{$fieldName} = $imagePath;
            }
        }
        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $accommodation->images()->delete();
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/accommodations', $imageName); // You can specify a custom directory
                $location = public_path("images/accommodations/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $accommodation->images()->save($upload);
//                $image->sync([$upload]);

            }
        }

        $accommodation->save();


        $notification = ChangeNotification::updated('accommodation', $beforeNotification ?? [], $accommodation);

        return redirect(route('owner.accommodations.show', $accommodation->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param Accommodation $accommodation
     * @return Response
     */
    public function destroy(Accommodation $accommodation)
    {
        $beforeNotification = ChangeNotification::snapshot($accommodation);
        $this->authorizeOwnership($accommodation->user_id);
        Accommodation::where('id',$accommodation->id)->delete();

        $notification = ChangeNotification::deleted('accommodation', $accommodation, $beforeNotification ?? null);

        return redirect(route('owner.accommodations.index'))->with($notification);
    }
}
