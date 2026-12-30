@extends('admin.layouts.app')

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>
                {{ __('panel.field') }} {{$field->title}}
{{--                @can ('update-fields', App\Models\Option::class)--}}
                    <small><a class="btn btn-primary" href="{{route('admin.fields.edit', $field->id)}}">{{ __('panel.edit') }}</a>
                        - <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a></small>
{{--                @endcan--}}
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">

            <!-- Default box -->
            <div class="box">
                <div class="box-body">

                        <div class="row">
                            <div class="col-xs-8 form-group">
                                <label for="title">{{__('form.title')}}</label>
                                <input type="text" class="form-control"
                                       placeholder="{{ $field->title }}" readonly>
                            </div>

                        </div>

                            <div class="form-group">
                                <label for="title">{{__('form.categorytype')}}</label>
                                <input type="text" class="form-control"
                                       placeholder="{{ $field->productType->title }}" readonly>
                            </div>
                    <!-- /.box-body -->
                </div>
                <!-- /.box -->

        </section>
        <!-- /.content -->
    </div>
    </div>
    <!-- /.content-wrapper -->
@endsection
