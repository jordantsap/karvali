<?php

namespace App\Http\Livewire;

use App\Models\CompanyType;
use App\Services\ShopTypeTemplates;
use Livewire\Component;

/**
 * Τύπος καταστήματος + πρότυπο μενού (Admin + Owner ίδια): αλλαγή
 * προτύπου δείχνει χωρίς reload τις ομάδες επιλογών που θα προταθούν
 * στα προϊόντα. Δεν εφαρμόζει τίποτα μόνο του σε υπάρχοντα προϊόντα.
 */
class ShopTypeField extends Component
{
    public $companyTypes;
    public $companyType;
    public $menuTemplate;
    public array $templates = ShopTypeTemplates::KEYS;
    public array $templateGroups = [];

    public function mount($companyType = null, $menuTemplate = null)
    {
        $this->companyTypes = CompanyType::withTranslation()->get();
        $this->companyType = $companyType ?: old('company_type');
        $this->menuTemplate = $menuTemplate ?: old('menu_template');
        $this->loadPreview();
    }

    public function updatedMenuTemplate($value)
    {
        $this->loadPreview();
    }

    private function loadPreview(): void
    {
        $definition = ShopTypeTemplates::definitions()[$this->menuTemplate] ?? [];
        $locale = app()->getLocale() === 'en' ? 'en' : 'el';
        $this->templateGroups = collect($definition)->map(fn ($group) => [
            'title' => $group['title_' . $locale],
            'is_required' => $group['is_required'],
            'options' => collect($group['options'])->pluck('title_' . $locale)->all(),
        ])->all();
    }

    public function render()
    {
        return view('livewire.shop-type-field');
    }
}
