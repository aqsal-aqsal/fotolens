@extends('layouts.app')

@section('title', 'Riwayat Analisis Foto — FotoLens')

@section('content')
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-950 sm:text-3xl">Riwayat Analisis Foto</h1>
            <p class="mt-1 text-sm text-slate-600">
                Daftar seluruh pemeriksaan forensik yang tersimpan beserta skor indikasi AI, skor editan, dan status penilaian.
            </p>
        </div>

        <a
            href="{{ route('scans.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2.5 text-xs font-semibold text-white transition hover:bg-slate-800"
        >
            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" d="M12 5v14M5 12h14"></path>
            </svg>
            <span>Analisis Foto Baru</span>
        </a>
    </div>

    {{-- Filter Status Verdict --}}
    <div class="mb-6 flex flex-wrap items-center gap-2" role="navigation" aria-label="Filter berdasarkan status verdict">
        <a
            href="{{ route('scans.history') }}"
            class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition {{ $activeVerdict === null ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:text-slate-950' }}"
        >
            <span>Semua Status</span>
            <span class="rounded px-1.5 py-0.5 font-mono text-[11px] {{ $activeVerdict === null ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                {{ $totalCount }}
            </span>
        </a>

        @foreach ($verdicts as $verdictOption)
            @php
                $isSelected = $activeVerdict === $verdictOption;
                $optionCount = $countsByVerdict[$verdictOption->value] ?? 0;
            @endphp
            <a
                href="{{ route('scans.history', ['verdict' => $verdictOption->value]) }}"
                class="inline-flex items-center gap-2 rounded-lg border px-3.5 py-2 text-xs font-semibold transition {{ $isSelected ? 'border-slate-900 bg-slate-900 text-white' : 'border-slate-200 bg-white text-slate-700 hover:border-slate-300 hover:text-slate-950' }}"
            >
                <span class="h-2 w-2 rounded-full {{ $verdictOption->dotClasses() }}"></span>
                <span>{{ $verdictOption->shortLabel() }}</span>
                <span class="rounded px-1.5 py-0.5 font-mono text-[11px] {{ $isSelected ? 'bg-white/20 text-white' : 'bg-slate-100 text-slate-600' }}">
                    {{ $optionCount }}
                </span>
            </a>
        @endforeach
    </div>

    @if ($scans->isEmpty())
        <div class="rounded-xl border border-slate-200 bg-white px-6 py-14 text-center">
            <div class="mx-auto mb-3 flex h-11 w-11 items-center justify-center rounded-xl border border-slate-200 bg-slate-50 text-slate-600">
                <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <rect x="3" y="4" width="18" height="16" rx="2"></rect>
                    <circle cx="8.5" cy="9.5" r="1.5"></circle>
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 15-4.5-4.5L7 20"></path>
                </svg>
            </div>
            <h2 class="text-base font-bold text-slate-950">Belum ada data analisis yang cocok</h2>
            <p class="mx-auto mt-1 max-w-md text-xs leading-relaxed text-slate-500">
                @if ($activeVerdict !== null)
                    Tidak ditemukan riwayat pemindaian dengan status <strong>{{ $activeVerdict->label() }}</strong>.
                @else
                    Belum ada foto yang dipindai. Unggah foto pertama Anda untuk melihat laporan forensik lengkap.
                @endif
            </p>
            <div class="mt-5 flex items-center justify-center gap-3">
                @if ($activeVerdict !== null)
                    <a href="{{ route('scans.history') }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Reset Filter
                    </a>
                @endif
                <a href="{{ route('scans.create') }}" class="rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white hover:bg-slate-800">
                    Mulai Analisis Foto
                </a>
            </div>
        </div>
    @else
        <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                    <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wider text-slate-500">
                        <tr>
                            <th scope="col" class="px-5 py-3.5">Foto</th>
                            <th scope="col" class="px-4 py-3.5">Waktu Scan</th>
                            <th scope="col" class="px-4 py-3.5">Skor AI</th>
                            <th scope="col" class="px-4 py-3.5">Skor Editan</th>
                            <th scope="col" class="px-4 py-3.5">Status Verdict</th>
                            <th scope="col" class="px-5 py-3.5 text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100 bg-white">
                        @foreach ($scans as $scan)
                            <tr class="transition hover:bg-slate-50/80">
                                <td class="px-5 py-3.5">
                                    <div class="flex items-center gap-3.5">
                                        <a href="{{ route('scans.show', $scan) }}" class="checkerboard-bg h-12 w-16 shrink-0 overflow-hidden rounded-lg border border-slate-200">
                                            <img
                                                src="{{ $scan->imageUrl() }}"
                                                alt="{{ $scan->original_filename }}"
                                                class="h-full w-full object-cover"
                                                loading="lazy"
                                            >
                                        </a>
                                        <div class="min-w-0">
                                            <a href="{{ route('scans.show', $scan) }}" class="block max-w-[220px] truncate font-semibold text-slate-900 hover:underline sm:max-w-xs">
                                                {{ $scan->original_filename }}
                                            </a>
                                            <p class="mt-0.5 font-mono text-[11px] text-slate-500">
                                                {{ $scan->dimensionsLabel() }} &bull; {{ $scan->formattedFileSize() }}
                                            </p>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <p class="font-mono text-xs text-slate-800">{{ $scan->created_at?->format('d M Y, H:i') }}</p>
                                    <p class="text-[11px] text-slate-500">{{ $scan->created_at?->diffForHumans() }}</p>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="w-28">
                                        <div class="flex items-center justify-between font-mono text-xs">
                                            <span class="font-semibold text-slate-900">{{ $scan->ai_probability_score }}%</span>
                                        </div>
                                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div
                                                class="h-full rounded-full {{ $scan->ai_probability_score >= 70 ? 'bg-rose-600' : ($scan->ai_probability_score >= 35 ? 'bg-amber-500' : 'bg-emerald-600') }}"
                                                style="width: {{ $scan->ai_probability_score }}%"
                                            ></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <div class="w-28">
                                        <div class="flex items-center justify-between font-mono text-xs">
                                            <span class="font-semibold text-slate-900">{{ $scan->edit_probability_score }}%</span>
                                        </div>
                                        <div class="mt-1.5 h-1.5 w-full overflow-hidden rounded-full bg-slate-200">
                                            <div
                                                class="h-full rounded-full {{ $scan->edit_probability_score >= 70 ? 'bg-amber-500' : ($scan->edit_probability_score >= 35 ? 'bg-amber-400' : 'bg-emerald-600') }}"
                                                style="width: {{ $scan->edit_probability_score }}%"
                                            ></div>
                                        </div>
                                    </div>
                                </td>
                                <td class="whitespace-nowrap px-4 py-3.5">
                                    <span class="inline-flex items-center gap-1.5 rounded-full border px-2.5 py-1 text-xs font-semibold {{ $scan->verdict->badgeClasses() }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $scan->verdict->dotClasses() }}"></span>
                                        {{ $scan->verdict->shortLabel() }}
                                    </span>
                                </td>
                                <td class="whitespace-nowrap px-5 py-3.5 text-right">
                                    <a
                                        href="{{ route('scans.show', $scan) }}"
                                        class="inline-flex items-center gap-1 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-semibold text-slate-800 transition hover:border-slate-900 hover:bg-slate-900 hover:text-white"
                                    >
                                        <span>Detail</span>
                                        <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($scans->hasPages())
                <div class="border-t border-slate-200 bg-slate-50/50 px-5 py-3.5">
                    {{ $scans->links() }}
                </div>
            @endif
        </div>
    @endif
@endsection
