<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Models\Group;
use App\Models\Venue;
use App\Models\User;

use App\Models\Event;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Intervention\Image\ImageManagerStatic as Image;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class EventController extends Controller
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
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('view-events'), 403);
        $filters = DashboardFilters::values($request, ['search', 'active', 'venue_id', 'group_id', 'user_id', 'from', 'to']);
        $query = Event::with(['translations', 'user']);
        DashboardFilters::search($query, $filters, ['email', 'telephone']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['venue_id' => 'venue_id', 'group_id' => 'group_id', 'user_id' => 'user_id']);
        DashboardFilters::dateRange($query, $filters, 'start_date');
        \App\Services\DashboardFilters::applySort($query, ['date_asc'=>['start_date','asc'],'date_desc'=>['start_date','desc'],'status'=>['active','desc']]);
        $events = $query->orderBy('id', 'DESC')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('venue_id', 'panel.venue', 'select', DashboardFilters::titleOptions(Venue::with('translations')->get())),
            DashboardFilters::field('group_id', 'panel.group', 'select', DashboardFilters::titleOptions(Group::with('translations')->get())),
            DashboardFilters::field('user_id', 'panel.owner', 'select', DashboardFilters::userOptions(User::orderBy('username')->get())),
            ...DashboardFilters::dateFields(),
        ];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','status','date_asc','date_desc']);
return view('admin.events.index', compact('events', 'filters', 'filterFields', 'sortOptions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->forbidAdminOwnerItem();
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('create-events'), 403);
        return view('admin.events.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->forbidAdminOwnerItem();
        abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('create-events'), 403);
        $this->validate($request, array(
          'user_id' => 'integer|Auth::user()->id',
          'title' => 'required|min:5|max:100',
          'slug' => 'unique:events,title',
          'meta_description' =>'max:160',
          'meta_keywords' =>'',
          'header' => 'sometimes|image',
          'logo' => 'sometimes|image',
          'image1' => 'required|image',
          'image2' => 'required|image',
          'image3' => 'required|image',
          'start_date' => 'required|date|after:now',
          'start_time' => 'required',//|after:tomorrow
          'end_date' => 'required|date',
          'end_time' => 'required',
          'telephone' => 'required',
          'website' => 'nullable',
          'email' => 'required',
          'facebook' => 'nullable',
          'twitter' => 'nullable',
          'active' => 'nullable',
          // 'lat' => 'required',
          // 'lng' => 'required',
          'description' => 'required|min:5',
        ));
        $event = new Event;

        $event->user_id = Auth::user()->id;
        $event->title = $request->title;
        $event->slug = Str::slug($request->title, '-');
        $event->active = $request->active;
        $event->meta_description = $request->input('meta_description');
        $event->meta_keywords = $request->input('meta_keywords');
        $event->header = $request->header;
        $event->logo = $request->logo;
        $event->image1 = $request->image1;
        $event->image2 = $request->image2;
        $event->image3 = $request->image3;
        $event->start_date = $request->start_date;
        $event->start_time = $request->start_time;
        $event->end_date = $request->end_date;
        $event->end_time = $request->end_time;
        $event->telephone = $request->telephone;
        $event->website = $request->website;
        $event->email = $request->email;
        $event->facebook = $request->facebook;
        $event->twitter = $request->twitter;
        // $event->address = $request->address;
        // $event->lat = $request->input('lat');
        // $event->lng = $request->input('lng');
        $event->description = $request->description;

        if ($request->hasFile('header')) {
            $header = $request->file('header');
            $filename = \App\Services\SafeUpload::filename($header);
            $location = public_path("images/events/" . $filename);
            Image::make($header)->resize(800, 400)->save($location);
            $event->header = $filename;
          }

          if ($request->hasFile('logo')) {
              $logo = $request->file('logo');
              $filename = \App\Services\SafeUpload::filename($logo);
              $location = public_path("images/events/" . $filename);
              Image::make($logo)->resize(800, 400)->save($location);
              $event->logo = $filename;
            }

          if ($request->hasFile('image1')) {
              $image1 = $request->file('image1');
              $filename = \App\Services\SafeUpload::filename($image1);
              $location = public_path("images/events/" . $filename);
              Image::make($image1)->resize(800, 400)->save($location);
              $event->image1 = $filename;
            }

            if ($request->hasFile('image2')) {
                $image2 = $request->file('image2');
                $filename = \App\Services\SafeUpload::filename($image2);
                $location = public_path("images/events/" . $filename);
                Image::make($image2)->resize(800, 400)->save($location);
                $event->image2 = $filename;
              }

              if ($request->hasFile('image3')) {
                  $image3 = $request->file('image3');
                  $filename = \App\Services\SafeUpload::filename($image3);
                  $location = public_path("images/events/" . $filename);
                  Image::make($image3)->resize(800, 400)->save($location);
                  $event->image3 = $filename;
                }

        $event->save();
        $notification = ChangeNotification::created('event', $event, ['active']);
        return redirect(route('admin.events.show',$event->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('view-events'), 403);
      $event = Event::with('translations')->findOrFail($id);
        return view('admin.events.event', compact('event'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $this->forbidAdminOwnerItem();
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('update-events'), 403);
      $event = Event::find($id);
        return view('admin.events.edit', compact('event'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $this->forbidAdminOwnerItem();
        abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('update-events'), 403);
        $this->validate($request, array(
          'user_id' => 'integer|Auth::user()->id',
          'title' => 'required|min:5|max:100',
          'meta_description' =>'max:160',
          'meta_keywords' =>'',
          'active' => 'nullable',
          'slug' => 'unique:events,title',
          'header' => 'image',
          'logo' => 'image',
          'image1' => 'image',
          'image2' => 'image',
          'image3' => 'image',
          'start_date' => 'required',
          'start_time' => 'required',
          'end_date' => 'required',
          'end_time' => 'required',
          'telephone' => 'required',
          'website' => 'nullable',
          'email' => 'required',
          'facebook' => 'nullable',
          'twitter' => 'nullable',
          // // 'address' => 'required',
          // 'lat' => 'required',
          // 'lng' => 'required',
          'description' => 'required|min:5',
      ));
           $event = Event::find($id);
        $beforeNotification = ChangeNotification::snapshot($event);

           $event->user_id = Auth::user()->id;
           $event->title = $request->input('title');
           $event->meta_description = $request->input('meta_description');
           $event->meta_keywords = $request->input('meta_keywords');
           $event->slug = Str::slug($request->title, '-');
           $event->active = $request->active;
           $event->header = $request->header;
           $event->logo = $request->logo;
           $event->image1 = $request->image1;
           $event->image2 = $request->image2;
           $event->image3 = $request->image3;
           $event->start_date = $request->start_date;
           $event->start_time = $request->start_time;
           $event->end_date = $request->end_date;
           $event->end_time = $request->end_time;
           $event->telephone = $request->telephone;
           $event->website = strtolower($request->website);
           $event->email = strtolower($request->email);
           $event->facebook = strtolower($request->facebook);
           $event->twitter = strtolower($request->twitter);
           // $event->address = $request->address;
           // $event->lat = $request->input('lat');
           // $event->lng = $request->input('lng');
           $event->description = $request->description;

       if ($request->hasFile('header')) {
         //add new photo
           $header = $request->file('header');
           $filename = \App\Services\SafeUpload::filename($header);
           $location = public_path("images/events/" . $filename);
           $oldfile = public_path("images/events/" . $event->header);
           // dd($oldfile);
           if(File::exists($oldfile))
           {
              File::delete($oldfile);
            }
            Image::make($header)->resize(800, 400)->save($location);
           $event->header = $filename;
         }

         if ($request->hasFile('logo')) {
           //add new photo
             $logo = $request->file('logo');
             $filename = \App\Services\SafeUpload::filename($logo);
             $location = public_path("images/events/" . $filename);
             $oldfile = public_path("images/events/" . $event->logo);
             // dd($oldfile);
             if(File::exists($oldfile))
             {
                File::delete($oldfile);
              }
              Image::make($logo)->resize(800, 400)->save($location);
             $event->logo = $filename;
           }

         if ($request->hasFile('image1')) {
           //add new photo
             $image1 = $request->file('image1');
             $filename = \App\Services\SafeUpload::filename($image1);
             $location = public_path("images/events/" . $filename);
             $oldfile1 = public_path("images/events/" . $event->image1);
             // dd($oldfile);
             if(File::exists($oldfile1))
             {
                File::delete($oldfile1);
              }
              Image::make($image1)->resize(800, 400)->save($location);
             $event->image1 = $filename;
           }

           if ($request->hasFile('image2')) {
             //add new photo
               $image2 = $request->file('image2');
               $filename = \App\Services\SafeUpload::filename($image2);
               $location = public_path("images/events/" . $filename);
               $oldfile2 = public_path("images/events/" . $event->image2);
               // dd($oldfile);
               if(File::exists($oldfile2))
               {
                  File::delete($oldfile2);
                }
                Image::make($image2)->resize(800, 400)->save($location);
               $event->image2 = $filename;
             }

             if ($request->hasFile('image3')) {
               //add new photo
                 $image3 = $request->file('image3');
                 $filename = \App\Services\SafeUpload::filename($image3);
                 $location = public_path("images/events/" . $filename);
                 $oldfile3 = public_path("images/events/" . $event->image3);
                 // dd($oldfile);
                 if(File::exists($oldfile3))
                 {
                    File::delete($oldfile3);
                  }
                  Image::make($image3)->resize(800, 400)->save($location);
                 $event->image3 = $filename;
               }
       $event->save();

       $notification = ChangeNotification::updated('event', $beforeNotification ?? [], $event);
       return redirect(route('admin.events.show', $event->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Event  $event
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $event = \App\Models\Event::find($id); $beforeNotification = ChangeNotification::snapshot($event);
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('delete-events'), 403);
          Event::where('id',$id)->delete();
          $notification = ChangeNotification::deleted('event', $event, $beforeNotification ?? null);
          return redirect(route('admin.events.index'))->with($notification);
    }
}
