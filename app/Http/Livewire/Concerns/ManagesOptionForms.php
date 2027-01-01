<?php

namespace App\Http\Livewire\Concerns;

use App\Services\ProductOptionManagerService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Form state shared by the product-options and category-template
 * Livewire managers. Existing rows are keyed by model id so one row can
 * be edited without touching the others; no browser reload is needed.
 */
trait ManagesOptionForms
{
    public array $groupForms = [];
    public array $optionForms = [];
    public array $newGroup = [];
    public array $newOptions = [];

    protected function initializeOptionForms(Collection $groups): void
    {
        $this->newGroup = $this->defaultGroupForm();
        $this->refreshOptionForms($groups, false);
    }

    protected function refreshOptionForms(Collection $groups, bool $preserve = true): void
    {
        $groupForms = [];
        $optionForms = [];
        $newOptions = [];

        foreach ($groups as $group) {
            $groupForms[$group->id] = $preserve && isset($this->groupForms[$group->id])
                ? $this->groupForms[$group->id]
                : $this->groupFormFromModel($group);
            $newOptions[$group->id] = $preserve && isset($this->newOptions[$group->id])
                ? $this->newOptions[$group->id]
                : $this->defaultOptionForm();

            foreach ($group->options as $option) {
                $optionForms[$option->id] = $preserve && isset($this->optionForms[$option->id])
                    ? $this->optionForms[$option->id]
                    : $this->optionFormFromModel($option);
            }
        }

        $this->groupForms = $groupForms;
        $this->optionForms = $optionForms;
        $this->newOptions = $newOptions;
    }

    protected function defaultGroupForm(): array
    {
        return [
            'title_el' => '', 'title_en' => '',
            'selection_type' => 'multiple', 'is_required' => false,
            'min_select' => 0, 'max_select' => null,
            'active' => true, 'sort_order' => 0,
        ];
    }

    protected function defaultOptionForm(): array
    {
        return [
            'title_el' => '', 'title_en' => '', 'price_delta' => '0.00',
            'is_default' => false, 'active' => true, 'sort_order' => 0,
        ];
    }

    protected function groupFormFromModel($group): array
    {
        return [
            'title_el' => $group->translate('el', false)?->title ?? '',
            'title_en' => $group->translate('en', false)?->title ?? '',
            'selection_type' => $group->selection_type,
            'is_required' => (bool) $group->is_required,
            'min_select' => (int) $group->min_select,
            'max_select' => $group->max_select,
            'active' => (bool) $group->active,
            'sort_order' => (int) $group->sort_order,
        ];
    }

    protected function optionFormFromModel($option): array
    {
        return [
            'title_el' => $option->translate('el', false)?->title ?? '',
            'title_en' => $option->translate('en', false)?->title ?? '',
            'price_delta' => number_format((float) $option->price_delta, 2, '.', ''),
            'is_default' => (bool) $option->is_default,
            'active' => (bool) $option->active,
            'sort_order' => (int) $option->sort_order,
        ];
    }

    protected function validateGroupForm(array $form, string $prefix): array
    {
        try {
            return app(ProductOptionManagerService::class)->validateGroup($form);
        } catch (ValidationException $e) {
            throw $this->prefixValidationErrors($e, $prefix);
        }
    }

    protected function validateOptionForm(array $form, string $prefix): array
    {
        try {
            return app(ProductOptionManagerService::class)->validateOption($form);
        } catch (ValidationException $e) {
            throw $this->prefixValidationErrors($e, $prefix);
        }
    }

    private function prefixValidationErrors(ValidationException $e, string $prefix): ValidationException
    {
        $messages = [];
        foreach ($e->errors() as $key => $errors) {
            $messages[$prefix . '.' . $key] = $errors;
        }

        return ValidationException::withMessages($messages);
    }

    /** Exact-change payload -> centered toast in the dashboard layout. */
    protected function emitExactToast(array $payload): void
    {
        $this->dispatchBrowserEvent('karvali-toast', [
            'message' => $payload['message'] ?? '',
            'type' => $payload['alert-type'] ?? 'success',
        ]);
    }
}
