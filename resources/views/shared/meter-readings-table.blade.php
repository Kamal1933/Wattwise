{{-- Expects: $readings (Collection<ActualMeterReading>); optional $editable (default true) --}}
@if ($readings->isEmpty())
    <div class="card p-6 text-sm text-slate-500">
        Belum ada catatan. Foto angka di kWh meter pada awal dan akhir bulan, lalu catat di sini untuk melihat seberapa tepat perkiraan.
    </div>
@else
    <div class="card overflow-x-auto">
        <table class="w-full min-w-[36rem] text-left text-sm">
            <thead class="border-b border-slate-200 bg-ice text-slate-500">
                <tr>
                    <th scope="col" class="px-5 py-3 font-medium">Tanggal</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Angka meter</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Pemakaian</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Tagihan</th>
                    <th scope="col" class="px-5 py-3 text-right font-medium">Selisih dari perkiraan</th>
                    @if ($editable ?? true)
                        <th scope="col" class="px-3 py-3 print:hidden"><span class="sr-only">Aksi</span></th>
                    @endif
                </tr>
            </thead>
            <tbody class="divide-y divide-slate-100">
                @foreach ($readings as $reading)
                    @php $variance = $reading->variance_pct !== null ? (float) $reading->variance_pct : null; @endphp
                    <tr>
                        <td class="px-5 py-3.5">
                            <p class="font-medium text-ink">{{ $reading->reading_date->translatedFormat('j F Y') }}</p>
                            @if ($reading->notes)
                                <p class="text-xs text-slate-500">{{ $reading->notes }}</p>
                            @endif
                        </td>
                        <td class="px-5 py-3.5 text-right whitespace-nowrap text-slate-600 tabular-nums">{{ $number($reading->meter_start_kwh, 0) }} ke {{ $number($reading->meter_end_kwh, 0) }}</td>
                        <td class="px-5 py-3.5 text-right font-semibold tabular-nums">{{ $number($reading->actual_kwh_consumed) }} kWh</td>
                        <td class="px-5 py-3.5 text-right tabular-nums">{{ $reading->actual_cost_billed ? $rupiah($reading->actual_cost_billed) : '—' }}</td>
                        <td class="px-5 py-3.5 text-right">
                            @if ($variance === null)
                                <span class="text-slate-400">—</span>
                            @else
                                <span class="rounded-md px-2 py-0.5 text-xs font-semibold tabular-nums {{ abs($variance) <= 10 ? 'bg-emerald-50 text-emerald-800' : (abs($variance) <= 25 ? 'bg-amber-50 text-amber-900' : 'bg-red-50 text-red-800') }}">
                                    {{ $variance > 0 ? '+' : '' }}{{ $number($variance) }}%
                                </span>
                            @endif
                        </td>
                        @if ($editable ?? true)
                            @php
                                $readingDate = $reading->reading_date->translatedFormat('j F Y');
                                $fill = [
                                    'id' => $reading->id,
                                    'title' => 'Ubah catatan '.$readingDate,
                                    'fields' => [
                                        'reading_date' => $reading->reading_date->toDateString(),
                                        'meter_start_kwh' => (float) $reading->meter_start_kwh,
                                        'meter_end_kwh' => (float) $reading->meter_end_kwh,
                                        'actual_cost_billed' => $reading->actual_cost_billed !== null ? (float) $reading->actual_cost_billed : '',
                                        'notes' => $reading->notes,
                                    ],
                                ];
                            @endphp
                            <td class="px-3 py-2 print:hidden">
                                <div class="flex justify-end gap-1">
                                    <button type="button" class="btn-ghost px-2" data-dialog-open="dialog-edit-meter-reading" data-fill="{{ json_encode($fill) }}" title="Ubah catatan {{ $readingDate }}">
                                        <x-icon name="pencil" class="size-4" />
                                        <span class="sr-only">Ubah catatan {{ $readingDate }}</span>
                                    </button>
                                    <form method="POST" action="{{ route('meter-readings.destroy', $reading) }}" onsubmit="return confirm(@js('Hapus catatan meteran '.$readingDate.'?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost px-2 text-red-700 hover:bg-red-50" title="Hapus catatan {{ $readingDate }}">
                                            <x-icon name="trash" class="size-4" />
                                            <span class="sr-only">Hapus catatan {{ $readingDate }}</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
