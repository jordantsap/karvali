@extends('layouts.main')
@section('title', __('head.hotelspagetitle'))
@section('meta_description', __('meta.hotelspagedescription'))
@section('meta_keywords', __('meta.hotelspagekeywords'))

@section('content')
    <!-- Page Content -->
    <div id="companies">
        <div class="container">
            <div class="row">
                <h1 class="">{{ __('page.accommodations') }}</h1>

                <nav class="navbar">
                    <button type="button" class="navbar-toggle collapsed" data-toggle="collapse"
                        data-target="#companytype-collapse" aria-expanded="false">
                        <span class="">{{ __('page.categories') }}</span>
                        <span class="glyphicon glyphicon-indent-right" aria-hidden="true"></span>
                    </button>
{{--                    <!-- List group -->--}}
{{--                    <div class="row nav navbar-nav collapse navbar-collapse" id="companytype-collapse">--}}
{{--                        <form class="form-inline" action="" method="get">--}}
{{--                            <div class="form-group">--}}
{{--                                <select class="col-sm-2 form-control" aria-label="{{ __('front.select_example') }}">--}}
{{--                                    <option selected>Accommodation Types</option>--}}
{{--                                    @foreach($accommodationTypes as $accommodationType)--}}
{{--                                        <option value="{{$accommodationType->id}}">{{$accommodationType->title}}</option>--}}
{{--                                    @endforeach--}}
{{--                                </select>--}}
{{--                            </div>--}}
{{--                            <div class="form-group">--}}
{{--                                <label for="exampleInputEmail1">Chechin</label>--}}
{{--                                <input type="date" class="form-control" id="checkindate" placeholder="{{ __('front.checkindate_ph') }}">--}}
{{--                            </div>--}}
{{--                            <div class="form-group">--}}
{{--                                <label for="exampleInputEmail1">Chechout</label>--}}
{{--                                <input type="date" class="form-control" id="checkoutdate" placeholder="{{ __('front.checkoutdate_ph') }}">--}}
{{--                            </div>--}}
{{--                            <div class="form-group">--}}
{{--                                <label for="exampleInputEmail1">Adults</label>--}}
{{--                                <input type="number" class="form-control" id="adults" placeholder="{{ __('front.adults') }}">--}}
{{--                            </div>--}}
{{--                            <div class="form-group">--}}
{{--                                <label for="exampleInputEmail1">Children</label>--}}
{{--                                <input type="number" class="form-control" id="children" placeholder="{{ __('front.children') }}">--}}
{{--                            </div>--}}
{{--                                <button type="submit" class="btn btn-default">{{ __('front.submit') }}</button>--}}
{{--                        </form>--}}
{{--                    </div>--}}
                    <div class="row">
                        <ul class="nav navbar-nav collapse navbar-collapse" id="companytype-collapse">
                            @foreach ($accommodationTypes as $accommodationType)
                                <li>
                                    <a href="{{ route('front.accommodation-types.show',$accommodationType->slug) }}"
                                       class="">{{ $accommodationType->title }}&nbsp
                                        <span class="badge">{{ $accommodationType->accommodations->where('active', 1)->count() }}</span>
                                    </a>
                                </li>
                            @endforeach
                            <li>
                                <script>
                                    document.write('<a href="' + document.referrer + '">{{ __('page.backlink') }}</a>');
                                </script>
                            </li>
                        </ul>
                    </div>
                </nav>
                <div class="divider"></div>

                <div class="row">
                    @if (count($accommodations) > 0)
                        @foreach ($accommodations as $accommodation)
                            <div class="col-xs-12 col-sm-4 col-md-3 portfolio-item">
                                <div class="card h-100">
                                    <a href="{{ route('front.accommodation.show', $accommodation->slug) }}">
                                        <img class="img-responsive img-fluid rounded" style="width:100%;height:150px;"
                                            src="{{ asset($accommodation->logo) }}"
                                            alt="{{ $accommodation->title }}">
                                    </a>
                                </div>
                                <div class="card-body text-center">
                                    <h2 class="card-title">
                                        <a href="{{ route('front.accommodation.show', $accommodation->slug) }}">{{ Str::limit($accommodation->title, 20) }}</a>
                                    </h2>
                                    <div class="">
                                        {{__('front.rooms_label') .$accommodation->rooms->count()}}
                                    </div>
                                    <div class="row" id="likecomment">
                                        <div class="col-xs-6 text-center">
                                            <i class="fa fa-3x fa-thumbs-up"></i>
                                            <span class="badge">{{ count($accommodation->likes) }}</span>
                                        </div>

                                        <div class="col-xs-6 text-center">
                                            <i class="fa fa-3x fa-comment"></i>
                                            <span class="badge">{{ count($accommodation->comments) }}</span>
                                        </div>
                                    </div>
                                    <div class="row">
                                        <div class="col-xs-12">
                                            <h3><b>{{ __('page.category') }}</b>
                                                <a href="{{ route('front.accommodation-types.show', $accommodation->accommodationType->slug ?? '') }}">
                                                    {{ $accommodation->accommodationType ? \Str::limit($accommodation->accommodationType->title, 10) : '#'}}</a>
                                            </h3>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                        <br>
                    @else
                        <div class="container noresults">
                            <h1><b>{{ __('page.noresults') }}</b></h1>
                        </div>
                    @endif

                </div>


                <div class="col-xs-9">
                    {{ $accommodations->links() }}
                </div>

            </div>
            <!-- /.row -->


        </div>
        <!-- /.container -->
    </div>
    <br>
@endsection
