@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        {{ __('panel.permissions') }}
        @can ('create-permissions', App\Models\Permission::class)
          <small><a class="btn btn-primary" href="{{route('admin.permissions.create')}}">{{ __('panel.new_permission') }}</a></small>
        @endcan
      </h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $permissions->total()])
              @foreach ($permissions->chunk(4) as $chunk)
                <div class="row">
                  @foreach ($chunk as $permission)
                    <div class="col-xs-3">
                      <ul class="list-group">
                        <li class="list-group-item" ><b>{{$permission->name }}</b><br>
                        @can('update-permissions')<a class="btn btn-xs btn-primary" href="{{route('admin.permissions.edit', $permission->id)}}">{{ __('panel.edit') }}</a>@endcan
                        @can('view-permissions')<a class="btn btn-xs btn-primary" href="{{route('admin.permissions.show', $permission->id)}}">{{ __('panel.view') }}</a>@endcan
                        @can('delete-permissions')<form action="{{ route('admin.permissions.destroy', $permission->id) }}" method="POST" style="display:inline">{{ csrf_field() }}{{ method_field('DELETE') }}<button type="submit" class="btn btn-xs btn-danger">{{ __('panel.delete') }}</button></form>@endcan
                      </li>
                      </ul>
                    </div>
                  @endforeach
                </div>
              @endforeach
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
{{ $permissions->links() }}
@endsection
