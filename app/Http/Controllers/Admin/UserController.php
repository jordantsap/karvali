<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Carbon\Carbon;

class UserController extends Controller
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
        $this->authorize('view-users', 'App\Models\User');
        $filters = DashboardFilters::values($request, ['search', 'role', 'active', 'blocked', 'from', 'to']);
        $query = User::with('roles');
        DashboardFilters::search($query, $filters, ['fullname', 'username', 'email', 'mobile'], false);
        DashboardFilters::active($query, $filters);
        if (($filters['role'] ?? '') !== '') $query->role($filters['role']);
        if (($filters['blocked'] ?? '') === '1') $query->whereNotNull('blocked_at');
        if (($filters['blocked'] ?? '') === '0') $query->whereNull('blocked_at');
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query, ['title'=>['username','asc'],'status'=>['active','desc']]);
        $users = $query->latest()->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::field('role', 'panel.filter_role', 'select', Role::orderBy('name')->pluck('name', 'name')->all()),
            DashboardFilters::activeField(),
            DashboardFilters::field('blocked', 'panel.filter_blocked', 'select', ['1' => __('panel.filter_yes'), '0' => __('panel.filter_no')]),
            ...DashboardFilters::dateFields(),
        ];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','title','status']);
return view('admin.users.index', compact('users', 'filters', 'filterFields', 'sortOptions'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $this->authorize('create-users', 'App\Models\User');
        $roles = Role::all();
        return view('admin.users.create',compact('roles'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        $this->authorize('create-users', 'App\Models\User');
        $this->validate($request,[
            'username' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            // 'phone' => 'required|numeric',
            // 'password' => 'required|string|min:6|confirmed',
        ]);
        $user = new User;
        $request['password'] = bcrypt($request->password);
        $user = User::create($request->all());
        $user->email_verified_at = Carbon::now();
        $user->roles()->sync($request->role);
        $user->save();
        $notification = ChangeNotification::created('user', $user, ['email', 'username']);
        return redirect(route('admin.users.index'))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
      $this->authorize('view-users', 'App\User');
      $user = User::find($id);
        return view('admin.users.user', compact('user'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
      $this->authorize('update-users', 'App\User');
        $user = User::find($id);
        $roles = Role::all();
        return view('admin.users.edit',compact('user','roles'));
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
      $this->authorize('update-users', 'App\User');
        $this->validate($request,[
            'username' => 'required|string|max:255',
            'email' => 'required|string|email|max:255',
            // 'phone' => 'required|numeric',
        ]);
        $request->active? : $request['active']=0;
        $user = User::findOrFail($id);
        $beforeNotification = ChangeNotification::snapshot($user);
        User::where('id',$id)->update($request->except('_token','_method','role'));
        $user = User::findOrFail($id);
        $user->roles()->sync($request->role);

        $notification = ChangeNotification::updated('user', $beforeNotification ?? [], $user);
        return redirect(route('admin.users.index'))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $user = \App\Models\User::find($id); $beforeNotification = ChangeNotification::snapshot($user);  $this->authorize('delete-users', 'App\User');
        User::where('id',$id)->delete();
        $notification = ChangeNotification::deleted('user', $user, $beforeNotification ?? null);
        return redirect(route('admin.users.index'))->with($notification);
    }
}
