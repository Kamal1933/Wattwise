{{-- $mode: 'create' | 'edit' --}}
@php
    $dialogId = $mode === 'create' ? 'dialog-add-tariff' : 'dialog-edit-tariff';
    $p = $mode === 'create' ? 'add-tariff' : 'edit-tariff';
    $useOld = old('_dialog') === $dialogId;
    $editId = $mode === 'edit' && $useOld ? old('_edit_id') : null;
    $template = route('admin.tariffs.update', ['tariff' => '__ID__']);
    $action = $mode === 'create' ? route('admin.tariffs.store') : ($editId ? str_replace('__ID__', $editId, $template) : '#');
@endphp
<form method="POST" action="{{ $action }}" @if ($mode === 'edit') data-action-template="{{ $template }}" @endif class="space-y-4 px-6 py-5">
    @csrf
    @if ($mode === 'edit')
        @method('PUT')
        <input type="hidden" name="_edit_id" value="{{ $editId }}">
    @endif
    <input type="hidden" name="_dialog" value="{{ $dialogId }}">
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="{{ $p }}-code" class="field-label">Kode tarif</label>
            <input id="{{ $p }}-code" name="code" type="text" required maxlength="50" class="field-input font-mono" placeholder="R-1/TR-1300" value="{{ $useOld ? old('code') : '' }}">
        </div>
        <div>
            <label for="{{ $p }}-va" class="field-label">Batas daya (VA)</label>
            <input id="{{ $p }}-va" name="power_limit_va" type="number" min="100" step="1" required class="field-input" placeholder="1300" value="{{ $useOld ? old('power_limit_va') : '' }}">
        </div>
    </div>
    <div>
        <label for="{{ $p }}-name" class="field-label">Nama tarif</label>
        <input id="{{ $p }}-name" name="name" type="text" required maxlength="150" class="field-input" placeholder="Rumah Tangga R-1/TR 1.300 VA" value="{{ $useOld ? old('name') : '' }}">
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="{{ $p }}-rate" class="field-label">Harga per kWh (Rp)</label>
            <input id="{{ $p }}-rate" name="rate_per_kwh" type="number" min="1" step="0.01" required class="field-input" placeholder="1444.70" value="{{ $useOld ? old('rate_per_kwh') : '' }}">
        </div>
        <div>
            <label for="{{ $p }}-fee" class="field-label">Biaya beban per bulan (Rp)</label>
            <input id="{{ $p }}-fee" name="base_fee" type="number" min="0" step="1" class="field-input" placeholder="0" value="{{ $useOld ? old('base_fee') : '' }}">
        </div>
        <div>
            <label for="{{ $p }}-from" class="field-label">Berlaku mulai</label>
            <input id="{{ $p }}-from" name="valid_from" type="date" required class="field-input" value="{{ $useOld ? old('valid_from') : ($mode === 'create' ? now()->startOfMonth()->toDateString() : '') }}">
        </div>
        <div>
            <label for="{{ $p }}-to" class="field-label">Berlaku sampai <span class="font-normal text-slate-400">(opsional)</span></label>
            <input id="{{ $p }}-to" name="valid_to" type="date" class="field-input" value="{{ $useOld ? old('valid_to') : '' }}">
        </div>
    </div>
    <label class="flex items-center gap-2 text-sm font-medium text-ink">
        <input type="checkbox" name="is_active" value="1" class="size-4 accent-electric" @checked($useOld ? old('is_active') : true)>
        Aktif (bisa dipilih untuk rumah tangga)
    </label>
    @if ($mode === 'edit')
        <p class="rounded-lg bg-ice px-3 py-2 text-xs text-slate-600">Jika harga atau batas daya diubah, analisis bulan ini untuk rumah tangga yang memakai tarif ini langsung dihitung ulang.</p>
    @endif
    <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn-ghost" data-dialog-close>Batal</button>
        <button type="submit" class="btn-primary">{{ $mode === 'create' ? 'Tambah tarif' : 'Simpan perubahan' }}</button>
    </div>
</form>
