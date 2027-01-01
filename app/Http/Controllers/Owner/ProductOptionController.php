<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Services\ShopTypeTemplates;

/**
 * Διαχείριση επιλογών προϊόντος (ομάδες + επιλογές) από τον ιδιοκτήτη
 * της εταιρείας του προϊόντος. Οι ίδιες ενέργειες εξυπηρετούν και το
 * admin panel (/manage) — Admin/Super-Admin περνούν πάντα.
 */
class ProductOptionController extends Controller
{
    public function index(Product $product)
    {
        $this->authorizeProduct($product);
        $product->load(['optionGroups' => fn ($q) => $q->withTranslation()
            ->with(['options' => fn ($o) => $o->withTranslation()])]);
        // Ίδια σελίδα για owner και admin· αλλάζουν μόνο τα ονόματα routes.
        $routePrefix = request()->routeIs('admin.*') ? 'admin' : 'owner';
        return view('auth.products.options', compact('product', 'routePrefix'));
    }

    public function storeGroup(Request $request, Product $product)
    {
        $this->authorizeProduct($product);
        $group = new ProductOptionGroup(['product_id' => $product->id]);
        $this->fillGroup($group, $this->validateGroup($request));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('option_group', $beforeNotification, $group) : ChangeNotification::created('option_group', $group, ['selection_type','is_required','min_select','max_select','active']));
    }

    public function updateGroup(Request $request, Product $product, ProductOptionGroup $group)
    {
        $this->authorizeProduct($product);
        abort_unless((int) $group->product_id === (int) $product->id, 404);
        $beforeNotification = ChangeNotification::snapshot($group);
        $this->fillGroup($group, $this->validateGroup($request));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('option_group', $beforeNotification, $group) : ChangeNotification::created('option_group', $group, ['selection_type','is_required','min_select','max_select','active']));
    }

    public function destroyGroup(Product $product, ProductOptionGroup $group)
    {
        $this->authorizeProduct($product);
        abort_unless((int) $group->product_id === (int) $product->id, 404);
        // Οι επιλογές διαγράφονται μαζί (cascade)· τα snapshot παλιών
        // παραγγελιών μένουν (order_product_options FK -> null).
        $beforeNotification = ChangeNotification::snapshot($group);
        $group->delete();
        return back()->with(ChangeNotification::deleted('option_group', $group, $beforeNotification ?? null));
    }

    public function storeOption(Request $request, Product $product, ProductOptionGroup $group)
    {
        $this->authorizeProduct($product);
        abort_unless((int) $group->product_id === (int) $product->id, 404);
        $option = new ProductOption(['product_option_group_id' => $group->id]);
        $this->fillOption($option, $this->validateOption($request));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('option', $beforeNotification, $option) : ChangeNotification::created('option', $option, ['price_delta','is_default','active']));
    }

    public function updateOption(Request $request, Product $product, ProductOption $option)
    {
        $this->authorizeProduct($product);
        abort_unless((int) $option->group->product_id === (int) $product->id, 404);
        $beforeNotification = ChangeNotification::snapshot($option);
        $this->fillOption($option, $this->validateOption($request));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('option', $beforeNotification, $option) : ChangeNotification::created('option', $option, ['price_delta','is_default','active']));
    }

    public function destroyOption(Product $product, ProductOption $option)
    {
        $this->authorizeProduct($product);
        abort_unless((int) $option->group->product_id === (int) $product->id, 404);
        $beforeNotification = ChangeNotification::snapshot($option);
        $option->delete();
        return back()->with(ChangeNotification::deleted('option', $option, $beforeNotification ?? null));
    }

    // Πρότυπο τύπου καταστήματος (φαγητό/καφές/...): δημιουργεί μόνο
    // όσες ομάδες/επιλογές λείπουν, ο ιδιοκτήτης τις επεξεργάζεται μετά.
    public function applyTemplate(Request $request, Product $product)
    {
        $this->authorizeProduct($product);
        $data = $request->validate([
            'template' => ['required', Rule::in(ShopTypeTemplates::KEYS)],
        ]);
        $created = ShopTypeTemplates::apply($product, $data['template']);
        return back()->with(ChangeNotification::payload(__('product_options.template_applied', [
            'groups' => $created['groups_created'],
            'options' => $created['options_created'],
        ])));
    }

    // Ιδιοκτησία μέσω εταιρείας του προϊόντος (company.user_id)· αν το
    // προϊόν δεν έχει εταιρεία, μέσω product.user_id. Admin/Super πάντα.
    private function authorizeProduct(Product $product): void
    {
        $this->authorizeOwnership($product->company?->user_id ?? $product->user_id);
    }

    private function validateGroup(Request $request): array
    {
        $data = $request->validate([
            'title_el' => 'nullable|string|max:255|required_without:title_en',
            'title_en' => 'nullable|string|max:255|required_without:title_el',
            'selection_type' => ['required', Rule::in([
                ProductOptionGroup::TYPE_SINGLE, ProductOptionGroup::TYPE_MULTIPLE,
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
        if ($data['selection_type'] === ProductOptionGroup::TYPE_SINGLE) {
            // Radio: το πολύ μία επιλογή, ό,τι κι αν έστειλε η φόρμα.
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

    private function validateOption(Request $request): array
    {
        return $request->validate([
            'title_el' => 'nullable|string|max:255|required_without:title_en',
            'title_en' => 'nullable|string|max:255|required_without:title_el',
            // Αρνητικό επιτρέπεται (π.χ. μικρότερο μέγεθος φθηνότερα).
            'price_delta' => 'nullable|numeric|min:-10000|max:10000',
            'is_default' => 'nullable|boolean',
            'active' => 'nullable|boolean',
            'sort_order' => 'nullable|integer|min:-1000|max:1000',
        ]);
    }

    private function fillGroup(ProductOptionGroup $group, array $data): void
    {
        $group->fill([
            'selection_type' => $data['selection_type'],
            'is_required' => !empty($data['is_required']),
            'min_select' => $data['min_select'],
            'max_select' => $data['max_select'] ?? null,
            'active' => !isset($data['active']) || (bool) $data['active'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $this->fillTitles($group, $data);
        $group->save();
    }

    private function fillOption(ProductOption $option, array $data): void
    {
        $option->fill([
            'price_delta' => round((float) ($data['price_delta'] ?? 0), 2),
            'is_default' => !empty($data['is_default']),
            'active' => !isset($data['active']) || (bool) $data['active'],
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        $this->fillTitles($option, $data);
        $option->save();
    }

    // Τίτλοι el/en· όποια γλώσσα λείπει τη συμπληρώνει η αυτόματη μετάφραση.
    private function fillTitles($model, array $data): void
    {
        foreach (['el', 'en'] as $locale) {
            if (!empty($data['title_' . $locale])) {
                $model->translateOrNew($locale)->title = $data['title_' . $locale];
            }
        }
    }
}
