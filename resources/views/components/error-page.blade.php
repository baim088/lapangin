@props([
    'code' => '404',
    'title' => 'Halaman Tidak Ditemukan',
    'description' => '',
    'icon' => 'error',
    'tone' => 'amber',
    'reload' => false,
    'reloadLabel' => 'Coba Lagi',
    'primaryLabel' => 'Kembali ke Beranda',
    'primaryRoute' => 'beranda',
    'primaryIcon' => 'home',
    'secondaryLabel' => null,
    'secondaryRoute' => null,
    'secondaryIcon' => 'support_agent',
    'note' => null,
])

@php
    $tones = [
        'amber' => [
            'icon' => 'bg-action-glow text-action-orange ring-action-amber/30',
            'code' => 'text-action-orange',
            'bar' => 'bg-action-amber',
            'glow' => 'bg-action-amber/15',
        ],
        'red' => [
            'icon' => 'bg-error-container text-error ring-error/20',
            'code' => 'text-error',
            'bar' => 'bg-error',
            'glow' => 'bg-error/10',
        ],
        'emerald' => [
            'icon' => 'bg-pitch-surface text-pitch-emerald ring-pitch-emerald/20',
            'code' => 'text-pitch-deep',
            'bar' => 'bg-pitch-emerald',
            'glow' => 'bg-pitch-emerald/10',
        ],
        'navy' => [
            'icon' => 'bg-surface-container text-arena-night ring-outline-variant',
            'code' => 'text-arena-night',
            'bar' => 'bg-arena-night',
            'glow' => 'bg-arena-night/10',
        ],
    ];

    $toneStyles = $tones[$tone] ?? $tones['amber'];

    $primaryButton = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl bg-pitch-deep px-5 py-3 text-sm font-bold text-white shadow-sm transition-colors hover:bg-pitch-emerald focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pitch-emerald focus-visible:ring-offset-2';
    $secondaryButton = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl border border-surface-container-high bg-surface-white px-5 py-3 text-sm font-bold text-on-surface transition-colors hover:border-outline-variant hover:bg-surface-container-low focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pitch-emerald focus-visible:ring-offset-2';
@endphp

<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="description" content="{{ $description }}">
    <title>{{ $title }} - {{ config('app.name', 'LapangIn') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Teko:wght@500;600;700&family=Nunito+Sans:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen flex-col bg-canvas-bg font-body text-on-surface antialiased selection:bg-action-amber selection:text-arena-night">
    <div class="relative flex flex-1 flex-col overflow-hidden">
        {{-- Ambient stadium backdrop --}}
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 overflow-hidden">
            <div class="absolute -right-24 -top-32 h-80 w-80 rounded-full {{ $toneStyles['glow'] }} blur-3xl"></div>
            <div class="absolute -bottom-40 -left-24 h-96 w-96 rounded-full bg-pitch-emerald/10 blur-3xl"></div>
            <div class="absolute left-1/2 top-1/2 hidden h-[34rem] w-[34rem] -translate-x-1/2 -translate-y-1/2 rounded-full border border-pitch-emerald/10 sm:block"></div>
            <div class="absolute left-1/2 top-1/2 hidden h-[22rem] w-[22rem] -translate-x-1/2 -translate-y-1/2 rounded-full border border-dashed border-pitch-emerald/10 sm:block"></div>
        </div>

        {{-- Brand header --}}
        <header class="relative z-10 mx-auto flex w-full max-w-6xl items-center justify-between gap-4 px-4 py-5 sm:px-8 sm:py-6">
            <a href="{{ route('beranda') }}" class="flex items-center" aria-label="{{ config('app.name', 'LapangIn') }} - Beranda">
                <img src="{{ asset('images/logo.png') }}" alt="{{ config('app.name', 'LapangIn') }}" class="h-8 w-auto sm:h-9">
            </a>

            <a
                href="{{ route('kontak') }}"
                class="inline-flex items-center gap-1.5 rounded-full border border-surface-container-high bg-surface-white px-3.5 py-2 text-xs font-bold text-on-surface-variant transition-colors hover:border-outline-variant hover:text-on-surface focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-pitch-emerald focus-visible:ring-offset-2"
            >
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">support_agent</span>
                <span class="hidden sm:inline">Butuh bantuan?</span>
                <span class="sm:hidden">Bantuan</span>
            </a>
        </header>

        {{-- Status card --}}
        <main class="relative z-10 flex flex-1 items-center justify-center px-4 pb-10 pt-2 sm:px-8 sm:pb-14">
            <div class="w-full max-w-xl">
                <div class="rounded-3xl border border-surface-container-high bg-surface-white/95 px-6 py-10 text-center shadow-xl shadow-arena-night/5 backdrop-blur sm:px-10 sm:py-12">
                    <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl ring-1 {{ $toneStyles['icon'] }}">
                        <span class="material-symbols-outlined text-[34px]" aria-hidden="true">{{ $icon }}</span>
                    </div>

                    <p class="mt-5 font-teko text-7xl font-bold leading-none tracking-tight sm:text-8xl {{ $toneStyles['code'] }}">{{ $code }}</p>
                    <h1 class="mt-1 font-headline text-3xl font-bold uppercase tracking-wide text-on-surface sm:text-4xl">{{ $title }}</h1>
                    <div class="mx-auto mt-4 h-1 w-12 rounded-full {{ $toneStyles['bar'] }}"></div>
                    <p class="mx-auto mt-4 max-w-md text-sm leading-relaxed text-on-surface-variant sm:text-base">{{ $description }}</p>

                    @if ($note)
                        <div class="mt-6 flex items-start gap-3 rounded-2xl border border-surface-container-high bg-surface-container-low px-4 py-3 text-left text-xs leading-relaxed text-on-surface-variant">
                            <span class="material-symbols-outlined mt-0.5 text-[18px] text-pitch-emerald" aria-hidden="true">info</span>
                            <p>{{ $note }}</p>
                        </div>
                    @endif

                    <div class="mt-8 flex flex-col items-stretch justify-center gap-3 sm:flex-row sm:items-center">
                        @if ($reload)
                            <button type="button" onclick="window.location.reload()" class="{{ $primaryButton }}">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">refresh</span>
                                {{ $reloadLabel }}
                            </button>
                        @endif

                        @if ($primaryRoute)
                            <a href="{{ route($primaryRoute) }}" class="{{ $reload ? $secondaryButton : $primaryButton }}">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $primaryIcon }}</span>
                                {{ $primaryLabel }}
                            </a>
                        @endif

                        @if ($secondaryRoute)
                            <a href="{{ route($secondaryRoute) }}" class="{{ $secondaryButton }}">
                                <span class="material-symbols-outlined text-[20px]" aria-hidden="true">{{ $secondaryIcon }}</span>
                                {{ $secondaryLabel }}
                            </a>
                        @endif
                    </div>
                </div>

                <p class="mt-6 text-center text-[11px] text-on-surface-variant sm:text-xs">
                    &copy; {{ date('Y') }} {{ config('app.name', 'LapangIn') }} &bull; Sistem Reservasi Lapangan Olahraga
                </p>
            </div>
        </main>
    </div>
</body>
</html>
