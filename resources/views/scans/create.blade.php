@extends('layouts.app')

@section('title', 'FotoLens | Cek Keaslian & Editan Foto')

@section('content')
    <div id="workbench-upload-section" class="no-print">
        {{-- Editorial Document Intro (Macro-Whitespace & High Typographic Contrast) --}}
        <div class="enter-rise max-w-3xl pb-10 sm:pb-12">
            <h1 class="font-editorial pb-1 text-4xl font-normal leading-[1.12] tracking-[-0.03em] text-[var(--text-primary)] [text-wrap:balance] sm:text-5xl">
                Cek apakah foto asli kamera, <em class="italic">hasil editan</em>, atau buatan AI.
            </h1>

            <p class="mt-4 max-w-[58ch] text-base leading-[1.65] text-[var(--text-secondary)]">
                FotoLens membaca data kamera di file (EXIF dan C2PA), membuat peta kompresi JPEG (ELA), lalu memeriksa arah bayangan, tekstur permukaan, dan tepi potongan objek.
            </p>
        </div>

        @if (! $isApiConfigured)
            <div class="mb-6 rounded-[8px] border border-[#efe0b4] bg-[#fbf3db] p-4 text-sm text-[#7d5300] dark:border-[#45391e] dark:bg-[#2b2414] dark:text-[#ebd08c]" role="alert">
                <div class="flex items-start gap-3">
                    <x-icon name="warning" class="mt-0.5 h-4 w-4 shrink-0" />
                    <div>
                        <p class="font-semibold">GEMINI_API_KEY belum diisi</p>
                        <p class="mt-1 text-xs leading-relaxed opacity-90">
                            Isi nilai <code class="rounded-[4px] border border-[#efe0b4] bg-white/60 px-1.5 py-0.5 font-mono dark:border-[#45391e] dark:bg-black/20">GEMINI_API_KEY</code> di file <code class="rounded-[4px] border border-[#efe0b4] bg-white/60 px-1.5 py-0.5 font-mono dark:border-[#45391e] dark:bg-black/20">.env</code> sebelum memeriksa foto.
                        </p>
                    </div>
                </div>
            </div>
        @endif

        @if (session('analysis_error') || $errors->any())
            <div class="mb-6 rounded-[8px] border border-[#f3cfd1] bg-[#fdebec] p-4 text-sm text-[#932927] dark:border-[#472729] dark:bg-[#2c191a] dark:text-[#f2a7a9]" role="alert">
                <div class="flex items-start gap-3">
                    <x-icon name="warning-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                    <div class="space-y-1">
                        <p class="font-semibold">Pemeriksaan gagal dijalankan</p>
                        @if (session('analysis_error'))
                            <p class="text-xs leading-relaxed opacity-90">{{ session('analysis_error') }}</p>
                        @endif
                        @foreach ($errors->all() as $error)
                            <p class="text-xs leading-relaxed opacity-90">{{ $error }}</p>
                        @endforeach
                    </div>
                </div>
            </div>
        @endif

        <div id="client-error-banner" class="mb-6 hidden rounded-[8px] border border-[#f3cfd1] bg-[#fdebec] p-4 text-sm text-[#932927] dark:border-[#472729] dark:bg-[#2c191a] dark:text-[#f2a7a9]" role="alert">
            <div class="flex items-start gap-3">
                <x-icon name="warning-circle" class="mt-0.5 h-4 w-4 shrink-0" />
                <div>
                    <p class="font-semibold">File foto tidak bisa dipakai</p>
                    <p id="client-error-text" class="mt-0.5 text-xs opacity-90"></p>
                </div>
            </div>
        </div>

        {{-- Asymmetrical Flat Bento Sheet (1px solid #E6E5E0, Zero Drop Shadows) --}}
        <div class="enter-rise enter-delay-1 grid grid-cols-1 divide-y divide-[var(--border-hairline)] overflow-hidden rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] lg:grid-cols-12 lg:divide-y-0 lg:divide-x">
            {{-- Primary Bento Cell (8 cols): Upload Canvas --}}
            <form
                id="forensic-upload-form"
                action="{{ route('scans.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="p-6 sm:p-8 lg:col-span-8"
                novalidate
            >
                @csrf

                <div class="mb-4 flex items-center justify-between text-xs text-[var(--text-muted)]">
                    <span class="font-medium text-[var(--text-primary)]">Unggah Foto</span>
                    <span class="font-mono tabular-nums">JPG, PNG, WEBP &middot; Maks 10 MB</span>
                </div>

                <label for="photo-input" class="sr-only">Pilih file foto untuk diperiksa</label>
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
                    aria-label="Area unggah foto. Klik atau tarik file JPG, PNG, atau WEBP maksimal 10 MB"
                    class="group flex min-h-[270px] cursor-pointer flex-col items-center justify-center rounded-[8px] border border-dashed border-[var(--border-strong)] bg-[var(--bg-canvas)]/65 px-6 py-10 text-center transition-colors duration-200 hover:border-[var(--text-primary)] hover:bg-[var(--bg-canvas)] focus:outline-none focus-visible:border-[var(--text-primary)]"
                >
                    <div id="dropzone-empty-state" class="flex max-w-md flex-col items-center">
                        <div class="mb-4 flex h-10 w-10 items-center justify-center rounded-[6px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] text-[var(--text-secondary)] transition-colors duration-200 group-hover:border-[var(--text-primary)] group-hover:text-[var(--text-primary)]">
                            <x-icon name="frame-corners" class="h-5 w-5" />
                        </div>
                        <p class="font-editorial text-xl font-normal tracking-[-0.02em] text-[var(--text-primary)] sm:text-2xl">
                            Tarik foto ke sini, atau <span class="underline decoration-[var(--border-strong)] decoration-1 underline-offset-4 group-hover:decoration-[var(--text-primary)]">pilih dari perangkat</span>
                        </p>
                        <p class="mt-2.5 text-xs leading-relaxed text-[var(--text-muted)]">
                            Pakai file asli sebelum dikirim lewat WhatsApp atau media sosial agar data kamera tidak hilang terkena kompresi ulang.
                        </p>
                        <p class="mt-4 hidden items-center gap-1.5 text-[11px] text-[var(--text-muted)] sm:inline-flex">
                            <span>Tekan</span>
                            <kbd class="kbd-key">Enter</kbd>
                            <span>untuk memilih file</span>
                        </p>
                    </div>

                    <div id="dropzone-preview-state" class="hidden w-full">
                        <div class="specimen-stage relative mx-auto flex max-h-80 w-full items-center justify-center overflow-hidden rounded-[6px] border border-[var(--border-hairline)] p-3" data-backdrop="grid">
                            <img
                                id="preview-image"
                                src=""
                                alt="Pratinjau foto yang dipilih"
                                class="max-h-72 w-auto rounded-[4px] object-contain"
                            >
                        </div>

                        <div class="mt-4 flex flex-col items-start justify-between gap-3 border-t border-[var(--border-hairline)] pt-3.5 text-left sm:flex-row sm:items-center">
                            <div class="min-w-0">
                                <p id="preview-filename" class="truncate text-sm font-medium text-[var(--text-primary)]"></p>
                                <div class="mt-1 flex flex-wrap items-center gap-x-2.5 gap-y-1 font-mono text-xs text-[var(--text-muted)] tabular-nums">
                                    <span id="preview-format" class="rounded-[4px] border border-[var(--border-hairline)] bg-[var(--bg-kbd)] px-1.5 py-0.5 text-[11px] font-medium uppercase text-[var(--text-primary)]"></span>
                                    <span id="preview-size"></span>
                                    <span id="preview-dimensions-wrapper" class="hidden items-center">
                                        <span id="preview-dimensions"></span>
                                    </span>
                                </div>
                            </div>

                            <div class="flex items-center gap-2">
                                <span class="hidden text-[11px] text-[var(--text-muted)] sm:inline">
                                    <kbd class="kbd-key">Esc</kbd>
                                </span>
                                <button
                                    type="button"
                                    id="clear-photo-button"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-3 py-1.5 text-xs font-medium text-[var(--text-primary)] transition duration-150 hover:border-[var(--text-primary)] active:scale-[0.98]"
                                >
                                    <x-icon name="x" class="h-3.5 w-3.5" />
                                    <span>Ganti Foto</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-[var(--text-muted)]">
                        Koordinat GPS pribadi otomatis dihapus dari salinan pratinjau.
                    </p>

                    <button
                        type="submit"
                        id="analyze-submit-button"
                        disabled
                        class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-[5px] bg-[var(--cta-bg)] px-5 py-2.5 text-sm font-medium text-[var(--cta-text)] transition duration-150 hover:bg-[var(--cta-hover)] active:scale-[0.98] disabled:cursor-not-allowed disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-muted)] sm:w-auto"
                    >
                        <x-icon id="submit-idle-icon" name="magnifying-glass" class="h-4 w-4" />
                        <span id="submit-loading-spinner" class="hidden h-3.5 w-3.5 animate-spin rounded-full border-2 border-current/30 border-t-current" aria-hidden="true"></span>
                        <span id="submit-button-label">Periksa Foto</span>
                    </button>
                </div>

                <div id="loading-progress-panel" class="mt-5 hidden border-t border-[var(--border-hairline)] pt-4" aria-live="polite">
                    <div class="h-[2px] w-full overflow-hidden bg-[var(--bg-subtle)]">
                        <div class="scan-progress-bar h-full w-2/5 bg-[var(--text-primary)]"></div>
                    </div>
                    <div class="mt-3 flex items-start justify-between gap-4 text-xs">
                        <div>
                            <p class="font-medium text-[var(--text-primary)]">Membaca EXIF, membuat peta ELA, dan memeriksa foto...</p>
                            <p class="mt-0.5 text-[var(--text-muted)]">Mengecek arah bayangan, tekstur permukaan, geometri objek, dan batas potongan tepi. Biasanya selesai dalam 5 sampai 15 detik.</p>
                        </div>
                        <span class="shrink-0 font-mono text-[11px] text-[var(--text-secondary)]">Memproses</span>
                    </div>
                </div>
            </form>

            {{-- Secondary Bento Cell (4 cols): Document Method Notes --}}
            <aside class="flex flex-col justify-between bg-[var(--bg-canvas)]/35 p-6 sm:p-8 lg:col-span-4">
                <div>
                    <h2 class="font-editorial text-xl font-normal tracking-[-0.02em] text-[var(--text-primary)]">
                        Tiga lapisan yang diperiksa
                    </h2>

                    <dl class="mt-5 divide-y divide-[var(--border-hairline)] text-xs">
                        <div class="py-3.5 first:pt-0">
                            <dt class="font-semibold text-[var(--text-primary)]">Data EXIF &amp; C2PA</dt>
                            <dd class="mt-1 leading-relaxed text-[var(--text-muted)]">Membaca merek kamera, lensa, ISO, penanda Content Credentials, dan nama aplikasi edit di file.</dd>
                        </div>
                        <div class="py-3.5">
                            <dt class="font-semibold text-[var(--text-primary)]">Peta Kompresi (ELA)</dt>
                            <dd class="mt-1 leading-relaxed text-[var(--text-muted)]">Membandingkan ulang kompresi JPEG 90% untuk mencari bagian foto yang tingkat kompresinya berbeda sendiri.</dd>
                        </div>
                        <div class="py-3.5 last:pb-0">
                            <dt class="font-semibold text-[var(--text-primary)]">Cahaya, Tekstur &amp; Tepi</dt>
                            <dd class="mt-1 leading-relaxed text-[var(--text-muted)]">Mengecek arah jatuh bayangan, kulit atau benda yang terlalu mulus, bentuk jari, serta bekas potongan rambut.</dd>
                        </div>
                    </dl>
                </div>

                <div class="mt-6 border-t border-[var(--border-hairline)] pt-4 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[var(--text-muted)]">Model aktif</span>
                        <code class="font-mono text-[11px] text-[var(--text-primary)]">{{ $activeModel }}</code>
                    </div>
                </div>
            </aside>
        </div>
    </div>

    {{-- Inline Single-Screen Result Dossier --}}
    <section
        id="inline-result-section"
        class="mt-16 hidden border-t border-[var(--border-strong)] pt-12"
        aria-live="polite"
        aria-labelledby="inline-verdict-heading"
    >
        <div class="no-print mb-8 flex flex-col gap-3 border-b border-[var(--border-hairline)] pb-5 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                <span class="font-mono text-[11px] uppercase tracking-[0.06em] text-[var(--text-muted)]">
                    Hasil Pemeriksaan
                </span>
                <span class="text-[var(--border-strong)]">/</span>
                <span id="inline-report-code" class="font-mono font-medium text-[var(--text-primary)] tabular-nums"></span>
                <span id="inline-cache-badge" class="hidden rounded-full border border-[#d5e4d3] bg-[#edf3ec] px-2.5 py-0.5 font-mono text-[10px] uppercase tracking-[0.05em] text-[#2b5930] dark:border-[#2d4230] dark:bg-[#1d2a1f] dark:text-[#a7d4ac]">
                    CACHE SHA-256 INSTAN
                </span>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <button
                    type="button"
                    id="inline-copy-link-btn"
                    data-copy-url=""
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

                <a
                    id="inline-permalink-anchor"
                    href="#"
                    class="inline-flex items-center gap-1.5 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-3 py-1.5 text-xs font-medium text-[var(--text-primary)] transition hover:border-[var(--text-primary)]"
                >
                    <span>Halaman Laporan</span>
                    <x-icon name="arrow-up-right" class="h-3.5 w-3.5" />
                </a>

                <button
                    type="button"
                    id="inline-scan-another-btn"
                    class="inline-flex items-center gap-1.5 rounded-[5px] bg-[var(--cta-bg)] px-3.5 py-1.5 text-xs font-medium text-[var(--cta-text)] transition hover:bg-[var(--cta-hover)] active:scale-[0.98]"
                >
                    <x-icon name="plus" class="h-3.5 w-3.5" />
                    <span>Foto Lain</span>
                </button>
            </div>
        </div>

        <div id="inline-verdict-panel" class="mb-10 rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] p-6 sm:p-8">
            <div class="grid grid-cols-1 gap-8 lg:grid-cols-12 lg:items-center">
                <div class="lg:col-span-7">
                    <div class="flex flex-wrap items-center gap-2.5">
                        <span id="inline-verdict-badge" class="inline-block rounded-full border px-2.5 py-0.5 text-[11px] font-medium uppercase tracking-[0.05em]"></span>
                        <span id="inline-verdict-code" class="font-mono text-[11px] text-[var(--text-muted)]"></span>
                    </div>
                    <h2 id="inline-verdict-heading" class="font-editorial mt-3 text-3xl font-normal leading-[1.12] tracking-[-0.025em] text-[var(--text-primary)] sm:text-4xl"></h2>
                    <p id="inline-verdict-summary" class="mt-2.5 max-w-[60ch] text-sm leading-[1.65] text-[var(--text-secondary)]"></p>
                </div>

                <div class="grid grid-cols-2 gap-6 border-t border-[var(--border-hairline)] pt-6 lg:col-span-5 lg:border-t-0 lg:border-l lg:pt-0 lg:pl-8">
                    <div>
                        <p class="font-mono text-[11px] uppercase tracking-[0.05em] text-[var(--text-muted)]">Indikasi AI</p>
                        <p class="mt-1.5 font-mono text-3xl font-medium tracking-tight text-[var(--text-primary)] tabular-nums sm:text-4xl">
                            <span id="inline-ai-score">0</span><span class="text-base text-[var(--text-muted)]">%</span>
                        </p>
                        <svg class="mt-3 h-1 w-full overflow-hidden" viewBox="0 0 100 3" preserveAspectRatio="none" aria-hidden="true">
                            <rect width="100" height="3" class="fill-[var(--bg-subtle)]" />
                            <rect id="inline-ai-bar" width="0" height="3" class="fill-[var(--text-primary)]" />
                        </svg>
                    </div>
                    <div>
                        <p class="font-mono text-[11px] uppercase tracking-[0.05em] text-[var(--text-muted)]">Indikasi Editan</p>
                        <p class="mt-1.5 font-mono text-3xl font-medium tracking-tight text-[var(--text-primary)] tabular-nums sm:text-4xl">
                            <span id="inline-edit-score">0</span><span class="text-base text-[var(--text-muted)]">%</span>
                        </p>
                        <svg class="mt-3 h-1 w-full overflow-hidden" viewBox="0 0 100 3" preserveAspectRatio="none" aria-hidden="true">
                            <rect width="100" height="3" class="fill-[var(--bg-subtle)]" />
                            <rect id="inline-edit-bar" width="0" height="3" class="fill-[var(--text-primary)]" />
                        </svg>
                    </div>
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-start">
            <aside class="space-y-8 lg:col-span-5">
                <div id="inline-specimen-card" class="overflow-hidden rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)]">
                    <div class="flex flex-wrap items-center justify-between gap-2 border-b border-[var(--border-hairline)] px-4 py-3">
                        <div class="min-w-0">
                            <p id="inline-filename" class="truncate text-xs font-medium text-[var(--text-primary)]"></p>
                            <p id="inline-filemeta" class="font-mono text-[11px] text-[var(--text-muted)] tabular-nums"></p>
                        </div>
                        <div class="no-print flex items-center gap-1.5">
                            <div id="inline-ela-toggle-mount" class="flex items-center gap-1"></div>
                            <button
                                type="button"
                                data-toggle-loupe
                                data-loupe-scope="inline-specimen-stage"
                                aria-pressed="false"
                                class="inline-flex items-center gap-1 rounded-[4px] border border-[var(--border-hairline)] bg-[var(--bg-canvas)] px-2 py-0.5 text-[11px] font-medium text-[var(--text-secondary)] transition hover:border-[var(--text-primary)] hover:text-[var(--text-primary)]"
                            >
                                <x-icon name="magnifying-glass" class="h-3 w-3" />
                                <span>Loupe 3x</span>
                            </button>
                        </div>
                    </div>
                    <div id="inline-specimen-stage" class="specimen-stage relative flex max-h-[460px] items-center justify-center overflow-hidden p-4" data-backdrop="grid" data-loupe-container>
                        <img id="inline-result-image" src="" alt="Foto yang diperiksa" class="max-h-[420px] w-auto rounded-[4px] object-contain" data-loupe-target>
                        <canvas class="pointer-events-none absolute inset-0 hidden h-full w-full" data-loupe-canvas></canvas>
                    </div>
                    <div id="inline-ela-caption" class="hidden border-t border-[var(--border-hairline)] bg-[var(--bg-canvas)]/70 px-4 py-2.5 text-[11px] leading-relaxed text-[var(--text-secondary)]">
                        <span class="font-mono font-semibold text-[var(--text-primary)]">ELA 18x (JPEG Q90):</span>
                        Bagian yang menyala jauh lebih terang di tengah permukaan rata biasanya menandakan tempelan atau editan baru.
                    </div>
                </div>

                <div>
                    <div class="flex items-baseline justify-between border-b border-[var(--border-hairline)] pb-2.5">
                        <h3 class="font-editorial text-lg font-normal text-[var(--text-primary)]">Data EXIF &amp; Jejak File</h3>
                        <span id="inline-exif-flag" class="font-mono text-[11px] text-[var(--text-muted)]"></span>
                    </div>
                    <dl id="inline-exif-list" class="divide-y divide-[var(--border-hairline)] text-xs"></dl>
                </div>
            </aside>

            <div class="space-y-10 lg:col-span-7">
                <div>
                    <h3 class="font-editorial text-xl font-normal text-[var(--text-primary)]">Rincian Empat Pemeriksaan Visual</h3>
                    <div id="inline-rubrics-grid" class="mt-4 grid grid-cols-1 gap-px overflow-hidden rounded-[10px] border border-[var(--border-hairline)] bg-[var(--border-hairline)] sm:grid-cols-2"></div>
                </div>

                <div>
                    <div class="flex items-baseline justify-between border-b border-[var(--border-hairline)] pb-2.5">
                        <h3 class="font-editorial text-xl font-normal text-[var(--text-primary)]">Kejanggalan yang Ditemukan</h3>
                        <span id="inline-anomaly-count" class="font-mono text-xs text-[var(--text-muted)] tabular-nums"></span>
                    </div>
                    <div id="inline-anomalies-body" class="mt-3"></div>
                </div>

                <div class="grid grid-cols-1 gap-6 border-t border-[var(--border-hairline)] pt-6 sm:grid-cols-2">
                    <div>
                        <h4 class="text-xs font-semibold text-[var(--text-primary)]">Catatan Pembacaan</h4>
                        <p id="inline-confidence-note" class="mt-1.5 text-xs leading-relaxed text-[var(--text-secondary)]"></p>
                    </div>
                    <div class="rounded-[8px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] p-4 text-xs leading-relaxed text-[var(--text-secondary)]">
                        <p class="font-semibold text-[var(--text-primary)]">Disclaimer Forensik</p>
                        <p class="mt-1">Skor dihitung dari pola piksel serta sisa metadata file. Gunakan sebagai petunjuk awal, lalu periksa file RAW asli bila menyangkut bukti resmi.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- Strip Container Boxes: Hairline Editorial Reference --}}
    <section class="no-print enter-rise enter-delay-2 mt-20 border-t border-[var(--border-hairline)] pt-12" aria-labelledby="verdict-scale-heading">
        <h2 id="verdict-scale-heading" class="font-editorial text-2xl font-normal tracking-[-0.02em] text-[var(--text-primary)]">
            Arti empat kategori hasil
        </h2>

        <div class="mt-6 grid grid-cols-1 gap-x-12 divide-y divide-[var(--border-hairline)] border-y border-[var(--border-hairline)] sm:grid-cols-2">
            <div class="py-5">
                <span class="inline-block rounded-full border border-[#d5e4d3] bg-[#edf3ec] px-2.5 py-0.5 text-[10.5px] font-medium uppercase tracking-[0.05em] text-[#2b5930] dark:border-[#2d4230] dark:bg-[#1d2a1f] dark:text-[#a7d4ac]">
                    Kemungkinan Asli
                </span>
                <p class="mt-2.5 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Arah bayangan, bintik sensor kamera, dan tepi objek tampak wajar seperti foto langsung dari kamera.
                </p>
            </div>
            <div class="py-5">
                <span class="inline-block rounded-full border border-[#efe0b4] bg-[#fbf3db] px-2.5 py-0.5 text-[10.5px] font-medium uppercase tracking-[0.05em] text-[#7d5300] dark:border-[#45391e] dark:bg-[#2b2414] dark:text-[#ebd08c]">
                    Terindikasi Editan
                </span>
                <p class="mt-2.5 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Ada bekas penghalusan lokal, potongan seleksi di tepi objek, tempelan gambar, atau catatan aplikasi edit di EXIF.
                </p>
            </div>
            <div class="py-5">
                <span class="inline-block rounded-full border border-[#f3cfd1] bg-[#fdebec] px-2.5 py-0.5 text-[10.5px] font-medium uppercase tracking-[0.05em] text-[#932927] dark:border-[#472729] dark:bg-[#2c191a] dark:text-[#f2a7a9]">
                    Terindikasi AI
                </span>
                <p class="mt-2.5 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Permukaan kulit atau benda terlalu mulus, arah pantulan cahaya meleset, atau detail jari dan tulisan latar melengkung.
                </p>
            </div>
            <div class="border-b-0 py-5">
                <span class="inline-block rounded-full border border-[#dfddd6] bg-[#efece6] px-2.5 py-0.5 text-[10.5px] font-medium uppercase tracking-[0.05em] text-[#4f4e49] dark:border-[#383833] dark:bg-[#242421] dark:text-[#c2c0b8]">
                    Tidak Konklusif
                </span>
                <p class="mt-2.5 text-xs leading-relaxed text-[var(--text-secondary)]">
                    Resolusi foto terlalu kecil atau sudah dikompres berkali-kali sehingga jejak aslinya kabur.
                </p>
            </div>
        </div>
    </section>

    {{-- Recent Photos in This Browser --}}
    @if ($recentScans->isNotEmpty())
        <section class="no-print mt-20 border-t border-[var(--border-hairline)] pt-12" aria-labelledby="recent-scans-heading">
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-baseline sm:justify-between">
                <div>
                    <h2 id="recent-scans-heading" class="font-editorial text-2xl font-normal tracking-[-0.02em] text-[var(--text-primary)]">
                        Foto terakhir di browser ini
                    </h2>
                    <p class="mt-0.5 text-xs text-[var(--text-muted)]">
                        Hanya muncul di perangkat ini dan otomatis terhapus setelah {{ config('services.forensic_storage.retention_hours', 72) }} jam
                    </p>
                </div>
                <a
                    href="{{ route('scans.history') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-medium text-[var(--text-primary)] underline decoration-[var(--border-strong)] underline-offset-4 transition hover:decoration-[var(--text-primary)]"
                >
                    <span>Lihat Semua Riwayat</span>
                    <x-icon name="arrow-right" class="h-3.5 w-3.5" />
                </a>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($recentScans as $recent)
                    <a
                        href="{{ route('scans.show', $recent) }}"
                        class="group flex flex-col overflow-hidden rounded-[10px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] transition duration-200 hover:-translate-y-0.5 hover:border-[var(--border-strong)]"
                    >
                        <div class="specimen-stage aspect-[16/10] w-full overflow-hidden border-b border-[var(--border-hairline)]" data-backdrop="grid">
                            <img
                                src="{{ $recent->imageUrl() }}"
                                alt="Foto {{ $recent->original_filename }}"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]"
                                loading="lazy"
                            >
                        </div>
                        <div class="flex flex-1 flex-col justify-between p-4">
                            <div>
                                <span class="inline-block rounded-full border px-2.5 py-0.5 text-[10px] font-medium uppercase tracking-[0.05em] {{ $recent->verdict->badgeClasses() }}">
                                    {{ $recent->verdict->shortLabel() }}
                                </span>
                                <p class="mt-2.5 truncate text-sm font-medium text-[var(--text-primary)]">
                                    {{ $recent->original_filename }}
                                </p>
                            </div>
                            <div class="mt-3 flex items-center justify-between border-t border-[var(--border-hairline)] pt-2.5 font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                                <span>AI {{ $recent->ai_probability_score }}% / EDIT {{ $recent->edit_probability_score }}%</span>
                                <span>{{ $recent->created_at?->diffForHumans() }}</span>
                            </div>
                        </div>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
@endsection
