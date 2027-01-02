@extends('admin.layouts.app')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>
                {{ __('panel.room_types') }}
{{--                @can ('create-roomtypes', App\Models\RoomType::class)--}}
                    @hasanyrole('Super-Admin|Admin')<small><a class="btn btn-primary" href="{{route('owner.room-types.create')}}">{{ __('panel.add_new') }}</a></small>@endhasanyrole
{{--                @endcan--}}
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="row">
                <div class="col-xs-12">
                    <div class="box">
                        <!-- /.box-header -->
                        <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $roomTypes->total()])
                            <table id="example1" class="table table-bordered table-hover">
                                <thead>
                                <tr>
                                    <th>id</th>
{{--                                    <th>{{ __('panel.active') }}</th>--}}
                                    <th>{{ __('front.title') }}</th>
                                    <th>{{ __('panel.slug') }}</th>
{{--                                    <th>{{ __('front.description') }}</th>--}}
{{--                                    @can ('update', App\Models\AccommodationType::class)--}}
                                        <th>{{ __('front.actions') }}</th>
{{--                                    @endcan--}}
                                </tr>
                                </thead>
                                @foreach ($roomTypes as $roomType)
                                    <tbody>
                                    <tr>
                                        <td>{{$roomType->id}}</td>
{{--                                        <td>{{$roomType->active?"yes":'no'}}</td>--}}
                                        <td>{{$roomType->title}}</td>
                                        <td>{{$roomType->slug}}</td>

{{--                                        <td>{{Str::limit($roomType->description, 20)}}</td>--}}
                                        <td>
{{--                                            @can ('update', App\Models\AccommodationType::class)--}}
                                                @hasanyrole('Super-Admin|Admin')<a class="btn btn-primary" href="{{route('owner.room-types.edit', $roomType->id)}}">{{ __('panel.edit') }}</a> -@endhasanyrole
{{--                                            @endcan--}}
{{--                                            @can ('view', App\Models\AccommodationType::class)--}}
                                                <a class="btn btn-primary" href="{{route('owner.room-types.show', $roomType->id)}}">{{ __('panel.view') }}</a>
{{--                                            @endcan--}}
{{--                                            @ can ('delete', [$roomType, App\Models\AccommodationType::class])--}}
                                                @hasanyrole('Super-Admin|Admin')<form action="{{ route('owner.room-types.destroy', $roomType->id) }}"
                                                      method="POST">
                                                    {{ csrf_field() }}
                                                    {{ method_field('DELETE') }}
                                                    <br>
                                                    <button type="submit" class="btn btn-danger">{{ __('panel.delete') }}</button>
                                                </form>@endhasanyrole
{{--                                            @endcan--}}
                                        </td>
                                    </tr>
                                    </tbody>
                                @endforeach
                                <tfoot>
                                <tr>
                                    <th>id</th>
{{--                                    <th>{{ __('panel.active') }}</th>--}}
                                    <th>{{ __('front.title') }}</th>
                                    <th>{{ __('panel.slug') }}</th>
{{--                                    <th>{{ __('front.description') }}</th>--}}
{{--                                    @can ('update', App\Models\AccommodationType::class)--}}
                                        <th>{{ __('front.actions') }}</th>
{{--                                    @endcan--}}
                                </tr>
                                </tfoot>
                            </table>
{{--                            {{$posts->links()}}--}}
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
