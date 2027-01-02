@extends('layouts.app')

@section('title', 'Laporan Forensik ' . strtoupper(substr((string) $scan->public_id, -8)) . ' | FotoLens')

@php
    $exif = is_array($scan->exif_data) ? $scan->exif_data : [];
    $rubrics = is_array($scan->rubric_breakdown) ? $scan->rubric_breakdown : [];
    $anomalies = is_array($scan->detected_anomalies) ? $scan->detected_anomalies : [];

    $aiScore = max(0, min(100, (int) $scan->ai_probability_score));
    $editScore = max(0, min(100, (int) $scan->edit_probability_score));

    $aiTone = $aiScore >= 70
        ? 'text-[#932927] dark:text-[#f2a7a9]'
        : ($aiScore >= 35 ? 'text-[#7d5300] dark:text-[#ebd08c]' : 'text-[#2b5930] dark:text-[#a7d4ac]');
    $aiFill = $aiScore >= 70 ? 'fill-[#9f2f2d] dark:fill-[#e58e90]' : ($aiScore >= 35 ? 'fill-[#956400] dark:fill-[#e0be6c]' : 'fill-[#346538] dark:fill-[#8bc491]');
    $aiLevelLabel = $aiScore >= 70 ? 'Indikasi Tinggi' : ($aiScore >= 35 ? 'Indikasi Sedang' : 'Indikasi Rendah');

    $editTone = $editScore >= 70
        ? 'text-[#7d5300] dark:text-[#ebd08c]'
        : ($editScore >= 35 ? 'text-[#7d5300] dark:text-[#ebd08c]' : 'text-[#2b5930] dark:text-[#a7d4ac]');
    $editFill = $editScore >= 70 ? 'fill-[#956400] dark:fill-[#e0be6c]' : ($editScore >= 35 ? 'fill-[#b07b08] dark:fill-[#e0be6c]' : 'fill-[#346538] dark:fill-[#8bc491]');
    $editLevelLabel = $editScore >= 70 ? 'Indikasi Tinggi' : ($editScore >= 35 ? 'Indikasi Sedang' : 'Indikasi Rendah');

    $cameraSummary = trim(implode(' ', array_filter([
        $exif['camera_make'] ?? null,
        $exif['camera_model'] ?? null,
    ])));

    $exposureSummary = implode(' / ', array_filter([
        $exif['aperture'] ?? null,
        $exif['exposure_time'] ?? null,
        ! empty($exif['iso']) ? 'ISO ' . $exif['iso'] : null,
        $exif['focal_length'] ?? null,
    ]));
@endphp

@section('content')
    {{-- Top Editorial Action Bar --}}
    <div class="no-print mb-8 flex flex-col gap-3 border-b border-[var(--border-hairline)] pb-5 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex items-center gap-2.5 text-xs">
            <a
                href="{{ route('scans.history') }}"
                class="inline-flex items-center gap-1.5 font-medium text-[var(--text-secondary)] transition hover:text-[var(--text-primary)]"
            >
                <x-icon name="arrow-left" class="h-3.5 w-3.5" />
                <span>Riwayat Analisis</span>
            </a>
            <span class="text-[var(--border-strong)]">/</span>
            <span class="font-mono text-[var(--text-primary)] tabular-nums">Laporan {{ strtoupper(substr((string) $scan->public_id, -8)) }}</span>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <button
                type="button"
                data-copy-url="{{ route('scans.show', $scan) }}"
                class="inline-flex items-center gap-1.5 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-3 py-1.5 text-xs font-medium text-[var(--text-primary)] transition hover:border-[var(--text-primary)] active:scale-[0.98]"
            >
                <x-icon name="link" class="h-3.5 w-3.5" />
                <span data-copy-label>Salin Tautan</span>
            </button>

            <button
                type="button"
                data-print-report
                class="inline-flex items-center gap-1.5 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-3 py-1.5 text-xs font-medium text-[var(--text-primary)] transition hover:border-[var(--text-primary)] active:scale-[0.98]"
            >
                <x-icon name="printer" class="h-3.5 w-3.5" />
                <span>Cetak / PDF</span>
            </button>

            @if (! empty($isOwner))
                <form method="POST" action="{{ route('scans.destroy', $scan) }}" class="inline">
                    @csrf
                    @method('DELETE')
                    <button
                        type="submit"
                        class="inline-flex items-center gap-1.5 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-3 py-1.5 text-xs font-medium text-[#932927] transition hover:border-[#f3cfd1] hover:bg-[#fdebec] active:scale-[0.98] dark:text-[#f2a7a9] dark:hover:border-[#472729] dark:hover:bg-[#2c191a]"
                    >
                        <x-icon name="trash" class="h-3.5 w-3.5" />
                        <span>Hapus</span>
                    </button>
                </form>
            @endif

            <a
                href="{{ route('scans.create') }}"
                class="inline-flex items-center justify-center gap-1.5 rounded-[5px] bg-[var(--cta-bg)] px-3.5 py-1.5 text-xs font-medium text-[var(--cta-text)] transition duration-150 hover:bg-[var(--cta-hover)] active:scale-[0.98]"
            >
                <x-icon name="plus" class="h-3.5 w-3.5" />
                <span>Periksa Foto Baru</span>
            </a>
        </div>
    </div>

    {{-- Flat Bento Verdict Sheet --}}
    <section class="enter-rise mb-12 rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] p-6 sm:p-9">
        <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
            <div class="lg:col-span-7">
                <div class="flex flex-wrap items-center gap-2.5">
                    <span class="inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-medium uppercase tracking-[0.05em] {{ $scan->verdict->badgeClasses() }}">
                        {{ $scan->verdict->label() }}
                    </span>
                    <span class="font-mono text-[11px] text-[var(--text-muted)]">
                        {{ $scan->verdict->value }}
                    </span>
                </div>

                <h1 class="font-editorial mt-3.5 text-3xl font-normal leading-[1.12] tracking-[-0.025em] text-[var(--text-primary)] sm:text-4xl">
                    {{ $scan->verdict->label() }}
                </h1>
                <p class="mt-2.5 max-w-[60ch] text-sm leading-[1.65] text-[var(--text-secondary)]">
                    {{ $scan->verdict->summary() }}
                </p>
            </div>

            <div class="grid grid-cols-2 gap-6 border-t border-[var(--border-hairline)] pt-6 lg:col-span-5 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8">
                <div>
                    <p class="font-mono text-[11px] uppercase tracking-[0.05em] text-[var(--text-muted)]">Indikasi AI</p>
                    <p class="mt-1.5 font-mono text-3xl font-medium tracking-tight text-[var(--text-primary)] tabular-nums sm:text-4xl">
                        {{ $aiScore }}<span class="text-base text-[var(--text-muted)]">%</span>
                    </p>
                    <svg
                        class="mt-3 h-1 w-full overflow-hidden"
                        viewBox="0 0 100 3"
                        preserveAspectRatio="none"
                        role="progressbar"
                        aria-valuenow="{{ $aiScore }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-label="Skor indikasi AI {{ $aiScore }} persen"
                    >
                        <rect width="100" height="3" class="fill-[var(--bg-subtle)]" />
                        <rect width="{{ $aiScore }}" height="3" class="{{ $aiFill }}" />
                    </svg>
                    <p class="mt-1.5 text-xs font-medium {{ $aiTone }}">{{ $aiLevelLabel }}</p>
                </div>

                <div>
                    <p class="font-mono text-[11px] uppercase tracking-[0.05em] text-[var(--text-muted)]">Editan Manual</p>
                    <p class="mt-1.5 font-mono text-3xl font-medium tracking-tight text-[var(--text-primary)] tabular-nums sm:text-4xl">
                        {{ $editScore }}<span class="text-base text-[var(--text-muted)]">%</span>
                    </p>
                    <svg
                        class="mt-3 h-1 w-full overflow-hidden"
                        viewBox="0 0 100 3"
                        preserveAspectRatio="none"
                        role="progressbar"
                        aria-valuenow="{{ $editScore }}"
                        aria-valuemin="0"
                        aria-valuemax="100"
                        aria-label="Skor indikasi editan manual {{ $editScore }} persen"
                    >
                        <rect width="100" height="3" class="fill-[var(--bg-subtle)]" />
                        <rect width="{{ $editScore }}" height="3" class="{{ $editFill }}" />
                    </svg>
                    <p class="mt-1.5 text-xs font-medium {{ $editTone }}">{{ $editLevelLabel }}</p>
                </div>
            </div>
        </div>
    </section>

    <div class="grid grid-cols-1 gap-12 lg:grid-cols-12 lg:items-start">
        {{-- Left Column: Photo Viewer + Hairline EXIF Ledger --}}
        <aside class="enter-rise enter-delay-1 space-y-9 lg:col-span-5">
            <div class="overflow-hidden rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)]">
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border-hairline)] px-4 py-3">
                    <div class="min-w-0">
                        <p class="truncate text-xs font-medium text-[var(--text-primary)]" title="{{ $scan->original_filename }}">
                            {{ $scan->original_filename }}
                        </p>
                        <p class="font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                            {{ strtoupper(str_replace('image/', '', $scan->mime_type)) }} &middot; {{ $scan->dimensionsLabel() }} &middot; {{ $scan->formattedFileSize() }}
                        </p>
                    </div>

                    <div class="no-print flex flex-wrap items-center gap-1.5">
                        @if ($scan->elaImageUrl())
                            <div class="inline-flex rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] p-0.5 text-[11px] font-medium" role="group" aria-label="Mode tampilan forensik">
                                <button
                                    type="button"
                                    data-specimen-layer="original"
                                    data-layer-src="{{ $scan->imageUrl() }}"
                                    aria-pressed="true"
                                    class="rounded-[3px] bg-[var(--text-primary)] px-2 py-0.5 text-[var(--bg-surface)] transition"
                                >
                                    Asli
                                </button>
                                <button
                                    type="button"
                                    data-specimen-layer="ela"
                                    data-layer-src="{{ $scan->elaImageUrl() }}"
                                    aria-pressed="false"
                                    class="rounded-[3px] px-2 py-0.5 text-[var(--text-muted)] transition hover:text-[var(--text-primary)]"
                                >
                                    ELA
                                </button>
                            </div>
                        @endif

                        <button
                            type="button"
                            data-toggle-loupe
                            aria-pressed="false"
                            class="inline-flex items-center gap-1 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-2 py-1 text-[11px] font-medium text-[var(--text-secondary)] transition hover:border-[var(--text-primary)] hover:text-[var(--text-primary)]"
                        >
                            <x-icon name="magnifying-glass" class="h-3 w-3" />
                            <span>Loupe 3x</span>
                        </button>

                        <div class="inline-flex rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] p-0.5 text-[11px] font-medium" role="group" aria-label="Latar meja periksa">
                            <button type="button" data-set-backdrop="grid" aria-pressed="true" class="rounded-[3px] bg-[var(--text-primary)] px-2 py-0.5 text-[var(--bg-surface)] transition">
                                Grid
                            </button>
                            <button type="button" data-set-backdrop="dark" aria-pressed="false" class="rounded-[3px] px-2 py-0.5 text-[var(--text-muted)] transition hover:text-[var(--text-primary)]">
                                Gelap
                            </button>
                            <button type="button" data-set-backdrop="light" aria-pressed="false" class="rounded-[3px] px-2 py-0.5 text-[var(--text-muted)] transition hover:text-[var(--text-primary)]">
                                Terang
                            </button>
                        </div>

                        <a
                            href="{{ $scan->imageUrl() }}"
                            target="_blank"
                            rel="noopener noreferrer"
                            class="inline-flex shrink-0 items-center gap-1 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-2.5 py-1 text-[11px] font-medium text-[var(--text-primary)] transition hover:border-[var(--text-primary)]"
                        >
                            <span>Pratinjau</span>
                            <x-icon name="arrow-up-right" class="h-3 w-3" />
                        </a>
                    </div>
                </div>

                <div id="specimen-stage" class="specimen-stage relative flex max-h-[520px] items-center justify-center overflow-hidden p-4 transition-colors duration-200" data-backdrop="grid" data-loupe-container>
                    <img
                        id="specimen-main-image"
                        src="{{ $scan->imageUrl() }}"
                        alt="Foto {{ $scan->original_filename }}"
                        class="max-h-[480px] w-auto rounded-[4px] object-contain"
                        data-loupe-target
                    >
                    <canvas class="pointer-events-none absolute inset-0 hidden h-full w-full" data-loupe-canvas></canvas>
                </div>

                <div id="ela-caption-bar" class="hidden border-t border-[var(--border-hairline)] bg-[var(--bg-canvas)]/70 px-4 py-2.5 text-[11px] leading-relaxed text-[var(--text-secondary)]">
                    <span class="font-mono font-semibold text-[var(--text-primary)]">ELA 18x (JPEG Q90):</span>
                    Bagian yang menyala jauh lebih terang di tengah permukaan rata biasanya menandakan tempelan atau editan baru.
                </div>
            </div>

            {{-- Hairline EXIF Ledger --}}
            <section aria-labelledby="exif-heading">
                <div class="flex items-baseline justify-between border-b border-[var(--border-hairline)] pb-2.5">
                    <h2 id="exif-heading" class="font-editorial text-xl font-normal text-[var(--text-primary)]">
                        Data EXIF &amp; Jejak File
                    </h2>
                    <span class="font-mono text-[11px] {{ ! empty($exif['has_exif']) ? 'text-[#2b5930] dark:text-[#a7d4ac]' : 'text-[var(--text-muted)]' }}">
                        {{ ! empty($exif['has_exif']) ? 'EXIF Terbaca' : 'Tanpa EXIF' }}
                    </span>
                </div>

                <dl class="divide-y divide-[var(--border-hairline)] text-xs">
                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Perangkat Kamera</dt>
                        <dd class="text-right font-medium text-[var(--text-primary)]">{{ $cameraSummary !== '' ? $cameraSummary : 'Tidak tercatat' }}</dd>
                    </div>

                    @if (! empty($exif['lens_model']))
                        <div class="flex items-start justify-between gap-4 py-2.5">
                            <dt class="text-[var(--text-muted)]">Model Lensa</dt>
                            <dd class="text-right font-medium text-[var(--text-primary)]">{{ $exif['lens_model'] }}</dd>
                        </div>
                    @endif

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Software Pemroses</dt>
                        <dd class="text-right">
                            @if (! empty($exif['software']))
                                <span class="font-medium {{ ! empty($exif['software_suspicious']) ? 'rounded-full border border-[#efe0b4] bg-[#fbf3db] px-2.5 py-0.5 text-[11px] text-[#7d5300] dark:border-[#45391e] dark:bg-[#2b2414] dark:text-[#ebd08c]' : 'text-[var(--text-primary)]' }}">
                                    {{ $exif['software'] }}
                                </span>
                            @else
                                <span class="text-[var(--text-muted)]">Tidak tercatat</span>
                            @endif
                        </dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Waktu Pengambilan</dt>
                        <dd class="text-right font-mono text-[var(--text-primary)] tabular-nums">{{ $exif['captured_at'] ?? 'Tidak tercatat' }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Parameter Eksposur</dt>
                        <dd class="text-right font-mono text-[var(--text-primary)] tabular-nums">{{ $exposureSummary !== '' ? $exposureSummary : 'Tidak tercatat' }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Data Lokasi GPS</dt>
                        <dd class="text-right font-medium text-[var(--text-primary)]">{{ ! empty($exif['has_gps']) ? 'Terdeteksi (Dihapus dari salinan publik)' : 'Tidak ada' }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Provenans C2PA / IPTC</dt>
                        <dd class="text-right font-medium text-[var(--text-primary)]">
                            @if (! empty($exif['ai_metadata_tag']))
                                <span class="rounded-full border border-[var(--border-hairline)] bg-[var(--bg-kbd)] px-2.5 py-0.5 text-[11px]">
                                    {{ $exif['ai_metadata_tag'] }}
                                </span>
                            @elseif (! empty($exif['c2pa_detected']))
                                <span class="rounded-full border border-[#d5e4d3] bg-[#edf3ec] px-2.5 py-0.5 text-[11px] text-[#2b5930] dark:border-[#2d4230] dark:bg-[#1d2a1f] dark:text-[#a7d4ac]">
                                    Manifest C2PA Terdeteksi
                                </span>
                            @else
                                <span class="text-[var(--text-muted)]">Tidak ditemukan</span>
                            @endif
                        </dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Model Pemeriksa</dt>
                        <dd class="text-right font-mono text-[var(--text-primary)]">{{ $scan->model_used }}</dd>
                    </div>

                    <div class="flex items-start justify-between gap-4 py-2.5">
                        <dt class="text-[var(--text-muted)]">Waktu Pemindaian</dt>
                        <dd class="text-right font-mono text-[var(--text-primary)] tabular-nums">{{ $scan->created_at?->format('d M Y, H:i:s') }}</dd>
                    </div>

                    @if ($scan->file_hash)
                        <div class="py-3">
                            <dt class="text-[var(--text-muted)]">Checksum SHA-256 File Asli</dt>
                            <dd class="mt-1.5 break-all rounded-[6px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-2.5 py-2 font-mono text-[11px] text-[var(--text-secondary)]">
                                {{ $scan->file_hash }}
                            </dd>
                        </div>
                    @endif
                </dl>
            </section>
        </aside>

        {{-- Right Column: Flat Bento Rubric Grid + Hairline Anomaly Log --}}
        <div class="enter-rise enter-delay-2 space-y-11 lg:col-span-7">
            <section aria-labelledby="rubric-heading">
                <h2 id="rubric-heading" class="font-editorial text-2xl font-normal tracking-[-0.02em] text-[var(--text-primary)]">
                    Rincian Empat Pemeriksaan Visual
                </h2>

                <div class="mt-4 grid grid-cols-1 gap-px overflow-hidden rounded-[10px] border border-[var(--border-hairline)] bg-[var(--border-hairline)] sm:grid-cols-2">
                    @foreach ($rubricLabels as $key => $meta)
                        <article class="flex flex-col bg-[var(--bg-surface)] p-6">
                            <h3 class="text-sm font-semibold text-[var(--text-primary)]">
                                {{ $meta['title'] }}
                            </h3>
                            <p class="mt-1 text-[11px] text-[var(--text-muted)]">
                                {{ $meta['subtitle'] }}
                            </p>
                            <p class="mt-3.5 text-xs leading-[1.65] text-[var(--text-secondary)]">
                                {{ $rubrics[$key] ?? 'Tidak ada catatan khusus pada bagian ini.' }}
                            </p>
                        </article>
                    @endforeach
                </div>
            </section>

            <section aria-labelledby="anomalies-heading">
                <div class="flex items-baseline justify-between border-b border-[var(--border-hairline)] pb-2.5">
                    <h2 id="anomalies-heading" class="font-editorial text-2xl font-normal tracking-[-0.02em] text-[var(--text-primary)]">
                        Kejanggalan yang Ditemukan
                    </h2>
                    <span class="font-mono text-xs text-[var(--text-muted)] tabular-nums">
                        {{ count($anomalies) }} catatan
                    </span>
                </div>

                @if (count($anomalies) > 0)
                    <ol class="divide-y divide-[var(--border-hairline)] border-b border-[var(--border-hairline)]">
                        @foreach ($anomalies as $index => $anomaly)
                            <li class="flex items-start gap-3.5 py-3.5 text-xs leading-[1.65] text-[var(--text-primary)]">
                                <span class="font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                                    {{ str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT) }}
                                </span>
                                <span>{{ $anomaly }}</span>
                            </li>
                        @endforeach
                    </ol>
                @else
                    <div class="mt-4 flex items-center gap-2.5 rounded-[8px] border border-[#d5e4d3] bg-[#edf3ec] px-4 py-3.5 text-xs text-[#2b5930] dark:border-[#2d4230] dark:bg-[#1d2a1f] dark:text-[#a7d4ac]">
                        <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
                        <span>Tidak ada kejanggalan mencolok pada bayangan, tekstur permukaan, maupun batas tepi objek di foto ini.</span>
                    </div>
                @endif
            </section>

            <section class="grid grid-cols-1 gap-6 border-t border-[var(--border-hairline)] pt-6 sm:grid-cols-2">
                <div>
                    <h3 class="text-xs font-semibold text-[var(--text-primary)]">
                        Catatan Pembacaan
                    </h3>
                    <p class="mt-1.5 text-xs leading-[1.65] text-[var(--text-secondary)]">
                        {{ $scan->confidence_note }}
                    </p>
                </div>

                <div class="rounded-[8px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] p-4 text-xs leading-[1.65] text-[var(--text-secondary)]">
                    <p class="font-semibold text-[var(--text-primary)]">Disclaimer Forensik</p>
                    <p class="mt-1">
                        Skor dan kesimpulan di laporan ini dihitung dari pola piksel serta sisa metadata file. Gunakan sebagai petunjuk awal, lalu periksa file RAW asli kamera bila menyangkut pembuktian resmi.
                    </p>
                </div>
            </section>
        </div>
    </div>
@endsection
