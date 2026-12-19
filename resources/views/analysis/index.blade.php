@extends('layouts.app')

@section('title', 'Analisis & Rekomendasi')
@section('page-title', 'Analisis & Rekomendasi')

@php
    $breadcrumbs = [['Analisis & Rekomendasi', null]];
    $rate = (float) ($currentPeriod?->applied_rate_per_kwh ?? $household?->tariff?->rate_per_kwh ?? 0);
    $example = $summary->items->first();
@endphp

@section('header-actions')
    @if ($household && $summary->period)
        <form method="POST" action="{{ route('households.reanalyze', $household) }}">
            @csrf
            <button type="submit" class="btn-primary">
                <x-icon name="refresh" class="size-4" />
                <span class="hidden sm:inline">Analisis ulang</span>
            </button>
        </form>
    @endif
@endsection

@section('content')
    @if (! $household)
        @include('shared.no-household')
    @elseif (! $summary->period)
        @include('shared.no-appliances')
    @else
        <div class="space-y-6">
            <section aria-label="Ringkasan potensi penghematan" class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                <div class="card p-5">
                    <p class="text-sm text-slate-500">Potensi hemat energi</p>
                    <p class="mt-1 text-2xl font-bold text-navy tabular-nums">{{ $number($summary->savingKwh) }} <span class="text-base font-semibold">kWh/bln</span></p>
                </div>
                <div class="card p-5">
                    <p class="text-sm text-slate-500">Potensi hemat biaya</p>
                    <p class="mt-1 text-2xl font-bold text-emerald-700 tabular-nums">{{ $rupiah($summary->savingCost) }}<span class="text-base font-semibold">/bln</span></p>
                </div>
                <div class="card p-5">
                    <p class="text-sm text-slate-500">Perlu segera ditangani</p>
                    <p class="mt-1 text-2xl font-bold tabular-nums {{ $summary->urgentCount ? 'text-red-700' : 'text-navy' }}">{{ $summary->urgentCount }}</p>
                </div>
            </section>

            @if ($summary->totalCost > 0 && $summary->savingCost > 0)
                <p class="text-sm text-slate-600">
                    Jika semua saran yang belum dijalankan diikuti, perkiraan tagihan {{ $summary->period->period_name }} turun dari
                    <strong class="font-semibold text-ink">{{ $rupiah($summary->totalCost) }}</strong> menjadi
                    <strong class="font-semibold text-emerald-700">{{ $rupiah(max(0, $summary->totalCost - $summary->savingCost)) }}</strong>
                    (hemat {{ $number(min(100, $summary->savingCost / $summary->totalCost * 100), 1) }}%).
                </p>
            @endif

            @if ($summary->recommendations->isNotEmpty())
                <section aria-label="Tindak lanjut rekomendasi" class="card flex flex-wrap items-center gap-x-6 gap-y-3 p-5">
                    @php
                        $done = $summary->implementedCount;
                        $all = $summary->recommendations->count();
                    @endphp
                    <div class="min-w-48 flex-1">
                        <p class="text-sm font-semibold text-ink">Tindak lanjut: {{ $done }} dari {{ $all }} saran sudah dijalankan</p>
                        <div class="mt-2 h-2 overflow-hidden rounded-full bg-slate-100" role="progressbar" aria-valuemin="0" aria-valuemax="{{ $all }}" aria-valuenow="{{ $done }}" aria-label="Saran yang sudah dijalankan">
                            <div class="h-full rounded-full bg-emerald-500" style="width: {{ $all ? $done / $all * 100 : 0 }}%"></div>
                        </div>
                    </div>
                    @if ($summary->implementedSavingCost > 0)
                        <p class="w-full text-sm text-emerald-800">
                            Perkiraan hemat dari saran yang sudah dijalankan:
                            <strong class="font-semibold tabular-nums">{{ $rupiah($summary->implementedSavingCost) }}/bulan</strong> ({{ $number($summary->implementedSavingKwh) }} kWh).
                        </p>
                    @endif
                </section>
            @endif

            <section aria-labelledby="recs-list-title">
                <h2 id="recs-list-title" class="mb-4 text-xl font-bold tracking-tight text-navy">Rekomendasi penghematan</h2>
                @include('shared.recommendation-list', [
                    'recommendations' => $summary->recommendations,
                    'severityCounts' => $summary->severityCounts,
                ])
            </section>

            {{-- Inference trace --}}
            <section aria-labelledby="analysis-trace-title" class="card p-6">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <div>
                        <h2 id="analysis-trace-title" class="text-lg font-bold text-navy">Alasan sistem pakar</h2>
                        <p class="mt-1 text-sm text-slate-500">Urutan aturan JIKA–MAKA yang terpicu dalam siklus forward chaining hingga menghasilkan rekomendasi di atas.</p>
                    </div>
                </div>

                @if (empty($inferenceSteps))
                    <p class="mt-4 text-sm text-slate-500">Tidak ada aturan yang terpicu untuk data saat ini.</p>
                @else
                    <ol class="mt-5 space-y-3">
                        @foreach ($inferenceSteps as $step)
                            <li class="flex gap-4">
                                <span class="grid size-9 shrink-0 place-items-center rounded-full bg-navy text-sm font-bold text-white">{{ $step['cycle'] }}</span>
                                <div class="min-w-0 flex-1 rounded-xl border border-slate-200 p-3 text-sm">
                                    <p class="flex flex-wrap items-center gap-2">
                                        <span class="rounded-md bg-electric-50 px-2 py-0.5 text-xs font-bold text-electric">{{ $step['rule_code'] }}</span>
                                        <span class="font-semibold text-ink">{{ $step['title'] }}</span>
                                    </p>
                                    <p class="mt-1 text-slate-600">
                                        Terpicu pada <strong class="font-medium text-ink">{{ $step['subject'] }}</strong>
                                        @if ($step['used'])
                                            memakai fakta turunan dari {{ implode(', ', $step['used']) }}
                                        @endif
                                    </p>

                                    {{-- The rule as an IF–THEN statement: the condition group that held, and what it concluded --}}
                                    <div class="mt-3 grid grid-cols-[auto_1fr] gap-x-3 gap-y-1.5 rounded-lg bg-ice p-3 leading-relaxed">
                                        <span class="pt-px text-xs font-bold tracking-wide text-electric">JIKA</span>
                                        <p class="text-ink">
                                            @foreach ($step['if_then']['if'] as $condition)
                                                @unless ($loop->first)<span class="mx-1 text-xs font-bold text-electric">DAN</span>@endunless
                                                <span>{{ $condition }}</span>
                                            @endforeach
                                        </p>
                                        <span class="pt-px text-xs font-bold tracking-wide text-emerald-700">MAKA</span>
                                        <p class="font-medium text-emerald-800">
                                            @foreach ($step['if_then']['then'] as $conclusion)
                                                @unless ($loop->first)<span class="mx-1 text-xs font-bold text-emerald-700">DAN</span>@endunless
                                                <span>{{ $conclusion }}</span>
                                            @endforeach
                                        </p>
                                    </div>

                                    <p class="mt-2 text-xs text-slate-500">
                                        <span class="font-semibold text-slate-600">Fakta terpenuhi:</span> {{ implode('; ', $step['if_then']['facts']) }}
                                        @if ($step['if_then']['group'])
                                            · lewat kelompok kondisi #{{ $step['if_then']['group'] }} dari {{ $step['if_then']['group_count'] }} alternatif (ATAU)
                                        @endif
                                    </p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </section>

            {{-- Calculation details, collapsed by default --}}
            <details class="card group p-6">
                <summary class="flex cursor-pointer list-none items-center gap-2 text-lg font-bold text-navy select-none">
                    <x-icon name="chevron" class="size-5 transition-transform group-open:rotate-90" />
                    Rincian perhitungan {{ $summary->period->period_name }}
                </summary>

                <div class="mt-5 space-y-5">
                    <div class="card overflow-x-auto">
                        <table class="w-full min-w-[46rem] text-left text-sm">
                            <thead class="border-b border-slate-200 bg-ice text-slate-500">
                                <tr>
                                    <th scope="col" class="px-4 py-3 font-medium">Peralatan</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">Daya</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">Unit</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">Jam/hari</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">Hari</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">kWh/bulan</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">Biaya</th>
                                    <th scope="col" class="px-4 py-3 text-right font-medium">Porsi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100 tabular-nums">
                                @foreach ($summary->items as $item)
                                    <tr class="hover:bg-ice/60">
                                        <td class="px-4 py-2.5">
                                            <a href="{{ $item->appliance ? route('appliances.show', $item->appliance) : '#' }}" class="flex items-center gap-3 font-semibold text-ink hover:text-electric">
                                                <x-appliance-art :name="$item->appliance?->name" :category="$item->appliance?->category?->code" :photo="$item->appliance?->photoUrl()" class="size-9" />
                                                {{ $item->appliance?->name }}
                                            </a>
                                        </td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $number($item->power_watt, 0) }} W</td>
                                        <td class="px-4 py-2.5 text-right">{{ $item->quantity }}</td>
                                        <td class="px-4 py-2.5 text-right">{{ $number($item->daily_hours) }}</td>
                                        <td class="px-4 py-2.5 text-right">{{ $item->days_per_month }}</td>
                                        <td class="px-4 py-2.5 text-right font-semibold whitespace-nowrap text-navy">{{ $number($item->monthly_kwh) }}</td>
                                        <td class="px-4 py-2.5 text-right whitespace-nowrap">{{ $rupiah($item->monthly_cost) }}</td>
                                        <td class="px-4 py-2.5 text-right">{{ $number($item->percentage_of_total) }}%</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="border-t-2 border-slate-200 bg-ice font-bold text-navy tabular-nums">
                                <tr>
                                    <td class="px-4 py-3" colspan="5">Total {{ $summary->items->count() }} peralatan aktif</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ $number($summary->totalKwh) }}</td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap">{{ $rupiah($summary->totalCost) }}</td>
                                    <td class="px-4 py-3 text-right">100%</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <h3 class="font-bold text-navy">Cara WattWise menghitung</h3>
                    <ol class="mt-4 space-y-4 text-sm text-slate-700">
                        <li class="flex gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-electric-50 font-semibold text-electric">1</span>
                            <span><strong class="font-semibold text-ink">Energi per bulan (kWh)</strong> = daya (W) × jam per hari × hari per bulan × jumlah unit ÷ 1.000. Alat yang tidak bekerja penuh, seperti kompresor kulkas, ikut dikali faktor pemakaian yang ditetapkan sistem.</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-electric-50 font-semibold text-electric">2</span>
                            <span><strong class="font-semibold text-ink">Biaya</strong> = kWh × tarif golongan {{ $household->tariff?->code }} ({{ $rupiah($rate, 2) }}/kWh)</span>
                        </li>
                        <li class="flex gap-3">
                            <span class="grid size-7 shrink-0 place-items-center rounded-full bg-electric-50 font-semibold text-electric">3</span>
                            <span><strong class="font-semibold text-ink">Inferensi</strong>: hasilnya dicocokkan dengan basis aturan sistem pakar (forward chaining) untuk menghasilkan rekomendasi.</span>
                        </li>
                    </ol>

                    @if ($example)
                        <div class="mt-5 rounded-xl bg-ice p-4 text-sm">
                            <p class="font-semibold text-navy">Contoh: {{ $example->appliance?->name }}</p>
                            <p class="mt-2 font-mono text-xs leading-relaxed text-slate-700">
                                {{ $number($example->power_watt, 0) }} W × {{ $number($example->daily_hours) }} jam
                                @if ((float) $example->usage_factor < 1) × {{ $number($example->usage_factor, 1) }} (faktor pemakaian) @endif
                                × {{ $example->days_per_month }} hari × {{ $example->quantity }} unit ÷ 1.000
                                = <strong>{{ $number($example->monthly_kwh) }} kWh</strong><br>
                                {{ $number($example->monthly_kwh) }} kWh × {{ $rupiah($rate, 2) }} = <strong>{{ $rupiah($example->monthly_cost) }}</strong>
                            </p>
                        </div>
                    @endif
                </div>
            </details>
        </div>
    @endif
@endsection
