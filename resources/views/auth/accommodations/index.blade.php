@extends('admin.layouts.app')

@section('content')
  <div class="content-wrapper">
    <!-- Content Header (Page header) -->
    <section class="content-header">
      <h1>
          {{ __('panel.new_accommodation') }}
{{--        @can ('create-companies', App\Company::class)--}}
          @can('create-accommodation')<small><a class="btn btn-primary" href="{{route('owner.accommodations.create')}}">{{ __('front.new') }}</a></small>@endcan
{{--        @endcan--}}
      </h1>
    </section>

    <!-- Main content -->
    <section class="content">
      <div class="row">
        <div class="col-xs-12">
          <div class="box">
            <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $accommodations->total()])
              <table id="example1" class="table table-bordered table-hover">
                <thead>
                <tr>
                  <th>id</th>
                  <th>{{ __('panel.active') }}</th>
                  <th>{{ __('front.category') }}</th>
                  <th>{{ __('front.title') }}</th>
                  <th>{{ __('panel.manager') }}</th>
                  <th>{{ __('front.logo') }}</th>
                  @can ('view-companies', App\Company::class)
                    <th>{{ __('front.actions') }}</th>
                  @endcan
                </tr>
                </thead>
                @foreach ($accommodations as $accommodation)
                  <tbody>
                  <tr>
                    <td>{{$accommodation->id}}</td>
                    <td>{{$accommodation->active?"yes":'no'}}</td>
                    <td>
                      @if( ! empty($accommodation->accommodationType)){{ $accommodation->accommodationType->title }}
                      @else None
                      @endif
                    </td>
                    <td>{{Str::limit($accommodation->title,10)}}</td>
                    <td>{{$accommodation->manager}}</td>
                    <td><img width="150px" height="150px" src="{{asset($accommodation->logo)}}" alt="{{$accommodation->title}}"></td>
                    <td>
                    @can ('update-accommodation', [Auth()->user(), $accommodation])
                      <a class="btn btn-primary" href="{{route('owner.accommodations.edit', $accommodation->id)}}">{{ __('panel.edit') }}</a> -
                    @endcan
                    @can ('view-accommodation', [Auth()->user(), $accommodation])
                      <a class="btn btn-primary" href="{{route('owner.accommodations.show', $accommodation->id)}}">{{ __('panel.view') }}</a>
                      @endcan
                        @can ('delete-accommodation', [Auth()->user(), App\Models\Accommodation::class])
                            <form action="{{ route('owner.accommodations.destroy', $accommodation->id) }}"
                                  method="POST">
                                {{ csrf_field() }}
                                {{ method_field('DELETE') }}
                                <br>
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
                      <th>{{ __('front.category') }}</th>
                      <th>{{ __('front.title') }}</th>
                      <th>{{ __('panel.manager') }}</th>
                      <th>{{ __('front.logo') }}</th>
{{--                    @can ('view','update', App\Models\Accommodation::class)--}}
                      <th>{{ __('front.actions') }}</th>
{{--                    @endcan--}}
                  </tr>
                </tfoot>
              </table>
              {{$accommodations->links()}}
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
