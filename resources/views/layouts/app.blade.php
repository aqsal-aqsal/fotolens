<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Inspeksi forensik citra digital berbasis ekstraksi header biner EXIF dan evaluasi integritas piksel.">
    <title>@yield('title', 'FotoLens | Inspeksi Forensik & Metadata Citra')</title>

    <script>
        (function () {
            try {
                var saved = localStorage.getItem('fotolens-theme');
                var prefersDark = window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches;
                if (saved === 'dark' || (!saved && prefersDark)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (e) {}
        })();
    </script>

    <link rel="stylesheet" href="https://unpkg.com/@phosphor-icons/web@2.1.2/src/regular/style.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col bg-[var(--bg-canvas)] text-[var(--text-primary)] antialiased selection:bg-[var(--accent)] selection:text-white">
    <div class="optical-grain pointer-events-none fixed inset-0 z-50 opacity-[0.025]" aria-hidden="true"></div>

    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-md focus:bg-[var(--accent)] focus:px-3.5 focus:py-2 focus:text-xs focus:font-semibold focus:text-white"
    >
        Lewati ke konten utama
    </a>

    <header class="sticky top-0 z-30 h-16 border-b border-[var(--border-hairline)] bg-[var(--bg-canvas)]/90 backdrop-blur-md">
        <div class="mx-auto flex h-full max-w-7xl items-center justify-between px-4 sm:px-6 lg:px-8">
            <a
                href="{{ route('scans.create') }}"
                class="group inline-flex items-center gap-2.5 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--bg-canvas)] rounded-md"
            >
                <span class="flex h-8 w-8 items-center justify-center rounded-md border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--accent)] transition-colors duration-200 group-hover:border-[var(--accent)]">
                    <i class="ph ph-aperture text-lg" aria-hidden="true"></i>
                </span>
                <span class="font-display text-lg font-bold tracking-[-0.03em] text-[var(--text-primary)]">
                    FotoLens
                </span>
            </a>

            <div class="flex items-center gap-1 sm:gap-2">
                <nav class="flex items-center gap-1" aria-label="Navigasi Utama">
                    <a
                        href="{{ route('scans.create') }}"
                        @if (request()->routeIs('scans.create')) aria-current="page" @endif
                        class=" relative inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] {{ request()->routeIs('scans.create') ? 'text-[var(--text-primary)] font-semibold bg-[var(--bg-surface)] border border-[var(--border-hairline)]' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-subtle)]/70' }}"
                    >
                        <i class="ph ph-scan text-base {{ request()->routeIs('scans.create') ? 'text-[var(--accent)]' : '' }}" aria-hidden="true"></i>
                        <span>Analisis Foto</span>
                    </a>
                    <a
                        href="{{ route('scans.history') }}"
                        @if (request()->routeIs('scans.history')) aria-current="page" @endif
                        class="relative inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] {{ request()->routeIs('scans.history') ? 'text-[var(--text-primary)] font-semibold bg-[var(--bg-surface)] border border-[var(--border-hairline)]' : 'text-[var(--text-secondary)] hover:text-[var(--text-primary)] hover:bg-[var(--bg-subtle)]/70' }}"
                    >
                        <i class="ph ph-archive text-base {{ request()->routeIs('scans.history') ? 'text-[var(--accent)]' : '' }}" aria-hidden="true"></i>
                        <span>Riwayat</span>
                    </a>
                </nav>

                <span class="mx-1 hidden h-4 w-px bg-[var(--border-hairline)] sm:inline-block" aria-hidden="true"></span>

                <button
                    type="button"
                    id="theme-toggle-button"
                    aria-label="Ubah mode tampilan terang atau gelap"
                    class="inline-flex items-center gap-1.5 rounded-md border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-2.5 py-1.5 text-xs font-medium text-[var(--text-secondary)] transition duration-200 hover:border-[var(--border-strong)] hover:text-[var(--text-primary)] active:scale-[0.98] focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)]"
                >
                    <i id="theme-toggle-icon" class="ph ph-moon text-sm" aria-hidden="true"></i>
                    <span id="theme-toggle-label" class="hidden sm:inline">Gelap</span>
                </button>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12">
            @if (session('status'))
                <div class="mb-6 flex items-center gap-2.5 rounded-md border border-emerald-700/30 bg-emerald-600/10 px-4 py-3 text-sm text-emerald-950 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-100" role="status">
                    <i class="ph ph-check-circle text-base text-emerald-700 dark:text-emerald-300" aria-hidden="true"></i>
                    <span class="font-medium">{{ session('status') }}</span>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="border-t border-[var(--border-hairline)] bg-[var(--bg-surface)]">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-[var(--text-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>
                <span class="font-display font-semibold text-[var(--text-primary)]">FotoLens</span>.
                Inspeksi forensik citra digital berbasis pembacaan header EXIF dan evaluasi struktur piksel.
            </p>
            <p>
                Seluruh skor merupakan estimasi probabilistik teknis, bukan pembuktian hukum mutlak.
            </p>
        </div>
    </footer>
</body>
</html>
