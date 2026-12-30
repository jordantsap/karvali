@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
          Clubs
        @can ('create-groups', App\Models\Group::class)
          <small><a class="btn btn-primary" href="{{route('owner.groups.create')}}">{{ __('panel.new_club') }}</a></small>
        @endcan
      </h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>id</th>
                  <th>{{ __('panel.active') }}</th>
                  <th>{{ __('front.category') }}</th>
                  <th>{{ __('front.title') }}</th>
                  <th>{{ __('front.logo') }}</th>
                  <th>{{ __('front.description') }}</th>
                  @can ('view-groups','update-groups', App\Group::class)
                    <th>{{ __('front.actions') }}</th>
                  @endcan
                </tr>
                </thead>
                @foreach ($groups as $group)
                  <tbody>
                  <tr>
                    <td>{{$group->id}}</td>
                    <td>{{$group->active?"yes":'no'}}</td>
                    <td>
                       @if( ! empty($group->category)){{ $group->category->title }}
                      @else None
                      @endif
                    </td>
                    <td>{{$group->title}}</td>
                    <td><img width="150px" height="150px" src="{{asset($group->logo)}}" alt="{{$group->title}}"></td>
                    <td>{{Str::limit($group->description, 20)}}</td>
                    <td>
                    @can ('update-groups', App\Models\Group::class)
                        <a class="btn btn-primary" href="{{route('owner.groups.edit', $group->id)}}">{{ __('panel.edit') }}</a> -
                      @endcan
                      @can ('view-groups', App\Models\Group::class)
                        <a class="btn btn-primary" href="{{route('owner.groups.show', $group->id)}}">{{ __('panel.view') }}</a>
                      @endcan
                        @can ('delete-groups', App\Models\Group::class)
                            <form action="{{ route('owner.groups.destroy', $group->id) }}"
                                  method="POST">
                                {{ csrf_field() }}
                                {{ method_field('DELETE') }}
                                <br>
                                <button type="submit" class="btn btn-primary">{{ __('panel.delete') }}</button>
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
                      <th>{{ __('front.category') }}</th>
                      <th>{{ __('front.title') }}</th>
                      <th>{{ __('front.logo') }}</th>
                      <th>{{ __('front.description') }}</th>
                    @can ('view-groups','update-groups', App\Model\Group::class)
                      <th>{{ __('front.actions') }}</th>
                    @endcan
                  </tr>
                </tfoot>
              </table>
              {{$groups->links()}}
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
