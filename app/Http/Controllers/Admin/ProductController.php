<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesEfoodImages;
use App\Http\Controllers\Controller;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\CategoryOptionTemplates;
use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use App\Models\User;
use App\Services\EfoodFields;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use HandlesEfoodImages;

    public function __construct()
    {
        $this->forbidAdminOwnerItemBeforeValidation();
    }

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->hasAnyRole(['Super-Admin', 'Admin']), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $filters = DashboardFilters::values($request, ['search', 'company_id', 'product_type', 'active', 'sold_out', 'user_id', 'from', 'to']);
        $query = Product::with(['translations', 'category.translations', 'company.translations']);
        DashboardFilters::search($query, $filters, ['sku']);
        DashboardFilters::active($query, $filters);
        DashboardFilters::exact($query, $filters, ['company_id' => 'company_id', 'product_type' => 'product_type', 'sold_out' => 'sold_out', 'user_id' => 'user_id']);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query, ['price_asc'=>['price','asc'],'price_desc'=>['price','desc'],'status'=>['active','desc']]);
        $products = $query->orderBy('menu_sort_order')->orderByDesc('id')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $companies = Company::with('translations')->orderBy('id')->get();
        $categories = ProductType::with('translations')->orderBy('id')->get();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::field('company_id', 'panel.company', 'select', DashboardFilters::titleOptions($companies)),
            DashboardFilters::field('product_type', 'panel.filter_category', 'select', DashboardFilters::titleOptions($categories)),
            DashboardFilters::activeField(),
            DashboardFilters::field('sold_out', 'panel.filter_sold_out', 'select', ['1' => __('panel.filter_yes'), '0' => __('panel.filter_no')]),
            DashboardFilters::field('user_id', 'panel.owner', 'select', DashboardFilters::userOptions(User::orderBy('username')->get())),
            ...DashboardFilters::dateFields(),
        ];
                $sortOptions = \App\Services\DashboardFilters::sortOptions(['newest','oldest','status','price_asc','price_desc']);
return view('admin.products.index', compact('products', 'companies', 'categories', 'filters', 'filterFields', 'sortOptions'));
    }

    public function create()
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        $producttypes = ProductType::with(['optionTemplateGroups.translations', 'optionTemplateGroups.options.translations'])->get();
        $categoryTemplates = CategoryOptionTemplates::previewData($producttypes);
        $companies = Company::with('translations')->orderBy('id')->get();
        $product = null;
        return view('admin.products.create', compact('producttypes', 'categoryTemplates', 'companies', 'product'));
    }

    public function store(Request $request)
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        EfoodFields::validateProduct($request, true);
        $customGroups = CategoryOptionTemplates::validateRequest($request);
        $product = new Product();
        EfoodFields::fillProduct($product, $request);
        $product->user_id = $product->company?->user_id ?: auth()->id();
        if ($request->filled('company_id')) {
            $product->user_id = Company::find($request->company_id)?->user_id ?: auth()->id();
        }
        $product->save();
        EfoodFields::saveProductAttributes($product, $request);
        $this->saveEfoodImages($product, $request, 'products');
        $product->save();
        CategoryOptionTemplates::applyFromRequest($product, $request, $customGroups);
        return redirect(route('admin.products.show', $product->id))
            ->with(ChangeNotification::created('product', $product, ['price', 'discount_price', 'stock', 'active', 'sold_out', 'sku']));
    }

    public function show($id)
    {
        $this->authorizeAdmin();
        $product = Product::with(['translations', 'category.translations', 'company.translations'])->findOrFail($id);
        return view('admin.products.product', compact('product'));
    }

    public function edit($id)
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        $product = Product::with('translations')->findOrFail($id);
        $categories = ProductType::withTranslation()->get();
        $companies = Company::with('translations')->orderBy('id')->get();
        $categoryTemplates = [];
        return view('admin.products.edit', compact('product', 'categories', 'companies', 'categoryTemplates'));
    }

    public function update(Request $request, Product $product)
    {
        $this->forbidAdminOwnerItem();
        $this->authorizeAdmin();
        $before = ChangeNotification::snapshot($product);
        EfoodFields::validateProduct($request, false);
        EfoodFields::fillProduct($product, $request);
        if ($request->filled('company_id')) {
            $product->user_id = Company::find($request->company_id)?->user_id ?: $product->user_id;
        }
        $product->save();
        EfoodFields::saveProductAttributes($product, $request, true);
        $this->saveEfoodImages($product, $request, 'products', true);
        $product->save();
        return redirect(route('admin.products.show', $product->id))
            ->with(ChangeNotification::updated('product', $before, $product));
    }

    public function destroy($id)
    {
        $this->authorizeAdmin();
        $product = Product::findOrFail($id);
        $before = ChangeNotification::snapshot($product);
        $product->delete();
        return redirect(route('admin.products.index'))
            ->with(ChangeNotification::deleted('product', $product, $before));
    }


}
