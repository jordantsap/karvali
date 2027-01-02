<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use App\Models\Permission;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;

class PermissionController extends Controller
{
    /**
     * Create a new controller instance.
     *
     * @return void
     */
    public function __construct()
    {
        $this->middleware('auth');
    }
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
      $this->authorize('view-permissions', 'App\Permission');
        $filters = DashboardFilters::values($request, ['search']);
        $query = Permission::query();
        DashboardFilters::search($query, $filters, ['name'], false);
        \App\Services\DashboardFilters::applySort($query, ['title'=>['name','asc']]);
        $permissions = $query->orderBy('name')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [DashboardFilters::field('search', 'panel.filter_search')];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','title']);
return view('admin.permissions.index', compact('permissions', 'filters', 'filterFields', 'sortOptions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
      $this->authorize('create-permissions', 'App\Permission');
        return view('admin.permissions.create');
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
      $this->authorize('create-permissions', 'App\Permission');
        $this->validate($request,[
            'name' => 'required|max:50|unique:permissions',
            // 'for'  => 'required'
            ]);
        $permission = new Permission;
        $permission->name = $request->name;
        // $permission->for = $request->for;
        $permission->save();

        return redirect(route('admin.permissions.index'))->with(ChangeNotification::created('permission', $permission, ['name']));
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Model\admin\Permission  $permission
     * @return \Illuminate\Http\Response
     */
    public function show(Permission $permission)
    {
      $this->authorize('view-permissions', 'App\Permission');
      //   return view('admin.permissions.show',compact('permission'));
      abort(404);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Model\admin\Permission  $permission
     * @return \Illuminate\Http\Response
     */
    public function edit(Permission $permission)
    {
      $this->authorize('update-permissions', 'App\Permission');
        $permission = Permission::find($permission->id);
        return view('admin.permissions.edit',compact('permission'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Model\admin\Permission  $permission
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Permission $permission)
    {
        $beforeNotification = ChangeNotification::snapshot($permission);
      $this->authorize('update-permissions', 'App\Permission');
        $this->validate($request,[
            'name' => 'required|max:50',
            // 'for'  => 'required'
            ]);
        $permission = Permission::find($permission->id);
        $permission->name = $request->name;
        // $permission->for = $request->for;
        $permission->save();

        return redirect(route('admin.permissions.index'))->with(ChangeNotification::updated('permission', $beforeNotification ?? [], $permission));
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Model\admin\Permission  $permission
     * @return \Illuminate\Http\Response
     */
    public function destroy(Permission $permission)
    {
        $beforeNotification = ChangeNotification::snapshot($permission);
      $this->authorize('delete-permissions', 'App\Permission');
        Permission::where('id',$permission->id)->delete();
        return redirect()->back()->with(ChangeNotification::deleted('permission', $permission, $beforeNotification ?? null));
    }
}
