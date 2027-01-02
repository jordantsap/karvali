<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Services\MembershipCapabilities;

use App\Helpers\GetInputsHelper;
use App\Http\Controllers\Controller;
use App\Models\Accommodation;
use App\Models\AccommodationType;
use App\Models\Amenity;
use App\Models\Image as ImageModel;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class RoomController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Accommodation/Rooms Owner');
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Contracts\Foundation\Application|\Illuminate\Contracts\View\Factory|\Illuminate\Contracts\View\View
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'active', 'accommodation_id', 'room_type_id', 'from', 'to']);
        $query = Room::whereIn('accommodation_id', auth()->user()->accommodations->pluck('id'))->withTranslation();
        DashboardFilters::search($query, $filters);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['accommodation_id' => 'accommodation_id', 'room_type_id' => 'room_type_id']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query, ['price_asc'=>['price','asc'],'price_desc'=>['price','desc'],'status'=>['active','desc']]);
        $rooms = $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('accommodation_id', 'panel.accommodation', 'select', DashboardFilters::titleOptions(Accommodation::where('user_id', auth()->id())->with('translations')->get())),
            DashboardFilters::field('room_type_id', 'panel.type', 'select', DashboardFilters::titleOptions(RoomType::with('translations')->get())),
            ...DashboardFilters::dateFields(),
        ];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','status','price_asc','price_desc']);
return view('auth.rooms.index', compact('rooms', 'filters', 'filterFields', 'sortOptions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'rooms')) return $block;
//        $categories = RoomType::all();
        $roomTypes = RoomType::all();
        $accommodations = Accommodation::where('user_id', auth()->id())->get();
        $amenities = Amenity::withTranslation()->get();

        return view('auth.rooms.create', compact('accommodations', 'roomTypes','amenities'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorizeOwnership(Accommodation::find($request->accommodation_id)?->user_id);
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'rooms')) return $block;
        $room = new Room();
        $room->active = $request->active;
        $room->accommodation_id = $request->accommodation_id;
        $room->room_type_id = $request->room_type_id;
        $room->capacity = $request->capacity;
        $room->price = $request->price;
        $room->beds = $request->beds;
        $room->adults = $request->adults;
        $room->kids = $request->kids;

        $imageFields = GetInputsHelper::imageFields();

        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/rooms', $imageName);
                $location = public_path("images/rooms/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $room->{$fieldName} = $imagePath;
            }
        }

        $room->save();
        $room->amenities()->sync($request->input('amenities', []));


        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/rooms', $imageName); // You can specify a custom directory
                $location = public_path("images/rooms/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $room->images()->save($upload);

            }
        }


        foreach (config('translatable.locales') as $locale => $lang) {
            $room->translateOrNew($locale)->title = $request->{$locale}['title'];
            $room->translateOrNew($locale)->meta_description = $request->{$locale}['meta_description'];
            $room->translateOrNew($locale)->meta_keywords = $request->{$locale}['meta_keywords'];
//            $room->translateOrNew($locale)->manager = $request->{$locale}['manager'];
            $room->translateOrNew($locale)->description = $request->{$locale}['description'];
        }

        $room->save();

        $notification = ChangeNotification::created('room', $room, ['price', 'capacity', 'active']);

        return redirect(route('owner.rooms.show', $room->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Room  $room
     * @return \Illuminate\Http\Response
     */
    public function show(Room $room)
    {
        $this->authorizeOwnership($room->accommodation->user_id ?? null);
        $room = Room::with('accommodation')->where('id',$room->id)->first();

        return view('auth.rooms.show', compact('room'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Room  $room
     * @return \Illuminate\Http\Response
     */
    public function edit(Room $room)
    {
        $this->authorizeOwnership($room->accommodation->user_id ?? null);
        $categories = AccommodationType::all();
        $roomTypes = RoomType::all();
        $room = Room::with('accommodation')->where('id',$room->id)->first();

        return view('auth.rooms.edit', compact('room','categories','roomTypes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Room  $room
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Room $room)
    {
        $beforeNotification = ChangeNotification::snapshot($room);
        $this->authorizeOwnership($room->accommodation->user_id ?? null);
        if ($request->filled('accommodation_id')) $this->authorizeOwnership(Accommodation::find($request->accommodation_id)?->user_id);
        $request->validate([
            'min_nights' => 'sometimes|nullable|integer|min:1|max:365',
            'cancellation_free_days' => 'sometimes|nullable|integer|min:0|max:365',
            'cancellation_fee_percent' => 'sometimes|nullable|numeric|min:0|max:100',
        ]);
        foreach (['min_nights', 'cancellation_free_days', 'cancellation_fee_percent'] as $field) {
            if (!$request->filled($field)) $request->request->remove($field);
        }
        $imageFields = GetInputsHelper::imageFields();

        $room->update($request->except(array_merge($imageFields, ['user_id', '_token', '_method'])));

        $room->amenities()->sync($request->input('amenities', []));


        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/rooms', $imageName);
                $location = public_path("images/rooms/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $room->{$fieldName} = $imagePath;
            }
        }
        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $room->images()->delete();
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/rooms', $imageName); // You can specify a custom directory
                $location = public_path("images/rooms/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $room->images()->save($upload);
//                $image->sync([$upload]);

            }
        }

        $room->save();


        $notification = ChangeNotification::updated('room', $beforeNotification ?? [], $room);

        return redirect(route('owner.rooms.show', $room))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Room  $room
     * @return \Illuminate\Http\Response
     */
    public function destroy(Room $room)
    {
        $beforeNotification = ChangeNotification::snapshot($room);
        $this->authorizeOwnership($room->accommodation->user_id ?? null);
        Room::where('id',$room->id)->delete();
        $notification = ChangeNotification::deleted('room', $room, $beforeNotification ?? null);
        return redirect(route('owner.rooms.index'))->with($notification);
    }
}
