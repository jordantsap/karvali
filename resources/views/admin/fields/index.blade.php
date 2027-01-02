@extends('admin.layouts.app')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>
                {{ __('panel.your_fields') }}
{{--                @can ('create-companies', App\Company::class)--}}
                    <small><a class="btn btn-primary" href="{{route('admin.fields.create')}}">{{ __('front.new') }}</a></small>
{{--                @endcan--}}
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">
            <div class="row">
                <div class="col-xs-12">
                    <div class="box">
                        <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $fields->total()])
                            <table id="example1" class="table table-bordered table-hover">
                                <thead>
                                <tr>
                                    <th>id</th>
                                    <th>{{ __('front.title') }}</th>
                                    <th>{{ __('front.category') }}</th>
{{--                                    @can ('view-companies', App\Company::class)--}}
                                        <th>{{ __('front.actions') }}</th>
{{--                                    @endcan--}}
                                </tr>
                                </thead>
                                @foreach ($fields as $option)
                                    <tbody>
                                    <tr>
                                        <td>{{$option->id}}</td>
                                        <td>{{Str::limit($option->title,10)}}</td>
                                        <td>
                                            @if( $option->productType){{ $option->productType->title }}
                                            @else None
                                            @endif
                                        </td>
                                        <td>
{{--                                            @can ('update-companies', App\Company::class)--}}
                                                <a class="btn btn-primary" href="{{route('admin.fields.edit', $option->id)}}">{{ __('panel.edit') }}</a> -
{{--                                            @endcan--}}
{{--                                            @can ('view-companies', App\Company::class)--}}
                                                <a class="btn btn-primary" href="{{route('admin.fields.show', $option->id)}}">{{ __('panel.view') }}</a>
{{--                                            @endcan--}}
{{--                                            @can ('delete-companies', App\Models\Company::class)--}}
                                                <form action="{{ route('admin.fields.destroy', $option->id) }}"
                                                      method="POST">
                                                    {{ csrf_field() }}
                                                    {{ method_field('DELETE') }}
                                                    <br>
                                                    <button type="submit" class="btn btn-danger">{{ __('panel.delete') }}</button>
                                                </form>
{{--                                            @endcan--}}
                                        </td>
                                    </tr>
                                    </tbody>
                                @endforeach
                                <tfoot>
                                <tr>
                                    <th>id</th>
                                    <th>{{ __('front.title') }}</th>
                                    <th>{{ __('front.category') }}</th>
{{--                                    @can ('view-companies', App\Company::class)--}}
                                        <th>{{ __('front.actions') }}</th>
{{--                                    @endcan--}}
                                </tr>
                                </tfoot>
                            </table>
                            {{$fields->links()}}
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
