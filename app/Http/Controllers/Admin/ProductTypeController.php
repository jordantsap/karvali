<?php

namespace App\Http\Controllers\Admin;

use App\Services\ChangeNotification;

use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ProductType;
use App\Models\ProductTypeOption;
use App\Models\ProductTypeOptionGroup;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProductTypeController extends Controller
{
    public function index()
    {
        $productTypes = ProductType::withTranslation()

        // ->where('user_id', auth()->user()->id)

            ->orderBy('created_at', 'desc')->get();

        return view('admin.product-types.index',compact('productTypes'));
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
        $productType = new ProductType();

        foreach (config('translatable.locales') as $locale => $lang) {
            $productType->translateOrNew($locale)->title = $request->{$locale}['title'];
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
        $this->fillTemplateGroup($group, $this->validateTemplateGroup($request));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('template_group', $beforeNotification, $group) : ChangeNotification::created('template_group', $group, ['selection_type','is_required','min_select','max_select','active']));
    }

    public function updateTemplateGroup(Request $request, ProductType $productType, ProductTypeOptionGroup $group)
    {
        abort_unless((int) $group->product_type_id === (int) $productType->id, 404);
        $beforeNotification = ChangeNotification::snapshot($group);
        $this->fillTemplateGroup($group, $this->validateTemplateGroup($request));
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
        $this->fillTemplateOption($option, $this->validateTemplateOption($request));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('template_option', $beforeNotification, $option) : ChangeNotification::created('template_option', $option, ['price_delta','is_default','active']));
    }

    public function updateTemplateOption(Request $request, ProductType $productType, ProductTypeOption $option)
    {
        abort_unless((int) $option->group->product_type_id === (int) $productType->id, 404);
        $beforeNotification = ChangeNotification::snapshot($option);
        $this->fillTemplateOption($option, $this->validateTemplateOption($request));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('template_option', $beforeNotification, $option) : ChangeNotification::created('template_option', $option, ['price_delta','is_default','active']));
    }

    public function destroyTemplateOption(ProductType $productType, ProductTypeOption $option)
    {
        abort_unless((int) $option->group->product_type_id === (int) $productType->id, 404);
        $beforeNotification = ChangeNotification::snapshot($option);
        $option->delete();
        return back()->with(ChangeNotification::deleted('template_option', $option, $beforeNotification ?? null));
    }

    private function validateTemplateGroup(Request $request): array
    {
        $data = $request->validate([
            'title_el' => 'nullable|string|max:255|required_without:title_en',
            'title_en' => 'nullable|string|max:255|required_without:title_el',
            'selection_type' => ['required', Rule::in([
                ProductTypeOptionGroup::TYPE_SINGLE, ProductTypeOptionGroup::TYPE_MULTIPLE,
            ])],
            'is_required' => 'nullable|boolean',
            'min_select' => 'nullable|integer|min:0|max:50',
            'max_select' => 'nullable|integer|min:1|max:50',
            'active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:-1000|max:1000',
        ]);
        $min = (int) ($data['min_select'] ?? 0);
        if (!empty($data['is_required'])) {
            $min = max($min, 1);
        }
        if ($data['selection_type'] === ProductTypeOptionGroup::TYPE_SINGLE) {
            $data['max_select'] = 1;
            $min = min($min, 1);
        }
        if (!empty($data['max_select']) && $min > (int) $data['max_select']) {
            throw ValidationException::withMessages([
                'min_select' => __('product_options.min_gt_max'),
            ]);
        }
        $data['min_select'] = $min;
        return $data;
    }

    private function validateTemplateOption(Request $request): array
    {
        return $request->validate([
            'title_el' => 'nullable|string|max:255|required_without:title_en',
            'title_en' => 'nullable|string|max:255|required_without:title_el',
            'price_delta' => 'nullable|numeric|min:-10000|max:10000',
            'is_default' => 'nullable|boolean',
            'active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:-1000|max:1000',
        ]);
    }

    private function fillTemplateGroup(ProductTypeOptionGroup $group, array $data): void
    {
        $group->fill([
            'selection_type' => $data['selection_type'],
            'is_required' => !empty($data['is_required']),
            'min_select' => $data['min_select'],
            'max_select' => $data['max_select'] ?? null,
            'active' => !isset($data['active']) || (bool) $data['active'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $this->fillTemplateTitles($group, $data);
        $group->save();
    }

    private function fillTemplateOption(ProductTypeOption $option, array $data): void
    {
        $option->fill([
            'price_delta' => round((float) ($data['price_delta'] ?? 0), 2),
            'is_default' => !empty($data['is_default']),
            'active' => !isset($data['active']) || (bool) $data['active'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $this->fillTemplateTitles($option, $data);
        $option->save();
    }

    private function fillTemplateTitles($model, array $data): void
    {
        foreach (['el', 'en'] as $locale) {
            if (!empty($data['title_' . $locale])) {
                $model->translateOrNew($locale)->title = $data['title_' . $locale];
            }
        }
    }
}
