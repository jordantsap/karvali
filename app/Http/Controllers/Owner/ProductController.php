<?php
namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Concerns\HandlesEfoodImages;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\CategoryOptionTemplates;
use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Services\MembershipCapabilities;
use App\Services\EfoodFields;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Company/Products Owner');
    }

    use HandlesEfoodImages;

    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'company_id', 'product_type', 'active', 'sold_out', 'from', 'to']);
        $query = Product::where('user_id', auth()->id())->withTranslation()->with('category');
        DashboardFilters::search($query, $filters, ['sku']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['company_id' => 'company_id', 'product_type' => 'product_type', 'sold_out' => 'sold_out']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query, ['price_asc'=>['price','asc'],'price_desc'=>['price','desc'],'status'=>['active','desc']]);
        $products = $query->orderBy('menu_sort_order')->orderByDesc('created_at')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::field('company_id', 'panel.company', 'select', DashboardFilters::titleOptions(Company::where('user_id', auth()->id())->with('translations')->get())),
            DashboardFilters::field('product_type', 'panel.filter_category', 'select', DashboardFilters::titleOptions(ProductType::with('translations')->get())),
            DashboardFilters::activeField(),
            DashboardFilters::field('sold_out', 'panel.filter_sold_out', 'select', ['1' => __('panel.filter_yes'), '0' => __('panel.filter_no')]),
            ...DashboardFilters::dateFields(),
        ];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','status','price_asc','price_desc']);
return view('auth.products.index', compact('products', 'filters', 'filterFields', 'sortOptions'));
    }

    public function create()
    {
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'products')) return $block;
        $productTypes = ProductType::with(['fields', 'optionTemplateGroups.translations', 'optionTemplateGroups.options.translations'])->get();
        $categoryTemplates = CategoryOptionTemplates::previewData($productTypes);
        $companies = Company::where('user_id', auth()->id())->withTranslation()->get();
        $product = null;
        return view('auth.products.create', compact('productTypes', 'categoryTemplates', 'companies', 'product'));
    }

    public function store(Request $request)
    {
        $this->authorizeOwnership(Company::find($request->company_id)?->user_id);
        if ($block = MembershipCapabilities::limitBlock(auth()->user(), 'products')) return $block;
        EfoodFields::validateProduct($request, true);
        $customGroups = CategoryOptionTemplates::validateRequest($request);
        $product = new Product();
        EfoodFields::fillProduct($product, $request);
        $product->user_id = auth()->id();
        $product->save();
        EfoodFields::saveProductAttributes($product, $request);
        $this->saveEfoodImages($product, $request, 'products');
        $product->save();
        CategoryOptionTemplates::applyFromRequest($product, $request, $customGroups);
        return redirect(route('owner.products.show', $product->id))
            ->with(ChangeNotification::created('product', $product, ['price', 'discount_price', 'stock', 'active', 'sold_out', 'sku']));
    }

    public function show(Product $product)
    {
        $this->authorizeOwnership($product->user_id);
        $product = Product::with(['translations', 'category.translations', 'company.translations'])->findOrFail($product->id);
        return view('auth.products.product', compact('product'));
    }

    public function edit($id)
    {
        $product = Product::with('translations')->findOrFail($id);
        $this->authorizeOwnership($product->user_id);
        $companies = Company::where('user_id', auth()->id())->withTranslation()->get();
        $categoryTemplates = [];
        return view('auth.products.edit', compact('product', 'companies', 'categoryTemplates'));
    }

    public function update(Request $request, Product $product)
    {
        $before = ChangeNotification::snapshot($product);
        $this->authorizeOwnership($product->user_id);
        EfoodFields::validateProduct($request, false);
        if ($request->filled('company_id')) {
            $this->authorizeOwnership(Company::find($request->company_id)?->user_id);
        }
        EfoodFields::fillProduct($product, $request);
        $product->save();
        EfoodFields::saveProductAttributes($product, $request, true);
        $this->saveEfoodImages($product, $request, 'products', true);
        $product->save();
        return redirect(route('owner.products.show', $product->id))
            ->with(ChangeNotification::updated('product', $before, $product));
    }

    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $before = ChangeNotification::snapshot($product);
        $this->authorizeOwnership($product->user_id);
        $product->delete();
        return back()->with(ChangeNotification::deleted('product', $product, $before));
    }


}
