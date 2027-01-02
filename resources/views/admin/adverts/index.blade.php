@extends('admin.layouts.app')

@section('content')
    <div class="content-wrapper">
        <section class="content-header">
            <h1>
                Adverts
                @hasanyrole('Super-Admin|Admin')
                    <small><a class="btn btn-primary" href="{{route('admin.adverts.create')}}">{{ __('front.new') }}</a></small>
                @endhasanyrole
            </h1>
        </section>

        <section class="content">
            <div class="row">
                <div class="col-xs-12">
                    <div class="box">
                        <div class="box-body">
@include('partials.dashboard-filters', ['filterTotal' => $adverts->total()])
                            <table id="example1" class="table table-bordered table-hover">

                                @if(!count($adverts))
                                    <div class="col-xs-12 noresults">
                                        <h1><b>{{ __('panel.there_s_nothing_here_yet') }}</b></h1>
                                    </div>
                                @else
                                    <thead>
                                    <tr>
                                        <th>id</th>
                                        <th>{{ __('panel.active') }}</th>
                                        <th>{{ __('panel.banner') }}</th>
                                        @hasanyrole('Super-Admin|Admin')
                                            <th>{{ __('front.actions') }}</th>
                                        @endhasanyrole
                                    </tr>
                                    </thead>
                                    @foreach ($adverts as $advert)
                                        <tbody>
                                        <tr>
                                            <td>{{$advert->id}}</td>
                                            <td>{{$advert->active?"yes":'no'}}</td>
                                            <td><img width="150px" height="150px"
                                                     src="{{asset('images/adverts/'.$advert->banner)}}"
                                                     alt="{{$advert->title}}"></td>
                                            <td>
                                                @hasanyrole('Super-Admin|Admin')
                                                    <a class="btn btn-primary"
                                                       href="{{route('admin.adverts.edit', $advert->id)}}">{{ __('panel.edit') }}</a> -
                                                @endhasanyrole
                                                @hasanyrole('Super-Admin|Admin')
                                                    <a class="btn btn-primary"
                                                       href="{{route('admin.adverts.show', $advert->id)}}">{{ __('panel.view') }}</a>
                                                @endhasanyrole
                                                @hasanyrole('Super-Admin|Admin')
                                                    <form action="{{ route('admin.adverts.destroy', $advert->id) }}"
                                                          method="POST">
                                                        {{ csrf_field() }}
                                                        {{ method_field('DELETE') }}
                                                        <br>
                                                        <button type="submit" class="btn btn-danger">{{ __('panel.delete') }}</button>
                                                    </form>
                                                @endhasanyrole
                                            </td>
                                        </tr>
                                        </tbody>
                                    @endforeach
                                @endif
                                <tfoot>
                                <tr>
                                    <th>id</th>
                                    <th>{{ __('panel.active') }}</th>
                                    <th>{{ __('panel.banner') }}</th>
                                    @hasanyrole('Super-Admin|Admin')
                                        <th>{{ __('front.actions') }}</th>
                                    @endhasanyrole
                                </tr>
                                </tfoot>
                            </table>
                            {{$adverts->links()}}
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
