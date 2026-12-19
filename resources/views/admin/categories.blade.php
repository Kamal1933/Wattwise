@extends('layouts.app')

@section('title', 'Kategori Peralatan')
@section('page-title', 'Kategori Peralatan')

@php $breadcrumbs = [['Admin', null], ['Kategori Peralatan', null]]; @endphp

@section('header-actions')
    <button type="button" class="btn-primary" data-dialog-open="dialog-add-category">
        <x-icon name="plus" class="size-4" />
        <span class="hidden sm:inline">Tambah kategori</span>
    </button>
@endsection

@section('content')
    <p class="mb-6 max-w-3xl text-sm text-slate-600">
        Pengguna memilih kategori saat menambah peralatan. Kode kategori dipakai aturan sistem pakar (parameter <code class="font-mono text-electric">category_code</code>),
        jadi kode yang sudah dipakai peralatan atau aturan tidak bisa diubah.
    </p>

    @if ($categories->isEmpty())
        <div class="card p-6 text-sm text-slate-500">Belum ada kategori.</div>
    @else
        <div class="card overflow-x-auto">
            <table class="w-full min-w-[44rem] text-left text-sm">
                <thead class="border-b border-slate-200 bg-ice text-slate-500">
                    <tr>
                        <th scope="col" class="px-5 py-3 font-medium">Kategori</th>
                        <th scope="col" class="px-5 py-3 font-medium">Kode</th>
                        <th scope="col" class="px-5 py-3 text-right font-medium">Peralatan</th>
                        <th scope="col" class="px-5 py-3 font-medium">Dipakai aturan</th>
                        <th scope="col" class="px-3 py-3"><span class="sr-only">Aksi</span></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @foreach ($categories as $category)
                        @php
                            $rulesUsing = $ruleUsage[$category->code] ?? [];
                            $fill = [
                                'id' => $category->id,
                                'title' => 'Ubah kategori '.$category->name,
                                'fields' => ['name' => $category->name, 'code' => $category->code, 'description' => $category->description],
                            ];
                        @endphp
                        <tr>
                            <td class="px-5 py-3">
                                <p class="font-semibold text-ink">{{ $category->name }}</p>
                                @if ($category->description)
                                    <p class="text-xs text-slate-500">{{ $category->description }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3 font-mono text-xs text-electric">{{ $category->code }}</td>
                            <td class="px-5 py-3 text-right tabular-nums">{{ $category->appliances_count }}</td>
                            <td class="px-5 py-3">
                                @forelse ($rulesUsing as $code)
                                    <a href="{{ route('dashboard.rules') }}#{{ $code }}" class="mr-1 inline-block rounded-md bg-navy px-1.5 py-0.5 text-xs font-semibold text-white">{{ $code }}</a>
                                @empty
                                    <span class="text-slate-400">—</span>
                                @endforelse
                            </td>
                            <td class="px-3 py-2">
                                <div class="flex justify-end gap-1">
                                    <button type="button" class="btn-ghost px-2" data-dialog-open="dialog-edit-category" data-fill="{{ json_encode($fill) }}" title="Ubah {{ $category->name }}">
                                        <x-icon name="pencil" class="size-4" />
                                        <span class="sr-only">Ubah {{ $category->name }}</span>
                                    </button>
                                    @if ($category->appliances_count === 0)
                                        <form method="POST" action="{{ route('admin.categories.destroy', $category) }}" onsubmit="return confirm(@js('Hapus kategori '.$category->name.'?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn-ghost px-2 text-red-700 hover:bg-red-50" title="Hapus {{ $category->name }}">
                                                <x-icon name="trash" class="size-4" />
                                                <span class="sr-only">Hapus {{ $category->name }}</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="btn-ghost cursor-not-allowed px-2 text-slate-300" title="Masih dipakai {{ $category->appliances_count }} peralatan">
                                            <x-icon name="trash" class="size-4" />
                                            <span class="sr-only">Tidak bisa dihapus, masih dipakai</span>
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <x-dialog id="dialog-add-category" title="Tambah kategori peralatan">
        @include('admin.partials.category-form', ['mode' => 'create'])
    </x-dialog>
    <x-dialog id="dialog-edit-category" title="Ubah kategori peralatan">
        @include('admin.partials.category-form', ['mode' => 'edit'])
    </x-dialog>
@endsection
