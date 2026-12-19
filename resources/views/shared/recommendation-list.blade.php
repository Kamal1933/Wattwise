{{-- Expects: $recommendations (sorted), $severityCounts; optional $emptyMessage, $showFilter, $showStatusActions --}}
@if ($recommendations->isEmpty())
    <div class="card flex items-center gap-4 p-6 text-sm text-slate-600">
        <span class="grid size-10 shrink-0 place-items-center rounded-full bg-emerald-50 text-emerald-600">
            <x-icon name="check" />
        </span>
        {{ $emptyMessage ?? 'Tidak ada aturan yang terpicu. Pemakaian peralatan Anda sudah dalam batas wajar.' }}
    </div>
@else
    @if ($showFilter ?? true)
        <div class="mb-4 flex flex-wrap justify-end gap-1.5" role="group" aria-label="Saring berdasarkan tingkat">

                <button type="button" data-severity-filter="all" aria-pressed="true" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-600 aria-pressed:border-navy aria-pressed:bg-navy aria-pressed:text-white">
                    Semua <span class="tabular-nums">{{ $recommendations->count() }}</span>
                </button>
                @foreach ($severityMeta as $severity => $meta)
                    @if ($severityCounts->has($severity))
                        <button type="button" data-severity-filter="{{ $severity }}" aria-pressed="false" class="rounded-full border border-slate-200 bg-white px-3 py-1.5 text-sm font-medium text-slate-600 aria-pressed:border-navy aria-pressed:bg-navy aria-pressed:text-white">
                            {{ $meta['label'] }} <span class="tabular-nums">{{ $severityCounts[$severity] }}</span>
                        </button>
                    @endif
                @endforeach
        </div>
    @endif

    <div class="grid grid-cols-1 gap-4 xl:grid-cols-2">
        @foreach ($recommendations as $rec)
            @php
                $meta = $severityMeta[$rec->severity] ?? $severityMeta['low'];
                $steps = collect(preg_split('/\r\n|\r|\n/', (string) $rec->actionable_steps))
                    ->map(fn ($line) => trim(preg_replace('/^\d+[.)]\s*/', '', $line)))
                    ->filter();
            @endphp
            @php $isOpen = $rec->isOpen(); @endphp
            <article id="rec-{{ $rec->id }}" data-severity="{{ $rec->severity }}" data-status="{{ $rec->status }}" class="card relative flex scroll-mt-24 flex-col overflow-hidden p-5 pl-6 {{ $isOpen ? '' : 'bg-ice/70' }}">
                <span class="absolute inset-y-0 left-0 w-1 {{ $meta['rail'] }}" aria-hidden="true"></span>

                <div class="flex flex-wrap items-center gap-2">
                    <span class="rounded-md px-2 py-0.5 text-xs font-semibold {{ $meta['pill'] }}">{{ $meta['label'] }}</span>
                    <span class="text-xs text-slate-400">{{ $rec->rule_code }}</span>
                    @if ($rec->estimated_cost_saving > 0)
                        <span class="ml-auto rounded-md bg-emerald-50 px-2 py-0.5 text-xs font-semibold text-emerald-800 tabular-nums">
                            Hemat {{ $rupiah($rec->estimated_cost_saving) }}/bln
                        </span>
                    @endif
                </div>

                <h3 class="mt-3 font-semibold {{ $isOpen ? 'text-navy' : 'text-slate-500' }}">{{ $rec->title }}</h3>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-600">{{ $rec->recommendation_text }}</p>

                @if ($steps->isNotEmpty())
                    <ol class="mt-4 space-y-2 text-sm text-slate-700">
                        @foreach ($steps as $step)
                            <li class="flex gap-2.5">
                                <span class="grid size-5 shrink-0 place-items-center rounded-full bg-electric-50 text-xs font-semibold text-electric">{{ $loop->iteration }}</span>
                                <span>{{ $step }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif

                @if ($showStatusActions ?? true)
                    @php
                        $statusTone = [
                            'active' => 'bg-slate-100 text-slate-700',
                            'acknowledged' => 'bg-electric-50 text-electric',
                            'implemented' => 'bg-emerald-50 text-emerald-800',
                            'dismissed' => 'bg-slate-200 text-slate-600',
                        ][$rec->status] ?? 'bg-slate-100 text-slate-700';
                        $actions = match ($rec->status) {
                            'implemented', 'dismissed' => ['active' => 'Buka lagi'],
                            default => ['implemented' => 'Sudah dijalankan', 'dismissed' => 'Abaikan'],
                        };
                    @endphp
                    <div class="mt-4 flex flex-wrap items-center gap-2 border-t border-slate-100 pt-3">
                        <span class="inline-flex items-center gap-1 rounded-md px-2 py-0.5 text-xs font-semibold {{ $statusTone }}">
                            @if ($rec->status === 'implemented') <x-icon name="check" class="size-3.5" /> @endif
                            {{ $rec->statusLabel() }}
                        </span>
                        <div class="ml-auto flex flex-wrap gap-1.5">
                            @foreach ($actions as $status => $label)
                                <form method="POST" action="{{ route('recommendations.status', $rec) }}">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="status" value="{{ $status }}">
                                    <button type="submit" class="btn-secondary px-3 py-1.5 text-xs {{ $status === 'implemented' ? 'text-emerald-800' : '' }}">
                                        @if ($status === 'implemented') <x-icon name="check" class="size-3.5" /> @endif
                                        {{ $label }}
                                    </button>
                                </form>
                            @endforeach
                        </div>
                    </div>
                @endif

                <details class="group mt-3 border-t border-slate-100 pt-3">
                    <summary class="flex cursor-pointer list-none items-center gap-1.5 text-sm font-medium text-electric select-none hover:text-electric-600">
                        <x-icon name="chevron" class="size-4 transition-transform group-open:rotate-90" />
                        Kenapa saran ini muncul?
                    </summary>
                    <p class="mt-2 rounded-lg bg-ice p-3 text-sm leading-relaxed text-slate-600">{{ $rec->explanation_evidence }}</p>
                </details>
            </article>
        @endforeach
    </div>
@endif
