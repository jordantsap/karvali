{{-- Existing groups/options + add forms, shared by both Livewire managers. --}}
@forelse($groups as $group)
<div class="box" wire:key="option-group-{{ $group->id }}">
    <div class="box-header with-border">
        <h3 class="box-title">{{ $group->title }}
            <small>({{ $group->selection_type === 'single' ? __('product_options.type_single') : __('product_options.type_multiple') }}{{ $group->is_required ? ' · ' . __('product_options.required') : '' }})</small>
        </h3>
    </div>
    <div class="box-body">
        @include('livewire.partials.option-group-form', ['prefix' => 'groupForms.' . $group->id])
        <button type="button" class="btn btn-primary"
                wire:click="updateGroup({{ $group->id }})"
                wire:loading.attr="disabled" wire:target="updateGroup({{ $group->id }})">
            {{ __('product_options.save') }}</button>
        <button type="button" class="btn btn-danger pull-right"
                wire:click="deleteGroup({{ $group->id }})"
                wire:loading.attr="disabled" wire:target="deleteGroup({{ $group->id }})"
                onclick="return confirm(@js(__('product_options.delete_confirm')))">
            {{ __('product_options.delete') }}</button>

        <hr>
        @forelse($group->options as $option)
        <div class="form-inline" style="margin-bottom:8px" wire:key="option-{{ $option->id }}">
            @include('livewire.partials.option-form', ['prefix' => 'optionForms.' . $option->id])
            <button type="button" class="btn btn-primary btn-sm"
                    wire:click="updateOption({{ $option->id }})"
                    wire:loading.attr="disabled" wire:target="updateOption({{ $option->id }})">
                {{ __('product_options.save') }}</button>
            <button type="button" class="btn btn-danger btn-sm pull-right"
                    wire:click="deleteOption({{ $option->id }})"
                    wire:loading.attr="disabled" wire:target="deleteOption({{ $option->id }})"
                    onclick="return confirm(@js(__('product_options.delete_confirm')))">
                {{ __('product_options.delete') }}</button>
            <div class="clearfix"></div>
        </div>
        @empty
        <p>{{ __('product_options.no_options') }}</p>
        @endforelse

        <h4>{{ __('product_options.add_option') }}</h4>
        <div class="form-inline">
            @include('livewire.partials.option-form', ['prefix' => 'newOptions.' . $group->id])
            <button type="button" class="btn btn-success btn-sm"
                    wire:click="addOption({{ $group->id }})"
                    wire:loading.attr="disabled" wire:target="addOption({{ $group->id }})">
                {{ __('product_options.add_option') }}</button>
        </div>
    </div>
</div>
@empty
<div class="alert alert-info">{{ __('product_options.no_groups') }}</div>
@endforelse

<div class="box">
    <div class="box-header with-border">
        <h3 class="box-title">{{ __('product_options.add_group') }}</h3>
    </div>
    <div class="box-body">
        @include('livewire.partials.option-group-form', ['prefix' => 'newGroup'])
        <button type="button" class="btn btn-success"
                wire:click="addGroup"
                wire:loading.attr="disabled" wire:target="addGroup">
            {{ __('product_options.add_group') }}</button>
    </div>
</div>
