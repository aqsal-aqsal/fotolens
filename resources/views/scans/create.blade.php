@extends('layouts.app')

@section('title', 'FotoLens | Upload & Analisis Forensik Foto')

@section('content')
    <section class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:items-start lg:gap-12">
        {{-- Left Column: Asymmetric Editorial & Protocol Ledger --}}
        <div class="enter-rise lg:col-span-5 lg:pt-2">
            <p class="font-mono text-[11px] font-medium uppercase tracking-[0.16em] text-[var(--accent)]">
                Meja Inspeksi Citra Digital
            </p>

            <h1 class="mt-3 font-display text-3xl font-bold leading-[1.08] tracking-[-0.03em] text-[var(--text-primary)] [text-wrap:balance] sm:text-4xl lg:text-[2.65rem]">
                Verifikasi keaslian foto dan jejak manipulasi digital.
            </h1>

            <p class="mt-4 max-w-[54ch] text-sm leading-relaxed text-[var(--text-secondary)] sm:text-base">
                Unggah berkas gambar untuk membedah metadata biner EXIF sekaligus menguji empat dimensi integritas optik terhadap rekayasa editan maupun sintesis AI.
            </p>

            <div class="mt-8 border-t border-[var(--border-hairline)]">
                <dl class="divide-y divide-[var(--border-hairline)] text-xs">
                    <div class="grid grid-cols-12 gap-3 py-3.5">
                        <dt class="col-span-5 font-medium text-[var(--text-primary)]">Header Biner EXIF</dt>
                        <dd class="col-span-7 text-[var(--text-muted)]">Identifikasi bodi kamera, lensa, parameter eksposur, dan jejak software penyunting.</dd>
                    </div>
                    <div class="grid grid-cols-12 gap-3 py-3.5">
                        <dt class="col-span-5 font-medium text-[var(--text-primary)]">Cahaya &amp; Noise Sensor</dt>
                        <dd class="col-span-7 text-[var(--text-muted)]">Pemeriksaan arah jatuh bayangan, pantulan spekular, serta distribusi grain optik.</dd>
                    </div>
                    <div class="grid grid-cols-12 gap-3 py-3.5">
                        <dt class="col-span-5 font-medium text-[var(--text-primary)]">Geometri &amp; Batas Tepi</dt>
                        <dd class="col-span-7 text-[var(--text-muted)]">Deteksi anomali proporsi anatomi, artefak difusi, maupun halo bekas masking.</dd>
                    </div>
                    <div class="grid grid-cols-12 items-center gap-3 py-3.5">
                        <dt class="col-span-5 font-medium text-[var(--text-primary)]">Model Pemeriksa</dt>
                        <dd class="col-span-7 font-mono text-[11px] font-medium text-[var(--text-secondary)]">
                            {{ $activeModel }}
                        </dd>
                    </div>
                </dl>
            </div>
        </div>

        {{-- Right Column: Optical Lightbox / Upload Workbench --}}
        <div class="enter-rise enter-delay-1 lg:col-span-7">
            @if (! $isApiConfigured)
                <div class="mb-5 rounded-md border border-amber-600/40 bg-amber-500/10 p-4 text-sm text-amber-950 dark:text-amber-100" role="alert">
                    <div class="flex items-start gap-3">
                        <i class="ph ph-warning text-lg text-amber-700 dark:text-amber-300" aria-hidden="true"></i>
                        <div>
                            <p class="font-semibold">GEMINI_API_KEY belum dikonfigurasi</p>
                            <p class="mt-1 text-xs leading-relaxed opacity-90">
                                Tambahkan nilai <code class="rounded-md bg-amber-500/15 px-1.5 py-0.5 font-mono">GEMINI_API_KEY</code> pada berkas <code class="rounded-md bg-amber-500/15 px-1.5 py-0.5 font-mono">.env</code> sebelum menjalankan analisis.
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            @if (session('analysis_error') || $errors->any())
                <div class="mb-5 rounded-md border border-rose-600/40 bg-rose-600/10 p-4 text-sm text-rose-950 dark:text-rose-100" role="alert">
                    <div class="flex items-start gap-3">
                        <i class="ph ph-warning-circle text-lg text-rose-700 dark:text-rose-300" aria-hidden="true"></i>
                        <div class="space-y-1">
                            <p class="font-semibold">Analisis tidak dapat dilanjutkan</p>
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

            <div id="client-error-banner" class="mb-5 hidden rounded-md border border-rose-600/40 bg-rose-600/10 p-4 text-sm text-rose-950 dark:text-rose-100" role="alert">
                <div class="flex items-start gap-3">
                    <i class="ph ph-warning-circle text-lg text-rose-700 dark:text-rose-300" aria-hidden="true"></i>
                    <div>
                        <p class="font-semibold">Berkas tidak memenuhi syarat</p>
                        <p id="client-error-text" class="mt-0.5 text-xs opacity-90"></p>
                    </div>
                </div>
            </div>

            <form
                id="forensic-upload-form"
                action="{{ route('scans.store') }}"
                method="POST"
                enctype="multipart/form-data"
                class="rounded-lg border border-[var(--border-hairline)] bg-[var(--bg-surface)] shadow-[var(--shadow-tinted)]"
                novalidate
            >
                @csrf

                <div class="flex items-center justify-between border-b border-[var(--border-hairline)] px-5 py-3">
                    <span class="font-mono text-xs font-medium text-[var(--text-secondary)]">
                        Input Spesimen Citra
                    </span>
                    <span class="font-mono text-[11px] text-[var(--text-muted)] tabular-nums">
                        JPG / PNG / WEBP &middot; Maks 10 MB
                    </span>
                </div>

                <div class="p-5 sm:p-6">
                    <label for="photo-input" class="sr-only">Pilih berkas foto untuk dianalisis</label>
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
                        class="registration-frame group flex min-h-[290px] cursor-pointer flex-col items-center justify-center rounded-md border border-dashed border-[var(--border-strong)] bg-[var(--bg-canvas)]/70 px-6 py-10 text-center transition duration-200 hover:border-[var(--accent)] hover:bg-[var(--bg-canvas)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                    >
                        <div id="dropzone-empty-state" class="flex max-w-md flex-col items-center">
                            <div class="mb-4 flex h-12 w-12 items-center justify-center rounded-md border border-[var(--border-hairline)] bg-[var(--bg-surface)] text-[var(--text-primary)] transition duration-200 group-hover:border-[var(--accent)] group-hover:text-[var(--accent)]">
                                <i class="ph ph-frame-corners text-2xl" aria-hidden="true"></i>
                            </div>
                            <p class="font-display text-base font-semibold tracking-[-0.01em] text-[var(--text-primary)] sm:text-lg">
                                Letakkan berkas foto di meja periksa, atau <span class="text-[var(--accent)] underline decoration-[var(--accent)]/50 underline-offset-4 group-hover:decoration-[var(--accent)]">telusuri perangkat</span>
                            </p>
                            <p class="mt-2 text-xs leading-relaxed text-[var(--text-muted)]">
                                Gunakan berkas asli kamera atau unduhan langsung tanpa kompresi ulang aplikasi pesan instan agar sinyal sensor tetap utuh.
                            </p>
                        </div>

                        <div id="dropzone-preview-state" class="hidden w-full">
                            <div class="specimen-stage relative mx-auto flex max-h-80 w-full items-center justify-center overflow-hidden rounded-md border border-[var(--border-hairline)] p-3" data-backdrop="grid">
                                <img
                                    id="preview-image"
                                    src=""
                                    alt="Pratinjau foto yang akan dianalisis"
                                    class="max-h-72 w-auto rounded-sm object-contain"
                                >
                            </div>

                            <div class="mt-4 flex flex-col items-start justify-between gap-3 border-t border-[var(--border-hairline)] pt-3.5 text-left sm:flex-row sm:items-center">
                                <div class="min-w-0">
                                    <p id="preview-filename" class="truncate text-sm font-semibold text-[var(--text-primary)]"></p>
                                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1 font-mono text-xs text-[var(--text-muted)] tabular-nums">
                                        <span id="preview-format" class="rounded-md border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-1.5 py-0.5 font-semibold uppercase text-[var(--text-primary)]"></span>
                                        <span id="preview-size"></span>
                                        <span id="preview-dimensions-wrapper" class="hidden items-center">
                                            <span id="preview-dimensions"></span>
                                        </span>
                                    </div>
                                </div>

                                <button
                                    type="button"
                                    id="clear-photo-button"
                                    class="inline-flex shrink-0 items-center gap-1.5 rounded-md border border-[var(--border-strong)] bg-[var(--bg-surface)] px-3 py-1.5 text-xs font-semibold text-[var(--text-primary)] transition duration-200 hover:border-[var(--accent)] hover:text-[var(--accent)] active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                                >
                                    <i class="ph ph-x text-xs" aria-hidden="true"></i>
                                    <span>Ganti Berkas</span>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="mt-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <p class="text-xs text-[var(--text-muted)]">
                            Checksum SHA-256 dan parameter EXIF dicatat otomatis sebelum evaluasi visual.
                        </p>

                        <button
                            type="submit"
                            id="analyze-submit-button"
                            disabled
                            class="inline-flex w-full shrink-0 items-center justify-center gap-2 rounded-md bg-[var(--accent)] px-5 py-2.5 text-sm font-semibold text-white transition duration-200 hover:bg-[var(--accent-hover)] active:scale-[0.985] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--bg-surface)] disabled:cursor-not-allowed disabled:bg-[var(--bg-subtle)] disabled:text-[var(--text-muted)] sm:w-auto"
                        >
                            <i id="submit-idle-icon" class="ph ph-magnifying-glass text-base" aria-hidden="true"></i>
                            <span id="submit-loading-spinner" class="hidden h-4 w-4 animate-spin rounded-full border-2 border-white/30 border-t-white" aria-hidden="true"></span>
                            <span id="submit-button-label">Jalankan Inspeksi</span>
                        </button>
                    </div>

                    <div id="loading-progress-panel" class="mt-5 hidden border-t border-[var(--border-hairline)] pt-4" aria-live="polite">
                        <div class="h-1 w-full overflow-hidden rounded-sm bg-[var(--bg-subtle)]">
                            <div class="scan-progress-bar h-full w-2/5 bg-[var(--accent)]"></div>
                        </div>
                        <div class="mt-3 flex items-start justify-between gap-4 text-xs">
                            <div>
                                <p class="font-semibold text-[var(--text-primary)]">Membedah struktur citra dan header EXIF...</p>
                                <p class="mt-0.5 text-[var(--text-muted)]">Mengevaluasi pencahayaan, pola noise sensor, geometri, dan batas penyambungan tepi. Estimasi waktu 5 sampai 20 detik.</p>
                            </div>
                            <span class="shrink-0 font-mono text-[11px] text-[var(--accent)]">MEMPROSES</span>
                        </div>
                    </div>
                </div>
            </form>
        </div>
    </section>

    {{-- Architectural Classification Reference (Hairline Grid, Zero Floating Cards) --}}
    <section class="enter-rise enter-delay-2 mt-14 border-t border-[var(--border-hairline)] pt-8" aria-labelledby="verdict-scale-heading">
        <h2 id="verdict-scale-heading" class="font-display text-sm font-semibold tracking-[-0.01em] text-[var(--text-primary)]">
            Taksonomi Kesimpulan Pemeriksaan
        </h2>

        <div class="mt-4 grid grid-cols-1 gap-y-5 border-t border-[var(--border-hairline)] pt-5 sm:grid-cols-2 sm:gap-x-8 lg:grid-cols-4 lg:divide-x lg:divide-[var(--border-hairline)] lg:gap-x-0">
            <div class="lg:pr-6">
                <p class="border-l-2 border-emerald-600 pl-2.5 text-xs font-semibold text-[var(--text-primary)] dark:border-emerald-400">
                    Kemungkinan Asli
                </p>
                <p class="mt-1.5 text-xs leading-relaxed text-[var(--text-muted)]">
                    Distribusi grain sensor, arah jatuh bayangan, dan struktur metadata selaras tangkapan optik alami.
                </p>
            </div>
            <div class="lg:px-6">
                <p class="border-l-2 border-amber-600 pl-2.5 text-xs font-semibold text-[var(--text-primary)] dark:border-amber-400">
                    Terindikasi Editan
                </p>
                <p class="mt-1.5 text-xs leading-relaxed text-[var(--text-muted)]">
                    Terdeteksi tanda retouching lokal, penyambungan masking, kloning piksel, atau jejak software editing.
                </p>
            </div>
            <div class="lg:px-6">
                <p class="border-l-2 border-rose-600 pl-2.5 text-xs font-semibold text-[var(--text-primary)] dark:border-rose-400">
                    Terindikasi AI
                </p>
                <p class="mt-1.5 text-xs leading-relaxed text-[var(--text-muted)]">
                    Pola artefak generator difusi atau GAN pada tekstur mikro permukaan, geometri perspektif, maupun anatomi.
                </p>
            </div>
            <div class="lg:pl-6">
                <p class="border-l-2 border-zinc-500 pl-2.5 text-xs font-semibold text-[var(--text-primary)] dark:border-zinc-400">
                    Tidak Konklusif
                </p>
                <p class="mt-1.5 text-xs leading-relaxed text-[var(--text-muted)]">
                    Resolusi terlalu rendah atau kompresi ulang berlebihan telah menghapus sinyal forensik primer.
                </p>
            </div>
        </div>
    </section>

    {{-- Contact-Sheet Filmstrip for Recent Scans --}}
    @if ($recentScans->isNotEmpty())
        <section class="mt-14 border-t border-[var(--border-hairline)] pt-10" aria-labelledby="recent-scans-heading">
            <div class="mb-6 flex flex-col gap-2 sm:flex-row sm:items-baseline sm:justify-between">
                <div>
                    <h2 id="recent-scans-heading" class="font-display text-lg font-bold tracking-[-0.02em] text-[var(--text-primary)]">
                        Arsip Pemeriksaan Terakhir
                    </h2>
                    <p class="mt-0.5 text-xs text-[var(--text-muted)]">
                        Empat spesimen terbaru yang telah dipindai dan dicatat pada basis data
                    </p>
                </div>
                <a
                    href="{{ route('scans.history') }}"
                    class="inline-flex items-center gap-1.5 text-xs font-semibold text-[var(--accent)] transition hover:underline underline-offset-4"
                >
                    <span>Buka Seluruh Riwayat</span>
                    <i class="ph ph-arrow-right text-xs" aria-hidden="true"></i>
                </a>
            </div>

            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach ($recentScans as $recent)
                    <a
                        href="{{ route('scans.show', $recent) }}"
                        class="group flex flex-col overflow-hidden rounded-lg border border-[var(--border-hairline)] bg-[var(--bg-surface)] transition duration-200 hover:-translate-y-0.5 hover:border-[var(--border-strong)] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                    >
                        <div class="specimen-stage aspect-[16/10] w-full overflow-hidden border-b border-[var(--border-hairline)]" data-backdrop="grid">
                            <img
                                src="{{ $recent->imageUrl() }}"
                                alt="Spesimen {{ $recent->original_filename }}"
                                class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.03]"
                                loading="lazy"
                            >
                        </div>
                        <div class="flex flex-1 flex-col justify-between p-4">
                            <div>
                                <span class="inline-block rounded-md border px-2 py-0.5 text-[11px] font-semibold {{ $recent->verdict->badgeClasses() }}">
                                    {{ $recent->verdict->shortLabel() }}
                                </span>
                                <p class="mt-2.5 truncate text-sm font-semibold text-[var(--text-primary)]">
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
