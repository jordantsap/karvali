<section id="services" style="background-color:#ffffff;">
  <div class="container">
    <div class="row">
      <div class="col-xs-12">
        <div class="col-xs-12 col-sm-4 text-center">
          <h1>{{ __('page.privacy') }}</h1>
          <i class="fas fa-5x fa-lock"></i>
          <h3>{{ __('page.privacy_text1') }}</h3>
          <h3>{{ __('page.privacy_text2') }}</h3>
          <a id="btn" title="{{ __('page.showmoreprivacytitle') }}" href="{{route('privacy')}}" class="btn btn-info btn-block">{{ __('page.showmoreprivacy') }}</a>
        </div>
        <div class="col-xs-12 col-sm-4 text-center">
          <h1>{{ __('page.personaldata') }}</h1>
          <i class="fas fa-5x fa-users"></i>
          <h3>{{ __('page.personaldata_text1') }}</h3>
          <h3>{{ __('page.personaldata_text2') }}</h3>
          <a id="btn" title="{{ __('page.showmorepersonaldatatitle') }}" href="{{route('personaldata')}}" class="btn btn-info btn-block">{{ __('page.showmorepersonaldata') }}</a>
        </div>
        <div class="col-xs-12 col-sm-4 text-center">
          <h1>{{ __('page.services') }}</h1>
          <i class="fas fa-5x fa-handshake"></i>
          <h3>{{ __('page.services_text1') }}</h3>
          <h3>{{ __('page.services_text2') }}</h3>
          <a id="btn" title="{{ __('page.showmoreservicestitle') }}" href="{{route('services')}}" class="btn btn-info btn-block">{{ __('page.showmoreservices') }}</a>
        </div>
      </div>
    </div>
  </div>
  <br>

</section>
