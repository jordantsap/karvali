<?php

namespace App\Http\Livewire;

use App\Http\Livewire\Concerns\ManagesOptionForms;
use App\Models\ProductType;
use App\Models\ProductTypeOption;
use App\Models\ProductTypeOptionGroup;
use App\Services\ChangeNotification;
use App\Services\ProductOptionManagerService;
use Livewire\Component;

/**
 * Category order-question template groups/options without browser
 * reload (Livewire 2). Super-Admin/Admin only, checked on every action.
 */
class CategoryOptionTemplateManager extends Component
{
    use ManagesOptionForms;

    public int $productTypeId;

    public function mount(int $productTypeId): void
    {
        $this->productTypeId = $productTypeId;
        $productType = $this->authorizeAdmin();
        $this->initializeOptionForms($this->loadGroups($productType));
    }

    public function addGroup(): void
    {
        $productType = $this->authorizeAdmin();
        $data = $this->validateGroupForm($this->newGroup, 'newGroup');
        $group = new ProductTypeOptionGroup(['product_type_id' => $productType->id]);
        app(ProductOptionManagerService::class)->fillGroup($group, $data);
        $this->newGroup = $this->defaultGroupForm();
        $this->refreshOptionForms($this->loadGroups($productType));
        $this->groupForms[$group->id] = $this->groupFormFromModel($group->fresh('translations'));
        $this->emitExactToast(ChangeNotification::created('template_group', $group,
            ['selection_type', 'is_required', 'min_select', 'max_select', 'active']));
    }

    public function updateGroup(int $groupId): void
    {
        $productType = $this->authorizeAdmin();
        $group = $this->findGroup($productType, $groupId);
        $data = $this->validateGroupForm($this->groupForms[$groupId] ?? [], 'groupForms.' . $groupId);
        $before = ChangeNotification::snapshot($group);
        app(ProductOptionManagerService::class)->fillGroup($group, $data);
        $this->groupForms[$groupId] = $this->groupFormFromModel($group->fresh('translations'));
        $this->emitExactToast(ChangeNotification::updated('template_group', $before, $group));
    }

    public function deleteGroup(int $groupId): void
    {
        $productType = $this->authorizeAdmin();
        $group = $this->findGroup($productType, $groupId);
        $before = ChangeNotification::snapshot($group);
        $group->delete();
        $this->refreshOptionForms($this->loadGroups($productType));
        $this->emitExactToast(ChangeNotification::deleted('template_group', $group, $before));
    }

    public function addOption(int $groupId): void
    {
        $productType = $this->authorizeAdmin();
        $group = $this->findGroup($productType, $groupId);
        $data = $this->validateOptionForm($this->newOptions[$groupId] ?? [], 'newOptions.' . $groupId);
        $option = new ProductTypeOption(['product_type_option_group_id' => $group->id]);
        app(ProductOptionManagerService::class)->fillOption($option, $data);
        $this->newOptions[$groupId] = $this->defaultOptionForm();
        $this->refreshOptionForms($this->loadGroups($productType));
        $this->optionForms[$option->id] = $this->optionFormFromModel($option->fresh('translations'));
        $this->emitExactToast(ChangeNotification::created('template_option', $option,
            ['price_delta', 'is_default', 'active']));
    }

    public function updateOption(int $optionId): void
    {
        $productType = $this->authorizeAdmin();
        $option = $this->findOption($productType, $optionId);
        $data = $this->validateOptionForm($this->optionForms[$optionId] ?? [], 'optionForms.' . $optionId);
        $before = ChangeNotification::snapshot($option);
        app(ProductOptionManagerService::class)->fillOption($option, $data);
        $this->optionForms[$optionId] = $this->optionFormFromModel($option->fresh('translations'));
        $this->emitExactToast(ChangeNotification::updated('template_option', $before, $option));
    }

    public function deleteOption(int $optionId): void
    {
        $productType = $this->authorizeAdmin();
        $option = $this->findOption($productType, $optionId);
        $before = ChangeNotification::snapshot($option);
        $option->delete();
        $this->refreshOptionForms($this->loadGroups($productType));
        $this->emitExactToast(ChangeNotification::deleted('template_option', $option, $before));
    }

    public function render()
    {
        $productType = $this->authorizeAdmin();

        return view('livewire.category-option-template-manager', [
            'productType' => $productType,
            'groups' => $this->loadGroups($productType),
        ]);
    }

    private function loadGroups(ProductType $productType)
    {
        return $productType->optionTemplateGroups()
            ->with(['translations', 'options.translations'])->get();
    }

    private function findGroup(ProductType $productType, int $groupId): ProductTypeOptionGroup
    {
        return ProductTypeOptionGroup::where('product_type_id', $productType->id)
            ->with('translations')->findOrFail($groupId);
    }

    private function findOption(ProductType $productType, int $optionId): ProductTypeOption
    {
        return ProductTypeOption::whereHas('group',
                fn ($q) => $q->where('product_type_id', $productType->id))
            ->with('translations')->findOrFail($optionId);
    }

    private function authorizeAdmin(): ProductType
    {
        $user = auth()->user();
        abort_unless($user && $user->hasAnyRole(['Super-Admin', 'Admin']), 403);

        return ProductType::with('translations')->findOrFail($this->productTypeId);
    }
}
