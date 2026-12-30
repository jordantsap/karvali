@extends('admin.layouts.app')

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>
                {{ __('panel.amenity') }} {{$amenity->title}}
{{--                @can ('update-amenities', App\Models\Amenity::class)--}}
                    <small>@hasanyrole('Super-Admin|Admin')<a class="btn btn-primary" href="{{route('owner.amenities.edit', $amenity->id)}}">{{ __('panel.edit') }}</a>@endhasanyrole
                        - <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a></small>
{{--                @endcan--}}
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">

            <!-- Default box -->
            <div class="box">
                <div class="box-body">

                    @foreach(config('translatable.locales') as $locale => $lang)
                        <div class="row">
                            <div class="col-xs-8 form-group">
                                <label for="title">{{__('form.title'). ' show.blade.php'. $lang}}</label>
                                <input type="text" class="form-control"
                                       placeholder="{{ $amenity->translate($locale)->title }}">
                            </div>

                        </div>
                    @endforeach
                    <!-- /.box-body -->
                </div>
                <!-- /.box -->

        </section>
        <!-- /.content -->
    </div>
    </div>
    <!-- /.content-wrapper -->
@endsection
