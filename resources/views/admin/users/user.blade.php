@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      User : {{$user->username}}
      @can ('update-users', App\Models\User::class)
        <small><a class="btn btn-primary" href="{{route('admin.users.edit', $user->id)}}">{{ __('panel.edit') }}</a></small>
      @endcan
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <div class="box-body">
        <div class="form-group">
          <label for="username">{{ __('panel.username') }}</label>
          <input type="text" value="{{$user->username}}" class="form-control" id="username" placeholder="{{ __('panel.enter_username') }}" disabled>
        </div>
        <div class="form-group">
          <label for="fullname">{{ __('panel.full_name') }}</label>
          <input type="text" value="{{$user->fullname}}" class="form-control" id="fullname" placeholder="{{ __('panel.full_name') }}" disabled>
        </div>

        <div class="form-group">
          <label for="email">{{ __('panel.e_mail') }}</label>
          <input type="email" value="{{$user->email}}" class="form-control" id="email" placeholder="{{ __('front.email') }}" disabled>
        </div>

        <div class="form-group">
          <label for="tel">{{ __('panel.phone') }}</label>
          <input type="text" value="{{$user->tel}}" class="form-control" id="tel" placeholder="{{ __('panel.enter_telephone') }}" disabled>
        </div>

        <div class="form-group">
          <label for="mobile">{{ __('panel.mobile_phone') }}</label>
          <input type="text" value="{{$user->mobile}}" class="form-control" id="mobile" placeholder="{{ __('panel.enter_mobile') }}" disabled>
        </div>

        <div class="form-group">
          <label for="roles">{{ __('panel.user_roles') }}</label>
          @foreach ($user->roles->chunk(4) as $chunk)
            <div class="row">
              @foreach ($chunk as $role)
                <div class="col-xs-3">
                  {{ \App\Services\RoleDisplay::name($role->name) }}
                </div>
              @endforeach
            </div>
          @endforeach
        </div>

      </div>

      <!-- /.box-body -->
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
