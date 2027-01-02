<?php
namespace App\Http\Controllers\Owner;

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

    public function index()
    {
        $products = Product::where('user_id', auth()->id())->withTranslation()->with('category')
            ->orderBy('menu_sort_order')->orderByDesc('created_at')->paginate();
        return view('auth.products.index', compact('products'));
    }

    public function create()
    {
        $productTypes = ProductType::with(['fields', 'optionTemplateGroups.translations', 'optionTemplateGroups.options.translations'])->get();
        $categoryTemplates = CategoryOptionTemplates::previewData($productTypes);
        $companies = Company::where('user_id', auth()->id())->withTranslation()->get();
        if (auth()->user()->hasAnyRole(['Super-Admin', 'Admin'])) {
            $companies = Company::withTranslation()->get();
        }
        $product = null;
        return view('auth.products.create', compact('productTypes', 'categoryTemplates', 'companies', 'product'));
    }

    public function store(Request $request)
    {
        $this->authorizeOwnership(Company::find($request->company_id)?->user_id);
        $request->validate(EfoodFields::productRules(true));
        $customGroups = CategoryOptionTemplates::validateRequest($request);
        $product = new Product();
        EfoodFields::fillProduct($product, $request);
        $product->user_id = auth()->id();
        $product->save();
        $this->saveAttributes($product, $request);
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
        if (auth()->user()->hasAnyRole(['Super-Admin', 'Admin'])) {
            $companies = Company::withTranslation()->get();
        }
        $categoryTemplates = [];
        return view('auth.products.edit', compact('product', 'companies', 'categoryTemplates'));
    }

    public function update(Request $request, Product $product)
    {
        $before = ChangeNotification::snapshot($product);
        $this->authorizeOwnership($product->user_id);
        $request->validate(EfoodFields::productRules(false));
        if ($request->filled('company_id')) {
            $this->authorizeOwnership(Company::find($request->company_id)?->user_id);
        }
        EfoodFields::fillProduct($product, $request);
        $product->save();
        $this->saveAttributes($product, $request, true);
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
