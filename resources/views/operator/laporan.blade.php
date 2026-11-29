<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Shift Kasir - {{ $venue->name }} | {{ config('app.name', 'Lapangin') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Teko:wght@500;600;700&family=Nunito+Sans:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f8f9fa] font-body text-slate-800 antialiased" x-data="{ sidebarOpen: true, customDateOpen: {{ $period === 'custom' ? 'true' : 'false' }} }">

    <div class="flex min-h-screen">
        {{-- ============ SIDEBAR ============ --}}
        <aside :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full'" class="fixed inset-y-0 left-0 z-50 w-64 bg-[#0f2444] flex flex-col transition-transform lg:translate-x-0 lg:static lg:z-auto">
            <div class="flex items-center gap-3 px-6 py-5 border-b border-white/10">
                <img src="{{ asset('images/logo-white.png') }}" alt="Lapangin" class="h-8 w-auto opacity-95">
                <span class="text-xs font-bold text-[#f8b710] uppercase tracking-wider">
                    {{ auth()->user()->isOwner() ? 'Owner Venue' : (auth()->user()->isSuperAdmin() ? 'Super Admin' : 'Kasir / Operator') }}
                </span>
            </div>
            <nav class="flex-1 px-4 py-4 overflow-y-auto">
                <div class="flex flex-col gap-1">
                    @php
                        $navItems = [
                            ['dashboard', 'Dashboard', route('operator.dashboard'), false],
                            ['calendar_month', 'Kelola Jadwal', route('operator.jadwal'), false],
                            ['receipt_long', 'Daftar Booking', route('operator.booking'), false],
                            ['bar_chart', 'Rekap Shift', route('operator.laporan'), true],
                        ];
                    @endphp
                    @foreach($navItems as $item)
                    <a href="{{ $item[2] }}" class="flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium transition-all {{ $item[3] ? 'bg-[#f8b710] text-slate-950 font-bold shadow-sm' : 'text-slate-300 hover:text-white hover:bg-white/5' }}">
                        <span class="material-symbols-outlined text-[20px]">{{ $item[0] }}</span>
                        {{ $item[1] }}
                    </a>
                    @endforeach
                </div>
                <div class="mt-6 pt-4 border-t border-white/10 flex flex-col gap-1">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="w-full flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-medium text-slate-300 hover:text-white hover:bg-white/5 transition-all text-left">
                            <span class="material-symbols-outlined text-[20px]">logout</span>
                            Keluar
                        </button>
                    </form>
                </div>
            </nav>
            <div class="px-4 py-4 border-t border-white/10">
                <div class="flex items-center gap-3 p-3 rounded-xl bg-surface-white/5">
                    <div class="w-9 h-9 rounded-full bg-[#f8b710]/20 border border-[#f8b710]/40 flex items-center justify-center">
                        <span class="font-bold text-[#f8b710] text-sm">{{ strtoupper(substr(auth()->user()->name, 0, 2)) }}</span>
                    </div>
                    <div class="flex-1 min-w-0">
                        <p class="text-xs font-bold text-surface-white truncate">{{ auth()->user()->name }}</p>
                        <p class="text-[10px] text-surface-container-highest truncate">{{ auth()->user()->role->label() }}</p>
                    </div>
                </div>
            </div>
        </aside>

        <div x-show="sidebarOpen" @click="sidebarOpen = false" class="lg:hidden fixed inset-0 bg-black/50 z-40" style="display:none;"></div>

        {{-- ============ MAIN CONTENT ============ --}}
        <div class="flex-1 flex flex-col min-w-0">
            <header class="bg-surface-white border-b border-surface-container-high px-6 py-4 flex items-center justify-between gap-4 sticky top-0 z-30">
                <div class="flex items-center gap-4">
                    <button @click="sidebarOpen = !sidebarOpen" class="lg:hidden p-2 rounded-lg hover:bg-surface-container-low text-on-surface-variant">
                        <span class="material-symbols-outlined text-[24px]">menu</span>
                    </button>
                    <div>
                        <h1 class="font-headline text-lg font-bold text-on-surface">Rekap Shift Kasir</h1>
                        <p class="text-xs text-on-surface-variant">Catatan transaksi kas &amp; check-in yang Anda tangani pada periode ini</p>
                    </div>
                </div>

                {{-- Venue Switcher (Owner / SuperAdmin) --}}
                @if(isset($accessibleVenues) && $accessibleVenues->count() > 1)
                <div class="flex items-center gap-2">
                    <span class="text-xs text-on-surface-variant font-medium hidden sm:inline">Pilih Venue:</span>
                    <select onchange="window.location.href = '?venue_id=' + this.value + '&period={{ $period }}'" class="text-xs font-bold border border-surface-container-high rounded-xl px-3 py-2 bg-surface-white text-on-surface focus:ring-2 focus:ring-pitch-emerald">
                        @foreach($accessibleVenues as $v)
                            <option value="{{ $v->id }}" {{ $venue->id === $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                        @endforeach
                    </select>
                </div>
                @else
                <div class="hidden sm:flex items-center gap-1.5 text-xs font-semibold text-pitch-deep bg-pitch-surface px-3 py-2 rounded-xl border border-pitch-light/30">
                    <span class="material-symbols-outlined text-[16px]">location_on</span>
                    {{ $venue->name }}
                </div>
                @endif
            </header>

            <main class="flex-1 p-6 overflow-auto flex flex-col gap-6">

                {{-- Periode Filter Bar --}}
                <div class="bg-surface-white rounded-2xl border border-surface-container-high p-4 flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider mr-1">Periode Rekap:</span>
                        @foreach([
                            'harian' => 'Harian (Hari Ini)',
                            'mingguan' => 'Mingguan (Minggu Ini)',
                            'bulanan' => 'Bulanan (Bulan Ini)',
                            'custom' => 'Kustom Tanggal',
                        ] as $pkey => $plabel)
                        <a
                            href="{{ route('operator.laporan', ['period' => $pkey, 'venue_id' => $venue->id]) }}"
                            class="text-xs px-3.5 py-2 rounded-xl font-semibold transition-all {{ $period === $pkey ? 'bg-pitch-deep text-surface-white shadow-sm' : 'bg-surface-container-low text-on-surface-variant hover:text-on-surface hover:bg-surface-container-high' }}"
                        >
                            {{ $plabel }}
                        </a>
                        @endforeach
                    </div>

                    <div class="text-xs font-bold text-pitch-deep bg-pitch-surface px-3 py-1.5 rounded-lg border border-pitch-light/30">
                        {{ $periodLabel }}
                    </div>
                </div>

                {{-- Custom Date Picker Form --}}
                @if($period === 'custom')
                <form method="GET" action="{{ route('operator.laporan') }}" class="bg-surface-white rounded-2xl border border-surface-container-high p-4 flex flex-wrap items-end gap-3">
                    <input type="hidden" name="period" value="custom">
                    @if(request('venue_id'))
                        <input type="hidden" name="venue_id" value="{{ request('venue_id') }}">
                    @endif
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Tanggal Mulai:</label>
                        <input type="date" name="start_date" value="{{ $startDate->toDateString() }}" class="text-xs px-3 py-2 rounded-xl border border-surface-container-high focus:ring-2 focus:ring-pitch-emerald">
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-on-surface-variant mb-1">Tanggal Akhir:</label>
                        <input type="date" name="end_date" value="{{ $endDate->toDateString() }}" class="text-xs px-3 py-2 rounded-xl border border-surface-container-high focus:ring-2 focus:ring-pitch-emerald">
                    </div>
                    <button type="submit" class="text-xs font-bold px-4 py-2 bg-pitch-deep text-white rounded-xl hover:bg-pitch-emerald transition-colors">
                        Terapkan Filter
                    </button>
                </form>
                @endif

                {{-- 4 Kartu Rekap Shift (hanya aktivitas kasir, tanpa omzet venue) --}}
                <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">

                    {{-- 1. Check-In Diproses --}}
                    <div class="bg-surface-white rounded-2xl border border-surface-container-high p-5 flex flex-col justify-between shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-on-surface-variant uppercase tracking-wider">Check-In Diproses</span>
                            <div class="w-8 h-8 rounded-lg bg-blue-50 text-blue-600 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">how_to_reg</span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="font-headline text-xl lg:text-2xl font-extrabold text-on-surface">{{ number_format($checkInCount, 0, ',', '.') }} <span class="text-sm font-semibold text-on-surface-variant">booking</span></p>
                            <p class="text-[11px] text-on-surface-variant mt-1">Tiket yang Anda validasi pada periode ini</p>
                        </div>
                    </div>

                    {{-- 2. Transaksi Kas --}}
                    <div class="bg-surface-white rounded-2xl border border-surface-container-high p-5 flex flex-col justify-between shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-indigo-700 uppercase tracking-wider">Transaksi Kas</span>
                            <div class="w-8 h-8 rounded-lg bg-indigo-50 text-indigo-700 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">receipt_long</span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="font-headline text-xl lg:text-2xl font-extrabold text-indigo-900">{{ number_format($shiftPaymentCount, 0, ',', '.') }} <span class="text-sm font-semibold text-indigo-600">transaksi</span></p>
                            <p class="text-[11px] text-indigo-600 mt-1">Pembayaran yang Anda verifikasi / proses</p>
                        </div>
                    </div>

                    {{-- 3. Kas Tunai --}}
                    <div class="bg-surface-white rounded-2xl border border-surface-container-high p-5 flex flex-col justify-between shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider">Kas Tunai</span>
                            <div class="w-8 h-8 rounded-lg bg-emerald-50 text-emerald-700 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">payments</span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="font-headline text-xl lg:text-2xl font-extrabold text-emerald-900">Rp {{ number_format($cashCollected, 0, ',', '.') }}</p>
                            <p class="text-[11px] text-emerald-600 mt-1">Uang tunai yang harus disetor</p>
                        </div>
                    </div>

                    {{-- 4. Kas Non-Tunai --}}
                    <div class="bg-surface-white rounded-2xl border border-surface-container-high p-5 flex flex-col justify-between shadow-xs">
                        <div class="flex items-center justify-between">
                            <span class="text-xs font-bold text-amber-700 uppercase tracking-wider">Kas Non-Tunai</span>
                            <div class="w-8 h-8 rounded-lg bg-amber-50 text-amber-700 flex items-center justify-center">
                                <span class="material-symbols-outlined text-[18px]">credit_card</span>
                            </div>
                        </div>
                        <div class="mt-4">
                            <p class="font-headline text-xl lg:text-2xl font-extrabold text-amber-900">Rp {{ number_format($cashlessCollected, 0, ',', '.') }}</p>
                            <p class="text-[11px] text-amber-700 mt-1">QRIS / transfer / VA terverifikasi</p>
                        </div>
                    </div>

                </div>

                {{-- Banner Total Kas Diterima Shift --}}
                <div class="bg-gradient-to-r from-pitch-deep to-pitch-emerald text-white rounded-2xl p-6 flex flex-wrap items-center justify-between gap-4 shadow-sm">
                    <div>
                        <span class="text-xs font-bold uppercase tracking-wider text-pitch-light">Total Kas Diterima Shift</span>
                        <h2 class="font-headline text-2xl lg:text-3xl font-extrabold mt-1">Rp {{ number_format($totalCollected, 0, ',', '.') }}</h2>
                        <p class="text-xs text-surface-container-highest mt-1">Akumulasi uang yang Anda terima &amp; proses pada periode ini (DP / Full Payment + Pelunasan On-Site)</p>
                    </div>
                    <div class="flex items-center gap-4 text-xs font-medium bg-white/10 px-4 py-3 rounded-xl backdrop-blur-xs">
                        <div>
                            <span class="block opacity-80 text-[10px]">DP / Full Payment</span>
                            <span class="font-bold">Rp {{ number_format($downPaymentCollected, 0, ',', '.') }}</span>
                        </div>
                        <div class="w-px h-8 bg-white/20"></div>
                        <div>
                            <span class="block opacity-80 text-[10px]">Pelunasan On-Site</span>
                            <span class="font-bold">Rp {{ number_format($settlementCollected, 0, ',', '.') }}</span>
                        </div>
                    </div>
                </div>

                {{-- Tabel Rekap Transaksi Kas Shift --}}
                <div class="bg-surface-white rounded-2xl border border-surface-container-high shadow-xs">
                    <div class="p-5 border-b border-surface-container-high flex flex-wrap items-center justify-between gap-3">
                        <div>
                            <h3 class="font-headline text-base font-bold text-on-surface">Rekap Transaksi Kas Shift</h3>
                            <p class="text-xs text-on-surface-variant">Daftar pembayaran yang Anda tangani pada {{ $periodLabel }}</p>
                        </div>
                        <div class="flex items-center gap-2.5">
                            <span class="text-xs font-semibold text-pitch-deep bg-pitch-surface px-3 py-1 rounded-full border border-pitch-light/30">
                                {{ $shiftPayments->total() }} Transaksi
                            </span>
                            <x-export-dropdown
                                :csv-url="route('operator.laporan.export', ['period' => $period, 'venue_id' => $venue->id, 'start_date' => request('start_date', $startDate->toDateString()), 'end_date' => request('end_date', $endDate->toDateString()), 'format' => 'csv'])"
                                :pdf-url="route('operator.laporan.export', ['period' => $period, 'venue_id' => $venue->id, 'start_date' => request('start_date', $startDate->toDateString()), 'end_date' => request('end_date', $endDate->toDateString()), 'format' => 'pdf'])"
                            />
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[900px] text-left text-xs sm:text-sm border-collapse">
                            <thead>
                                <tr class="bg-slate-50 text-slate-500 font-bold border-b border-slate-200 text-[11px] uppercase tracking-wider">
                                    <th class="text-left px-5 py-3 text-on-surface-variant font-semibold text-xs uppercase tracking-wider whitespace-nowrap">Waktu</th>
                                    <th class="text-left px-5 py-3 text-on-surface-variant font-semibold text-xs uppercase tracking-wider whitespace-nowrap">Kode &amp; Penyewa</th>
                                    <th class="text-left px-5 py-3 text-on-surface-variant font-semibold text-xs uppercase tracking-wider whitespace-nowrap">Lapangan &amp; Jadwal</th>
                                    <th class="text-left px-5 py-3 text-on-surface-variant font-semibold text-xs uppercase tracking-wider whitespace-nowrap">Jenis</th>
                                    <th class="text-left px-5 py-3 text-on-surface-variant font-semibold text-xs uppercase tracking-wider whitespace-nowrap">Metode</th>
                                    <th class="text-right px-5 py-3 text-on-surface-variant font-semibold text-xs uppercase tracking-wider whitespace-nowrap">Nominal</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($shiftPayments as $payment)
                                @php
                                    $booking = $payment->booking;
                                    $firstItem = $booking?->items->first();
                                    $scheduleDate = $firstItem?->booking_date
                                        ? \Carbon\Carbon::parse($firstItem->booking_date)->translatedFormat('d M Y')
                                        : '-';
                                    $scheduleTimes = $booking?->items
                                        ->pluck('start_time')
                                        ->map(fn ($time) => $time ? substr($time, 0, 5) : '')
                                        ->filter()
                                        ->join(', ');
                                    $typeLabel = match ($payment->payment_type) {
                                        'dp' => 'DP (Uang Muka)',
                                        'full' => 'Full Payment',
                                        'settlement' => 'Pelunasan On-Site',
                                        default => ucfirst((string) $payment->payment_type),
                                    };
                                    $typeClass = match ($payment->payment_type) {
                                        'dp' => 'bg-amber-50 text-amber-800 border-amber-200',
                                        'settlement' => 'bg-indigo-50 text-indigo-800 border-indigo-200',
                                        default => 'bg-pitch-surface text-pitch-deep border-pitch-light/30',
                                    };
                                @endphp
                                <tr class="hover:bg-surface-container-low/50 transition-colors">
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-semibold text-on-surface">{{ $payment->verified_at?->format('d/m/Y') ?? '-' }}</span>
                                        <span class="block text-[10px] text-on-surface-variant">{{ $payment->verified_at?->format('H:i') ?? '-' }} WIB</span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="font-mono text-xs font-bold text-pitch-deep">{{ $booking?->booking_code ?? '-' }}</span>
                                        <p class="font-semibold text-on-surface mt-0.5">{{ $booking?->customer_name ?? '-' }}</p>
                                        <p class="text-xs text-on-surface-variant">{{ $booking?->customer_phone ?? '-' }}</p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <p class="font-medium text-on-surface">{{ $firstItem?->court?->name ?? 'Lapangan' }}</p>
                                        <p class="text-[10px] text-on-surface-variant">
                                            {{ $scheduleDate }}@if($scheduleTimes !== '') &middot; {{ $scheduleTimes }} WIB @endif
                                        </p>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap">
                                        <span class="inline-block text-[11px] font-bold px-2 py-0.5 rounded-full border {{ $typeClass }}">
                                            {{ $typeLabel }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-on-surface-variant">
                                        {{ $payment->payment_method?->label() ?? '-' }}
                                    </td>
                                    <td class="px-5 py-3.5 whitespace-nowrap text-right font-bold text-on-surface">
                                        Rp {{ number_format($payment->amount, 0, ',', '.') }}
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-8 text-center text-xs text-on-surface-variant">
                                        Belum ada transaksi kas yang Anda proses pada periode ini.
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    {{-- Pagination --}}
                    <div class="p-4 border-t border-surface-container-high flex items-center justify-between flex-wrap gap-4">
                        <span class="text-xs text-on-surface-variant">Menampilkan {{ $shiftPayments->firstItem() ?? 0 }} - {{ $shiftPayments->lastItem() ?? 0 }} dari {{ $shiftPayments->total() }} transaksi</span>
                        <div>
                            {{ $shiftPayments->links() }}
                        </div>
                    </div>
                </div>

            </main>
        </div>
    </div>

</body>
</html>
