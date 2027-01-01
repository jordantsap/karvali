{{-- Ερωτήσεις παραγγελίας (E1b): πρότυπο κατηγορίας + custom ομάδες.
     $categoryTemplates: product_type_id => ομάδες, από
     CategoryOptionTemplates::previewData(). Το πρότυπο αντιγράφεται
     στο προϊόν κατά τη δημιουργία, αν το checkbox είναι επιλεγμένο. --}}
<div class="box" id="order-questions-box">
    <div class="box-header with-border">
        <h3 class="box-title">{{ __('product_options.order_questions') }}</h3>
    </div>
    <div class="box-body">
        <p>{{ __('product_options.order_questions_help') }}</p>
        @if($errors->has('custom_groups'))
            <div class="alert alert-danger">{{ $errors->first('custom_groups') }}</div>
        @endif

        <input type="hidden" name="apply_category_template" value="0">
        <label>
            <input type="checkbox" name="apply_category_template" value="1"
                   @checked(old('apply_category_template', 1))>
            {{ __('product_options.apply_category_template') }}
        </label>
        <p class="help-block">{{ __('product_options.apply_category_template_help') }}</p>

        <h4>{{ __('product_options.template_preview') }}</h4>
        <div id="category-template-preview" class="well well-sm"></div>

        <h4>{{ __('product_options.custom_groups') }}</h4>
        <div id="custom-groups"></div>
        <button type="button" class="btn btn-info" id="add-custom-group">
            {{ __('product_options.add_custom_group') }}
        </button>
    </div>
</div>

@php
    $orderQuestionTemplates = $categoryTemplates ?? [];
    $orderQuestionLabels = [
        'no_template' => __('product_options.no_category_template'),
        'required' => __('product_options.required'),
        'optional' => __('product_options.optional'),
        'single' => __('product_options.type_single'),
        'multiple' => __('product_options.type_multiple'),
        'group_title_el' => __('product_options.group_title_el'),
        'group_title_en' => __('product_options.group_title_en'),
        'option_title_el' => __('product_options.option_title_el'),
        'option_title_en' => __('product_options.option_title_en'),
        'selection_type' => __('product_options.selection_type'),
        'min_select' => __('product_options.min_select'),
        'max_select' => __('product_options.max_select'),
        'price_delta' => __('product_options.price_delta'),
        'is_required' => __('product_options.is_required'),
        'is_default' => __('product_options.is_default'),
        'add_option' => __('product_options.add_custom_option'),
        'remove' => __('product_options.remove'),
    ];
@endphp
<script>
(function () {
    var templates = @json($orderQuestionTemplates);
    var labels = @json($orderQuestionLabels);
    var preview = document.getElementById('category-template-preview');
    var container = document.getElementById('custom-groups');
    if (!preview || !container) return;
    var groupIndex = 0;

    function esc(value) {
        return String(value == null ? '' : value)
            .replace(/&/g, '&amp;').replace(/</g, '&lt;')
            .replace(/>/g, '&gt;').replace(/"/g, '&quot;');
    }

    function renderPreview() {
        var select = document.getElementById('product_type');
        var groups = (select && templates[select.value]) || [];
        if (!groups.length) {
            preview.innerHTML = '<em>' + esc(labels.no_template) + '</em>';
            return;
        }
        preview.innerHTML = groups.map(function (group) {
            var options = group.options.map(function (option) {
                var price = Number(option.price_delta || 0);
                return esc(option.title) + (price ? ' (' + (price > 0 ? '+' : '')
                    + price.toFixed(2) + '€)' : '');
            }).join(', ');
            return '<div><strong>' + esc(group.title) + '</strong> <small>('
                + esc(group.selection_type === 'single' ? labels.single : labels.multiple)
                + ' · ' + esc(group.is_required ? labels.required : labels.optional)
                + ')</small><br>' + options + '</div>';
        }).join('<hr style="margin:6px 0">');
    }

    function optionRow(gi, oi) {
        var base = 'custom_groups[' + gi + '][options][' + oi + ']';
        return '<div class="row custom-option" style="margin-bottom:6px">'
            + '<div class="col-xs-3"><label>' + esc(labels.option_title_el) + '</label>'
            + '<input type="text" class="form-control" maxlength="255" name="' + base + '[title_el]"></div>'
            + '<div class="col-xs-3"><label>' + esc(labels.option_title_en) + '</label>'
            + '<input type="text" class="form-control" maxlength="255" name="' + base + '[title_en]"></div>'
            + '<div class="col-xs-2"><label>' + esc(labels.price_delta) + '</label>'
            + '<input type="number" step="0.01" class="form-control" name="' + base + '[price_delta]" value="0.00"></div>'
            + '<div class="col-xs-2"><label>&nbsp;</label><br>'
            + '<input type="hidden" name="' + base + '[is_default]" value="0">'
            + '<label><input type="checkbox" name="' + base + '[is_default]" value="1"> '
            + esc(labels.is_default) + '</label></div>'
            + '<div class="col-xs-2"><label>&nbsp;</label><br>'
            + '<button type="button" class="btn btn-danger btn-sm remove-custom-option">'
            + esc(labels.remove) + '</button></div></div>';
    }

    function addGroup() {
        var gi = groupIndex++;
        var base = 'custom_groups[' + gi + ']';
        var div = document.createElement('div');
        div.className = 'well well-sm custom-group';
        div.setAttribute('data-option-index', '1');
        div.innerHTML =
            '<div class="row">'
            + '<div class="col-xs-3"><label>' + esc(labels.group_title_el) + '</label>'
            + '<input type="text" class="form-control" maxlength="255" name="' + base + '[title_el]"></div>'
            + '<div class="col-xs-3"><label>' + esc(labels.group_title_en) + '</label>'
            + '<input type="text" class="form-control" maxlength="255" name="' + base + '[title_en]"></div>'
            + '<div class="col-xs-2"><label>' + esc(labels.selection_type) + '</label>'
            + '<select class="form-control" name="' + base + '[selection_type]">'
            + '<option value="single">' + esc(labels.single) + '</option>'
            + '<option value="multiple" selected>' + esc(labels.multiple) + '</option></select></div>'
            + '<div class="col-xs-1"><label>' + esc(labels.min_select) + '</label>'
            + '<input type="number" min="0" max="50" class="form-control" name="' + base + '[min_select]" value="0"></div>'
            + '<div class="col-xs-1"><label>' + esc(labels.max_select) + '</label>'
            + '<input type="number" min="1" max="50" class="form-control" name="' + base + '[max_select]"></div>'
            + '<div class="col-xs-2"><label>&nbsp;</label><br>'
            + '<input type="hidden" name="' + base + '[is_required]" value="0">'
            + '<label><input type="checkbox" name="' + base + '[is_required]" value="1"> '
            + esc(labels.is_required) + '</label></div></div>'
            + '<div class="custom-options">' + optionRow(gi, 0) + '</div>'
            + '<button type="button" class="btn btn-default btn-sm add-custom-option" data-group="' + gi + '">'
            + esc(labels.add_option) + '</button> '
            + '<button type="button" class="btn btn-danger btn-sm remove-custom-group">'
            + esc(labels.remove) + '</button>';
        container.appendChild(div);
    }

    document.getElementById('add-custom-group').addEventListener('click', addGroup);
    container.addEventListener('click', function (event) {
        var add = event.target.closest('.add-custom-option');
        if (add) {
            var group = add.closest('.custom-group');
            var oi = parseInt(group.getAttribute('data-option-index'), 10);
            group.setAttribute('data-option-index', String(oi + 1));
            group.querySelector('.custom-options').insertAdjacentHTML(
                'beforeend', optionRow(add.getAttribute('data-group'), oi));
            return;
        }
        if (event.target.closest('.remove-custom-option')) {
            event.target.closest('.custom-option').remove();
            return;
        }
        if (event.target.closest('.remove-custom-group')) {
            event.target.closest('.custom-group').remove();
        }
    });

    document.addEventListener('change', function (event) {
        if (event.target && event.target.id === 'product_type') renderPreview();
    });
    renderPreview();
})();
</script>
