@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      {{ __('panel.create_new_user') }}
      {{-- <small>{{ __('panel.it_all_starts_here') }}</small> --}}
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <form action="{{route('admin.users.store')}}" method="POST" role="form">
        {{ csrf_field() }}
        <div class="box-body">
          <div class="row">
            <div class="col-xs-6">

              <div class="form-group">
                <label for="fullname">{{ __('panel.full_name') }}</label>
                <input type="text" name="fullname" class="form-control" id="fullname" placeholder="{{ __('panel.full_name') }}" value="{{old('fullname')}}" required>
              </div>
              <div class="form-group">
                <label for="username">{{ __('panel.username') }}</label>
                <input type="text" name="username" value="{{old('username')}}" class="form-control" id="username" placeholder="{{ __('panel.enter_username') }}">
              </div>

              <div class="form-group">
                <label for="email">{{ __('panel.e_mail') }}</label>
                <input type="email" name="email" class="form-control" id="email" placeholder="{{ __('front.email') }}" value="{{old('email')}}" required>
              </div>
            </div>
          <div class="col-xs-6">
            <div class="form-group">
              <label for="tel">{{ __('panel.phone') }}</label>
              <input type="text" name="tel" class="form-control" id="tel" placeholder="π.χ. 2510316362" value="{{old('tel')}}" required>
            </div>
            <div class="form-group">
              <label for="mobile">{{ __('panel.mobile_phone') }}</label>
              <input type="text" name="mobile" class="form-control" id="tel" placeholder="{{ __('panel.mobile_phone') }}" value="{{old('mobile')}}" required>
            </div>

            <div class="form-group">
              <label for="active">{{ __('panel.activate') }}</label>
              <div class="col-xs-12">
                <div class="checkbox">
                  <input type="checkbox" name="active" value="1" class="minimal"> {{ __('panel.active') }}
                </div>
              </div>
            </div>
            <div class="form-group">
              <label for="roles">{{ __('panel.assign_role') }}</label>
              <div class="col-xs-12">
              @foreach ($roles as $role)
                    <div class="checkbox">
                      <input type="checkbox" name="role[]" value="{{ $role->id }}" @if (old('role'))
                        {{'checked'}}
                      @endif>
                      {{ \App\Services\RoleDisplay::name($role->name) }}
                    </div>
              @endforeach
            </div>
            </div>
          </div>
          <!-- /.box-body -->

          <div class="box-footer">
            <button type="submit" class="btn btn-primary btn-block">{{ __('front.submit') }}</button>
          </div>
        </div>
      </div>
      </form>
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
