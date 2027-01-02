<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\HandlesEfoodImages;
use App\Http\Controllers\Controller;
use App\Models\AttributeProduct;
use App\Models\Company;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\CategoryOptionTemplates;
use App\Services\ChangeNotification;
use App\Services\EfoodFields;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    use HandlesEfoodImages;

    private function authorizeAdmin(): void
    {
        abort_unless(auth()->user()->hasAnyRole(['Super-Admin', 'Admin']), 403);
    }

    public function index(Request $request)
    {
        $this->authorizeAdmin();
        $products = Product::with(['translations', 'category.translations', 'company.translations'])
            ->when($request->filled('company_id'), fn ($q) => $q->where('company_id', $request->integer('company_id')))
            ->when($request->filled('product_type'), fn ($q) => $q->where('product_type', $request->integer('product_type')))
            ->when($request->filled('active'), fn ($q) => $q->where('active', $request->boolean('active')))
            ->orderBy('menu_sort_order')->orderByDesc('id')->paginate(15)->withQueryString();
        $companies = Company::withTranslation()->orderBy('id')->get();
        $categories = ProductType::withTranslation()->orderBy('id')->get();
        return view('admin.products.index', compact('products', 'companies', 'categories'));
    }

    public function create()
    {
        $this->authorizeAdmin();
        $producttypes = ProductType::with(['optionTemplateGroups.translations', 'optionTemplateGroups.options.translations'])->get();
        $categoryTemplates = CategoryOptionTemplates::previewData($producttypes);
        $companies = Company::withTranslation()->orderBy('id')->get();
        $product = null;
        return view('admin.products.create', compact('producttypes', 'categoryTemplates', 'companies', 'product'));
    }

    public function store(Request $request)
    {
        $this->authorizeAdmin();
        $request->validate(EfoodFields::productRules(true));
        $customGroups = CategoryOptionTemplates::validateRequest($request);
        $product = new Product();
        EfoodFields::fillProduct($product, $request);
        $product->user_id = $product->company?->user_id ?: auth()->id();
        if ($request->filled('company_id')) {
            $product->user_id = Company::find($request->company_id)?->user_id ?: auth()->id();
        }
        $product->save();
        $this->saveAttributes($product, $request);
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
        $this->authorizeAdmin();
        $product = Product::with('translations')->findOrFail($id);
        $categories = ProductType::withTranslation()->get();
        $companies = Company::withTranslation()->orderBy('id')->get();
        $categoryTemplates = [];
        return view('admin.products.edit', compact('product', 'categories', 'companies', 'categoryTemplates'));
    }

    public function update(Request $request, Product $product)
    {
        $this->authorizeAdmin();
        $before = ChangeNotification::snapshot($product);
        $request->validate(EfoodFields::productRules(false));
        EfoodFields::fillProduct($product, $request);
        if ($request->filled('company_id')) {
            $product->user_id = Company::find($request->company_id)?->user_id ?: $product->user_id;
        }
        $product->save();
        $this->saveAttributes($product, $request, true);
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

    private function saveAttributes(Product $product, Request $request, bool $replace = false): void
    {
        if (!$request->exists('attributevalue')) return;
        if ($replace) AttributeProduct::where('product_id', $product->id)->delete();
        foreach ((array) $request->input('attributevalue', []) as $attributeId => $value) {
            if ($value === null || $value === '') continue;
            AttributeProduct::create([
                'product_id' => $product->id,
                'attribute_id' => (int) $attributeId,
                'value' => $value,
            ]);
        }
    }
}
