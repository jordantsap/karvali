@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        {{ __('panel.users') }}
        @can ('create-users', App\User::class)
          <small><a class="btn btn-primary" href="{{route('admin.users.create')}}">{{ __('panel.new_user') }}</a></small>
        @endcan
      </h1>
    </section>
    <!-- Main content -->
    <section class="content">
      <div class="">
        <div class="">
          <div class="box">
            <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $users->total()])
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>id</th>
                  <th>{{ __('panel.roles') }}</th>
                  <th>{{ __('panel.active') }}</th>
                  <th>{{ __('panel.full_name') }}</th>
                  <th>{{ __('panel.username') }}</th>
                  <th>{{ __('front.email') }}</th>
                  <th>{{ __('panel.created') }}</th>
                  <th>{{ __('panel.verified') }}</th>
                  @can ('view-users', App\User::class)
                    <th>{{ __('front.actions') }}</th>
                  @endcan
                </tr>
                </thead>
                @foreach ($users as $user)
                  <tbody>
                  <tr>
                    <td>{{$user->id}}</td>
                    <td>
                      @foreach ($user->roles as $role)
                        {{ \App\Services\RoleDisplay::name($role->name) }}<br>
                      @endforeach
                    </td>
                    <td>{{$user->active?"yes":'no'}}</td>
                    <td>{{Str::limit($user->fullname,10)}}</td>
                    <td>{{Str::limit($user->username,10)}}</td>
                    <td>{{Str::limit($user->email,10)}}</td>
                    <td>{{$user->created_at}}</td>
                    <td>{{$user->email_verified_at}}</td>
                    <td>
                    @can ('update-users', App\User::class)
                        <a class="btn btn-primary" href="{{route('admin.users.edit', $user->id)}}">{{ __('panel.edit') }}</a> -
                      @endcan
                      @can ('view-users', App\Role::class)
                        <a class="btn btn-primary" href="{{route('admin.users.show', $user->id)}}">{{ __('panel.view') }}</a>
                      @endcan
                      @can('delete-users')
                        <form action="{{ route('admin.users.destroy', $user->id) }}" method="POST" style="display:inline">
                            {{ csrf_field() }}{{ method_field('DELETE') }}
                            <button type="submit" class="btn btn-danger">{{ __('panel.delete') }}</button>
                        </form>
                      @endcan

                    </td>
                  </tr>
                  </tbody>
                @endforeach
                <tfoot>
                  <tr>
                    <th>id</th>
                    <th>{{ __('panel.active') }}</th>
                    <th>{{ __('panel.created_at_2') }}</th>
                    <th>{{ __('panel.verified') }}</th>
                    <th>{{ __('panel.full_name') }}</th>
                    <th>{{ __('panel.username') }}</th>
                    <th>{{ __('front.email') }}</th>
                    @can ('view-users', App\User::class)
                      <th>{{ __('front.actions') }}</th>
                    @endcan
                  </tr>
                </tfoot>
              </table>
              {{$users->links()}}
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->


          <!-- /.box -->
        </div>
        <!-- /.col -->
      </div>
      <!-- /.row -->
    </section>
    <!-- /.content -->
  </div>
@endsection
