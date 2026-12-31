@props(['name', 'class' => 'h-4 w-4'])

<svg
    {{ $attributes->merge(['class' => 'inline-block shrink-0 '.$class]) }}
    viewBox="0 0 24 24"
    fill="none"
    stroke="currentColor"
    stroke-width="1.75"
    stroke-linecap="round"
    stroke-linejoin="round"
    aria-hidden="true"
>
    @switch($name)
        @case('aperture')
            <circle cx="12" cy="12" r="9" />
            <path d="m14.31 8 5.74 9.94M9.69 8h11.48M7.38 12l5.74-9.94M9.69 16 3.95 6.06M14.31 16H2.83m13.79-4-5.74 9.94" />
            @break
        @case('scan')
            <path d="M4 8V6a2 2 0 0 1 2-2h2M4 16v2a2 2 0 0 0 2 2h2m8-16h2a2 2 0 0 1 2 2v2m-4 12h2a2 2 0 0 0 2-2v-2M5 12h14" />
            @break
        @case('archive')
            <rect x="3" y="4" width="18" height="4" rx="1" />
            <path d="M5 8v10a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8m-9 4h4" />
            @break
        @case('moon')
            <path d="M20.35 14.35A8 8 0 0 1 9.65 3.65a8 8 0 1 0 10.7 10.7Z" />
            @break
        @case('sun')
            <circle cx="12" cy="12" r="4" />
            <path d="M12 2v2m0 16v2M4.93 4.93l1.41 1.41m11.32 11.32 1.41 1.41M2 12h2m16 0h2M4.93 19.07l1.41-1.41m11.32-11.32 1.41-1.41" />
            @break
        @case('check-circle')
            <circle cx="12" cy="12" r="9" />
            <path d="m8.5 12.5 2.3 2.3 4.7-5.1" />
            @break
        @case('warning')
            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0ZM12 9v4m0 4h.01" />
            @break
        @case('warning-circle')
            <circle cx="12" cy="12" r="9" />
            <path d="M12 8v4.5M12 16h.01" />
            @break
        @case('frame-corners')
            <path d="M16 4h4v4M8 4H4v4m0 8v4h4m12-4v4h-4" />
            @break
        @case('x')
            <path d="M6 6l12 12M18 6 6 18" />
            @break
        @case('magnifying-glass')
            <circle cx="11" cy="11" r="7" />
            <path d="m20 20-3.65-3.65" />
            @break
        @case('arrow-right')
            <path d="M5 12h14m-6-6 6 6-6 6" />
            @break
        @case('arrow-left')
            <path d="M19 12H5m6 6-6-6 6-6" />
            @break
        @case('arrow-up-right')
            <path d="M7 17 17 7M8 7h9v9" />
            @break
        @case('plus')
            <path d="M12 5v14M5 12h14" />
            @break
        @case('images')
            <rect x="3" y="5" width="14" height="14" rx="2" />
            <path d="M7 5V3.8A.8.8 0 0 1 7.8 3h12.4a.8.8 0 0 1 .8.8v12.4a.8.8 0 0 1-.8.8H17m-14 0 4.5-4.5 3.5 3.5 2.5-2.5L17 17" />
            @break
        @case('sun-dim')
            <circle cx="12" cy="12" r="4" />
            <path d="M12 4h.01M20 12h.01M12 20h.01M4 12h.01M17.66 6.34h.01M17.66 17.66h.01M6.34 17.66h.01M6.34 6.34h.01" />
            @break
        @case('waveform')
            <path d="M4 10v4m4-7v10m4-13v16m4-11v6m4-4v2" />
            @break
        @case('polygon')
            <path d="m12 3 8 5v8l-8 5-8-5V8l8-5Zm0 0v18" />
            @break
        @case('link')
            <path d="M10 13a5 5 0 0 0 7.54.54l2.5-2.5a5 5 0 0 0-7.07-7.07l-1.42 1.41" />
            <path d="M14 11a5 5 0 0 0-7.54-.54l-2.5 2.5a5 5 0 0 0 7.07 7.07l1.41-1.41" />
            @break
        @case('printer')
            <path d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2" />
            <rect x="6" y="14" width="12" height="7" rx="1" />
            @break
        @case('flame')
            <path d="M12 3c1.5 3.2 5 5.2 5 10a5 5 0 0 1-10 0c0-2.6 1.4-4.7 3-6.3.3 1.5 1.2 2.3 2 2.3 0-2.2-.3-4.1 0-6Z" />
            @break
        @case('shield-check')
            <path d="M12 3 4 6v6c0 5 3.4 8.4 8 9.8 4.6-1.4 8-4.8 8-9.8V6l-8-3Z" />
            <path d="m9 12.2 2.1 2.1 4.1-4.3" />
            @break
        @case('trash')
            <path d="M3 6h18M8 6V4a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2m3 0v13a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m5 5v5m4-5v5" />
            @break
        @case('lock')
            <rect x="4" y="11" width="16" height="10" rx="2" />
            <path d="M8 11V7a4 4 0 0 1 8 0v4" />
            @break
        @default
            <rect x="4" y="4" width="10" height="10" rx="1.5" />
            <path d="M14 10h4.5a1.5 1.5 0 0 1 1.5 1.5v7a1.5 1.5 0 0 1-1.5 1.5h-7a1.5 1.5 0 0 1-1.5-1.5V14" />
    @endswitch
</svg>
