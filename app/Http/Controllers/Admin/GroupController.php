<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Models\User;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use DB;
use App\Models\Group;
use App\Models\GroupType;
use Intervention\Image\ImageManagerStatic as Image;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;

class GroupController extends Controller
{
    public function __construct()
    {
        $this->forbidAdminOwnerItemBeforeValidation();
    }
    /**
     * Display a listing of the resource.
     *
     * @return
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'active', 'group_type', 'user_id', 'from', 'to']);
        $query = Group::with(['category', 'translations', 'user']);
        DashboardFilters::search($query, $filters, ['email', 'telephone']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['group_type' => 'group_type', 'user_id' => 'user_id']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $groups = $query->orderBy('id', 'DESC')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('group_type', 'panel.type', 'select', DashboardFilters::titleOptions(GroupType::with('translations')->get())),
            DashboardFilters::field('user_id', 'panel.owner', 'select', DashboardFilters::userOptions(User::orderBy('username')->get())),
            ...DashboardFilters::dateFields(),
        ];
        return view('admin.groups.index', compact('groups', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->forbidAdminOwnerItem();
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('create-groups'), 403);
      $grouptypes = GroupType::all();
        return view('admin.groups.create', compact('grouptypes'));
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

      $group = new Group;

      $group->user_id = Auth::user()->id;
        $group->active = $request->active;
        $group->group_type = $request->group_type;
        $group->telephone = $request->telephone;
        $group->website = strtolower($request->website);
        $group->email = strtolower($request->email);
        $group->facebook = strtolower($request->facebook);
        $group->twitter = strtolower($request->twitter);
        //$group->address = $request->address;
      // $group->lat = $request->input('lat');
      // $group->lng = $request->input('lng');

        $group->save();


        foreach (config('translatable.locales') as $locale => $lang) {
            $group->translateOrNew($locale)->title = $request->{$locale}['title'];
            $group->translateOrNew($locale)->meta_description = $request->{$locale}['meta_description'];
            $group->translateOrNew($locale)->meta_keywords = $request->{$locale}['meta_keywords'];
            $group->translateOrNew($locale)->manager = $request->{$locale}['manager'];
            $group->translateOrNew($locale)->description = $request->{$locale}['description'];
        }
        $group->save();

        $notification = ChangeNotification::created('club', $group, ['active']);
        return redirect(route('admin.groups.show',$group->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('view-groups'), 403);
      $categories = GroupType::all();
      // The resource is named "teams", so its route parameter is {team},
      // not {group}. Type-hinting Group $group therefore created an empty
      // model and find(null) returned null. Load by the actual id instead.
      $group = Group::with(['category', 'translations'])->findOrFail($id);
        return view('admin.groups.group', compact('group','categories'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        $this->forbidAdminOwnerItem();
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('update-groups'), 403);
      $categories = GroupType::all();
      $group = Group::find($id);
        return view('admin.groups.edit', compact('group', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        $this->forbidAdminOwnerItem();
        abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('update-groups'), 403);
        $request->validate([
          'user_id' => 'Auth::user()->id',
          'active' => 'integer',
          'title' => 'required|min:5|max:100',
          'slug' => 'unique:venues,title',
          'meta_description' =>'max:160',
          'meta_keywords' =>'',
          'group_type' => 'required|integer',
          'manager' => 'required',
          'header' => 'sometimes|image',
          'logo' => 'sometimes|image',
          'image1' => 'sometimes|image',
          'image2' => 'sometimes|image',
          'image3' => 'sometimes',
          'telephone' => 'required',
          'website' => '',
          'email' => 'required',
          'facebook' => '',
          'twitter' => '',
          //'address' => 'required',
          // 'lat' => 'required',
          // 'lng' => 'required',
          'description' => 'required|min:5',
       ]);

       $group = Group::find($id);
        $beforeNotification = ChangeNotification::snapshot($group);
       $group->user_id = Auth::user()->id;
       $group->title = $request->title;
       $group->slug = Str::slug($request->title, '-');
       $group->meta_description = $request->input('meta_description');
       $group->meta_keywords = $request->input('meta_keywords');
       $group->active = $request->active;
       $group->header = $request->header;
       $group->logo = $request->logo;
       $group->image1 = $request->image1;
       $group->image2 = $request->image2;
       $group->image3 = $request->image3;
       $group->group_type = $request->group_type;
       $group->manager = $request->manager;
       $group->telephone = $request->telephone;
       $group->website = strtolower($request->website);
       $group->email = strtolower($request->email);
       $group->facebook = strtolower($request->facebook);
       $group->twitter = strtolower($request->twitter);
       //$group->address = $request->address;
       // $group->lat = $request->input('lat');
       // $group->lng = $request->input('lng');
       $group->description = $request->description;

       if ($request->hasFile('header')) {
         //add new photo
           $header = $request->file('header');
           $filename = \App\Services\SafeUpload::filename($header);
           $location = public_path("images/venues/" . $filename);
           $oldfile = public_path("images/venues/" . $group->header);
           // dd($oldfile);
           if(File::exists($oldfile))
           {
              File::delete($oldfile);
            }
            Image::make($header)->resize(800, 400)->save($location);
           $group->header = $filename;
         }

         if ($request->hasFile('logo')) {
           //add new photo
             $logo = $request->file('logo');
             $filename = \App\Services\SafeUpload::filename($logo);
             $location = public_path("images/venues/" . $filename);
             $oldfile = public_path("images/venues/" . $group->logo);
             // dd($oldfile);
             if(File::exists($oldfile))
             {
                File::delete($oldfile);
              }
              Image::make($logo)->resize(800, 400)->save($location);
             $group->logo = $filename;
           }

         if ($request->hasFile('image1')) {
           //add new photo
             $image1 = $request->file('image1');
             $filename = \App\Services\SafeUpload::filename($image1);
             $location = public_path("images/venues/" . $filename);
             $oldfile1 = public_path("images/venues/" . $group->image1);
             // dd($oldfile);
             if(File::exists($oldfile1))
             {
                File::delete($oldfile1);
              }
              Image::make($image1)->resize(800, 400)->save($location);
             $group->image1 = $filename;
           }

           if ($request->hasFile('image2')) {
             //add new photo
               $image2 = $request->file('image2');
               $filename = \App\Services\SafeUpload::filename($image2);
               $location = public_path("images/venues/" . $filename);
               $oldfile2 = public_path("images/venues/" . $group->image2);
               // dd($oldfile);
               if(File::exists($oldfile2))
               {
                  File::delete($oldfile2);
                }
                Image::make($image2)->resize(800, 400)->save($location);
               $group->image2 = $filename;
             }

             if ($request->hasFile('image3')) {
               //add new photo
                 $image3 = $request->file('image3');
                 $filename = \App\Services\SafeUpload::filename($image3);
                 $location = public_path("images/venues/" . $filename);
                 $oldfile3 = public_path("images/venues/" . $group->image3);
                 // dd($oldfile);
                 if(File::exists($oldfile3))
                 {
                    File::delete($oldfile3);
                  }
                  Image::make($image3)->resize(800, 400)->save($location);
                 $group->image3 = $filename;
               }

       $group->save();

       $notification = ChangeNotification::updated('club', $beforeNotification ?? [], $group);
       return redirect(route('admin.teams.show', $group->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $group = \App\Models\Group::find($id); $beforeNotification = ChangeNotification::snapshot($group);
      abort_unless(auth()->user()->hasAnyRole(['Super-Admin','Admin']) || auth()->user()->can('delete-groups'), 403);
          Group::where('id',$id)->delete();
          $notification = ChangeNotification::deleted('club', $group, $beforeNotification ?? null);
          return redirect(route('admin.teams.index'))->with($notification);
    }
}
