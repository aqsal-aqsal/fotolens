<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-50 text-slate-900">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'FotoLens — Deteksi Forensik Editan & Foto AI')</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-full flex flex-col bg-slate-50 text-slate-900 antialiased selection:bg-slate-900 selection:text-white">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur-sm">
        <div class="mx-auto flex max-w-6xl items-center justify-between px-4 py-3.5 sm:px-6 lg:px-8">
            <a href="{{ route('scans.create') }}" class="group flex items-center gap-3 focus:outline-none">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg border border-slate-900 bg-slate-900 text-white transition group-hover:bg-slate-800">
                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="12" cy="12" r="8"></circle>
                        <circle cx="12" cy="12" r="3.2"></circle>
                        <path stroke-linecap="round" d="M12 4v2M12 18v2M4 12h2M18 12h2"></path>
                    </svg>
                </span>
                <div>
                    <div class="flex items-center gap-2">
                        <span class="text-base font-bold tracking-tight text-slate-950">FotoLens</span>
                        <span class="rounded border border-slate-200 bg-slate-100 px-1.5 py-0.5 font-mono text-[10px] font-semibold uppercase tracking-wider text-slate-600">
                            Forensic Lab
                        </span>
                    </div>
                    <p class="hidden text-xs text-slate-500 sm:block">Analisis Indikasi Editan Manual &amp; Citra AI</p>
                </div>
            </a>

            <nav class="flex items-center gap-1.5 sm:gap-2" aria-label="Navigasi Utama">
                <a
                    href="{{ route('scans.create') }}"
                    class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition {{ request()->routeIs('scans.create') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 16V4m0 0-4 4m4-4 4 4M4 17v1a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-1"></path>
                    </svg>
                    <span>Analisis Foto</span>
                </a>
                <a
                    href="{{ route('scans.history') }}"
                    class="inline-flex items-center gap-2 rounded-lg px-3.5 py-2 text-sm font-medium transition {{ request()->routeIs('scans.history') ? 'bg-slate-900 text-white' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}"
                >
                    <svg class="h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l2.5 2.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"></path>
                    </svg>
                    <span>Riwayat</span>
                </a>
            </nav>
        </div>
    </header>

    <main class="flex-1 py-8 sm:py-12">
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            @if (session('status'))
                <div class="mb-6 flex items-center justify-between gap-3 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-900" role="status">
                    <div class="flex items-center gap-2.5">
                        <svg class="h-4 w-4 shrink-0 text-emerald-600" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"></path>
                        </svg>
                        <span class="font-medium">{{ session('status') }}</span>
                    </div>
                </div>
            @endif

            @yield('content')
        </div>
    </main>

    <footer class="border-t border-slate-200 bg-white">
        <div class="mx-auto flex max-w-6xl flex-col gap-3 px-4 py-6 text-xs text-slate-500 sm:flex-row sm:items-center sm:justify-between sm:px-6 lg:px-8">
            <p>
                <span class="font-semibold text-slate-800">FotoLens</span> &mdash; Pemeriksaan indikasi forensik citra digital berbasis metadata EXIF &amp; Gemini API.
            </p>
            <p class="text-slate-500">
                Hasil analisis bersifat estimasi probabilistik, bukan kepastian hukum mutlak.
            </p>
        </div>
    </footer>
</body>
</html>
