@extends('admin.layouts.app')

@section('content')
    <!-- Content Wrapper. Contains page content -->
    <div class="content-wrapper">
        <!-- Content Header (Page header) -->
        <section class="content-header">
            <h1>
                Accommodation : {{$accommodation->title}}
                @can ('update-accommodation', App\Models\Accommodation::class)
                    <small><a class="btn btn-primary" href="{{route('owner.accommodations.edit', $accommodation->id)}}">{{ __('panel.edit') }}</a> - <a class="btn btn-warning" href="javascript:history.back()">{{ __('panel.go_back') }}</a></small>
                @endcan
            </h1>
        </section>

        <!-- Main content -->
        <section class="content">

            <!-- Default box -->
            <div class="box">
                <div class="box-body">
                    <div class="row">
                        <div class="col-xs-2 form-group">
                            <label for="active"> {{ __('panel.active') }}
                                <input type="checkbox" name="active" value="1" @if ($accommodation->active == 1)
                                    {{'checked'}}
                                    @endif>
                            </label>
                        </div>
                        <div class="col-xs-4 form-group">
                            <label for="title">{{__('form.categorytype')}}</label>
                            <input type="text" class="form-control" value="{{$accommodation->accommodationType->title}}" readonly>
                        </div>
                        <div class="col-xs-4 form-group">
                            <label for="title">{{__('form.amenities')}}</label> <br>
                            @foreach($accommodation->amenities as $amenity)
                            <input type="text" class="col-xs-12 form-control" value="{{$amenity->title}}" readonly>
                            @endforeach
                        </div>

                    </div>
                    <div class="row">
                        <div class="col-xs-8 form-group">
                            <label for="title">{{ __('panel.business_name') }}</label>
                            <input type="text" class="form-control" id="title" placeholder="{{$accommodation->title}}" value="{{$accommodation->title}}" >
                        </div>
                        <div class="col-xs-4 form-group">
                            <label for="telephone">{{ __('panel.phone') }}</label>
                            <input type="text" class="form-control" id="telephone" placeholder="{{$accommodation->telephone}}" value="{{$accommodation->telephone}}">
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="meta_description">{{ __('panel.meta_description') }}</label>
                        <input type="text" class="form-control" id="meta_description" placeholder="{{$accommodation->meta_description}}" value="{{$accommodation->meta_description}}" >
                    </div>
                    <div class="form-group">
                        <label for="meta_keywords">{{ __('panel.meta_keywords') }}</label>
                        <input type="text" class="form-control" id="meta_keywords" placeholder="{{$accommodation->meta_keywords}}" value="{{$accommodation->meta_keywords}}" >
                    </div>

                    <div class="row">
                        <div class="col-xs-6 form-group">
                            <label for="title">{{ __('panel.name_of_responsible_person') }}</label>
                            <input type="text" class="form-control" id="manager" placeholder="{{$accommodation->manager}}" value="{{$accommodation->manager}}" >
                        </div>
                        <div class="form-group col-xs-4">
                            <label for="category">{{ __('front.category') }}</label>
                            <div class="form-control" disabled>
                                @if(isset($accommodation->accommodationType))
                                    {{ $accommodation->accommodationType->title}}
                                @else
                                    Null
                                @endif
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-xs-6">
                            <div class="form-group">
                                <label for="website">{{ __('panel.website') }}</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" id="website" name="website" placeholder="{{ $accommodation->website }}" required>
                                    <span class="input-group-addon">
                  <span class="glyphicon glyphicon-globe"></span>
                </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-xs-6">
                            <div class="form-group">
                                <label for="email">{{ __('panel.e_mail') }}</label>
                                <div class="input-group">
                                    <input type="text" value="{{ $accommodation->email }}" class="form-control" id="email" name="email" placeholder="{{ $accommodation->email }}" required>
                                    <span class="input-group-addon">
                    <span class="glyphicon glyphicon-envelope"></span>
                  </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-xs-6">
                            <div class="form-group">
                                <label for="facebook">Facebook</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ $accommodation->facebook }}" id="facebook" name="facebook"
                                           placeholder="facebook">
                                    <span class="input-group-addon">
                    <span class="glyphicon glyphicon-thumbs-up"></span>
                  </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-xs-6">
                            <div class="form-group">
                                <label for="twitter">Twitter</label>
                                <div class="input-group">
                                    <input type="text" class="form-control" value="{{ $accommodation->twitter }}" id="twitter" name="twitter"
                                           placeholder="Twitter">
                                    <span class="input-group-addon">
                    <span class="glyphicon glyphicon-heart"></span>
                  </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">{{ __('front.description') }}</label>
                        <textarea id="editor" class="textarea" name="description" placeholder="{{ __('panel.place_some_text_here') }}" style="width: 100%; height:150px; font-size: 14px; line-height: 18px; border: 1px solid #dddddd; padding: 10px;">{{$accommodation->description}}</textarea>
                    </div>

                    <div class="form-group">
                        <label for="header">{{ __('panel.header') }}</label>
                        <div class="input-group">
                            <img width="200" height="200" src="{{asset($accommodation->header)}}" alt="{{$accommodation->title}}">
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-xs-3 form-group">
                            <label for="logo">{{ __('front.logo') }}</label>
                            <div class="input-group">
                                <img width="200" height="200" src="{{asset($accommodation->logo)}}" alt="{{$accommodation->title}}">
                            </div>
                        </div>
                        <div class="col-xs-3 form-group">
                            <label for="image1">{{ __('panel.homepage_image') }}</label>
                            <div class="input-group">
                                <img width="200" height="200" src="{{asset($accommodation->image1)}}" alt="{{$accommodation->title}}">
                            </div>
                        </div>
                        <div class="col-xs-3 form-group">
                            <label for="image2">{{ __('panel.image_2') }}</label>
                            <div class="col-xs-3 input-group">
                                <img width="200" height="200" src="{{asset($accommodation->image2)}}" alt="{{$accommodation->title}}">
                            </div>
                        </div>
                        <div class="col-xs-3 form-group">
                            <label for="image3">{{ __('panel.images_3') }}</label>
                            <div class="input-group">
                                <img width="200" height="200" src="{{asset($accommodation->image3)}}" alt="{{$accommodation->title}}">
                            </div>
                        </div>

                    </div>

                    @if($accommodation->images)
                        <div class="container-fluid">
                            <div class="row">
                                <div class="col-xs-12">
                                    <label for="image3"> <h1>{{__('front.other_images')}}</h1></label>
                                </div>
                                @foreach($accommodation->images as $upload)
                                    <div class="col-xs-1 col-md-3">
                                        <a href="{{ asset($upload->path) }}" data-lightbox="accommodation-images">
                                            <img width="100%" height="100%" src="{{ asset($upload->path) }}" alt="{{$upload->id}}">
                                        </a>
                                    </div>
                                @endforeach
                                @else
                                    <div class="container">
                                        <div class="row">
                                            {{ __('front.no_images') }}
                                        </div>
                                    </div>
                            </div>
                        </div>
                    @endif

                </div>
                <!-- /.box-body -->
            </div>
            <!-- /.box -->

        </section>
        <!-- /.content -->
    </div>
    <!-- /.content-wrapper -->
@endsection
