<!DOCTYPE html>
<html lang="id" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="description" content="Cek apakah foto asli kamera, hasil editan, atau buatan AI lewat data EXIF, peta kompresi ELA, dan pemeriksaan visual.">
    <title>@yield('title', 'FotoLens | Cek Keaslian & Editan Foto')</title>

    <script nonce="{{ Vite::cspNonce() }}">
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
                class="group inline-flex items-center gap-2.5 rounded-md focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] focus-visible:ring-offset-2 focus-visible:ring-offset-[var(--bg-canvas)]"
            >
                <span class="flex h-8 w-8 items-center justify-center rounded-md border border-[var(--border-strong)] bg-[var(--bg-surface)] text-[var(--accent)] transition-colors duration-200 group-hover:border-[var(--accent)]">
                    <x-icon name="aperture" class="h-4 w-4" />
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
                        class="relative inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] {{ request()->routeIs('scans.create') ? 'border border-[var(--border-hairline)] bg-[var(--bg-surface)] font-semibold text-[var(--text-primary)]' : 'text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)]/70 hover:text-[var(--text-primary)]' }}"
                    >
                        <x-icon name="scan" class="h-4 w-4 {{ request()->routeIs('scans.create') ? 'text-[var(--accent)]' : '' }}" />
                        <span>Analisis Foto</span>
                    </a>
                    <a
                        href="{{ route('scans.history') }}"
                        @if (request()->routeIs('scans.history')) aria-current="page" @endif
                        class="relative inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-sm font-medium transition-colors duration-200 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--accent)] {{ request()->routeIs('scans.history') ? 'border border-[var(--border-hairline)] bg-[var(--bg-surface)] font-semibold text-[var(--text-primary)]' : 'text-[var(--text-secondary)] hover:bg-[var(--bg-subtle)]/70 hover:text-[var(--text-primary)]' }}"
                    >
                        <x-icon name="archive" class="h-4 w-4 {{ request()->routeIs('scans.history') ? 'text-[var(--accent)]' : '' }}" />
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
                    <x-icon id="theme-icon-moon" name="moon" class="h-3.5 w-3.5" />
                    <x-icon id="theme-icon-sun" name="sun" class="hidden h-3.5 w-3.5" />
                    <span id="theme-toggle-label" class="hidden sm:inline">Gelap</span>
                </button>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1">
        <div class="mx-auto max-w-7xl px-4 py-8 sm:px-6 sm:py-10 lg:px-8 lg:py-12">
            @if (session('status'))
                <div class="mb-6 flex items-center gap-2.5 rounded-md border border-emerald-700/30 bg-emerald-600/10 px-4 py-3 text-sm text-emerald-950 dark:border-emerald-400/30 dark:bg-emerald-500/15 dark:text-emerald-100" role="status">
                    <x-icon name="check-circle" class="h-4 w-4 text-emerald-700 dark:text-emerald-300" />
                    <span class="font-medium">{{ session('status') }}</span>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="border-t border-[var(--border-hairline)] bg-[var(--bg-surface)]">
        <div class="mx-auto flex max-w-7xl flex-col gap-2 px-4 py-6 text-xs text-[var(--text-muted)] sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>
                <span class="font-display font-semibold text-[var(--text-primary)]">FotoLens</span>
                membaca data EXIF kamera, peta kompresi JPEG (ELA), dan detail visual pada foto.
            </p>
            <p>
                Skor menunjukkan perkiraan teknis awal; cocokkan dengan file RAW asli bila foto dipakai sebagai bukti resmi.
            </p>
        </div>
    </footer>
</body>
</html>
