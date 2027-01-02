<div>
    <p class="help-block">{{ __('product_options.no_reload_help') }}</p>

    <div class="box">
        <div class="box-header with-border">
            <h3 class="box-title">{{ __('product_options.templates') }}</h3>
        </div>
        <div class="box-body">
            <p>{{ __('product_options.templates_help') }}</p>
            @foreach($templates as $template)
            <button type="button" class="btn btn-info" style="margin:0 6px 6px 0"
                    wire:click="applyTemplate('{{ $template }}')"
                    wire:loading.attr="disabled" wire:target="applyTemplate('{{ $template }}')">
                {{ __('product_options.template_' . $template) }}
            </button>
            @endforeach
            @error('template')<span class="text-danger">{{ $message }}</span>@enderror
        </div>
    </div>

    @include('livewire.partials.option-groups-list', ['groups' => $groups])
</div>
