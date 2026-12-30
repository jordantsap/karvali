<div class="modal fade col-xs-12" id="--newmodal" tabindex="-1" role="dialog">
  <div class="modal-dialog" role="document">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal" aria-label="{{ __('front.close') }}">
          <span aria-hidden="true">&times;</span>
        </button>
        <h4 class="modal-title">{{ __('front.choose_entry') }}</h4>
      </div>
      <div class="modal-body">

        <div class="col-xs-4">
          <div class="divider"></div>
          <h4 class="text-center">{{ __('front.shop') }}</h4>
          <a href="{{ route('owner.companies.create')}}" title="{{ __('front.markets') }}">
            <img src="{{asset('images/market.png')}}" class="img-responsive" alt="{{ __('front.community_markets') }}">
          </a>
        </div>

        <div class="col-xs-4">
          <div class="divider"></div>
          <h4 class="text-center">{{ __('front.product') }}</h4>
          <a href="{{ route('owner.products.create')}}" title="{{ __('front.products') }}">
            <img src="{{asset('images/products.png')}}" class="img-responsive" alt="{{ __('front.community_products') }}">
          </a>
        </div>

        <div class="col-xs-4">
          <div class="divider"></div>
          <h4 class="text-center">{{ __('front.group') }}</h4>
          <a href="{{ route('owner.groups.create')}}" title="{{ __('front.groups') }}">
            <img src="{{asset('images/venues.png')}}" class="img-responsive" alt="{{ __('front.community_groups') }}">
          </a>
        </div>

        <div class="col-xs-12 col-xs-offset-2">
          <br>
          <div class="col-xs-4">
            <div class="divider"></div>
            <h4 class="text-center">{{ __('front.event') }}</h4>
            <a href="{{ route('owner.events.create')}}" title="{{ __('front.events') }}">
              <img src="{{asset('images/event.png')}}" class="img-responsive" alt="{{ __('front.community_events') }}">
            </a>
          </div>

          <div class="col-xs-4">
            <div class="divider"></div>
            <h4 class="text-center">{{ __('front.news_item') }}</h4>
            <a href="{{ route('admin.posts.create')}}" title="{{ __('front.blogger') }}">
              <img src="{{asset('images/blogger.png')}}" class="img-responsive" alt="{{ __('front.community_blogger') }}">
            </a>
          </div>
        </div>

      </div>
      <div class="modal-footer">
        {{--
        <button type="button" class="btn btn-default" data-dismiss="modal">{{ __('front.close') }}</button>
        <button type="button" class="btn btn-primary">Save changes</button>--}}
      </div>
    </div>
    <!-- /.modal-content -->
  </div>
  <!-- /.modal-dialog -->
</div>
<!-- /.modal -->
