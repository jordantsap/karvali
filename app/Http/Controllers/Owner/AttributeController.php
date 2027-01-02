<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;
use Illuminate\Http\Request;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreAttributeRequest;
use App\Http\Requests\UpdateAttributeRequest;
use App\Models\Attribute;
use App\Models\AttributeType;
use App\Models\ProductType;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AttributeController extends Controller
{
    // Product attributes: Super-Admin/Admin + Company/Products Owner.
    // Company Owner βλέπει μόνο global + δικά του, αλλάζει/διαγράφει μόνο δικά του.
    public function __construct()
    {
        $this->middleware('role:Super-Admin|Admin|Company/Products Owner');
    }

    private function authorizeManage(Attribute $attribute): void
    {
        abort_unless($attribute->canBeManagedBy(auth()->user()), 403);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'product_type_id', 'attribute_type_id', 'scope']);
        $query = Attribute::visibleTo(auth()->user())->with(['translations', 'productType.translations', 'attributeType']);
        DashboardFilters::search($query, $filters);
        DashboardFilters::exact($query, $filters, ['product_type_id' => 'product_type_id', 'attribute_type_id' => 'attribute_type_id']);
        if (($filters['scope'] ?? '') === 'global') $query->whereNull('created_by');
        if (($filters['scope'] ?? '') === 'mine') $query->where('created_by', auth()->id());
        \App\Services\DashboardFilters::applySort($query);
        $attributes = $query->orderBy('id')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [
            DashboardFilters::field('search', 'panel.filter_search'),
            DashboardFilters::field('product_type_id', 'panel.filter_category', 'select', DashboardFilters::titleOptions(ProductType::with('translations')->get())),
            DashboardFilters::field('attribute_type_id', 'panel.type', 'select', AttributeType::orderBy('id')->pluck('type', 'id')->mapWithKeys(fn ($v, $k) => [(string) $k => $v])->all()),
            DashboardFilters::field('scope', 'panel.filter_scope', 'select', ['global' => __('panel.filter_global'), 'mine' => __('panel.filter_mine')]),
        ];
        return view('auth.attributes.index', compact('attributes', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        $productTypes = ProductType::with('translations')->orderBy('id')->get();
        $attributeTypes = AttributeType::ensureDefaults();
        $attribute = null;
        return view('auth.attributes.create', compact('productTypes', 'attributeTypes', 'attribute'));
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \App\Http\Requests\StoreAttributeRequest  $request
     * @return \Illuminate\Http\Response
     */
    public function store(StoreAttributeRequest $request)
    {
        $data = $request->validated();
        $attribute = DB::transaction(function () use ($data) {
            $attribute = Attribute::create([
                'product_type_id' => $data['product_type'],
                'attribute_type_id' => $data['attribute_type'],
                // Admin/Super-Admin δημιουργούν global system attribute.
                'created_by' => auth()->user()->hasAnyRole(['Super-Admin', 'Admin']) ? null : auth()->id(),
            ]);
            $this->fillTitles($attribute, $data);
            $attribute->save();
            return $attribute;
        });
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
        abort_unless($attribute->canBeViewedBy(auth()->user()), 403);
        $attribute->load(['translations', 'productType.translations', 'attributeType']);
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
        $this->authorizeManage($attribute);
        $attribute->load('translations');
        $productTypes = ProductType::with('translations')->orderBy('id')->get();
        $attributeTypes = AttributeType::ensureDefaults();
        return view('auth.attributes.edit', compact('attribute', 'productTypes', 'attributeTypes'));
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \App\Http\Requests\UpdateAttributeRequest  $request
     * @param  \App\Models\Attribute  $attribute
     * @return \Illuminate\Http\Response
     */
    public function update(UpdateAttributeRequest $request, Attribute $attribute)
    {
        $this->authorizeManage($attribute);
        $beforeNotification = ChangeNotification::snapshot($attribute);
        $data = $request->validated();
        DB::transaction(function () use ($attribute, $data) {
            $attribute->product_type_id = $data['product_type'];
            $attribute->attribute_type_id = $data['attribute_type'];
            $this->fillTitles($attribute, $data);
            $attribute->save();
        });
        $notification = ChangeNotification::updated('attribute', $beforeNotification, $attribute->fresh());
        return redirect(route('owner.attributes.show', $attribute->id))->with($notification);
    }

    private function fillTitles(Attribute $attribute, array $data): void
    {
        foreach (['el', 'en'] as $locale) {
            $title = trim((string) ($data[$locale]['title'] ?? ''));
            if ($title === '') continue;
            $translation = $attribute->translateOrNew($locale);
            $translation->title = $title;
            $translation->slug = Str::slug($title);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\Attribute  $attribute
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $attribute = Attribute::findOrFail($id);
        $this->authorizeManage($attribute);
        $beforeNotification = ChangeNotification::snapshot($attribute);
        $attribute->delete();
        $notification = ChangeNotification::deleted('attribute', $attribute, $beforeNotification ?? null);
        return redirect(route('owner.attributes.index'))->with($notification);
    }
}
