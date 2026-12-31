@extends('admin.layouts.app')

@section('content')
<!-- Content Wrapper. Contains page content -->
<div class="content-wrapper">
  <!-- Content Header (Page header) -->
  <section class="content-header">
    <h1>
      {{ __('panel.edit_role') }} {{ \App\Services\RoleDisplay::name($role->name) }}

    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <form method="post" action="{{ route('admin.roles.update', $role->id) }}">
        @method('PATCH')
        @csrf
        <div class="box-body">
        <div class="col-lg-offset-3 col-lg-6">
          <div class="form-group">
            <label for="name">{{ __('panel.role_title') }}</label>
            <input type="text" class="form-control" id="name" name="name" placeholder="" value="{{$role->name}}">
          </div>
          <div class="col-xs-12">
            @foreach ($permissions->chunk(4) as $chunk)
              <div class="row">
                  @foreach ($chunk as $permission)
                      <div class="col-xs-3">
                        <input type="checkbox" name='permission[]' value="{{ $permission->id }}"
                        @foreach ($role->permissions as $role_permit)
                          @if ($role_permit->id == $permission->id)
                            checked
                          @endif
                        @endforeach
                        >{{ $permission->name }}
                      </div>
                  @endforeach
              </div>
            @endforeach
          </div>
        <div class="col-xs-12">
          <br>
          <button type="submit" class="btn btn-primary">{{ __('front.submit') }}</button>
          <a href='{{ route('admin.roles.index') }}' class="btn btn-warning">{{ __('panel.back') }}</a>
        </div>

        </div>

  </div>

      </form>
      <!-- /.box-body -->
      {{-- <div class="box-footer">
        {{ __('panel.footer') }}
      </div> --}}
      <!-- /.box-footer-->
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
