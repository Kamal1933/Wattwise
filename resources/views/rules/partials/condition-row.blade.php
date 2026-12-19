@php
    $prefix = "conditions[{$index}]";
    $errorPrefix = "conditions.{$index}";
@endphp
<div class="grid grid-cols-2 gap-3 rounded-xl border border-slate-200 p-3 md:grid-cols-[5rem_minmax(0,2fr)_minmax(0,1.4fr)_minmax(0,1.4fr)_2.5rem] md:items-start md:border-0 md:p-0" data-condition-row>
    <div>
        <label class="field-label md:sr-only" for="cond-{{ $index }}-group">Kelompok</label>
        <input id="cond-{{ $index }}-group" name="{{ $prefix }}[condition_group]" type="number" min="1" max="50" class="field-input text-center" value="{{ $condition['condition_group'] ?? 1 }}" data-condition-group>
    </div>
    <div class="col-span-2 md:col-span-1 md:order-none">
        <label class="field-label md:sr-only" for="cond-{{ $index }}-param">Parameter</label>
        <input id="cond-{{ $index }}-param" name="{{ $prefix }}[parameter_name]" type="text" list="rule-parameters" class="field-input font-mono" value="{{ $condition['parameter_name'] ?? '' }}" placeholder="daily_hours" autocomplete="off">
        @error("{$errorPrefix}.parameter_name") <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
    </div>
    <div>
        <label class="field-label md:sr-only" for="cond-{{ $index }}-op">Operator</label>
        <select id="cond-{{ $index }}-op" name="{{ $prefix }}[operator]" class="field-input">
            @foreach ($operators as $value => $label)
                <option value="{{ $value }}" @selected(($condition['operator'] ?? '>=') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-span-2 md:col-span-1">
        <label class="field-label md:sr-only" for="cond-{{ $index }}-value">Nilai pembanding</label>
        <input id="cond-{{ $index }}-value" name="{{ $prefix }}[comparison_value]" type="text" list="rule-values" class="field-input font-mono" value="{{ $condition['comparison_value'] ?? '' }}" placeholder="8" autocomplete="off">
        @error("{$errorPrefix}.comparison_value") <p class="mt-1 text-xs text-red-700">{{ $message }}</p> @enderror
    </div>
    <div class="col-span-2 flex justify-end md:col-span-1">
        <button type="button" class="btn-ghost px-2 text-red-700 hover:bg-red-50" data-remove-condition title="Hapus kondisi">
            <x-icon name="trash" class="size-4" />
            <span class="md:sr-only">Hapus kondisi</span>
        </button>
    </div>
</div>
