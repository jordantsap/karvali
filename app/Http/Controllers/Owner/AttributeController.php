<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttributeRequest;
use App\Models\Accommodation;
use App\Models\Attribute;
use App\Models\AttributeType;
use App\Models\ProductType;
use Illuminate\Http\Request;

class AttributeController extends Controller
{
    // Κοινές κατηγορίες για όλους: δημιουργία/αλλαγή/διαγραφή μόνο Admin.
    // Οι owners βλέπουν μόνο λίστα/προβολή (index/show).
    public function __construct()
    {
        $this->middleware('role:Super-Admin|Admin')
            ->only(['create', 'store', 'edit', 'update', 'destroy']);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $attributes = Attribute::withTranslation()->get();

        return view('auth.attributes.index', compact('attributes'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $productTypes = ProductType::all();
        $attributeTypes = AttributeType::all();

        return view('auth.attributes.create', compact('productTypes','attributeTypes'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreAttributeRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreAttributeRequest $request, Attribute $attribute)
    {
        $attribute = new Attribute();

        $attribute->product_type_id = $request->product_type;
        $attribute->attribute_type_id = $request->attribute_type;

        $attribute->save();

        foreach (config('translatable.locales') as $locale => $lang) {
            $attribute->translateOrNew($locale)->title = $request->{$locale}['title'];
        }

        $attribute->save();

        $notification = ChangeNotification::created('attribute', $attribute, []);

        return redirect(route('owner.attributes.index'))->with($notification);
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\Attribute  $attribute
     * @return \Illuminate\Http\Response
     */
    public function show(Attribute $attribute)
    {
        $attribute = Attribute::with(['productType', 'attributeType'])->find($attribute->id)->get();

        return view('auth.attributes.show', compact('attribute'));
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\Attribute  $attribute
     * @return \Illuminate\Http\Response
     */
    public function edit(Attribute $attribute)
    {
        $productTypes = ProductType::withTranslation()->get();
        $attributeTypes = AttributeType::all();
        return view('auth.attributes.edit', compact('attribute', 'productTypes', 'attributeTypes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateAttributeRequest  $request
     * @param  \App\Models\Attribute  $attribute
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Attribute $attribute)
    {
        $beforeNotification = ChangeNotification::snapshot($attribute);
        $attribute = Attribute::find($attribute->id);

        $attribute->product_type_id = $request->product_type_id;
        $attribute->attribute_type_id = $request->attribute_type_id;

        $attribute->save();

        foreach (config('translatable.locales') as $locale => $lang) {
            $attribute->translateOrNew($locale)->title = $request->{$locale}['title'];
        }

        $attribute->save();

        $notification = ChangeNotification::updated('attribute', $beforeNotification ?? [], $attribute);

        return redirect(route('owner.attributes.show', $attribute->id))->with($notification);
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Attribute  $attribute
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $attribute = \App\Models\Attribute::find($id); $beforeNotification = ChangeNotification::snapshot($attribute);
//        $this->authorize('delete-products', 'App\Product');
        Attribute::where('id',$id)->delete();
        $notification = ChangeNotification::deleted('attribute', $attribute, $beforeNotification ?? null);
        return redirect(route('owner.attributes.index'))->with($notification);
    }
}
