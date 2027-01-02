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
<body class="min-h-full flex flex-col bg-[var(--bg-canvas)] text-[var(--text-primary)] antialiased selection:bg-[var(--text-primary)] selection:text-[var(--bg-surface)]">
    <div class="paper-grain pointer-events-none fixed inset-0 z-50 opacity-[0.03]" aria-hidden="true"></div>

    <a
        href="#main-content"
        class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[5px] focus:bg-[var(--cta-bg)] focus:px-3.5 focus:py-2 focus:text-xs focus:font-medium focus:text-[var(--cta-text)]"
    >
        Lewati ke konten utama
    </a>

    {{-- Document-Style Editorial Masthead (Constrained max-w-5xl, No Edge-to-Edge SaaS Box Bar) --}}
    <header class="mx-auto w-full max-w-5xl px-5 pt-7 sm:px-8 sm:pt-9">
        <div class="flex items-center justify-between border-b border-[var(--border-hairline)] pb-5">
            <a
                href="{{ route('scans.create') }}"
                class="group inline-flex items-baseline gap-2.5 focus:outline-none focus-visible:underline"
            >
                <span class="font-editorial text-2xl font-medium tracking-[-0.03em] text-[var(--text-primary)]">
                    FotoLens
                </span>
                <span class="hidden font-mono text-[11px] text-[var(--text-muted)] sm:inline">
                    EXIF &middot; ELA &middot; AI
                </span>
            </a>

            <div class="flex items-center gap-5 sm:gap-7">
                <nav class="flex items-center gap-5 sm:gap-6" aria-label="Navigasi Utama">
                    <a
                        href="{{ route('scans.create') }}"
                        @if (request()->routeIs('scans.create')) aria-current="page" @endif
                        class="relative py-1 text-sm transition-colors duration-150 focus:outline-none {{ request()->routeIs('scans.create') ? 'font-semibold text-[var(--text-primary)] underline decoration-[var(--text-primary)] decoration-[1.5px] underline-offset-[8px]' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)]' }}"
                    >
                        Analisis Foto
                    </a>
                    <a
                        href="{{ route('scans.history') }}"
                        @if (request()->routeIs('scans.history')) aria-current="page" @endif
                        class="relative py-1 text-sm transition-colors duration-150 focus:outline-none {{ request()->routeIs('scans.history') ? 'font-semibold text-[var(--text-primary)] underline decoration-[var(--text-primary)] decoration-[1.5px] underline-offset-[8px]' : 'text-[var(--text-muted)] hover:text-[var(--text-primary)]' }}"
                    >
                        Riwayat
                    </a>
                </nav>

                <button
                    type="button"
                    id="theme-toggle-button"
                    aria-label="Ubah mode tampilan terang atau gelap"
                    class="inline-flex items-center gap-1.5 rounded-[5px] border border-[var(--border-hairline)] bg-[var(--bg-surface)] px-2.5 py-1 text-xs font-medium text-[var(--text-secondary)] transition duration-150 hover:border-[var(--border-strong)] hover:text-[var(--text-primary)] active:scale-[0.98]"
                >
                    <x-icon id="theme-icon-moon" name="moon" class="h-3.5 w-3.5" />
                    <x-icon id="theme-icon-sun" name="sun" class="hidden h-3.5 w-3.5" />
                    <span id="theme-toggle-label" class="hidden sm:inline">Gelap</span>
                </button>
            </div>
        </div>
    </header>

    <main id="main-content" class="flex-1">
        <div class="mx-auto max-w-5xl px-5 py-12 sm:px-8 sm:py-16">
            @if (session('status'))
                <div class="mb-8 flex items-center gap-2.5 rounded-[8px] border border-[#d5e4d3] bg-[#edf3ec] px-4 py-3 text-sm text-[#2b5930] dark:border-[#2d4230] dark:bg-[#1d2a1f] dark:text-[#a7d4ac]" role="status">
                    <x-icon name="check-circle" class="h-4 w-4 shrink-0" />
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="mx-auto w-full max-w-5xl px-5 pb-10 sm:px-8">
        <div class="flex flex-col gap-2 border-t border-[var(--border-hairline)] pt-6 text-xs text-[var(--text-muted)] sm:flex-row sm:items-center sm:justify-between">
            <p>
                <span class="font-editorial text-sm font-medium text-[var(--text-primary)]">FotoLens</span>
                membaca data EXIF kamera, peta kompresi JPEG (ELA), dan detail visual pada foto.
            </p>
            <p>
                Skor menunjukkan perkiraan teknis awal; cocokkan dengan file RAW asli bila foto dipakai sebagai bukti resmi.
            </p>
        </div>
    </footer>
</body>
</html>
