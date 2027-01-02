<?php

namespace App\Http\Livewire;

use App\Models\Field;
use App\Models\ProductType;
use App\Services\CategoryOptionTemplates;
use Livewire\Component;

/**
 * Κατηγορία μενού προϊόντος (Admin + Owner ίδια): αλλαγή κατηγορίας
 * αλλάζει χωρίς reload attributes και προεπισκόπηση προτύπου κατηγορίας.
 */
class CategoryField extends Component
{
    public $productTypes;
    public $attributes;
    public $productType;
    public $attr;
    public array $inputs = [];
    public array $attribute_arr = [];
    public $attribute_values = [];
    public array $templateGroups = [];

    public function mount($productType = null)
    {
        $this->productTypes = ProductType::withTranslation()->get();
        $this->productType = $productType ?: old('product_type');
        $this->loadDependent();
    }

    public function add()
    {
        if ($this->attr && !in_array($this->attr, $this->attribute_arr)) {
            $this->inputs[] = $this->attr;
            $this->attribute_arr[] = $this->attr;
        }
    }

    public function updatedProductType($value)
    {
        $this->attr = null;
        $this->inputs = [];
        $this->attribute_arr = [];
        $this->attribute_values = [];
        $this->loadDependent();
    }

    private function loadDependent(): void
    {
        $this->attributes = $this->productType
            ? Field::where('product_type_id', $this->productType)->get()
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
