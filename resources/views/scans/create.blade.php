@extends('layouts.app')

@section('title', 'FotoLens — Upload & Analisis Forensik Foto')

@section('content')
    <div class="mx-auto max-w-3xl">
        <div class="mb-8 text-center">
            <div class="mb-3 inline-flex items-center gap-2 rounded-full border border-slate-200 bg-white px-3 py-1 text-xs font-medium text-slate-600">
                <span class="h-1.5 w-1.5 rounded-full bg-slate-900"></span>
                <span>Engine Aktif: <code class="font-mono font-semibold text-slate-900">{{ $activeModel }}</code></span>
            </div>
            <h1 class="text-3xl font-bold tracking-tight text-slate-950 sm:text-4xl">
                Deteksi Indikasi Editan &amp; Foto Generate AI
            </h1>
            <p class="mx-auto mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 sm:text-base">
                Unggah foto untuk mengekstrak metadata teknis EXIF dan memeriksa konsistensi pencahayaan, pola noise sensor, anatomi/geometri, serta penyambungan tepi secara terstruktur.
            </p>
        </div>

        @if (! $isApiConfigured)
            <div class="mb-6 rounded-xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-950" role="alert">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-amber-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v4m0 4h.01M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"></path>
                    </svg>
                    <div>
                        <p class="font-semibold text-amber-950">GEMINI_API_KEY belum dikonfigurasi</p>
                        <p class="mt-1 text-xs leading-relaxed text-amber-900">
                            Tambahkan nilai <code class="rounded bg-amber-100 px-1.5 py-0.5 font-mono">GEMINI_API_KEY</code> pada file <code class="rounded bg-amber-100 px-1.5 py-0.5 font-mono">.env</code> sebelum menjalankan analisis foto.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        @if (session('analysis_error') || $errors->any())
            <div class="mb-6 rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900" role="alert">
                <div class="flex items-start gap-3">
                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="9"></circle>
                        <path stroke-linecap="round" d="M12 8v4.5M12 16h.01"></path>
                    </svg>
                    <div class="space-y-1">
                        <p class="font-semibold text-rose-950">Analisis tidak dapat dilanjutkan</p>
                        @if (session('analysis_error'))
                            <p class="text-xs leading-relaxed text-rose-800">{{ session('analysis_error') }}</p>
                        @endif
                        @foreach ($errors->all() as $error)
                            <p class="text-xs leading-relaxed text-rose-800">{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div id="client-error-banner" class="mb-6 hidden rounded-xl border border-rose-200 bg-rose-50 p-4 text-sm text-rose-900" role="alert">
            <div class="flex items-start gap-3">
                <svg class="mt-0.5 h-5 w-5 shrink-0 text-rose-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <circle cx="12" cy="12" r="9"></circle>
                    <path stroke-linecap="round" d="M12 8v4.5M12 16h.01"></path>
                </svg>
                <div>
                    <p class="font-semibold text-rose-950">File tidak memenuhi syarat</p>
                    <p id="client-error-text" class="mt-0.5 text-xs text-rose-800"></p>
                </div>
            </div>
        </div>

        <form
            id="forensic-upload-form"
            action="{{ route('scans.store') }}"
            method="POST"
            enctype="multipart/form-data"
            class="rounded-xl border border-slate-200 bg-white p-5 sm:p-7"
            novalidate
        >
            @csrf

            <input
                id="photo-input"
                name="photo"
                type="file"
                accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                class="sr-only"
                required
            >

            <div
                id="dropzone-area"
                tabindex="0"
                role="button"
                aria-label="Area unggah foto. Klik atau seret file JPG, PNG, atau WEBP maksimal 10 MB"
                class="group relative flex min-h-[260px] cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed border-slate-300 bg-slate-50/70 px-6 py-10 text-center transition hover:border-slate-900 hover:bg-slate-50 focus:border-slate-900 focus:outline-none"
            >
                <div id="dropzone-empty-state" class="flex flex-col items-center">
                    <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-xl border border-slate-200 bg-white text-slate-800 transition group-hover:border-slate-900 group-hover:bg-slate-900 group-hover:text-white">
                        <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 16.5V18a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-1.5M12 4v11m0-11L8 8m4-4 4 4"></path>
                        </svg>
                    </div>
                    <p class="text-sm font-semibold text-slate-900 sm:text-base">
                        Seret &amp; lepas foto ke area ini, atau <span class="underline decoration-slate-400 underline-offset-4 group-hover:decoration-slate-900">pilih file</span>
                    </p>
                    <p class="mt-1.5 text-xs text-slate-500">
                        Mendukung format <span class="font-mono font-medium text-slate-700">JPG</span>, <span class="font-mono font-medium text-slate-700">PNG</span>, dan <span class="font-mono font-medium text-slate-700">WEBP</span> &bull; Maksimal <span class="font-mono font-medium text-slate-700">10 MB</span>
                    </p>
                </div>

                <div id="dropzone-preview-state" class="hidden w-full">
                    <div class="checkerboard-bg relative mx-auto flex max-h-80 w-full items-center justify-center overflow-hidden rounded-lg border border-slate-200 p-3">
                        <img
                            id="preview-image"
                            src=""
                            alt="Pratinjau foto yang akan dianalisis"
                            class="max-h-72 w-auto rounded object-contain"
                        >
                    </div>

                    <div class="mt-4 flex flex-col items-start justify-between gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3 text-left sm:flex-row sm:items-center">
                        <div class="min-w-0">
                            <p id="preview-filename" class="truncate text-sm font-semibold text-slate-900"></p>
                            <div class="mt-1 flex flex-wrap items-center gap-2 font-mono text-xs text-slate-500">
                                <span id="preview-format" class="rounded bg-slate-100 px-1.5 py-0.5 font-semibold uppercase text-slate-700"></span>
                                <span>&bull;</span>
                                <span id="preview-size"></span>
                                <span id="preview-dimensions-wrapper" class="hidden items-center gap-2">
                                    <span>&bull;</span>
                                    <span id="preview-dimensions"></span>
                                </span>
                            </div>
                        </div>

                        <button
                            type="button"
                            id="clear-photo-button"
                            class="inline-flex shrink-0 items-center gap-1.5 rounded-lg border border-slate-300 bg-white px-3 py-1.5 text-xs font-medium text-slate-700 transition hover:border-slate-400 hover:bg-slate-50 hover:text-slate-950"
                        >
                            <svg class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"></path>
                            </svg>
                            <span>Ganti Foto</span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-xs text-slate-500">
                    Metadata EXIF (kamera, tanggal, software) diekstrak otomatis sebelum analisis visual.
                </p>

                <button
                    type="submit"
                    id="analyze-submit-button"
                    disabled
                    class="inline-flex w-full items-center justify-center gap-2.5 rounded-lg bg-slate-900 px-5 py-3 text-sm font-semibold text-white transition hover:bg-slate-800 disabled:cursor-not-allowed disabled:bg-slate-300 disabled:text-slate-500 sm:w-auto"
                >
                    <svg id="submit-idle-icon" class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="7"></circle>
                        <path stroke-linecap="round" d="m20 20-3.5-3.5"></path>
                    </svg>
                    <svg id="submit-loading-spinner" class="hidden h-4 w-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3"></circle>
                        <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 0 1 8-8v3a5 5 0 0 0-5 5H4Z"></path>
                    </svg>
                    <span id="submit-button-label">Analisis Foto</span>
                </button>
            </div>

            <div id="loading-progress-panel" class="mt-5 hidden rounded-lg border border-slate-200 bg-slate-50 p-4" aria-live="polite">
                <div class="flex items-center gap-3">
                    <span class="relative flex h-2.5 w-2.5">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-slate-900 opacity-75"></span>
                        <span class="relative inline-flex h-2.5 w-2.5 rounded-full bg-slate-900"></span>
                    </span>
                    <div class="text-xs text-slate-700">
                        <p class="font-semibold text-slate-900">Sedang memeriksa struktur citra &amp; metadata...</p>
                        <p class="mt-0.5 text-slate-500">Mengekstrak header EXIF lalu mengevaluasi 4 rubrik forensik melalui Gemini API. Proses ini biasanya memerlukan 5–20 detik.</p>
                    </div>
                </div>
            </div>
        </form>

        <div class="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-lg border border-slate-200 bg-white p-3.5">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-emerald-600"></span>
                    <span class="text-xs font-semibold text-slate-900">Kemungkinan Asli</span>
                </div>
                <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">Noise sensor, pencahayaan, &amp; metadata selaras tangkapan optik.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3.5">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-amber-500"></span>
                    <span class="text-xs font-semibold text-slate-900">Terindikasi Editan</span>
                </div>
                <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">Jejak retouching, masking, compositing, atau software editing.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3.5">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-rose-600"></span>
                    <span class="text-xs font-semibold text-slate-900">Terindikasi AI</span>
                </div>
                <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">Artefak sintesis difusi/GAN pada tekstur, geometri, atau anatomi.</p>
            </div>
            <div class="rounded-lg border border-slate-200 bg-white p-3.5">
                <div class="flex items-center gap-2">
                    <span class="h-2.5 w-2.5 rounded-full bg-slate-500"></span>
                    <span class="text-xs font-semibold text-slate-900">Tidak Konklusif</span>
                </div>
                <p class="mt-1.5 text-[11px] leading-relaxed text-slate-500">Kompresi berat atau resolusi rendah mengaburkan sinyal forensik.</p>
            </div>
        </div>
    </div>

    @if ($recentScans->isNotEmpty())
        <section class="mt-14 border-t border-slate-200 pt-10">
            <div class="mb-5 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-bold tracking-tight text-slate-950">Analisis Terbaru</h2>
                    <p class="text-xs text-slate-500">Ringkasan pemindaian terakhir yang tersimpan di basis data lokal</p>
                </div>
                <a href="{{ route('scans.history') }}" class="text-xs font-semibold text-slate-900 underline decoration-slate-300 underline-offset-4 hover:decoration-slate-900">
                    Lihat Semua Riwayat &rarr;
                </a>
            </div>

            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($recentScans as $recent)
                    <a
                        href="{{ route('scans.show', $recent) }}"
                        class="group flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white transition hover:border-slate-400"
                    >
                        <div class="checkerboard-bg aspect-[16/10] w-full overflow-hidden border-b border-slate-100">
                            <img
                                src="{{ $recent->imageUrl() }}"
                                alt="{{ $recent->original_filename }}"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                                loading="lazy"
                            >
                        </div>
                        <div class="flex flex-1 flex-col justify-between p-3.5">
                            <div>
                                <span class="inline-flex items-center gap-1.5 rounded-full border px-2 py-0.5 text-[11px] font-semibold {{ $recent->verdict->badgeClasses() }}">
                                    <span class="h-1.5 w-1.5 rounded-full {{ $recent->verdict->dotClasses() }}"></span>
                                    {{ $recent->verdict->shortLabel() }}
                                </span>
                                <p class="mt-2 truncate text-xs font-semibold text-slate-900">{{ $recent->original_filename }}</p>
                            </div>
                            <div class="mt-3 flex items-center justify-between border-t border-slate-100 pt-2.5 font-mono text-[11px] text-slate-500">
                                <span>AI {{ $recent->ai_probability_score }}% &bull; Edit {{ $recent->edit_probability_score }}%</span>
                                <span>{{ $recent->created_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
