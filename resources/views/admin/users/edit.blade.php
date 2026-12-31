@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      {{ __('panel.edit_user') }} {{$user->username}}
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <form action="{{route('admin.users.update', $user->id)}}" method="POST" role="form">
        {{ csrf_field() }}
        @method('PUT')
        <div class="box-body">
          <div class="form-group">
            <label for="username">{{ __('panel.username') }}</label>
            <input type="text" name="username" value="{{$user->username}}" class="form-control" id="username" placeholder="{{ __('panel.enter_username') }}">
          </div>
          <div class="form-group">
            <label for="fullname">{{ __('panel.full_name') }}</label>
            <input type="text" name="fullname" value="{{$user->fullname}}" class="form-control" id="fullname" placeholder="{{ __('panel.full_name') }}">
          </div>

          <div class="form-group">
            <label for="email">{{ __('panel.e_mail') }}</label>
            <input type="email" name="email" class="form-control" value="{{$user->email}}" id="email" placeholder="{{ __('front.email') }}">
          </div>

          <div class="form-group">
            <label for="tel">{{ __('panel.phone') }}</label>
            <input type="text" name="tel" value="{{$user->tel}}" class="form-control" id="tel" placeholder="{{ __('panel.enter_username') }}">
          </div>

          <div class="form-group">
            <label for="mobile">{{ __('panel.mobile_phone') }}</label>
            <input type="text" name="mobile" value="{{$user->mobile}}" class="form-control" id="mobile" placeholder="{{ __('panel.enter_mobile') }}">
          </div>

          <div class="form-group">
            <label for="roles">{{ __('panel.user_roles') }}</label>
            @foreach ($roles->chunk(4) as $chunk)
              <div class="row">
                  @foreach ($chunk as $role)
                      <div class="col-xs-3">
                        <input type="checkbox" name='role[]' value="{{ $role->id }}"
                          @if ($role->id == $user->id)
                              {{'checked'}}
                            @endif
                        >{{ \App\Services\RoleDisplay::name($role->name) }}
                      </div>
                  @endforeach
              </div>
            @endforeach
          </div>

          </div>
        <!-- /.box-body -->

        <div class="box-footer">
          <button type="submit" class="btn btn-primary">{{ __('front.submit') }}</button>
          <a href='{{ route('admin.users.index') }}' class="btn btn-warning">{{ __('panel.back') }}</a>
        </div>
      </form>
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
