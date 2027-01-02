@extends('admin.layouts.app')

@section('content')
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>
                {{ __('panel.attributes') }}
{{--                @can ('create', App\Models\Attribute::class)--}}
                    @hasanyrole('Super-Admin|Admin|Company/Products Owner')<small><a class="btn btn-primary" href="{{route('owner.attributes.create')}}">{{ __('panel.add_new') }}</a></small>@endhasanyrole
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
@include('partials.dashboard-filters', ['filterTotal' => $attributes->total()])
                            <table id="example1" class="table table-bordered table-hover">
                                <thead>
                                <tr>
                                    <th>id</th>
{{--                                    <th>{{ __('panel.active') }}</th>--}}
                                    <th>{{ __('front.title') }}</th>
                                    <th>{{ __('panel.slug') }}</th>
                                    <th>{{ __('panel.product_type') }}</th>
                                    <th>{{ __('panel.type') }}</th>
{{--                                    @can ('update', App\Models\AccommodationType::class)--}}
                                        <th>{{ __('front.actions') }}</th>
{{--                                    @endcan--}}
                                </tr>
                                </thead>
                                @foreach ($attributes as $attribute)
                                    <tbody>
                                    <tr>
                                        <td>{{$attribute->id}}</td>
{{--                                        <td>{{$attribute->active?"yes":'no'}}</td>--}}
                                        <td>{{ \App\Services\TranslationFallback::value($attribute, 'title') }}</td>
                                        <td>{{ \App\Services\TranslationFallback::value($attribute, 'slug') }}</td>

                                        <td>{{ \App\Services\TranslationFallback::value($attribute->productType, 'title') }}</td>
                                        <td>{{$attribute->attributeType->type}}</td>
                                        <td>
{{--                                            @can ('update', App\Models\AccommodationType::class)--}}
                                                @if($attribute->canBeManagedBy(auth()->user()))<a class="btn btn-primary" href="{{route('owner.attributes.edit', $attribute->id)}}">{{ __('panel.edit') }}</a> -@endif
{{--                                            @endcan--}}
{{--                                            @can ('view', App\Models\AccommodationType::class)--}}
                                                <a class="btn btn-primary" href="{{route('owner.attributes.show', $attribute->id)}}">{{ __('panel.view') }}</a>
{{--                                            @endcan--}}
{{--                                            @can ('delete', [$attribute, App\Models\Attribute::class])--}}
                                                @if($attribute->canBeManagedBy(auth()->user()))<form action="{{ route('owner.attributes.destroy', $attribute->id) }}"
                                                      method="POST">
                                                    {{ csrf_field() }}
                                                    {{ method_field('DELETE') }}
                                                    <br>
                                                    <button type="submit" class="btn btn-danger">{{ __('panel.delete') }}</button>
                                                </form>@endif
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
                                    <th>{{ __('panel.product_type') }}</th>
                                    <th>{{ __('panel.type') }}</th>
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
