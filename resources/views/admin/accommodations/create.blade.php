@extends('admin.layouts.app')

@section('content')
<div class="content-wrapper">
  <section class="content-header">
    <h1>
      {{ __('panel.new_accommodation') }}
    </h1>
  </section>

  <!-- Main content -->
  <section class="content">

    <!-- Default box -->
    <div class="box">
      <form method="post" action="{{ route('admin.accommodations.store') }}" enctype="multipart/form-data">
        @csrf
        <div class="box-body">
          <div class="row">
            <div class="col-xs-8 form-group">
              <label for="title">{{ __('front.title') }}</label>
              <input type="text" value="{{ old('title') }}" name="title" class="form-control" id="title" placeholder="{{ __('panel.enter_title') }}" >
            </div>
            <div class="col-xs-4 form-group">
              <label for="telephone">{{ __('panel.phone') }}</label>
              <input type="text" value="{{ old('title') }}" name="telephone" class="form-control" id="telephone" placeholder="{{ __('panel.business_phone') }}" >
            </div>
          </div>

          <div class="form-group{{ $errors->has('meta_description') ? ' has-error' : '' }}">
            <label for="meta_description">{{ __('panel.meta_description') }}</label>
            @if ($errors->has('meta_description'))
              <strong class="text-danger">{{ $errors->first('meta_description') }}</strong>
            @endif
            <div class="input-group">
              <input type="text" class="form-control" value="{{ old('meta_description') }}" id="manager" name="meta_description" placeholder="{{ __('panel.meta_description') }}" >
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-user"></span>
              </span>
            </div>
          </div>

          <div class="form-group{{ $errors->has('meta_keywords') ? ' has-error' : '' }}">
            <label for="meta_keywords">{{ __('panel.meta_keywords') }}</label>
            @if ($errors->has('meta_keywords'))
              <strong class="text-danger">{{ $errors->first('meta_keywords') }}</strong>
            @endif
            <div class="input-group">
              <input type="text" class="form-control" value="{{ old('meta_keywords') }}" id="meta_keywords" name="meta_keywords" placeholder="{{ __('panel.meta_keywords_comma_separated') }}" >
              <span class="input-group-addon">
                <span class="glyphicon glyphicon-user"></span>
              </span>
            </div>
          </div>

          <div class="row">
            <div class="col-xs-2 form-group">
              <label for="active"> {{ __('panel.active_nbsp') }}<input type="checkbox" name="active" value="1" class="minimal">
              </label>
            </div>
              <div class="col-xs-3 form-group{{ $errors->has('company_type') ? ' has-error' : '' }}">
                <label for="company_type">{{ __('panel.store_category') }}</label>
                @if ($errors->has('company_type'))
                  <strong class="text-danger">{{ $errors->first('company_type') }}</strong>
                @endif
                <div class="">
                  <select id="company_type" value="{{ old('company_type') }}" name="company_type" class="form-control" >
                    <option value="{{ old('company_type') }}">{{ __('front.select') }}</option>
                    @foreach($companytypes as $companytype)
                      <option value="{{ $companytype->id }} {{ old('company_type') }}" {{old('company_type')?"selected":""}}>{{ $companytype->name }}</option>
                    @endforeach
                  </select>
                </div>
              </div>
              <div class="col-xs-7 form-group{{ $errors->has('manager') ? ' has-error' : '' }}">
                <label for="manager">{{ __('panel.name_of_responsible_person') }}</label>
                @if ($errors->has('manager'))
                  <strong class="text-danger">{{ $errors->first('manager') }}</strong>
                @endif
                <div class="input-group">
                  <input type="text" class="form-control" value="{{ old('manager') }}" id="manager" name="manager" placeholder="{{ __('panel.manager_name') }}" >
                  <span class="input-group-addon">
                    <span class="glyphicon glyphicon-user"></span>
                  </span>
                </div>
              </div>
          </div>


          <div class="form-group{{ $errors->has('header') ? ' has-error' : '' }}">
            <label for="header">{{ __('panel.header') }}</label>
            @if ($errors->has('header'))
              <strong class="text-danger">{{ $errors->first('header') }}</strong>
            @endif
            <div class="input-group">
              @if ( old('header'))
                <img src="{{ old('header') }}" alt="">
              @endif
              <input type="file" name="header" value="{{ old('header') }}" >
              <p class="help-block">{{ __('panel.help_text_here') }}</p>
            </div>
          </div>
          <div class="row">
                <div class="col-xs-3 form-group{{ $errors->has('logo') ? ' has-error' : '' }}">
                  <label for="logo">{{ __('front.logo') }}</label>
                  @if ($errors->has('logo'))
                    <strong class="text-danger">{{ $errors->first('logo') }}</strong>
                  @endif
                  <div class="input-group">
                    @if ( old('logo'))
                      <img src="{{ old('logo') }}" alt="">
                    @endif
                    <input type="file" name="logo" value="{{ old('logo') }}" >
                    <p class="help-block">{{ __('panel.help_text_here') }}</p>
                  </div>
                </div>
                <div class="col-xs-3 form-group{{ $errors->has('image1') ? ' has-error' : '' }}">
                  <label for="image1">{{ __('panel.homepage_image') }}</label>
                  @if ($errors->has('image1'))
                    <strong class="text-danger">{{ $errors->first('image1') }}</strong>
                  @endif
                  <div class="input-group">
                    @if ( old('image1'))
                      <img src="{{ old('image1') }}" alt="">
                    @endif
                    <input type="file" name="image1" value="{{ old('image1') }}" >
                    <p class="help-block">{{ __('panel.help_text_here') }}</p>
                  </div>
                </div>
                <div class="col-xs-3 form-group{{ $errors->has('image2') ? ' has-error' : '' }}">
                  <label for="image2">{{ __('panel.listings_list_image') }}</label>
                  @if ($errors->has('image2'))
                    <strong class="text-danger">{{ $errors->first('image2') }}</strong>
                  @endif
                  <div class="col-xs-3 input-group">
                    @if ( old('image2'))
                      <img src="{{ old('image2') }}" alt="">
                    @endif
                    <input type="file" name="image2" value="{{ old('image2') }}" >
                    <p class="help-block">{{ __('panel.help_text_here') }}</p>
                  </div>
                </div>
                <div class="col-xs-3 form-group{{ $errors->has('image3') ? ' has-error' : '' }}">
                  <label for="image3">{{ __('panel.store_page_images') }}</label>
                  @if ($errors->has('image3'))
                    <strong class="text-danger">{{ $errors->first('image3') }}</strong>
                  @endif
                  <div class="input-group">
                    @if ( old('image3'))
                      <img src="{{ old('image3') }}" alt="">
                    @endif
                    <input type="file" name="image3" value="{{ old('image3') }}">
                    <p class="help-block">{{ __('panel.help_text_here') }}</p>
                  </div>
                </div>
              </div>

            <div class="row">
              <div class="col-xs-6 text-center{{ $errors->has('days') ? ' has-error' : '' }}">
                <label for="days" class="bold">{{ __('panel.working_days') }}</label>
                @if ($errors->has('days'))
                  <strong class="text-danger">{{ $errors->first('days') }}</strong>
                @endif
                <br>
                <label class="checkbox-inline">
                  <input type="checkbox" multiple name="days[]" value="Weekdays" {{ old('days') == 'Weekdays' ? 'checked' : ''}}> {{ __('panel.weekdays_2') }}
                </label>
                <label class="checkbox-inline">
                  <input type="checkbox" multiple name="days[]" value="Saturday" {{ old('days') == 'Suturday' ? 'checked' : ''}}> {{ __('panel.saturday') }}
                </label>
                <label class="checkbox-inline">
                  <input type="checkbox" multiple name="days[]" value="Sunday" {{ old('days') == 'Sunday' ? 'checked' : ''}}> {{ __('panel.sunday') }}
                </label>
              </div>

                <div class="col-xs-3 form-group{{ $errors->has('morningtime') ? ' has-error' : '' }}">
                  <label for="morningtime">{{ __('panel.morning_hours') }}</label>
                  @if ($errors->has('morningtime'))
                    <strong class="text-danger">{{ $errors->first('morningtime') }}</strong>
                  @endif
                  <div class="input-group">
                    <input type="time" class="form-control" value="{{ old('morningtime') }}" id="morningtime" name="morningtime" placeholder="" >
                    <span class="input-group-addon">
                      <span class="glyphicon glyphicon-time"></span>
                    </span>
                  </div>
                </div>

                <div class="col-xs-3 form-group{{ $errors->has('afternoontime') ? ' has-error' : '' }}">
                  <label for="afternoontime">{{ __('panel.afternoon_hours') }}</label>
                  @if ($errors->has('afternoontime'))
                    <strong class="text-danger">{{ $errors->first('afternoontime') }}</strong>
                  @endif
                  <div class="input-group">
                    <input type="time" class="form-control" value="{{ old('afternoontime') }}" id="afternoontime" name="afternoontime" placeholder="" >
                    <span class="input-group-addon">
                      <span class="glyphicon glyphicon-time"></span>
                    </span>
                  </div>
                </div>
            </div>

            <div class="row">
                  <div class="col-xs-6 form-group{{ $errors->has('website') ? ' has-error' : '' }}">
                    <label for="website">{{ __('panel.website') }}</label>
                    @if ($errors->has('website'))
                      <strong class="text-danger">{{ $errors->first('website') }}</strong>
                    @endif
                    <div class="input-group">
                      <input type="text" class="form-control" value="{{ old('website') }}" id="website" name="website"
                        placeholder="{{ __('panel.website') }}">
                      <span class="input-group-addon">
                        <span class="glyphicon glyphicon-globe"></span>
                      </span>
                    </div>
                  </div>

                  <div class="col-xs-6 form-group{{ $errors->has('email') ? ' has-error' : '' }}">
                    <label for="email">{{ __('panel.e_mail') }}</label>
                    @if ($errors->has('email'))
                      <strong class="text-danger">{{ $errors->first('email') }}</strong>
                    @endif
                    <div class="input-group">
                      <input type="text" value="{{ old('email') }}" class="form-control" id="email" name="email" placeholder="{{ __('panel.e_mail') }}" >
                      <span class="input-group-addon">
                        <span class="glyphicon glyphicon-envelope"></span>
                      </span>
                    </div>
                  </div>
                </div>

                <div class="row">
                  <div class="col-xs-6 form-group{{ $errors->has('facebook') ? ' has-error' : '' }}">
                    <label for="facebook">Facebook</label>
                    @if ($errors->has('facebook'))
                      <strong class="text-danger">{{ $errors->first('facebook') }}</strong>
                    @endif
                    <div class="input-group">
                      <input type="text" class="form-control" value="{{ old('facebook') }}" id="facebook" name="facebook"
                        placeholder="facebook">
                      <span class="input-group-addon">
                        <span class="glyphicon glyphicon-thumbs-up"></span>
                      </span>
                    </div>
                  </div>
                  <div class="col-xs-6 form-group{{ $errors->has('twitter') ? ' has-error' : '' }}">
                    <label for="twitter">Twitter</label>
                    @if ($errors->has('twitter'))
                      <strong class="text-danger">{{ $errors->first('twitter') }}</strong>
                    @endif
                    <div class="input-group">
                      <input type="text" class="form-control" value="{{ old('twitter') }}" id="twitter" name="twitter"
                        placeholder="Twitter">
                      <span class="input-group-addon">
                        <span class="glyphicon glyphicon-heart"></span>
                      </span>
                    </div>
                  </div>
              </div>

              <div class="row">
                <div class="col-xs-2 form-group{{ $errors->has('pos') ? ' has-error' : '' }}">
                  <label for="pos" class="bold">{{ __('panel.pos') }}</label>
                  @if ($errors->has('pos'))
                    <strong class="text-danger">{{ $errors->first('pos') }}</strong>
                  @endif
                  <br>
                  <label class="radio-inline">
                    <input type="radio" name="pos" value="No" {{ old('pos') == 'No' ? 'checked' : ''}} > {{ __('panel.no') }}
                  </label>
                  <label class="radio-inline">
                    <input type="radio" name="pos" value="Yes" {{ old('pos') == 'Yes' ? 'checked' : ''}} > {{ __('panel.yes') }}
                  </label>
                </div>

                <div class="col-xs-7 form-group text-center{{ $errors->has('creditcard') ? ' has-error' : '' }}">
                  <label for="creditcard" class="bold">{{ __('panel.debit_cards') }}</label>
                  @if ($errors->has('creditcard'))
                    <strong class="text-danger">{{ $errors->first('creditcard') }}</strong>
                  @endif
                  <br>
                  <label class="checkbox-inline">
                    <input type="checkbox" name="creditcard[]" value="Νone" {{ old('creditcard') == 'Νone' ? 'checked' : ''}}> {{ __('panel.none') }}
                  </label>
                  <label class="checkbox-inline">
                    <input type="checkbox" name="creditcard[]" value="Visa" {{ old('creditcard') == 'Visa' ? 'checked' : ''}}> Visa
                  </label>
                  <label class="checkbox-inline">
                    <input type="checkbox" name="creditcard[]" value="Μastercard" {{ old('creditcard') == 'Mastercard' ? 'checked' : ''}}> Mastercard
                  </label>
                  <label class="checkbox-inline">
                    <input type="checkbox" name="creditcard[]" value="Αmerican express" {{ old('creditcard') == 'American Express' ? 'checked' : ''}}> American Express
                  </label>
                </div>
                <div class="col-xs-3 form-group{{ $errors->has('delivery') ? ' has-error' : '' }}">
                  <label for="delivery" class="bold">{{ __('panel.delivery') }}</label>
                  @if ($errors->has('delivery'))
                    <strong class="text-danger">{{ $errors->first('delivery') }}</strong>
                  @endif
                  <br>
                  <label class="radio-inline">
                    <input type="radio" name="delivery" value="No" {{ old('delivery') == 'No' ? 'checked' : ''}} > {{ __('panel.no') }}
                  </label>
                  <label class="radio-inline">
                    <input type="radio" name="delivery" value="Yes" {{ old('delivery') == 'Yes' ? 'checked' : ''}} > {{ __('panel.yes') }}
                  </label>
                </div>
              </div>

          <div class="form-group">
            <label for="description">{{ __('front.description') }}</label>
            <textarea class="textarea" name="description" placeholder="{{ __('panel.place_some_text_here') }}" style="width: 100%; height:150px; font-size: 14px; line-height: 18px; border: 1px solid #dddddd; padding: 10px;" >{{old('description')}}</textarea>
          </div>
        </div>
        <!-- /.box-body -->

        <div class="box-footer">
          <button type="submit" class="btn btn-primary">{{ __('front.submit') }}</button>
        </div>
      </form>
    </div>
    <!-- /.box -->

  </section>
  <!-- /.content -->
</div>
<!-- /.content-wrapper -->
@endsection
