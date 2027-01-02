<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;
use App\Services\DashboardFilters;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ProductType;
use App\Models\ProductTypeOption;
use App\Models\ProductTypeOptionGroup;
use App\Services\ProductOptionManagerService;

class ProductTypeController extends Controller
{
    public function index(Request $request)
    {
        $filters = DashboardFilters::values($request, ['search', 'from', 'to']);
        $query = ProductType::withTranslation()->withCount(['products', 'optionTemplateGroups']);
        DashboardFilters::search($query, $filters);
        DashboardFilters::dateRange($query, $filters);
        \App\Services\DashboardFilters::applySort($query);
        $productTypes = $query->orderBy('created_at', 'desc')->paginate(\App\Services\DashboardFilters::perPage())->withQueryString();
        $filterFields = [DashboardFilters::field('search', 'panel.filter_search'), ...DashboardFilters::dateFields()];
        return view('admin.product-types.index', compact('productTypes', 'filters', 'filterFields'));
    }

    /**
     * Show the form for creating a new resource.
     *
     */
    public function create()
    {
        return view('admin.product-types.create');
    }
    public function store(Request $request)
    {
        $request->validate(['el.title' => 'required|string|max:255', 'en.title' => 'nullable|string|max:255']);
        $productType = new ProductType();
        foreach (['el', 'en'] as $locale) {
            $title = $request->input($locale . '.title');
            if ($title) {
                $productType->translateOrNew($locale)->title = $title;
                $productType->translateOrNew($locale)->slug = \Illuminate\Support\Str::slug($title);
            }
        }

        $productType->save();

        $notification = ChangeNotification::created('product_type', $productType, []);

        return redirect(route('admin.product-types.index'))->with($notification);
    }

    public function show(ProductType $productType)
    {
        $productType = ProductType::whereTranslation('slug',$productType->slug)
            ->first();

//        $room = $accommodation->has('rooms');

        return view('auth.product-type.show', compact(['productType']));
    }
    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        $productType = \App\Models\ProductType::find($id); $beforeNotification = ChangeNotification::snapshot($productType);
        //   $ this->authorize('delete-products', 'App\Product');
        ProductType::where('id',$id)->delete();
        $notification = ChangeNotification::deleted('product_type', $productType, $beforeNotification ?? null);
        return redirect(route('admin.product-types.index'))->with($notification);
    }

    // ---- Πρότυπο ερωτήσεων παραγγελίας κατηγορίας (E1b) ----
    // Μόνο Super-Admin/Admin (routes/manage.php). Το πρότυπο αντιγράφεται
    // σε κάθε νέο προϊόν της κατηγορίας· δεν αλλάζει υπάρχοντα προϊόντα.

    public function options(ProductType $productType)
    {
        $productType->load(['optionTemplateGroups' => fn ($q) => $q->withTranslation()
            ->with(['options' => fn ($o) => $o->withTranslation()])]);
        return view('admin.product-types.options', compact('productType'));
    }

    public function storeTemplateGroup(Request $request, ProductType $productType)
    {
        $group = new ProductTypeOptionGroup(['product_type_id' => $productType->id]);
        app(ProductOptionManagerService::class)->fillGroup($group, app(ProductOptionManagerService::class)->validateGroup($request->all()));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('template_group', $beforeNotification, $group) : ChangeNotification::created('template_group', $group, ['selection_type','is_required','min_select','max_select','active']));
    }

    public function updateTemplateGroup(Request $request, ProductType $productType, ProductTypeOptionGroup $group)
    {
        abort_unless((int) $group->product_type_id === (int) $productType->id, 404);
        $beforeNotification = ChangeNotification::snapshot($group);
        app(ProductOptionManagerService::class)->fillGroup($group, app(ProductOptionManagerService::class)->validateGroup($request->all()));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('template_group', $beforeNotification, $group) : ChangeNotification::created('template_group', $group, ['selection_type','is_required','min_select','max_select','active']));
    }

    public function destroyTemplateGroup(ProductType $productType, ProductTypeOptionGroup $group)
    {
        abort_unless((int) $group->product_type_id === (int) $productType->id, 404);
        $beforeNotification = ChangeNotification::snapshot($group);
        $group->delete();
        return back()->with(ChangeNotification::deleted('template_group', $group, $beforeNotification ?? null));
    }

    public function storeTemplateOption(Request $request, ProductType $productType, ProductTypeOptionGroup $group)
    {
        abort_unless((int) $group->product_type_id === (int) $productType->id, 404);
        $option = new ProductTypeOption(['product_type_option_group_id' => $group->id]);
        app(ProductOptionManagerService::class)->fillOption($option, app(ProductOptionManagerService::class)->validateOption($request->all()));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('template_option', $beforeNotification, $option) : ChangeNotification::created('template_option', $option, ['price_delta','is_default','active']));
    }

    public function updateTemplateOption(Request $request, ProductType $productType, ProductTypeOption $option)
    {
        abort_unless((int) $option->group->product_type_id === (int) $productType->id, 404);
        $beforeNotification = ChangeNotification::snapshot($option);
        app(ProductOptionManagerService::class)->fillOption($option, app(ProductOptionManagerService::class)->validateOption($request->all()));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('template_option', $beforeNotification, $option) : ChangeNotification::created('template_option', $option, ['price_delta','is_default','active']));
    }

    public function destroyTemplateOption(ProductType $productType, ProductTypeOption $option)
    {
        abort_unless((int) $option->group->product_type_id === (int) $productType->id, 404);
        $beforeNotification = ChangeNotification::snapshot($option);
        $option->delete();
        return back()->with(ChangeNotification::deleted('template_option', $option, $beforeNotification ?? null));
    }

}
