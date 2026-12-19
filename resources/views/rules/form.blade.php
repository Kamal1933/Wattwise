@extends('layouts.app')

@php
    $isNew = ! $rule->exists;
    $pageTitle = $isNew ? 'Tambah aturan' : 'Ubah aturan '.$rule->rule_code;
    $breadcrumbs = [['Basis Aturan', route('dashboard.rules')], [$isNew ? 'Tambah aturan' : $rule->rule_code, null]];
    $produces = (bool) old('produces_recommendation', $rule->produces_recommendation ?? true);
    $severityLabels = ['critical' => 'Kritis', 'high' => 'Tinggi', 'medium' => 'Sedang', 'low' => 'Rendah'];
    $placeholders = [':appliance_name', ':power_watt', ':daily_hours', ':monthly_kwh', ':monthly_cost', ':appliance_share_pct', ':power_limit_va', ':total_estimated_kwh'];
@endphp

@section('title', $pageTitle)
@section('page-title', $pageTitle)

@section('content')
    <form method="POST" action="{{ $isNew ? route('dashboard.rules.store') : route('dashboard.rules.update', $rule) }}" class="space-y-6" id="rule-form" data-rule-form novalidate>
        @csrf
        <input type="hidden" name="_dialog" value="rule-form">
        @unless ($isNew)
            @method('PUT')
        @endunless

        @if ($errors->any())
            <div role="alert" class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">
                <p class="font-semibold">Aturan belum bisa disimpan. Periksa isian berikut:</p>
                <ul class="mt-1 list-inside list-disc space-y-0.5">
                    @foreach ($errors->all() as $message)
                        <li>{{ $message }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        {{-- Identity --}}
        <section class="card p-6" aria-labelledby="rule-identity-title">
            <h2 id="rule-identity-title" class="text-lg font-bold text-navy">Identitas aturan</h2>
            <div class="mt-5 grid grid-cols-1 gap-4 md:grid-cols-2 xl:grid-cols-4">
                <div>
                    <label for="rule_code" class="field-label">Kode aturan</label>
                    <input id="rule_code" name="rule_code" type="text" required maxlength="50" class="field-input font-mono uppercase" value="{{ old('rule_code', $rule->rule_code) }}" placeholder="R-TV-01">
                    <p class="field-hint">Huruf besar, angka, tanda hubung.</p>
                </div>
                <div>
                    <label for="category" class="field-label">Kelompok aturan</label>
                    <input id="category" name="category" type="text" required maxlength="50" list="rule-categories" class="field-input" value="{{ old('category', $rule->category) }}" placeholder="Entertainment">
                    <datalist id="rule-categories">
                        @foreach ($ruleCategories as $ruleCategory)
                            <option value="{{ $ruleCategory }}">
                        @endforeach
                    </datalist>
                </div>
                <div>
                    <label for="priority" class="field-label">Prioritas</label>
                    <input id="priority" name="priority" type="number" min="1" max="1000" required class="field-input" value="{{ old('priority', $rule->priority) }}">
                    <p class="field-hint">Angka kecil dijalankan lebih dulu.</p>
                </div>
                <div>
                    <label for="severity" class="field-label">Tingkat kepentingan</label>
                    <select id="severity" name="severity" class="field-input">
                        @foreach ($severityLabels as $value => $label)
                            <option value="{{ $value }}" @selected(old('severity', $rule->severity) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label for="title" class="field-label">Judul</label>
                    <input id="title" name="title" type="text" required maxlength="150" class="field-input" value="{{ old('title', $rule->title) }}" placeholder="TV menyala terlalu lama">
                </div>
                <fieldset class="md:col-span-2">
                    <legend class="field-label">Diperiksa untuk</legend>
                    <div class="mt-1 flex flex-wrap gap-2">
                        @foreach (['appliance' => 'Setiap peralatan', 'household' => 'Rumah tangga secara keseluruhan'] as $value => $label)
                            <label class="flex cursor-pointer items-center gap-2 rounded-lg border border-slate-200 px-3 py-2 text-sm has-checked:border-electric has-checked:bg-electric-50 has-checked:text-electric">
                                <input type="radio" name="scope" value="{{ $value }}" class="accent-electric" @checked(old('scope', $rule->scope) === $value)>
                                {{ $label }}
                            </label>
                        @endforeach
                    </div>
                </fieldset>
                <div class="md:col-span-2 xl:col-span-4">
                    <label for="description" class="field-label">Deskripsi</label>
                    <textarea id="description" name="description" rows="2" required maxlength="2000" class="field-input" placeholder="Jelaskan apa yang dideteksi aturan ini dan dasar pengetahuannya.">{{ old('description', $rule->description) }}</textarea>
                </div>
                <label class="flex items-center gap-2 text-sm font-medium text-ink md:col-span-2">
                    <input type="checkbox" name="is_active" value="1" class="size-4 accent-electric" @checked(old('is_active', $rule->is_active))>
                    Aturan aktif (ikut dijalankan saat analisis)
                </label>
            </div>
        </section>

        {{-- IF --}}
        <section class="card p-6" aria-labelledby="rule-if-title">
            <div class="flex flex-wrap items-end justify-between gap-3">
                <div>
                    <h2 id="rule-if-title" class="text-lg font-bold text-electric">JIKA</h2>
                    <p class="mt-1 max-w-2xl text-sm text-slate-500">
                        Kondisi dengan nomor kelompok yang sama digabung dengan <strong class="font-semibold text-ink">DAN</strong>.
                        Kelompok yang berbeda digabung dengan <strong class="font-semibold text-ink">ATAU</strong>.
                    </p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <button type="button" class="btn-secondary" data-add-condition="and">
                        <x-icon name="plus" class="size-4" /> Tambah syarat DAN
                    </button>
                    <button type="button" class="btn-secondary" data-add-condition="or">
                        <x-icon name="plus" class="size-4" /> Tambah kelompok ATAU
                    </button>
                </div>
            </div>

            <div class="mt-5 hidden gap-3 px-1 text-xs font-medium text-slate-500 md:grid md:grid-cols-[5rem_minmax(0,2fr)_minmax(0,1.4fr)_minmax(0,1.4fr)_2.5rem]">
                <span>Kelompok</span><span>Parameter</span><span>Operator</span><span>Nilai pembanding</span><span></span>
            </div>
            <div class="mt-2 space-y-3" data-condition-list>
                @foreach ($conditions as $i => $condition)
                    @include('rules.partials.condition-row', ['index' => $i, 'condition' => $condition])
                @endforeach
            </div>
            <template data-condition-template>
                @include('rules.partials.condition-row', ['index' => '__INDEX__', 'condition' => ['condition_group' => 1, 'parameter_name' => '', 'operator' => '>=', 'comparison_value' => '']])
            </template>

            <datalist id="rule-parameters">
                @foreach ($parameters as $parameter)
                    <option value="{{ $parameter['key'] }}">{{ $parameter['label'] }}</option>
                @endforeach
            </datalist>
            <datalist id="rule-values">
                @foreach ($valueSuggestions as $value)
                    <option value="{{ $value }}">
                @endforeach
            </datalist>

            <details class="mt-5 rounded-xl bg-ice p-4 text-sm text-slate-600">
                <summary class="cursor-pointer font-semibold text-navy">Daftar parameter yang bisa dipakai</summary>
                <dl class="mt-3 grid gap-x-6 gap-y-1.5 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($parameters as $parameter)
                        <div class="flex gap-2"><dt class="font-mono text-xs text-electric">{{ $parameter['key'] }}</dt><dd>{{ $parameter['label'] }}</dd></div>
                    @endforeach
                </dl>
                <p class="mt-3">Kode kategori untuk <code class="font-mono text-xs text-electric">category_code</code>:
                    @foreach ($categories as $category)
                        <code class="font-mono text-xs">{{ $category->code }}</code> ({{ $category->name }})@if (! $loop->last), @endif
                    @endforeach
                </p>
            </details>
        </section>

        {{-- THEN --}}
        <section class="card p-6" aria-labelledby="rule-then-title">
            <h2 id="rule-then-title" class="text-lg font-bold text-emerald-700">MAKA</h2>

            <label class="mt-4 flex items-center gap-2 text-sm font-medium text-ink">
                <input type="checkbox" name="produces_recommendation" value="1" class="size-4 accent-electric" data-toggle-recommendation @checked($produces)>
                Berikan rekomendasi kepada pengguna
            </label>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2" data-recommendation-fields @if (! $produces) hidden @endif>
                <div class="md:col-span-2">
                    <label for="recommendation_template" class="field-label">Teks rekomendasi</label>
                    <textarea id="recommendation_template" name="recommendation_template" rows="3" maxlength="2000" class="field-input" placeholder="TV :appliance_name menyala :daily_hours jam per hari ...">{{ old('recommendation_template', $rule->recommendation_template) }}</textarea>
                    <p class="field-hint">Isian otomatis yang bisa dipakai: @foreach ($placeholders as $placeholder)<code class="font-mono">{{ $placeholder }}</code>@if (! $loop->last), @endif @endforeach</p>
                </div>
                <div class="md:col-span-2">
                    <label for="actionable_steps" class="field-label">Langkah tindakan</label>
                    <textarea id="actionable_steps" name="actionable_steps" rows="3" maxlength="2000" class="field-input" placeholder="1. ...&#10;2. ...">{{ old('actionable_steps', $rule->actionable_steps) }}</textarea>
                    <p class="field-hint">Satu langkah per baris, diawali nomor.</p>
                </div>
                <div>
                    <label for="saving_percent" class="field-label">Estimasi penghematan <span class="font-normal text-slate-400">(opsional)</span></label>
                    <div class="relative">
                        <input id="saving_percent" name="saving_percent" type="number" min="0" max="100" step="0.5" class="field-input pr-24" value="{{ old('saving_percent', $rule->saving_percent) }}" placeholder="10">
                        <span class="pointer-events-none absolute inset-y-0 right-3 flex items-center text-sm text-slate-500">% dari kWh</span>
                    </div>
                    <p class="field-hint">Persentase kWh peralatan (atau rumah) yang bisa dihemat. Kosongkan untuk memakai perhitungan bawaan.</p>
                </div>
            </div>

            <div class="mt-6 border-t border-slate-100 pt-5">
                <p class="text-sm font-semibold text-ink">Simpulkan fakta turunan <span class="font-normal text-slate-400">(opsional, untuk rantai inferensi)</span></p>
                <p class="mt-1 text-sm text-slate-500">Fakta ini bisa dipakai sebagai syarat oleh aturan lain. Wajib diisi jika aturan tidak memberi rekomendasi.</p>
                <div class="mt-3 grid grid-cols-1 gap-4 md:grid-cols-2">
                    <div>
                        <label for="conclusion_fact" class="field-label">Nama fakta</label>
                        <input id="conclusion_fact" name="conclusion_fact" type="text" maxlength="80" class="field-input font-mono" value="{{ old('conclusion_fact', $rule->conclusion_fact) }}" placeholder="is_heavy_consumer">
                    </div>
                    <div>
                        <label for="conclusion_value" class="field-label">Nilai</label>
                        <input id="conclusion_value" name="conclusion_value" type="text" maxlength="100" class="field-input font-mono" value="{{ old('conclusion_value', $rule->conclusion_value) }}" placeholder="true">
                    </div>
                </div>
            </div>
        </section>

        <div class="flex flex-wrap justify-end gap-2">
            <a href="{{ route('dashboard.rules') }}" class="btn-secondary">Batal</a>
            <button type="submit" class="btn-primary">{{ $isNew ? 'Simpan aturan' : 'Simpan perubahan' }}</button>
        </div>
    </form>
@endsection
