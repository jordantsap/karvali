<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use App\Helpers\GetInputsHelper;
use App\Http\Controllers\Controller;
use App\Models\Group;
use App\Models\GroupType;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Redirector;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Intervention\Image\ImageManagerStatic as Image;

class GroupController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Group/Events Owner');
    }

    /**
     * Display a listing of the resource.
     *
     * @return
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'active', 'group_type', 'from', 'to']);
        $query = Group::where('user_id', auth()->id())->withTranslation();
        DashboardFilters::search($query, $filters, ['email', 'telephone']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['group_type' => 'group_type']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $groups = $query->orderBy('id', 'DESC')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::activeField(),
            DashboardFilters::field('group_type', 'panel.type', 'select', DashboardFilters::titleOptions(GroupType::with('translations')->get())),
            ...DashboardFilters::dateFields(),
        ];
        return view('auth.groups.index', compact('groups', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Response
     */
    public function create()
    {
      $grouptypes = GroupType::all();
        return view('auth.groups.create', compact('grouptypes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Application|RedirectResponse|Redirector
     */
    public function store(Request $request)
    {
//        dd($request->all());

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

        $imageFields = GetInputsHelper::imageFields();

        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/groups', $imageName);
                $location = public_path("images/groups/" . $imageName);
                \Intervention\Image\Facades\Image::make($image)->resize(800, 400)->save($location);

                $group->{$fieldName} = $imagePath;
            }
        }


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
        return redirect(route('owner.groups.show',$group->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function show(Group $group)
    {
        $this->authorizeOwnership($group->user_id);
      $categories = GroupType::all();
      $group = Group::with('category')->whereKey($group->id)->where('user_id', auth()->id())->firstOrFail();

        return view('auth.groups.group', compact('group','categories'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
      $categories = GroupType::all();
      $group = Group::findOrFail($id);
      $this->authorizeOwnership($group->user_id);
        return view('auth.groups.edit', compact('group', 'categories'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param  int  $id
     * @return Response
     */
    public function update(Request $request, Group $group)
    {
        $beforeNotification = ChangeNotification::snapshot($group);
        $this->authorizeOwnership($group->user_id);
//        dd($request->all());

        $imageFields = GetInputsHelper::imageFields();

        $group->update($request->except(array_merge($imageFields, ['user_id', '_token', '_method'])));


        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/groups', $imageName);
                $location = public_path("images/groups/" . $imageName);
                \Intervention\Image\Facades\Image::make($image)->resize(800, 400)->save($location);

                $group->{$fieldName} = $imagePath;
            }
        }
       $group->save();

       $notification = ChangeNotification::updated('club', $beforeNotification ?? [], $group);
       return redirect(route('owner.groups.show', $group->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($id)
    {
          $group = Group::findOrFail($id);
        $beforeNotification = ChangeNotification::snapshot($group);
          $this->authorizeOwnership($group->user_id);
          $group->delete();
          $notification = ChangeNotification::deleted('club', $group, $beforeNotification ?? null);
          return redirect(route('owner.groups.index'))->with($notification);
    }
}
