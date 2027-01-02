<section>
  <div class="container">
    <div class="row">
      <div class="text-center">
        <h1 style="color:white;">{{__('form.moto')}}</h1>
      </div>
      <div class="col-xs-12 text-center">
        <form action="{{route('searchresults')}}" method="get" data-live-search
              data-live-search-url="{{ route('search.suggestions') }}"
              data-live-search-loading="{{ __('front.live_search_loading') }}"
              data-live-search-no-results="{{ __('front.live_search_no_results') }}"
              data-live-search-error="{{ __('front.live_search_error') }}"
              style="position:relative">
          <div class="form-group">
            <div class="col-xs-10" style="padding-left:0px !important;padding-right:0px !important;">
              <input type="search" name="query" class="form-control input-lg" id="query"
                     placeholder="{{__('form.search-input')}}" required autocomplete="off"
                     data-live-search-input role="combobox" aria-expanded="false"
                     aria-controls="karvali-live-search-results" aria-autocomplete="list">
            </div>
            <div class="col-xs-2" style="padding:0px 0px !important">
              <button type="submit" class="btn btn-default btn-block input-lg" aria-label="{{ __('front.search_products') }}">
                <span class="text-center"><i class="fa fa-2x fa-search"></i></span>
              </button>
            </div>
          </div>
          <div id="karvali-live-search-results" data-live-search-results role="listbox" hidden
               style="display:none;position:absolute;left:0;right:0;top:100%;z-index:1000;background:#fff;color:#222;text-align:left;border:1px solid #ccc;border-radius:0 0 6px 6px;box-shadow:0 8px 24px rgba(0,0,0,.25);max-height:70vh;overflow:auto"></div>
        </form>
      </div>
    </div>
  </div>
</section>
<style>
  .karvali-live-search-heading{padding:10px 14px 4px;font-weight:bold;color:#555}
  .karvali-live-search-message{padding:16px;font-size:17px}
  .karvali-live-search-item{display:flex;align-items:center;gap:12px;min-height:56px;padding:8px 14px;color:#222;text-decoration:none;font-size:17px}
  .karvali-live-search-item:hover,.karvali-live-search-item:focus,.karvali-live-search-item.active{background:#eef6ee;color:#111;text-decoration:none}
  .karvali-live-search-item img{width:48px;height:48px;object-fit:cover;border-radius:4px;flex:0 0 48px}
  .karvali-live-search-item small{display:block;color:#666;font-size:14px}
</style>
<script src="{{ asset('js/home-live-search.js') }}"></script>
