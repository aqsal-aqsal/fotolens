@extends('layouts.app')

@section('title', 'Hasil Analisis Forensik #' . $scan->id . ' — FotoLens')

@php
    $exif = is_array($scan->exif_data) ? $scan->exif_data : [];
    $rubrics = is_array($scan->rubric_breakdown) ? $scan->rubric_breakdown : [];
    $anomalies = is_array($scan->detected_anomalies) ? $scan->detected_anomalies : [];

    $aiScore = $scan->ai_probability_score;
    $editScore = $scan->edit_probability_score;

    $aiBarColor = $aiScore >= 70 ? 'bg-rose-600' : ($aiScore >= 35 ? 'bg-amber-500' : 'bg-emerald-600');
    $aiTextColor = $aiScore >= 70 ? 'text-rose-700' : ($aiScore >= 35 ? 'text-amber-700' : 'text-emerald-700');
    $aiLevelLabel = $aiScore >= 70 ? 'Indikasi Tinggi' : ($aiScore >= 35 ? 'Indikasi Sedang' : 'Indikasi Rendah');

    $editBarColor = $editScore >= 70 ? 'bg-amber-500' : ($editScore >= 35 ? 'bg-amber-400' : 'bg-emerald-600');
    $editTextColor = $editScore >= 70 ? 'text-amber-800' : ($editScore >= 35 ? 'text-amber-700' : 'text-emerald-700');
    $editLevelLabel = $editScore >= 70 ? 'Indikasi Tinggi' : ($editScore >= 35 ? 'Indikasi Sedang' : 'Indikasi Rendah');

    $cameraSummary = trim(implode(' ', array_filter([
        $exif['camera_make'] ?? null,
        $exif['camera_model'] ?? null,
    ])));

    $exposureSummary = implode(' · ', array_filter([
        $exif['aperture'] ?? null,
        $exif['exposure_time'] ?? null,
        ! empty($exif['iso']) ? 'ISO ' . $exif['iso'] : null,
        $exif['focal_length'] ?? null,
    ]));
@endphp

@section('content')
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-3">
            <a
                href="{{ route('scans.history') }}"
                class="inline-flex items-center gap-1.5 rounded-lg border border-slate-200 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-300 hover:text-slate-950"
            >
                <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15 18l-6-6 6-6"></path>
                </svg>
                <span>Riwayat Analisis</span>
            </a>
            <span class="font-mono text-xs text-slate-400">/</span>
            <span class="font-mono text-xs font-medium text-slate-600">Laporan #{{ $scan->id }}</span>
        </div>

        <a
            href="{{ route('scans.create') }}"
            class="inline-flex items-center justify-center gap-2 rounded-lg bg-slate-900 px-4 py-2 text-xs font-semibold text-white transition hover:bg-slate-800"
        >
            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                <path stroke-linecap="round" d="M12 5v14M5 12h14"></path>
            </svg>
            <span>Analisis Foto Baru</span>
        </a>
    </div>

    <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-start">
        {{-- Kolom Kiri: Foto & Metadata EXIF --}}
        <div class="space-y-6 lg:col-span-5">
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center justify-between border-b border-slate-200 px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-semibold text-slate-900" title="{{ $scan->original_filename }}">
                            {{ $scan->original_filename }}
                        </p>
                        <p class="font-mono text-[11px] text-slate-500">
                            {{ strtoupper(str_replace('image/', '', $scan->mime_type)) }} &bull; {{ $scan->dimensionsLabel() }} &bull; {{ $scan->formattedFileSize() }}
                        </p>
                    </div>
                    <a
                        href="{{ $scan->imageUrl() }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex shrink-0 items-center gap-1 rounded border border-slate-200 px-2.5 py-1 text-[11px] font-medium text-slate-700 transition hover:border-slate-400 hover:text-slate-950"
                    >
                        <span>Buka Asli</span>
                        <svg class="h-3 w-3" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M7 17 17 7M9 7h8v8"></path>
                        </svg>
                    </a>
                </div>

                <div class="checkerboard-bg flex max-h-[520px] items-center justify-center p-4">
                    <img
                        src="{{ $scan->imageUrl() }}"
                        alt="Foto hasil analisis {{ $scan->original_filename }}"
                        class="max-h-[480px] w-auto rounded border border-slate-200/80 object-contain"
                    >
                </div>
            </div>

            {{-- Ringkasan Metadata EXIF --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5" aria-labelledby="exif-heading">
                <div class="flex items-center justify-between border-b border-slate-100 pb-3.5">
                    <div>
                        <h2 id="exif-heading" class="text-sm font-bold text-slate-950">Ringkasan Metadata EXIF &amp; Teknis</h2>
                        <p class="text-xs text-slate-500">Diekstrak langsung dari header biner file sebelum analisis AI</p>
                    </div>
                    @if (! empty($exif['has_exif']))
                        <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-slate-700">
                            EXIF Tersedia
                        </span>
                    @else
                        <span class="rounded-full border border-slate-200 bg-slate-50 px-2.5 py-0.5 font-mono text-[10px] font-semibold uppercase text-slate-500">
                            Tanpa EXIF
                        </span>
                    @endif
                </div>

                <dl class="mt-4 divide-y divide-slate-100 text-xs">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Perangkat Kamera</dt>
                        <dd class="text-right font-medium text-slate-900">{{ $cameraSummary !== '' ? $cameraSummary : 'Tidak tercatat' }}</dd>
                    </div>

                    @if (! empty($exif['lens_model']))
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-slate-500">Model Lensa</dt>
                            <dd class="text-right font-medium text-slate-900">{{ $exif['lens_model'] }}</dd>
                        </div>
                    @endif

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Software / Pemroses</dt>
                        <dd class="text-right">
                            @if (! empty($exif['software']))
                                <span class="inline-flex items-center gap-1.5 font-medium {{ ! empty($exif['software_suspicious']) ? 'rounded border border-amber-200 bg-amber-50 px-2 py-0.5 text-amber-900' : 'text-slate-900' }}">
                                    {{ $exif['software'] }}
                                </span>
                            @else
                                <span class="text-slate-500">Tidak tercatat</span>
                            @endif
                        </dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Tanggal Pengambilan</dt>
                        <dd class="text-right font-mono text-slate-900">{{ $exif['captured_at'] ?? 'Tidak tercatat' }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Parameter Eksposur</dt>
                        <dd class="text-right font-mono text-slate-900">{{ $exposureSummary !== '' ? $exposureSummary : 'Tidak tercatat' }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Koordinat GPS</dt>
                        <dd class="text-right font-medium text-slate-900">{{ ! empty($exif['has_gps']) ? 'Tersedia di EXIF' : 'Tidak ada' }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Model Pemeriksa</dt>
                        <dd class="text-right font-mono font-medium text-slate-900">{{ $scan->model_used }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-slate-500">Waktu Scan</dt>
                        <dd class="text-right font-mono text-slate-900">{{ $scan->created_at?->format('d M Y, H:i:s') }}</dd>
                    </div>

                    @if ($scan->file_hash)
                        <div class="py-2.5">
                            <dt class="text-slate-500">SHA-256 Checksum</dt>
                            <dd class="mt-1 break-all rounded bg-slate-50 px-2.5 py-1.5 font-mono text-[11px] text-slate-600">
                                {{ $scan->file_hash }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>

        {{-- Kolom Kanan: Verdict, Skor, Rubrik, & Anomali --}}
        <div class="space-y-6 lg:col-span-7">
            {{-- Kartu Status Utama (Verdict) --}}
            <section class="rounded-xl border p-5 sm:p-6 {{ $scan->verdict->panelClasses() }}">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <span class="inline-flex items-center gap-2 rounded-full border px-3 py-1 text-xs font-bold uppercase tracking-wider {{ $scan->verdict->badgeClasses() }}">
                        <span class="h-2 w-2 rounded-full {{ $scan->verdict->dotClasses() }}"></span>
                        {{ $scan->verdict->label() }}
                    </span>
                    <span class="font-mono text-xs text-slate-500">
                        Kode: {{ $scan->verdict->value }}
                    </span>
                </div>

                <h1 class="mt-3 text-xl font-bold tracking-tight text-slate-950 sm:text-2xl">
                    {{ $scan->verdict->label() }}
                </h1>
                <p class="mt-1.5 text-sm leading-relaxed text-slate-700">
                    {{ $scan->verdict->summary() }}
                </p>

                <div class="mt-4 rounded-lg border border-slate-300/80 bg-white/90 px-4 py-3 text-xs leading-relaxed text-slate-700">
                    <span class="font-semibold text-slate-950">Disclaimer Forensik:</span>
                    Skor persentase dan kesimpulan di halaman ini merupakan <strong>estimasi indikasi probabilistik</strong> berdasarkan analisis visual AI serta metadata yang tersisa pada file, bukan pembuktian mutlak 100%.
                </div>
            </section>

            {{-- Visualisasi Skor Persentase (Gauge / Progress Bars) --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="scores-heading">
                <div class="mb-5 flex items-center justify-between">
                    <div>
                        <h2 id="scores-heading" class="text-base font-bold text-slate-950">Estimasi Skor Probabilitas</h2>
                        <p class="text-xs text-slate-500">Perbandingan sinyal sintesis AI generatif terhadap manipulasi penyuntingan manual</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    {{-- Meter Skor AI --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="flex items-baseline justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Indikasi Generate AI</p>
                                <p class="mt-0.5 text-xs font-medium {{ $aiTextColor }}">{{ $aiLevelLabel }}</p>
                            </div>
                            <span class="font-mono text-3xl font-bold tabular-nums text-slate-950">{{ $aiScore }}<span class="text-lg text-slate-500">%</span></span>
                        </div>

                        <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $aiScore }}" aria-valuemin="0" aria-valuemax="100" aria-label="Skor indikasi AI {{ $aiScore }} persen">
                            <div class="h-full rounded-full transition-all duration-500 {{ $aiBarColor }}" style="width: {{ $aiScore }}%"></div>
                        </div>

                        <div class="mt-2 flex justify-between font-mono text-[10px] text-slate-400">
                            <span>0% Alami</span>
                            <span>50%</span>
                            <span>100% Sintetis</span>
                        </div>
                    </div>

                    {{-- Meter Skor Editan Manual --}}
                    <div class="rounded-xl border border-slate-200 bg-slate-50/60 p-4">
                        <div class="flex items-baseline justify-between">
                            <div>
                                <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Indikasi Editan Manual</p>
                                <p class="mt-0.5 text-xs font-medium {{ $editTextColor }}">{{ $editLevelLabel }}</p>
                            </div>
                            <span class="font-mono text-3xl font-bold tabular-nums text-slate-950">{{ $editScore }}<span class="text-lg text-slate-500">%</span></span>
                        </div>

                        <div class="mt-4 h-3 w-full overflow-hidden rounded-full bg-slate-200" role="progressbar" aria-valuenow="{{ $editScore }}" aria-valuemin="0" aria-valuemax="100" aria-label="Skor indikasi editan manual {{ $editScore }} persen">
                            <div class="h-full rounded-full transition-all duration-500 {{ $editBarColor }}" style="width: {{ $editScore }}%"></div>
                        </div>

                        <div class="mt-2 flex justify-between font-mono text-[10px] text-slate-400">
                            <span>0% Utuh</span>
                            <span>50%</span>
                            <span>100% Dimanipulasi</span>
                        </div>
                    </div>
                </div>
            </section>

            {{-- Rincian 4 Kategori Rubrik Forensik --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="rubric-heading">
                <div class="mb-5">
                    <h2 id="rubric-heading" class="text-base font-bold text-slate-950">Rincian 4 Kategori Rubrik Forensik</h2>
                    <p class="text-xs text-slate-500">Evaluasi terstruktur pada setiap dimensi integritas visual</p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                    @foreach ($rubricLabels as $key => $meta)
                        <div class="flex flex-col rounded-xl border border-slate-200 bg-slate-50/40 p-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-800">
                                    @switch($key)
                                        @case('lighting_and_shadows')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <circle cx="12" cy="12" r="4"></circle>
                                                <path stroke-linecap="round" d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41"></path>
                                            </svg>
                                            @break
                                        @case('texture_and_noise')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"></path>
                                                <circle cx="8" cy="6" r="1.5" fill="currentColor"></circle>
                                                <circle cx="15" cy="12" r="1.5" fill="currentColor"></circle>
                                                <circle cx="10" cy="18" r="1.5" fill="currentColor"></circle>
                                            </svg>
                                            @break
                                        @case('anatomy_and_geometry')
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <polygon points="12 3 21 19 3 19"></polygon>
                                                <path stroke-linecap="round" d="M12 3v16"></path>
                                            </svg>
                                            @break
                                        @default
                                            <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                                <rect x="3" y="3" width="11" height="11" rx="2"></rect>
                                                <rect x="10" y="10" width="11" height="11" rx="2"></rect>
                                            </svg>
                                    @endswitch
                                </span>
                                <div>
                                    <h3 class="text-sm font-semibold text-slate-950">{{ $meta['title'] }}</h3>
                                    <p class="text-[11px] text-slate-500">{{ $meta['subtitle'] }}</p>
                                </div>
                            </div>

                            <p class="mt-3 text-xs leading-relaxed text-slate-700">
                                {{ $rubrics[$key] ?? 'Tidak ada catatan khusus pada kategori ini.' }}
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>

            {{-- Daftar Temuan Anomali Spesifik & Catatan Kepercayaan --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5 sm:p-6" aria-labelledby="anomalies-heading">
                <div class="flex items-center justify-between">
                    <div>
                        <h2 id="anomalies-heading" class="text-base font-bold text-slate-950">Temuan Anomali Spesifik</h2>
                        <p class="text-xs text-slate-500">Daftar kejanggalan visual atau metadata yang teridentifikasi</p>
                    </div>
                    <span class="rounded-full border border-slate-200 bg-slate-100 px-2.5 py-0.5 font-mono text-xs font-semibold text-slate-700">
                        {{ count($anomalies) }} Temuan
                    </span>
                </div>

                @if (count($anomalies) > 0)
                    <ul class="mt-4 space-y-2.5">
                        @foreach ($anomalies as $index => $anomaly)
                            <li class="flex items-start gap-3 rounded-lg border border-slate-200 bg-slate-50/70 px-3.5 py-3 text-xs leading-relaxed text-slate-800">
                                <span class="flex h-5 w-5 shrink-0 items-center justify-center rounded bg-slate-900 font-mono text-[10px] font-bold text-white">
                                    {{ $index + 1 }}
                                </span>
                                <span>{{ $anomaly }}</span>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <div class="mt-4 flex items-center gap-3 rounded-lg border border-emerald-200 bg-emerald-50/70 px-4 py-3.5 text-xs text-emerald-900">
                        <svg class="h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span>Tidak ditemukan anomali visual maupun ketidakkonsistenan struktur piksel yang menonjol pada foto ini.</span>
                    </div>
                @endif

                <div class="mt-5 border-t border-slate-100 pt-4">
                    <h3 class="text-xs font-semibold uppercase tracking-wider text-slate-500">Catatan Kepercayaan &amp; Keterbatasan Analisis</h3>
                    <p class="mt-1.5 text-xs leading-relaxed text-slate-700">
                        {{ $scan->confidence_note }}
                    </p>
                </div>
            </section>
        </div>
    </div>
@endsection
