<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Services\MembershipCapabilities;

use App\Helpers\GetInputs;
use App\Helpers\GetInputsHelper;
use App\Http\Controllers\Controller;
use App\Models\Event;
use App\Models\Image as ImageModel;
use App\Models\Venue;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Intervention\Image\Facades\Image;

class EventController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Venue/Events Owner');
    }

    /**
     * Display a listing of the resource.
     *
     * @return Response
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'active', 'venue_id', 'from', 'to']);
        $query = Event::where('user_id', auth()->id())->whereNotNull('venue_id')->withTranslation();
        DashboardFilters::search($query, $filters, ['email', 'telephone']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['venue_id' => 'venue_id']);
        DashboardFilters::dateRange($query, $filters, 'start_date');
        \App\Services\DashboardFilters::applySort($query, ['date_asc'=>['start_date','asc'],'date_desc'=>['start_date','desc'],'status'=>['active','desc']]);
        $events = $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('venue_id', 'panel.venue', 'select', DashboardFilters::titleOptions(Venue::where('user_id', auth()->id())->with('translations')->get())),
            ...DashboardFilters::dateFields(),
        ];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','status','date_asc','date_desc']);
return view('auth.events.index', compact('events', 'filters', 'filterFields', 'sortOptions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Application|Factory|View|Response
     */
    public function create()
    {
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'venue_events')) return $block;
        $venues = Venue::where('user_id', auth()->user()->id)
            ->withTranslation()
            ->get();

        return view('auth.events.create', compact('venues'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {
//        dd($request->all());
        if ($request->filled('venue_id')) $this->authorizeOwnership(Venue::find($request->venue_id)?->user_id);
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'venue_events')) return $block;
        $event = new Event();
        $event->user_id = auth()->id();
        $event->venue_id = $request->venue_id;
        $event->active = $request->active;
        $event->website = $request->website;
        $event->telephone = $request->telephone;
        $event->facebook = $request->facebook;
        $event->twitter = $request->twitter;
        $event->email = $request->email;
        $event->start_date = $request->start_date;
        $event->end_date = $request->end_date;
        $event->start_time = $request->start_time;
        $event->end_time = $request->end_time;
        $event->entrance = $request->entrance;

        $imageFields = GetInputsHelper::imageFields();

        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/events', $imageName);
                $location = public_path("images/events/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $event->{$fieldName} = $imagePath;
            }
        }

        $event->save();

        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/events', $imageName); // You can specify a custom directory
                $location = public_path("images/events/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $event->images()->save($upload);

            }
        }

        foreach (config('translatable.locales') as $locale => $lang) {
            $event->translateOrNew($locale)->title = $request->{$locale}['title'];
            $event->translateOrNew($locale)->slug = \Str::slug($request->{$locale}['title'], '-');
            $event->translateOrNew($locale)->meta_description = $request->{$locale}['meta_description'];
            $event->translateOrNew($locale)->meta_keywords = $request->{$locale}['meta_keywords'];
            $event->translateOrNew($locale)->manager = $request->{$locale}['manager'];
            $event->translateOrNew($locale)->description = $request->{$locale}['description'];
        }

        $event->save();

        $notification = ChangeNotification::created('event', $event, ['active']);

        return redirect(route('owner.events.show', $event->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param Event $event
     * @return Response
     */
    public function show(Event $event)
    {
        $this->authorizeOwnership($event->user_id);
        abort_if(empty($event->venue_id), 404);
        return view('auth.events.event', compact('event'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Event $event
     * @return Response
     */
    public function edit(Event $event)
    {
        $this->authorizeOwnership($event->user_id);
        abort_if(empty($event->venue_id), 404);
        return view('auth.events.edit', compact('event'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param Event $event
     * @return Response
     */
    public function update(Request $request, Event $event)
    {
        $beforeNotification = ChangeNotification::snapshot($event);
        $this->authorizeOwnership($event->user_id);
        abort_if(empty($event->venue_id), 404);
        $imageFields = GetInputsHelper::imageFields();

        if ($request->filled('venue_id')) $this->authorizeOwnership(Venue::find($request->venue_id)?->user_id);
        $event->update($request->except(array_merge($imageFields, ['user_id', '_token', '_method'])));


        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/events', $imageName);
                $location = public_path("images/events/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $event->{$fieldName} = $imagePath;
            }
        }
        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $event->images()->delete();
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/events', $imageName); // You can specify a custom directory
                $location = public_path("images/events/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $event->images()->save($upload);
//                $image->sync([$upload]);

            }
        }

        $event->save();

        $notification = ChangeNotification::updated('event', $beforeNotification ?? [], $event);

        return redirect(route('owner.events.show', $event->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param Event $event
     * @return Response
     */
    public function destroy(Event $event)
    {
        $beforeNotification = ChangeNotification::snapshot($event);
        $this->authorizeOwnership($event->user_id);
        abort_if(empty($event->venue_id), 404);
        Event::where('id',$event->id)->delete();
        $notification = ChangeNotification::deleted('event', $event, $beforeNotification ?? null);
        return redirect(route('owner.events.index'))->with($notification);
    }
}
