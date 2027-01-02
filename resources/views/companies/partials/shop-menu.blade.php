{{-- Μενού μαγαζιού τύπου e-food (E1): κατηγορίες σταθερές πάνω,
     αναζήτηση, εξαντλημένα απενεργοποιημένα, γρήγορη προσθήκη χωρίς
     επιλογές, αλλιώς σελίδα προϊόντος για υλικά/επιλογές. --}}
<div class="row" id="shop-menu">
    <div class="col-xs-12">
        <h2 class="text-center">{{ __('front.shop_menu') }} {{ $company->title }}</h2>
        @include('companies.partials.shop-meta', ['company' => $company])
        <div class="form-group">
            <label for="shop-menu-search">{{ __('front.search_products') }}</label>
            <input type="search" id="shop-menu-search" class="form-control"
                   placeholder="{{ __('front.search_products') }}">
        </div>
    </div>

    @if($menuGroups->isNotEmpty())
        <nav class="col-xs-12" style="position:sticky;top:0;z-index:10;background:#fff;padding:8px 0;border-bottom:1px solid #ddd">
            @foreach($menuGroups as $group)
                <a class="btn btn-default btn-sm" href="#menu-category-{{ $loop->index }}">{{ $group['title'] }}</a>
            @endforeach
        </nav>

        @foreach($menuGroups as $group)
            <section class="col-xs-12 shop-menu-category" id="menu-category-{{ $loop->index }}">
                <h3>{{ $group['title'] }}</h3>
                <div class="row">
                    @foreach($group['products'] as $product)
                        <article class="col-xs-12 col-sm-6 col-md-4 shop-menu-product"
                                 data-search="{{ Str::lower($product->title . ' ' . strip_tags($product->description ?? '') . ' ' . $group['title']) }}">
                            <div class="thumbnail">
                                @if($product->logo)
                                    <img src="{{ asset($product->logo) }}" alt="{{ $product->title }}"
                                         style="width:100%;height:150px;object-fit:cover">
                                @endif
                                <div class="caption">
                                    <h4>
                                        <a href="{{ route('front.product', $product->slug) }}">{{ $product->title }}</a>
                                    </h4>
                                    @if($product->description)
                                        <p>{{ Str::limit(strip_tags($product->description), 120) }}</p>
                                    @endif
                                    @include('products.partials.efood-meta', ['product' => $product])
                                    @if($product->sold_out)
                                        <span class="label label-danger">{{ __('front.sold_out') }}</span>
                                        <button type="button" class="btn btn-default btn-block" disabled>
                                            {{ __('front.sold_out') }}
                                        </button>
                                    @elseif(!$company->orders_open || $company->holiday_mode || (((is_array($company->opening_hours) && $company->opening_hours) || (is_array($company->closed_days) && $company->closed_days)) && !$company->is_open_now))
                                        <button type="button" class="btn btn-default btn-block" disabled>
                                            {{ __('front.shop_closed') }}
                                        </button>
                                    @elseif($product->activeOptionGroups->contains(fn ($g) => $g->activeOptions->isNotEmpty()))
                                        <a class="btn btn-primary btn-block"
                                           href="{{ route('front.product', $product->slug) }}">
                                            {{ __('front.choose_ingredients') }}
                                        </a>
                                    @else
                                        <form action="{{ route('cart.store') }}" method="post">
                                            {{ csrf_field() }}
                                            <input type="hidden" name="id" value="{{ $product->id }}">
                                            <input type="hidden" name="quantity" value="1">
                                            <button type="submit" class="btn btn-primary btn-block">
                                                {{ __('front.quick_add') }}
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endforeach
        <p class="col-xs-12 text-center" id="shop-menu-no-results" style="display:none">
            {{ __('front.no_products_found') }}
        </p>
    @else
        <p class="col-xs-12 text-center">{{ __('front.no_published_products') }}</p>
    @endif
</div>
<script>
(function () {
    var input = document.getElementById('shop-menu-search');
    if (!input) return;
    var products = document.querySelectorAll('.shop-menu-product');
    var categories = document.querySelectorAll('.shop-menu-category');
    var noResults = document.getElementById('shop-menu-no-results');
    input.addEventListener('input', function () {
        var term = input.value.trim().toLowerCase();
        var visible = 0;
        products.forEach(function (product) {
            var show = !term || product.dataset.search.indexOf(term) !== -1;
            product.style.display = show ? '' : 'none';
            if (show) visible++;
        });
        categories.forEach(function (category) {
            var any = category.querySelectorAll('.shop-menu-product:not([style*="display: none"])').length;
            category.style.display = any ? '' : 'none';
        });
        if (noResults) noResults.style.display = visible ? 'none' : '';
    });
})();
</script>
