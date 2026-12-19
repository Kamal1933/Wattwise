{{-- $mode: 'create' | 'edit' --}}
@php
    $dialogId = $mode === 'create' ? 'dialog-add-category' : 'dialog-edit-category';
    $p = $mode === 'create' ? 'add-category' : 'edit-category';
    $useOld = old('_dialog') === $dialogId;
    $editId = $mode === 'edit' && $useOld ? old('_edit_id') : null;
    $template = route('admin.categories.update', ['category' => '__ID__']);
    $action = $mode === 'create' ? route('admin.categories.store') : ($editId ? str_replace('__ID__', $editId, $template) : '#');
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
            <label for="{{ $p }}-name" class="field-label">Nama kategori</label>
            <input id="{{ $p }}-name" name="name" type="text" required maxlength="100" class="field-input" placeholder="Pemanas Air" value="{{ $useOld ? old('name') : '' }}">
        </div>
        <div>
            <label for="{{ $p }}-code" class="field-label">Kode</label>
            <input id="{{ $p }}-code" name="code" type="text" required maxlength="50" class="field-input font-mono" placeholder="water_heater" value="{{ $useOld ? old('code') : '' }}">
            <p class="field-hint">Dipakai aturan sebagai nilai <code class="font-mono">category_code</code>.</p>
        </div>
    </div>
    <div>
        <label for="{{ $p }}-description" class="field-label">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="{{ $p }}-description" name="description" type="text" maxlength="255" class="field-input" placeholder="Contoh peralatan: water heater listrik, ketel" value="{{ $useOld ? old('description') : '' }}">
    </div>
    <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn-ghost" data-dialog-close>Batal</button>
        <button type="submit" class="btn-primary">{{ $mode === 'create' ? 'Tambah kategori' : 'Simpan perubahan' }}</button>
    </div>
</form>
