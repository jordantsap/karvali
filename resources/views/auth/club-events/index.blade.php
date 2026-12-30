@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
        {{ __('front.events') }}
        @can ('create-events', App\Models\Event::class)
          <small><a class="btn btn-primary" href="{{route('owner.clubevents.create')}}">{{ __('front.new') }}</a></small>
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
                  <th>{{ __('front.title') }}</th>
                  <th>{{ __('panel.user') }}</th>
                  <th>{{ __('front.logo') }}</th>
                  <th>{{ __('front.description') }}</th>
{{--                  @can ('view_events','update_events', App\Event::class)--}}
                    <th>{{ __('front.actions') }}</th>
{{--                  @endcan--}}
                </tr>
                </thead>
                @foreach ($events as $event)
                  <tbody>
                  <tr>
                    <td>{{$event->id}}</td>
                    <td>{{$event->active?"yes":'no'}}</td>
                    <td>{{$event->title}}</td>
                    <td>{{$event->user_id}}</td>
                    <td><img width="150px" height="150px" src="{{asset($event->logo)}}" alt="{{$event->title}}"></td>
                    <td>{{Str::limit($event->description, 20)}}</td>
                    <td>
{{--                    @can ('update_events', App\Event::class)--}}
                        <a class="btn btn-primary" href="{{route('owner.events.edit', $event->id)}}">{{ __('panel.edit') }}</a> -
{{--                      @endcan--}}
{{--                      @can ('view_events', App\Event::class)--}}
                        <a class="btn btn-primary" href="{{route('owner.events.show', $event->id)}}">{{ __('panel.view') }}</a>
{{--                      @endcan--}}
{{--                      @can ('delete_events', App\Models\Event::class)--}}
                          <form action="{{ route('owner.events.destroy', $event->id) }}"
                                method="POST">
                              {{ csrf_field() }}
                              {{ method_field('DELETE') }}
                              <br>
                              <button type="submit" class="btn btn-primary">{{ __('panel.delete') }}</button>
                          </form>
{{--                      @endcan--}}
                    </td>
                  </tr>
                  </tbody>
                @endforeach
                <tfoot>
                  <tr>
                    <th>id</th>
                      <th>{{ __('panel.active') }}</th>
                      <th>{{ __('front.title') }}</th>
                      <th>{{ __('panel.user') }}</th>
                      <th>{{ __('front.logo') }}</th>
                      <th>{{ __('front.description') }}</th>
                    @can ('view-events','update-events', App\Models\Event::class)
                      <th>{{ __('front.actions') }}</th>
                    @endcan
                  </tr>
                </tfoot>
              </table>
              {{$events->links()}}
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
