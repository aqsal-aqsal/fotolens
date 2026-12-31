@extends('layouts.app')

@section('title', 'Riwayat Analisis Foto | FotoLens')

@section('content')
    <div class="enter-rise mb-8 flex flex-col gap-4 border-b border-[var(--border-hairline)] pb-6 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <div class="mb-2 inline-flex items-center gap-1.5 rounded-md border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-2.5 py-1 font-mono text-[11px] font-medium text-[var(--text-secondary)]">
                <x-icon name="lock" class="h-3.5 w-3.5 text-[var(--accent)]" />
                <span>Arsip Privat Sesi Browser &middot; Retensi {{ $retentionHours ?? 72 }} Jam</span>
            </div>
            <h1 class="font-display text-2xl font-bold tracking-[-0.025em] text-[var(--text-primary)] sm:text-3xl">
                Arsip Pemeriksaan Citra
            </h1>
            <p class="mt-1.5 max-w-[60ch] text-sm text-[var(--text-secondary)]">
                Daftar laporan forensik yang dipindai dari sesi browser ini. Pengunjung perangkat lain tidak dapat melihat daftar ini kecuali Anda membagikan tautan laporan ULID secara langsung.
            </p>
        </div>

        <a
            href="{{ route('scans.create') }}"
            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-md bg-[var(--accent)] px-4 py-2.5 text-xs font-semibold text-white transition duration-200 hover:bg-[var(--accent-hover)] active:scale-[0.985]"
        >
            <x-icon name="plus" class="h-3.5 w-3.5" />
            <span>Inspeksi Foto Baru</span>
        </a>
    </div>

    {{-- Segmented Verdict Filter Tabs --}}
    <div class="mb-6 flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Filter berdasarkan status verdict">
        <a
            href="{{ route('scans.history') }}"
            class="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-xs font-semibold transition duration-150 {{ $activeVerdict === null ? 'border-[var(--text-primary)] bg-[var(--text-primary)] text-[var(--bg-surface)]' : 'border-[var(--border-hairline)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)]' }}"
        >
            <span>Semua</span>
            <span class="font-mono text-[11px] tabular-nums opacity-75">{{ $totalCount }}</span>
        </a>

        @foreach ($verdicts as $verdictOption)
            @php
                $isSelected = $activeVerdict === $verdictOption;
                $optionCount = $countsByVerdict[$verdictOption->value] ?? 0;
            @endphp
            <a
                href="{{ route('scans.history', ['verdict' => $verdictOption->value]) }}"
                class="inline-flex items-center gap-2 rounded-md border px-3 py-1.5 text-xs font-semibold transition duration-150 {{ $isSelected ? 'border-[var(--text-primary)] bg-[var(--text-primary)] text-[var(--bg-surface)]' : 'border-[var(--border-hairline)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)]' }}"
            >
                <span>{{ $verdictOption->shortLabel() }}</span>
                <span class="font-mono text-[11px] tabular-nums opacity-75">{{ $optionCount }}</span>
            </a>
        @endforeach
    </div>

    @if ($scans->isEmpty())
        <div class="rounded-lg border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-6 py-16 text-center">
            <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-md border border-[var(--border-hairline)] bg-[var(--bg-canvas)] text-[var(--text-muted)]">
                <x-icon name="images" class="h-5 w-5" />
            </div>
            <h2 class="font-display text-base font-bold text-[var(--text-primary)]">Belum ada catatan spesimen</h2>
            <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-[var(--text-muted)]">
                @if ($activeVerdict !== null)
                    Tidak ditemukan riwayat pemeriksaan dengan klasifikasi <strong>{{ $activeVerdict->label() }}</strong>.
                @else
                    Arsip pemeriksaan masih kosong. Unggah foto pertama Anda di meja inspeksi untuk menghasilkan laporan forensik.
                @endif
            </p>
            <div class="mt-5 flex items-center justify-center gap-3">
                @if ($activeVerdict !== null)
                    <a
                        href="{{ route('scans.history') }}"
                        class="rounded-md border border-[var(--border-strong)] bg-[var(--bg-canvas)] px-4 py-2 text-xs font-semibold text-[var(--text-primary)] transition hover:border-[var(--accent)]"
                    >
                        Tampilkan Semua
                    </a>
                @endif
                <a
                    href="{{ route('scans.create') }}"
                    class="rounded-md bg-[var(--accent)] px-4 py-2 text-xs font-semibold text-white transition hover:bg-[var(--accent-hover)]"
                >
                    Mulai Inspeksi
                </a>
            </div>
        </div>
    @else
        {{-- Mobile Explicit Collapse (< 768px): Stacked Dossier Rows --}}
        <div class="divide-y divide-[var(--border-hairline)] overflow-hidden rounded-lg border border-[var(--border-hairline)] bg-[var(--bg-surface)] md:hidden">
            @foreach ($scans as $scan)
                <a href="{{ route('scans.show', $scan) }}" class="flex items-start gap-3.5 p-4 transition hover:bg-[var(--bg-subtle)]/50">
                    <div class="specimen-stage h-14 w-20 shrink-0 overflow-hidden rounded-md border border-[var(--border-hairline)]" data-backdrop="grid">
                        <img
                            src="{{ $scan->imageUrl() }}"
                            alt="Spesimen {{ $scan->original_filename }}"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        >
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-block rounded-md border px-2 py-0.5 text-[10px] font-semibold {{ $scan->verdict->badgeClasses() }}">
                                {{ $scan->verdict->shortLabel() }}
                            </span>
                            <span class="font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                                {{ $scan->created_at?->format('d M, H:i') }}
                            </span>
                        </div>
                        <p class="mt-1.5 truncate text-sm font-semibold text-[var(--text-primary)]">
                            {{ $scan->original_filename }}
                        </p>
                        <p class="mt-1 font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                            AI {{ $scan->ai_probability_score }}% &middot; EDIT {{ $scan->edit_probability_score }}% &middot; {{ $scan->formattedFileSize() }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Desktop Archive Ledger Table (>= 768px) --}}
        <div class="hidden overflow-hidden rounded-lg border border-[var(--border-hairline)] bg-[var(--bg-surface)] md:block">
            <table class="min-w-full divide-y divide-[var(--border-hairline)] text-left text-sm">
                <thead class="bg-[var(--bg-canvas)]/70 font-mono text-[11px] font-medium uppercase tracking-wider text-[var(--text-muted)]">
                    <tr>
                        <th scope="col" class="px-5 py-3">Spesimen</th>
                        <th scope="col" class="px-4 py-3">Waktu Uji</th>
                        <th scope="col" class="px-4 py-3">Sintesis AI</th>
                        <th scope="col" class="px-4 py-3">Editan Manual</th>
                        <th scope="col" class="px-4 py-3">Klasifikasi</th>
                        <th scope="col" class="px-5 py-3 text-right">Laporan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border-hairline)]">
                    @foreach ($scans as $scan)
                        <tr class="transition-colors hover:bg-[var(--bg-subtle)]/45">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3.5">
                                    <a href="{{ route('scans.show', $scan) }}" class="specimen-stage h-12 w-16 shrink-0 overflow-hidden rounded-md border border-[var(--border-hairline)]" data-backdrop="grid">
                                        <img
                                            src="{{ $scan->imageUrl() }}"
                                            alt="Spesimen {{ $scan->original_filename }}"
                                            class="h-full w-full object-cover"
                                            loading="lazy"
                                        >
                                    </a>
                                    <div class="min-w-0">
                                        <a href="{{ route('scans.show', $scan) }}" class="block max-w-xs truncate font-semibold text-[var(--text-primary)] hover:text-[var(--accent)]">
                                            {{ $scan->original_filename }}
                                        </a>
                                        <p class="mt-0.5 font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                                            {{ $scan->dimensionsLabel() }} &middot; {{ $scan->formattedFileSize() }}
                                        </p>
                                    </div>
                                </div>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <p class="font-mono text-xs text-[var(--text-primary)] tabular-nums">{{ $scan->created_at?->format('d M Y, H:i') }}</p>
                                <p class="text-[11px] text-[var(--text-muted)]">{{ $scan->created_at?->diffForHumans() }}</p>
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-[var(--text-primary)] tabular-nums">
                                {{ $scan->ai_probability_score }}%
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-semibold text-[var(--text-primary)] tabular-nums">
                                {{ $scan->edit_probability_score }}%
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-block rounded-md border px-2.5 py-0.5 text-xs font-semibold {{ $scan->verdict->badgeClasses() }}">
                                    {{ $scan->verdict->shortLabel() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('scans.show', $scan) }}"
                                        class="inline-flex items-center gap-1 rounded-md border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-3 py-1.5 text-xs font-semibold text-[var(--text-primary)] transition hover:border-[var(--accent)] hover:text-[var(--accent)]"
                                    >
                                        <span>Buka</span>
                                        <x-icon name="arrow-right" class="h-3 w-3" />
                                    </a>

                                    <form method="POST" action="{{ route('scans.destroy', $scan) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            title="Hapus laporan dan berkas citra"
                                            aria-label="Hapus laporan {{ $scan->original_filename }}"
                                            class="inline-flex items-center justify-center rounded-md border border-[var(--border-hairline)] bg-[var(--bg-canvas)] p-1.5 text-[var(--text-muted)] transition hover:border-rose-600/50 hover:bg-rose-600/10 hover:text-rose-700 dark:hover:text-rose-300"
                                        >
                                            <x-icon name="trash" class="h-3.5 w-3.5" />
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($scans->hasPages())
            <div class="mt-4">
                {{ $scans->links() }}
            </div>
        @endif
    @endif
@endsection
