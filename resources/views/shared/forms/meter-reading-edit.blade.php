{{-- Edit form for one meter reading; filled by the table's edit button (data-fill). --}}
@php
    $dialogId = 'dialog-edit-meter-reading';
    $useOld = old('_dialog') === $dialogId;
    $editId = $useOld ? old('_edit_id') : null;
    $template = route('meter-readings.update', ['reading' => '__ID__']);
@endphp
<form method="POST" action="{{ $editId ? str_replace('__ID__', $editId, $template) : '#' }}" data-action-template="{{ $template }}" class="space-y-4 px-6 py-5">
    @csrf
    @method('PUT')
    <input type="hidden" name="_dialog" value="{{ $dialogId }}">
    <input type="hidden" name="_edit_id" value="{{ $editId }}">
    <div>
        <label for="edit-meter-date" class="field-label">Tanggal pencatatan</label>
        <input id="edit-meter-date" name="reading_date" type="date" required class="field-input" value="{{ $useOld ? old('reading_date') : '' }}">
    </div>
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
        <div>
            <label for="edit-meter-start" class="field-label">Angka awal (kWh)</label>
            <input id="edit-meter-start" name="meter_start_kwh" type="number" step="0.01" min="0" required class="field-input" value="{{ $useOld ? old('meter_start_kwh') : '' }}">
        </div>
        <div>
            <label for="edit-meter-end" class="field-label">Angka akhir (kWh)</label>
            <input id="edit-meter-end" name="meter_end_kwh" type="number" step="0.01" min="0" required class="field-input" value="{{ $useOld ? old('meter_end_kwh') : '' }}">
        </div>
    </div>
    <div>
        <label for="edit-meter-cost" class="field-label">Tagihan atau token yang dibayar (Rp) <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="edit-meter-cost" name="actual_cost_billed" type="number" step="1" min="0" class="field-input" value="{{ $useOld ? old('actual_cost_billed') : '' }}">
    </div>
    <div>
        <label for="edit-meter-notes" class="field-label">Catatan <span class="font-normal text-slate-400">(opsional)</span></label>
        <input id="edit-meter-notes" name="notes" type="text" maxlength="255" class="field-input" value="{{ $useOld ? old('notes') : '' }}">
    </div>
    <div class="flex justify-end gap-2 pt-2">
        <button type="button" class="btn-ghost" data-dialog-close>Batal</button>
        <button type="submit" class="btn-primary">Simpan perubahan</button>
    </div>
</form>
