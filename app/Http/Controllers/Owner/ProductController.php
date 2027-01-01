<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;

use App\Helpers\GetInputsHelper;
use App\Http\Controllers\Controller;
use App\Models\AttributeProduct;
use App\Models\Image as ImageModel;
use App\Models\Product;
use App\Models\ProductType;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use App\Services\CategoryOptionTemplates;
use Intervention\Image\Facades\Image;

class ProductController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return Application|Factory|View
     */
    public function index()
    {
        $products = Product::where('user_id', auth()->user()->id)
            ->withTranslation()
            ->with('category')
            ->orderByDesc('created_at')
            ->paginate();
        return view('auth.products.index', compact('products'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return Application|Factory|View
     */
    public function create()
    {
        $productTypes = ProductType::with(['fields',
            'optionTemplateGroups.translations',
            'optionTemplateGroups.options.translations'])->get();
        $categoryTemplates = CategoryOptionTemplates::previewData($productTypes);

        return view('auth.products.create', compact('productTypes', 'categoryTemplates'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param Request $request
     * @return Response
     */
    public function store(Request $request)
    {

//        dd($request->all());

        $request->validate(['stock' => 'nullable|integer|min:1']);
        // E1b: επικύρωση custom ερωτήσεων πριν δημιουργηθεί το προϊόν.
        $customGroups = CategoryOptionTemplates::validateRequest($request);
        $this->authorizeOwnership(\App\Models\Company::find($request->company_id)?->user_id);
        $product = new Product();
        $product->active = $request->active;
        $product->sku = $request->sku;
        $product->price = $request->price;
        $product->stock = max(1, (int) $request->input('stock', 1));
        $product->user_id = auth()->id();
        $product->company_id = $request->company_id;
        $product->product_type = $request->product_type;
        $product->save();

        // Save option values
        $optionValues = $request->input('attributevalue', []);
        foreach ($optionValues as $optionId => $value) {
            $optionValue = new AttributeProduct();
            $optionValue->product_id = $product->id;
            $optionValue->attribute_id = $optionId;
            $optionValue->value = $value;
//            $optionValue->translateOrNew($locale)->value = $request->{$locale}[$value];
            $optionValue->save();
        }

        $imageFields = GetInputsHelper::imageFields();

        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/products', $imageName);
                $location = public_path("images/products/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $product->{$fieldName} = $imagePath;
            }
        }

        $product->save();

        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/products', $imageName); // You can specify a custom directory
                $location = public_path("images/products/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $product->images()->save($upload);

            }
        }

        foreach (config('translatable.locales') as $locale => $lang) {
            $product->translateOrNew($locale)->title = $request->{$locale}['title'];
            $product->translateOrNew($locale)->slug = Str::slug($request->{$locale}['title']);
            $product->translateOrNew($locale)->meta_description = $request->{$locale}['meta_description'];
            $product->translateOrNew($locale)->meta_keywords = $request->{$locale}['meta_keywords'];
            $product->translateOrNew($locale)->description = $request->{$locale}['description'];
        }

        $product->save();

        // E1b: αντιγραφή προτύπου κατηγορίας + custom ομάδες στο προϊόν.
        CategoryOptionTemplates::applyFromRequest($product, $request, $customGroups);

//        return $product->uploads();
        $notification = ChangeNotification::created('product', $product, ['price', 'stock', 'active', 'sku']);

        return redirect(route('owner.products.show', $product->id))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param Product $product
     * @return Application|Factory|View
     */
    public function show(Product $product)
    {
        $this->authorizeOwnership($product->user_id);
        // change to attributes
        $product = Product::findOrFail($product->id);

        return view('auth.products.product', compact('product'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param Product $product
     * @return Response
     */
    public function edit($id)
    {
        $product = Product::withTranslation()->findOrFail($id);
        $this->authorizeOwnership($product->user_id);
//        $categories = ProductType::withTranslation()->get();

        return view('auth.products.edit', compact('product'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param Request $request
     * @param Product $product
     * @return Response
     */
    public function update(Request $request, Product $product)
    {
        $beforeNotification = ChangeNotification::snapshot($product);
        $this->authorizeOwnership($product->user_id);
        if ($request->filled('company_id')) $this->authorizeOwnership(\App\Models\Company::find($request->company_id)?->user_id);
        $request->validate(['price' => 'nullable|numeric|min:0', 'stock' => 'nullable|integer|min:1']);
        $imageFields = GetInputsHelper::imageFields();
//        dd($request->except($imageFields));

        $product->update($request->except(array_merge($imageFields, ['user_id', '_token', '_method'])));

        foreach ($imageFields as $fieldName) {
            if ($request->hasFile($fieldName)) {
                $image = $request->file($fieldName);

                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/products', $imageName);
                $location = public_path("images/products/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);

                $product->{$fieldName} = $imagePath;
            }
        }
        // Handle multiple image uploads with polymorphic relationship
        if ($request->hasFile('imgfile')) {
            $product->images()->delete();
            $images = $request->file('imgfile');
            foreach ($images as $image) {
//                return $image;
                $imageName = \App\Services\SafeUpload::filename($image);
                $imagePath = $image->storeAs('images/products', $imageName); // You can specify a custom directory
                $location = public_path("images/products/" . $imageName);
                Image::make($image)->resize(800, 400)->save($location);
                // Save the image path to the database with polymorphic relationship
                $upload = new ImageModel(['path' => $imagePath]);
                $product->images()->save($upload);
//                $image->sync([$upload]);

            }
        }

        $product->save();

        $notification = ChangeNotification::updated('product', $beforeNotification ?? [], $product);

        return redirect(route('owner.products.show', $product->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param Product $product
     * @return Response
     */
    public function destroy($id)
    {
        $product = Product::findOrFail($id);
        $beforeNotification = ChangeNotification::snapshot($product);
        $this->authorizeOwnership($product->user_id);
        $product->delete();
        $notification = ChangeNotification::deleted('product', $product, $beforeNotification ?? null);
        return back()->with($notification);
    }
}
