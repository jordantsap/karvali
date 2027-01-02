<?php

namespace App\Http\Livewire;

use App\Http\Livewire\Concerns\ManagesOptionForms;
use App\Models\Membership;
use App\Models\Product;
use App\Models\ProductOption;
use App\Models\ProductOptionGroup;
use App\Services\ChangeNotification;
use App\Services\ProductOptionManagerService;
use App\Services\ShopTypeTemplates;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

/**
 * Product option groups/options without browser reload (Livewire 2).
 * Every action re-checks ownership, verified email and, for owners,
 * active membership, because Livewire actions do not pass through the
 * owner route middleware again.
 */
class ProductOptionsManager extends Component
{
    use ManagesOptionForms;

    public int $productId;

    public function mount(int $productId): void
    {
        $this->productId = $productId;
        $product = $this->authorizeProduct();
        $this->initializeOptionForms($this->loadGroups($product));
    }

    public function addGroup(): void
    {
        $product = $this->authorizeProduct();
        $data = $this->validateGroupForm($this->newGroup, 'newGroup');
        $group = new ProductOptionGroup(['product_id' => $product->id]);
        app(ProductOptionManagerService::class)->fillGroup($group, $data);
        $this->newGroup = $this->defaultGroupForm();
        $this->refreshOptionForms($this->loadGroups($product));
        // Show the saved row exactly as stored, not the typed draft.
        $this->groupForms[$group->id] = $this->groupFormFromModel($group->fresh('translations'));
        $this->emitExactToast(ChangeNotification::created('option_group', $group,
            ['selection_type', 'is_required', 'min_select', 'max_select', 'active']));
    }

    public function updateGroup(int $groupId): void
    {
        $product = $this->authorizeProduct();
        $group = $this->findGroup($product, $groupId);
        $data = $this->validateGroupForm($this->groupForms[$groupId] ?? [], 'groupForms.' . $groupId);
        $before = ChangeNotification::snapshot($group);
        app(ProductOptionManagerService::class)->fillGroup($group, $data);
        $this->groupForms[$groupId] = $this->groupFormFromModel($group->fresh('translations'));
        $this->emitExactToast(ChangeNotification::updated('option_group', $before, $group));
    }

    public function deleteGroup(int $groupId): void
    {
        $product = $this->authorizeProduct();
        $group = $this->findGroup($product, $groupId);
        $before = ChangeNotification::snapshot($group);
        $group->delete();
        $this->refreshOptionForms($this->loadGroups($product));
        $this->emitExactToast(ChangeNotification::deleted('option_group', $group, $before));
    }

    public function addOption(int $groupId): void
    {
        $product = $this->authorizeProduct();
        $group = $this->findGroup($product, $groupId);
        $data = $this->validateOptionForm($this->newOptions[$groupId] ?? [], 'newOptions.' . $groupId);
        $option = new ProductOption(['product_option_group_id' => $group->id]);
        app(ProductOptionManagerService::class)->fillOption($option, $data);
        $this->newOptions[$groupId] = $this->defaultOptionForm();
        $this->refreshOptionForms($this->loadGroups($product));
        $this->optionForms[$option->id] = $this->optionFormFromModel($option->fresh('translations'));
        $this->emitExactToast(ChangeNotification::created('option', $option,
            ['price_delta', 'is_default', 'active']));
    }

    public function updateOption(int $optionId): void
    {
        $product = $this->authorizeProduct();
        $option = $this->findOption($product, $optionId);
        $data = $this->validateOptionForm($this->optionForms[$optionId] ?? [], 'optionForms.' . $optionId);
        $before = ChangeNotification::snapshot($option);
        app(ProductOptionManagerService::class)->fillOption($option, $data);
        $this->optionForms[$optionId] = $this->optionFormFromModel($option->fresh('translations'));
        $this->emitExactToast(ChangeNotification::updated('option', $before, $option));
    }

    public function deleteOption(int $optionId): void
    {
        $product = $this->authorizeProduct();
        $option = $this->findOption($product, $optionId);
        $before = ChangeNotification::snapshot($option);
        $option->delete();
        $this->refreshOptionForms($this->loadGroups($product));
        $this->emitExactToast(ChangeNotification::deleted('option', $option, $before));
    }

    public function applyTemplate(string $template): void
    {
        $product = $this->authorizeProduct();
        if (!in_array($template, ShopTypeTemplates::KEYS, true)) {
            throw ValidationException::withMessages([
                'template' => __('product_options.template_invalid'),
            ]);
        }
        $created = ShopTypeTemplates::apply($product, $template);
        $this->refreshOptionForms($this->loadGroups($product), false);
        $this->emitExactToast(ChangeNotification::payload(
            __('product_options.template_applied', [
                'groups' => $created['groups_created'],
                'options' => $created['options_created'],
            ]),
            ($created['groups_created'] + $created['options_created']) > 0 ? 'success' : 'info'
        ));
    }

    public function render()
    {
        $product = $this->authorizeProduct();

        return view('livewire.product-options-manager', [
            'product' => $product,
            'groups' => $this->loadGroups($product),
            'templates' => ShopTypeTemplates::KEYS,
        ]);
    }

    private function loadGroups(Product $product)
    {
        return $product->optionGroups()
            ->with(['translations', 'options.translations'])->get();
    }

    private function findGroup(Product $product, int $groupId): ProductOptionGroup
    {
        return ProductOptionGroup::where('product_id', $product->id)
            ->with('translations')->findOrFail($groupId);
    }

    private function findOption(Product $product, int $optionId): ProductOption
    {
        return ProductOption::whereHas('group', fn ($q) => $q->where('product_id', $product->id))
            ->with('translations')->findOrFail($optionId);
    }

    private function authorizeProduct(): Product
    {
        $user = auth()->user();
        abort_unless($user, 403);
        $product = Product::with('company')->findOrFail($this->productId);
        abort_unless($user->hasRole('Company/Products Owner'), 403, __('panel.owner_item_forbidden'));
        $ownerId = $product->company?->user_id ?? $product->user_id;
        abort_unless((int) $ownerId === (int) $user->id, 403);
        abort_unless($user->email_verified_at, 403);
        $membership = Membership::where('user_id', $user->id)
            ->orderByDesc('end_date')->first();
        $active = $membership
            && strtolower((string) $membership->status) === 'active'
            && $membership->end_date
            && Carbon::parse($membership->end_date)->endOfDay()->isFuture();
        abort_unless($active, 403);

        return $product;
    }
}
