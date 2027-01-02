@extends('layouts.app')

@section('title', 'Riwayat Foto Anda | FotoLens')

@section('content')
    <div class="enter-rise mb-10 flex flex-col gap-5 border-b border-[var(--border-hairline)] pb-7 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <p class="mb-2 inline-flex items-center gap-1.5 font-mono text-[11px] text-[var(--text-muted)]">
                <x-icon name="lock" class="h-3.5 w-3.5" />
                <span>Tersimpan di browser ini &middot; Otomatis bersih {{ $retentionHours ?? 72 }} jam</span>
            </p>
            <h1 class="font-editorial text-3xl font-normal leading-[1.1] tracking-[-0.03em] text-[var(--text-primary)] sm:text-4xl">
                Riwayat Foto Anda
            </h1>
            <p class="mt-2 max-w-[58ch] text-sm leading-[1.65] text-[var(--text-secondary)]">
                Daftar foto yang pernah Anda periksa dari browser ini. Pengunjung di perangkat lain tidak bisa melihat daftar ini, kecuali Anda membagikan tautan laporannya.
            </p>
        </div>

        <a
            href="{{ route('scans.create') }}"
            class="inline-flex shrink-0 items-center justify-center gap-1.5 rounded-[5px] bg-[var(--cta-bg)] px-4 py-2 text-xs font-medium text-[var(--cta-text)] transition duration-150 hover:bg-[var(--cta-hover)] active:scale-[0.98]"
        >
            <x-icon name="plus" class="h-3.5 w-3.5" />
            <span>Periksa Foto Baru</span>
        </a>
    </div>

    {{-- Minimalist Verdict Filter Tabs --}}
    <div class="mb-7 flex flex-wrap items-center gap-1.5" role="navigation" aria-label="Filter berdasarkan status verdict">
        <a
            href="{{ route('scans.history') }}"
            class="inline-flex items-center gap-2 rounded-[5px] border px-3 py-1.5 text-xs font-medium transition duration-150 {{ $activeVerdict === null ? 'border-[var(--text-primary)] bg-[var(--cta-bg)] text-[var(--cta-text)]' : 'border-[var(--border-hairline)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)]' }}"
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
                class="inline-flex items-center gap-2 rounded-[5px] border px-3 py-1.5 text-xs font-medium transition duration-150 {{ $isSelected ? 'border-[var(--text-primary)] bg-[var(--cta-bg)] text-[var(--cta-text)]' : 'border-[var(--border-hairline)] bg-[var(--bg-surface)] text-[var(--text-secondary)] hover:border-[var(--border-strong)] hover:text-[var(--text-primary)]' }}"
            >
                <span>{{ $verdictOption->shortLabel() }}</span>
                <span class="font-mono text-[11px] tabular-nums opacity-75">{{ $optionCount }}</span>
            </a>
        @endforeach
    </div>

    @if ($scans->isEmpty())
        <div class="rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-6 py-16 text-center">
            <div class="mx-auto mb-3 flex h-10 w-10 items-center justify-center rounded-[6px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] text-[var(--text-muted)]">
                <x-icon name="images" class="h-5 w-5" />
            </div>
            <h2 class="font-editorial text-xl font-normal text-[var(--text-primary)]">Belum ada foto yang diperiksa</h2>
            <p class="mx-auto mt-1.5 max-w-md text-xs leading-relaxed text-[var(--text-muted)]">
                @if ($activeVerdict !== null)
                    Tidak ada foto dengan hasil {{ $activeVerdict->label() }} di riwayat browser ini.
                @else
                    Unggah foto pertama Anda untuk melihat data EXIF, peta kompresi ELA, dan hasil pemeriksaan visualnya.
                @endif
            </p>
            <div class="mt-5 flex items-center justify-center gap-3">
                @if ($activeVerdict !== null)
                    <a
                        href="{{ route('scans.history') }}"
                        class="rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-4 py-2 text-xs font-medium text-[var(--text-primary)] transition hover:border-[var(--text-primary)]"
                    >
                        Tampilkan Semua
                    </a>
                @endif
                <a
                    href="{{ route('scans.create') }}"
                    class="rounded-[5px] bg-[var(--cta-bg)] px-4 py-2 text-xs font-medium text-[var(--cta-text)] transition hover:bg-[var(--cta-hover)]"
                >
                    Periksa Foto
                </a>
            </div>
        </div>
    @else
        {{-- Mobile Explicit Collapse (< 768px): Hairline Rows --}}
        <div class="divide-y divide-[var(--border-hairline)] border-y border-[var(--border-hairline)] md:hidden">
            @foreach ($scans as $scan)
                <a href="{{ route('scans.show', $scan) }}" class="flex items-start gap-3.5 py-4 transition hover:bg-[var(--bg-surface)]/70">
                    <div class="specimen-stage h-14 w-20 shrink-0 overflow-hidden rounded-[6px] border border-[var(--border-hairline)]" data-backdrop="grid">
                        <img
                            src="{{ $scan->imageUrl() }}"
                            alt="Foto {{ $scan->original_filename }}"
                            class="h-full w-full object-cover"
                            loading="lazy"
                        >
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="inline-block rounded-full border px-2 py-0.5 text-[10px] font-medium uppercase tracking-[0.05em] {{ $scan->verdict->badgeClasses() }}">
                                {{ $scan->verdict->shortLabel() }}
                            </span>
                            <span class="font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                                {{ $scan->created_at?->format('d M, H:i') }}
                            </span>
                        </div>
                        <p class="mt-1.5 truncate text-sm font-medium text-[var(--text-primary)]">
                            {{ $scan->original_filename }}
                        </p>
                        <p class="mt-1 font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                            AI {{ $scan->ai_probability_score }}% &middot; EDIT {{ $scan->edit_probability_score }}% &middot; {{ $scan->formattedFileSize() }}
                        </p>
                    </div>
                </a>
            @endforeach
        </div>

        {{-- Desktop Editorial Ledger Table (>= 768px): Flat Document Lines --}}
        <div class="hidden overflow-hidden rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] md:block">
            <table class="min-w-full divide-y divide-[var(--border-hairline)] text-left text-sm">
                <thead class="bg-[var(--bg-canvas)]/60 font-mono text-[11px] font-normal uppercase tracking-[0.05em] text-[var(--text-muted)]">
                    <tr>
                        <th scope="col" class="px-5 py-3">Foto</th>
                        <th scope="col" class="px-4 py-3">Waktu</th>
                        <th scope="col" class="px-4 py-3">Indikasi AI</th>
                        <th scope="col" class="px-4 py-3">Indikasi Editan</th>
                        <th scope="col" class="px-4 py-3">Hasil</th>
                        <th scope="col" class="px-5 py-3 text-right">Laporan</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--border-hairline)]">
                    @foreach ($scans as $scan)
                        <tr class="transition-colors hover:bg-[var(--bg-canvas)]/55">
                            <td class="px-5 py-3.5">
                                <div class="flex items-center gap-3.5">
                                    <a href="{{ route('scans.show', $scan) }}" class="specimen-stage h-12 w-16 shrink-0 overflow-hidden rounded-[6px] border border-[var(--border-hairline)]" data-backdrop="grid">
                                        <img
                                            src="{{ $scan->imageUrl() }}"
                                            alt="Foto {{ $scan->original_filename }}"
                                            class="h-full w-full object-cover"
                                            loading="lazy"
                                        >
                                    </a>
                                    <div class="min-w-0">
                                        <a href="{{ route('scans.show', $scan) }}" class="block max-w-xs truncate font-medium text-[var(--text-primary)] underline decoration-transparent underline-offset-4 transition hover:decoration-[var(--text-primary)]">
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
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-medium text-[var(--text-primary)] tabular-nums">
                                {{ $scan->ai_probability_score }}%
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5 font-mono text-xs font-medium text-[var(--text-primary)] tabular-nums">
                                {{ $scan->edit_probability_score }}%
                            </td>
                            <td class="whitespace-nowrap px-4 py-3.5">
                                <span class="inline-block rounded-full border px-2.5 py-0.5 text-[10.5px] font-medium uppercase tracking-[0.05em] {{ $scan->verdict->badgeClasses() }}">
                                    {{ $scan->verdict->shortLabel() }}
                                </span>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                <div class="inline-flex items-center justify-end gap-1.5">
                                    <a
                                        href="{{ route('scans.show', $scan) }}"
                                        class="inline-flex items-center gap-1 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-3 py-1.5 text-xs font-medium text-[var(--text-primary)] transition hover:border-[var(--text-primary)]"
                                    >
                                        <span>Buka</span>
                                        <x-icon name="arrow-right" class="h-3 w-3" />
                                    </a>

                                    <form method="POST" action="{{ route('scans.destroy', $scan) }}" class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button
                                            type="submit"
                                            title="Hapus laporan dan berkas foto"
                                            aria-label="Hapus laporan {{ $scan->original_filename }}"
                                            class="inline-flex items-center justify-center rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] p-1.5 text-[var(--text-muted)] transition hover:border-[#f3cfd1] hover:bg-[#fdebec] hover:text-[#932927] dark:hover:border-[#472729] dark:hover:bg-[#2c191a] dark:hover:text-[#f2a7a9]"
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
            <div class="mt-5">
                {{ $scans->links() }}
            </div>
        @endif
    @endif
@endsection
