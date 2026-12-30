<section id="packages" class="bg-info">
  <div class="container-fluid">
    <div class="row-fluid">
      <h1 id="welcomehead" class="page-header text-center">{{ __('packages.title') }}</h1>
      <div class="divider"></div>
      <div class="col-md-3 col-featured">
        <div class="col-header text-center">
          <h3 class="page-header">{{ __('packages.free') }}</h3>
          <h4>
            <span class="big-number">{{ __('packages.free_headline') }}</span>
          </h4>
        </div>
        <div class="col-body">
          <ul class="list-group">
            <li class="list-group-item">
              <i class="fas fa-calendar"></i> {{ __('packages.free_month') }}</li>
            <li class="list-group-item">
              <i class="fa fa-building"></i> {{ __('packages.one_company') }}</li>
            <li class="list-group-item">
              <i class="fas fa-shopping-cart"></i> {{ __('packages.products') }}</li>
            <li class="list-group-item">
              <i class="fas fa-euro-sign"></i> {{ __('packages.fee', ['percent' => 15]) }}
            </li>
          </ul>
        </div>
        <div class="col-footer text-center">
          <div class="col-xs-9">
            <a href="{{ route('register.member', ['membership_title' => 'free']) }}" id="btn" title="{{ __('packages.register_user') }}" class="btn btn-block btn-lg btn-primary">{{ __('packages.register') }}</a>
          </div>
          <div class="col-xs-1">
            <a href="/information-guides/advertisement-packages#freepack" id="btn" class="btn btn-info" title="{{ __('packages.more_info') }}" href=""><i class="fas fa-2x fa-info"></i></a>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-featured">
        <div class="col-header text-center">
          <h3 class="page-header">{{ __('packages.main') }}</h3>
          <h4>
                <span class="big-number">{{ __('packages.main_headline') }}</span>
              </h4>
        </div>
        <div class="col-body">
          <ul class="list-group">
            <li class="list-group-item">
              <i class="fa fa-check-square"></i> {{ __('packages.renew_monthly') }}
            </li>
            <li class="list-group-item">
              <i class="fa fa-building"></i> {{ __('packages.one_company') }}</li>
            <li class="list-group-item">
              <i class="fas fa-shopping-cart"></i> {{ __('packages.products') }}</li>
            <li class="list-group-item">
              <i class="fas fa-euro-sign"></i> {{ __('packages.fee', ['percent' => 10]) }}
            </li>
          </ul>
        </div>
        <div class="col-footer text-center">
          <div class="col-xs-9">
            <a href="{{ route('register.member', ['membership_title' => 'main']) }}" id="btn" title="{{ __('packages.register_user') }}" class="btn btn-block btn-lg btn-primary">{{ __('packages.register') }}</a>
          </div>
          <div class="col-xs-1">
            <a href="/information-guides/advertisement-packages#mainpack" id="btn" class="btn btn-info" title="{{ __('packages.more_info') }}" href=""><i class="fas fa-2x fa-info"></i></a>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-featured ">
        <div class="col-header text-center">
          <h3 class="page-header">{{ __('packages.medium') }}</h3>
          <h4>
                <span class="big-number">{{ __('packages.medium_headline') }}</span>
              </h4>
        </div>
        <div class="col-body">
          <ul class="list-group">
            <li class="list-group-item">
              <i class="fa fa-check-square"></i> {{ __('packages.renew_monthly') }}
            </li>
            <li class="list-group-item">
              <i class="fa fa-building"></i> {{ __('packages.one_company') }}</li>
            <li class="list-group-item">
              <i class="fas fa-shopping-cart"></i> {{ __('packages.products') }}</li>
            <li class="list-group-item">
              <i class="fas fa-euro-sign"></i> {{ __('packages.fee', ['percent' => 5]) }}
            </li>
        </div>
        <div class="col-footer text-center">
          <div class="col-xs-9">
            <a href="{{ route('register.member', ['membership_title' => 'medium']) }}" id="btn" title="{{ __('packages.register_user') }}" class="btn btn-block btn-lg btn-primary">{{ __('packages.register') }}</a>
          </div>
          <div class="col-xs-1">
            <a href="/information-guides/advertisement-packages#mediumpack" id="btn" class="btn btn-info" title="{{ __('packages.more_info') }}"><i class="fas fa-2x fa-info"></i></a>
          </div>
        </div>
      </div>
      <div class="col-md-3 col-featured">
        <div class="col-header text-center">
          <h3 class="page-header">{{ __('packages.big') }}</h3>
          <h4>
                <span class="big-number">{{ __('packages.big_headline') }}</span>
              </h4>
        </div>
        <div class="col-body">
          <ul class="list-group">
            <li class="list-group-item">
              <i class="fa fa-check-square"></i> {{ __('packages.renew_monthly') }}
            </li>
            <li class="list-group-item">
              <i class="fa fa-building"></i> {{ __('packages.unlimited_companies') }}
            </li>
            <li class="list-group-item">
              <i class="fas fa-shopping-cart"></i> {{ __('packages.unlimited_products') }}</li>
            <li class="list-group-item">
              <i class="fas fa-euro-sign"></i> {{ __('packages.no_fee') }}
            </li>
          </ul>
        </div>
        <div class="col-footer text-center">
          <div class="col-xs-9">
            <a href="{{ route('register.member', ['membership_title' => 'big']) }}" id="btn" title="{{ __('packages.register_user') }}" class="btn btn-block btn-lg btn-primary">{{ __('packages.register') }}</a>
          </div>
          <div class="col-xs-1">
            <a href="/information-guides/advertisement-packages#advancedpack" id="btn" class="btn btn-info" title="{{ __('packages.more_info') }}"><i class="fas fa-2x fa-info"></i></a>
          </div>
        </div>
      </div>
    </div>
  </div>
  {{-- <div class="container row col-xs-12 text-center">
    <a href="#" id="btn" class="btn btn-block btn-primary">{{ __('front.show_all') }}</a>
  </div> --}}
</section>
