<?php

namespace App\Http\Livewire;

use App\Models\Attribute;
use App\Models\Product;
use App\Models\ProductType;
use App\Services\CategoryOptionTemplates;
use Livewire\Component;

/**
 * Κατηγορία μενού προϊόντος (Admin + Owner ίδια): αλλαγή κατηγορίας
 * αλλάζει χωρίς reload τα πραγματικά Attribute χαρακτηριστικά και την
 * προεπισκόπηση προτύπου κατηγορίας. Το κουμπί προσθήκης ανοίγει πεδίο
 * τιμής χαρακτηριστικού μόνο για το συγκεκριμένο προϊόν.
 */
class CategoryField extends Component
{
    public $productTypes;
    public $attributes;
    public $productType;
    public $productId;
    public $attr;
    public array $inputs = [];
    public array $attribute_arr = [];
    public $attribute_values = [];
    public array $templateGroups = [];
    public $canCreateAttribute = false;
    public $createAttributeUrl = null;

    public function mount($productType = null, $productId = null)
    {
        $this->productTypes = ProductType::withTranslation()->get();
        $this->productId = $productId ? (int) $productId : null;
        $this->productType = $productType ?: old('product_type');

        $user = auth()->user();
        $this->canCreateAttribute = (bool) ($user && $user->hasAnyRole(['Super-Admin', 'Admin', 'Company/Products Owner']));
        if ($this->canCreateAttribute) {
            $routeName = request()->route()?->getName() ?? '';
            $this->createAttributeUrl = route(
                str_starts_with($routeName, 'admin.')
                    ? 'admin.attributes.create'
                    : 'owner.attributes.create'
            );
        }

        $this->loadDependent();
        $this->preloadValues();
    }

    public function add()
    {
        $attributeId = (int) $this->attr;
        if (!$attributeId || in_array($attributeId, $this->attribute_arr, true)) {
            return;
        }
        if (!$this->attributes->contains('id', $attributeId)) {
            return;
        }
        $this->inputs[] = $attributeId;
        $this->attribute_arr[] = $attributeId;
        $this->attribute_values[$attributeId] = $this->attribute_values[$attributeId] ?? '';
        $this->attr = null;
    }

    public function remove($attributeId)
    {
        $attributeId = (int) $attributeId;
        $this->inputs = array_values(array_filter(
            $this->inputs,
            fn ($id) => (int) $id !== $attributeId
        ));
        $this->attribute_arr = array_values(array_filter(
            $this->attribute_arr,
            fn ($id) => (int) $id !== $attributeId
        ));
        unset($this->attribute_values[$attributeId]);
    }

    public function updatedProductType($value)
    {
        $this->attr = null;
        $this->inputs = [];
        $this->attribute_arr = [];
        $this->attribute_values = [];
        $this->loadDependent();
    }

    private function preloadValues(): void
    {
        $oldValues = old('attributevalue');
        if (is_array($oldValues)) {
            foreach ($oldValues as $attributeId => $value) {
                $attributeId = (int) $attributeId;
                if ($this->attributes->contains('id', $attributeId)) {
                    $this->inputs[] = $attributeId;
                    $this->attribute_arr[] = $attributeId;
                    $this->attribute_values[$attributeId] = $value;
                }
            }
            return;
        }

        if (!$this->productId) {
            return;
        }
        $product = Product::with('attributes', 'company')->find($this->productId);
        if (!$product) {
            return;
        }
        $user = auth()->user();
        if (!$user || (!$user->hasAnyRole(['Super-Admin', 'Admin'])
            && (int) ($product->company?->user_id ?? $product->user_id) !== (int) $user->id)) {
            return;
        }
        if (!$this->productType && $product->product_type) {
            $this->productType = $product->product_type;
            $this->loadDependent();
        }
        foreach ($product->attributes as $attribute) {
            if ((int) $attribute->product_type_id !== (int) $this->productType
                || !$this->attributes->contains('id', (int) $attribute->id)) {
                continue;
            }
            $this->inputs[] = (int) $attribute->id;
            $this->attribute_arr[] = (int) $attribute->id;
            $this->attribute_values[(int) $attribute->id] = $attribute->pivot->value;
        }
    }

    private function loadDependent(): void
    {
        $this->attributes = $this->productType
            ? Attribute::visibleTo(auth()->user())->withTranslation()
                ->where('product_type_id', $this->productType)
                ->orderBy('id')
                ->get()
            : collect();
        $this->templateGroups = [];
        if ($this->productType) {
            $type = ProductType::with([
                'optionTemplateGroups.translations',
                'optionTemplateGroups.options.translations',
            ])->find($this->productType);
            if ($type) {
                $preview = CategoryOptionTemplates::previewData(collect([$type]));
                $this->templateGroups = $preview[$type->id] ?? [];
            }
        }
    }

    public function render()
    {
        return view('livewire.category-field');
    }
}
