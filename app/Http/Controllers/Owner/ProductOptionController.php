<?php

namespace App\Http\Controllers\Owner;

use App\Services\ChangeNotification;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Services\ProductOptionManagerService;
use App\Services\ShopTypeTemplates;

/**
 * Διαχείριση επιλογών προϊόντος (ομάδες + επιλογές) από τον ιδιοκτήτη
 * της εταιρείας του προϊόντος. Οι ίδιες ενέργειες εξυπηρετούν και το
 * Admin/Super-Admin δεν επεξεργάζονται επιλογές προϊόντων άλλων.
 */
class ProductOptionController extends Controller
{
    public function __construct()
    {
        $this->middleware('role:Company/Products Owner');
    }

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
        app(ProductOptionManagerService::class)->fillGroup($group, app(ProductOptionManagerService::class)->validateGroup($request->all()));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('option_group', $beforeNotification, $group) : ChangeNotification::created('option_group', $group, ['selection_type','is_required','min_select','max_select','active']));
    }

    public function updateGroup(Request $request, Product $product, ProductOptionGroup $group)
    {
        $this->authorizeProduct($product);
        abort_unless((int) $group->product_id === (int) $product->id, 404);
        $beforeNotification = ChangeNotification::snapshot($group);
        app(ProductOptionManagerService::class)->fillGroup($group, app(ProductOptionManagerService::class)->validateGroup($request->all()));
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
        app(ProductOptionManagerService::class)->fillOption($option, app(ProductOptionManagerService::class)->validateOption($request->all()));
        return back()->with(isset($beforeNotification) ? ChangeNotification::updated('option', $beforeNotification, $option) : ChangeNotification::created('option', $option, ['price_delta','is_default','active']));
    }

    public function updateOption(Request $request, Product $product, ProductOption $option)
    {
        $this->authorizeProduct($product);
        abort_unless((int) $option->group->product_id === (int) $product->id, 404);
        $beforeNotification = ChangeNotification::snapshot($option);
        app(ProductOptionManagerService::class)->fillOption($option, app(ProductOptionManagerService::class)->validateOption($request->all()));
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
    // προϊόν δεν έχει εταιρεία, μέσω product.user_id. Μόνο ιδιοκτήτης.
    private function authorizeProduct(Product $product): void
    {
        $this->authorizeOwnership($product->company?->user_id ?? $product->user_id);
    }

}
