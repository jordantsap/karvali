<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use Illuminate\Http\Request;
use App\Models\Permission;
use App\Http\Controllers\Controller;
use App\Models\Role;

class RoleController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $this->authorize('view-roles', 'App\Role');
        $filters = DashboardFilters::values($request, ['search']);
        $query = Role::query();
        DashboardFilters::search($query, $filters, ['name'], false);
        \App\Services\DashboardFilters::applySort($query, ['title'=>['name','asc']]);
        $roles = $query->orderBy('name')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [DashboardFilters::field('search', 'panel.filter_search')];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','title']);
return view('admin.roles.index', compact('roles', 'filters', 'filterFields', 'sortOptions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create(Role $role)
    {
        $this->authorize('create-roles', 'App\Role');
        $permissions = Permission::all();
        return view('admin.roles.create',compact('permissions'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorize('create-roles', 'App\Role');
      $this->validate($request,[
          'name' =>'required|max:50|unique:roles',
          ]);
      $role = new Role;
      $role->name = $request->name;
      $role->save();
      $role->permissions()->sync($request->permission);
      $notification = ChangeNotification::created('role', $role, ['name']);
      return redirect(route('admin.roles.index'))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show(Role $role)
    {
      $this->authorize('view-roles', Role::class);
      $role = Role::find($role->id);
      $permissions = Permission::all();
      return view('admin.roles.role', compact('role', 'permissions'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
      $this->authorize('update-roles', 'App\Role');
      $role = Role::find($id);
      $permissions = Permission::all();
      return view('admin.roles.edit',compact('role','permissions'));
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
        $this->authorize('update-roles', 'App\Role');
        $this->validate($request,[
            'name' =>'max:50',
            ]);
        $role = Role::find($id);
        $beforeNotification = ChangeNotification::snapshot($role);
        $role->name = $request->name;
        $role->save();
        $role->permissions()->sync($request->permission);
        $notification = ChangeNotification::updated('role', $beforeNotification ?? [], $role);
        return redirect(route('admin.roles.index'))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $this->authorize('delete-roles', 'App\Models\Role');

      $role =  Role::find($id);
        $beforeNotification = ChangeNotification::snapshot($role);

      $role->delete();

      $notification = ChangeNotification::deleted('role', $role, $beforeNotification ?? null);

      return redirect('/shares')->with($notification);
    }
}
