@extends('layouts.app')

@section('title', 'Tarif PLN')
@section('page-title', 'Tarif PLN')

@php $breadcrumbs = [['Admin', null], ['Tarif PLN', null]]; @endphp

@section('header-actions')
    <button type="button" class="btn-primary" data-dialog-open="dialog-add-tariff">
        <x-icon name="plus" class="size-4" />
        <span class="hidden sm:inline">Tambah tarif</span>
    </button>
@endsection

@section('content')
    <p class="mb-6 max-w-3xl text-sm text-slate-600">
        Harga per kWh dipakai untuk menghitung perkiraan biaya, dan batas daya dipakai aturan kapasitas (risiko MCB turun).
        Tarif listrik rumah tangga PLN ditinjau setiap triwulan, jadi periksa angkanya di situs resmi PLN atau Kementerian ESDM sebelum mengubah.
    </p>

    @if ($tariffs->isEmpty())
        <div class="card p-6 text-sm text-slate-500">Belum ada tarif. Tambahkan minimal satu tarif agar pengguna bisa membuat rumah tangga.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full min-w-[52rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-ice text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Tarif</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Batas daya</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Harga per kWh</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Biaya beban</th>
                        <th scope="col" class="px-5 py-3 font-medium">Berlaku</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Dipakai</th>
                        <th scope="col" class="px-3 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 tabular-nums">
                    @foreach ($tariffs as $tariff)
                        @php
                            $fill = [
                                'id' => $tariff->id,
                                'title' => 'Ubah tarif '.$tariff->code,
                                'fields' => [
                                    'code' => $tariff->code,
                                    'name' => $tariff->name,
                                    'power_limit_va' => (float) $tariff->power_limit_va,
                                    'rate_per_kwh' => (float) $tariff->rate_per_kwh,
                                    'base_fee' => (float) $tariff->base_fee,
                                    'valid_from' => $tariff->valid_from?->toDateString(),
                                    'valid_to' => $tariff->valid_to?->toDateString(),
                                    'is_active' => (bool) $tariff->is_active,
                                ],
                            ];
                        @endphp
                        <tr class="{{ $tariff->is_active ? '' : 'text-slate-400' }}">
                            <td class="px-5 py-3">
                                <p class="font-semibold {{ $tariff->is_active ? 'text-ink' : '' }}">{{ $tariff->code }}
                                    @unless ($tariff->is_active)
                                        <span class="ml-1 rounded-md bg-slate-200 px-1.5 py-0.5 text-xs font-semibold text-slate-700">Nonaktif</span>
                                    @endunless
                                </p>
                                <p class="text-xs text-slate-500">{{ $tariff->name }}</p>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">{{ $number($tariff->power_limit_va, 0) }} VA</td>
                            <td class="px-5 py-3 text-right font-semibold whitespace-nowrap {{ $tariff->is_active ? 'text-navy' : '' }}">{{ $rupiah($tariff->rate_per_kwh, 2) }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">{{ $rupiah($tariff->base_fee) }}</td>
                            <td class="px-5 py-3 whitespace-nowrap">{{ $tariff->valid_from?->translatedFormat('j M Y') }} – {{ $tariff->valid_to?->translatedFormat('j M Y') ?? 'sekarang' }}</td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">{{ $tariff->households_count }} rumah</td>
                            <td class="px-3 py-2">
                                <div class="flex justify-end gap-1">
                                    <button type="button" class="btn-ghost px-2" data-dialog-open="dialog-edit-tariff" data-fill="{{ json_encode($fill) }}" title="Ubah {{ $tariff->code }}">
                                        <x-icon name="pencil" class="size-4" />
                                        <span class="sr-only">Ubah {{ $tariff->code }}</span>
                                    </button>
                                    <form method="POST" action="{{ route('admin.tariffs.destroy', $tariff) }}"
                                          onsubmit="return confirm(@js($tariff->households_count > 0
                                              ? 'Tarif '.$tariff->code.' masih dipakai '.$tariff->households_count.' rumah tangga, jadi akan dinonaktifkan, bukan dihapus. Lanjutkan?'
                                              : 'Hapus tarif '.$tariff->code.'?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-ghost px-2 text-red-700 hover:bg-red-50" title="Hapus {{ $tariff->code }}">
                                            <x-icon name="trash" class="size-4" />
                                            <span class="sr-only">Hapus {{ $tariff->code }}</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-dialog id="dialog-add-tariff" title="Tambah tarif PLN">
        @include('admin.partials.tariff-form', ['mode' => 'create'])
    </x-dialog>
    <x-dialog id="dialog-edit-tariff" title="Ubah tarif PLN">
        @include('admin.partials.tariff-form', ['mode' => 'edit'])
    </x-dialog>
@endsection
