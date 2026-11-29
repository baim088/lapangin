<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="scroll-smooth">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - {{ config('app.name', 'Lapangin') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Teko:wght@500;600;700&family=Nunito+Sans:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:opsz,wght,FILL,GRAD@20..48,100..700,0..1,-50..200" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-[#f8f9fa] font-body text-slate-800 antialiased selection:bg-[#f8b710] selection:text-slate-950" x-data="{ countdown: {{ (int) $countdown }}, init() { setInterval(() => { if(this.countdown > 0) this.countdown--; }, 1000); }, formatTime(s) { const sec = Math.max(0, Math.floor(s)); return String(Math.floor(sec/60)).padStart(2,'0')+':'+String(sec%60).padStart(2,'0'); } }">
    <x-user-shell active="dashboard" title="Konfirmasi Pembayaran" :subtitle="'Kode Booking #' . $booking->booking_code">

    <main class="w-full pb-24">

        {{-- Lock countdown bar --}}
        <div class="bg-[#0f2444] text-white border-b border-white/10">
            <div class="max-w-7xl mx-auto px-4 sm:px-8 py-2.5 flex items-center justify-between gap-4">
                <div class="flex items-center gap-2 text-sm">
                    <span class="material-symbols-outlined text-[#f8b710] text-[18px] animate-pulse">timer</span>
                    <span class="font-semibold">Selesaikan pembayaran sebelum waktu habis!</span>
                </div>
                <div class="font-teko font-bold text-2xl text-[#f8b710] leading-none" x-text="formatTime(countdown)">{{ sprintf('%02d:%02d', floor($countdown/60), $countdown%60) }}</div>
            </div>
        </div>

        <div class="max-w-3xl mx-auto px-4 sm:px-8 py-10 flex flex-col gap-6">

            {{-- Header --}}
            <div class="text-center flex flex-col gap-2">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-action-glow border-2 border-action-amber mx-auto">
                    <span class="material-symbols-outlined text-action-amber text-[32px]">qr_code_scanner</span>
                </div>
                <h1 class="font-headline text-2xl font-bold text-on-surface">Instruksi Pembayaran</h1>
                <p class="text-sm text-on-surface-variant">Metode: <strong class="uppercase">{{ str_replace('_', ' ', $booking->payment?->payment_method?->value ?? 'Transfer') }}</strong> • Kode Booking: <strong>{{ $booking->booking_code }}</strong></p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">

                {{-- Payment Destination Card: QRIS Barcode OR Bank BCA Manual Transfer --}}
                @php
                    $methodValue = $booking->payment?->payment_method?->value ?? 'qris';
                @endphp
                <div class="bg-white rounded-2xl border border-slate-200 p-6 flex flex-col items-center justify-center gap-4 shadow-xs">
                    @if ($methodValue === 'manual_transfer')
                        <div class="w-full bg-[#0f2444] text-white rounded-2xl p-5 flex flex-col gap-3 shadow-md" x-data="{ copied: false }">
                            <div class="flex items-center justify-between">
                                <span class="text-xs font-bold uppercase tracking-widest text-[#f8b710]">Transfer Manual</span>
                                <span class="bg-white/15 text-white text-xs font-extrabold px-2.5 py-1 rounded-md tracking-wider">BANK BCA</span>
                            </div>
                            <div class="border-t border-white/15 pt-3">
                                <p class="text-[11px] text-slate-300">Nomor Rekening</p>
                                <div class="flex items-center justify-between gap-2 mt-0.5">
                                    <span class="font-teko text-3xl font-bold tracking-wider text-white">2060600344</span>
                                    <button
                                        type="button"
                                        @click="navigator.clipboard.writeText('2060600344'); copied = true; setTimeout(() => copied = false, 2000)"
                                        class="inline-flex items-center gap-1 bg-[#f8b710] hover:bg-[#f37920] text-slate-950 text-[11px] font-bold px-3 py-1.5 rounded-lg transition-colors cursor-pointer"
                                    >
                                        <span class="material-symbols-outlined text-[14px]" x-text="copied ? 'check' : 'content_copy'"></span>
                                        <span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span>
                                    </button>
                                </div>
                            </div>
                            <div>
                                <p class="text-[11px] text-slate-300">Atas Nama</p>
                                <p class="text-sm font-bold text-white">Ibrahim</p>
                            </div>
                        </div>
                    @else
                        <div class="text-center">
                            <span class="inline-block text-[11px] font-bold uppercase tracking-widest text-[#0f2444] bg-[#f8b710]/20 px-3 py-1 rounded-full mb-2">Scan QRIS Resmi</span>
                            <p class="text-xs font-bold text-slate-800">IMS STORE - SOFTWARE</p>
                            <p class="text-[11px] text-slate-500">NMID : ID1026641928837</p>
                        </div>
                        <div class="p-3 bg-white rounded-2xl border-2 border-slate-200 shadow-sm">
                            <img src="{{ asset('images/qris-barcode.png') }}" alt="QRIS Barcode LapangIn" loading="lazy" decoding="async" class="w-52 h-52 object-contain mx-auto">
                        </div>
                    @endif

                    <div class="text-center">
                        @if ($booking->payment_type === 'dp')
                            <p class="text-xs text-slate-500">Bayar DP sekarang ({{ $booking->dp_percentage }}%)</p>
                            <p class="font-teko text-3xl font-bold text-[#f37920] leading-none mt-1">Rp {{ number_format($booking->dp_amount, 0, ',', '.') }}</p>
                            <p class="text-xs text-slate-500 mt-1">Sisa pelunasan di lokasi: Rp {{ number_format($booking->total_amount - $booking->dp_amount, 0, ',', '.') }}</p>
                        @else
                            <p class="text-xs text-slate-500">Total yang harus dibayar</p>
                            <p class="font-teko text-3xl font-bold text-[#0f2444] leading-none mt-1">Rp {{ number_format($booking->total_amount, 0, ',', '.') }}</p>
                        @endif
                    </div>
                    <div class="flex items-center gap-1.5 text-xs text-slate-500">
                        <span class="material-symbols-outlined text-[14px] text-emerald-600">verified_user</span>
                        {{ $methodValue === 'manual_transfer' ? 'Transfer Bank BCA terverifikasi' : 'Didukung semua e-wallet & m-banking berlogo QRIS' }}
                    </div>
                </div>

                {{-- Booking summary --}}
                <div class="flex flex-col gap-4">
                    <div class="bg-surface-white rounded-2xl border border-surface-container-high p-5 flex flex-col gap-3">
                        <h3 class="text-sm font-bold text-on-surface">Detail Booking</h3>
                        <div class="flex flex-col gap-2.5 text-sm">
                            <div class="flex justify-between">
                                <span class="text-on-surface-variant">Lapangan</span>
                                <span class="font-semibold">{{ $booking->items->first()?->court->name ?? '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-on-surface-variant">Tanggal</span>
                                <span class="font-semibold">{{ $booking->items->first()?->booking_date ? \Carbon\Carbon::parse($booking->items->first()->booking_date)->format('d M Y') : '-' }}</span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-on-surface-variant">Jam</span>
                                <span class="font-semibold text-right">
                                    {{ $booking->items->map(fn($it) => \Carbon\Carbon::parse($it->start_time)->format('H:i') . '–' . \Carbon\Carbon::parse($it->end_time)->format('H:i'))->implode(', ') }}
                                </span>
                            </div>
                            <div class="flex justify-between">
                                <span class="text-on-surface-variant">Durasi</span>
                                <span class="font-semibold">{{ $booking->total_hours }} Jam</span>
                            </div>
                            <div class="border-t border-surface-container-high pt-2 flex justify-between font-bold">
                                <span>{{ $booking->payment_type === 'dp' ? 'DP (' . $booking->dp_percentage . '%)' : 'Total' }}</span>
                                <span class="text-action-orange">Rp {{ number_format($booking->payment_type === 'dp' ? $booking->dp_amount : $booking->total_amount, 0, ',', '.') }}</span>
                            </div>
                            @if ($booking->payment_type === 'dp')
                            <div class="flex justify-between text-sm text-on-surface-variant">
                                <span>Sisa Pelunasan</span>
                                <span>Rp {{ number_format($booking->total_amount - $booking->dp_amount, 0, ',', '.') }}</span>
                            </div>
                            @endif
                        </div>
                    </div>

                    {{-- Instructions --}}
                    <div class="bg-pitch-surface rounded-xl border border-pitch-light/20 p-4 flex flex-col gap-2.5">
                        <h4 class="text-xs font-bold text-pitch-deep uppercase tracking-wider">Petunjuk Pembayaran</h4>
                        @php
                            $transferAmount = $booking->payment_type === 'dp' ? $booking->dp_amount : $booking->total_amount;
                            $steps = [
                                'Transfer tepat sesuai nominal: Rp ' . number_format($transferAmount, 0, ',', '.'),
                                'Simpan bukti transfer/struk pembayaran',
                                'Unggah bukti transfer pada form di bawah ini',
                                'Operator akan memverifikasi dan mengonfirmasi booking Anda',
                            ];
                        @endphp
                        @foreach($steps as $i => $step)
                        <div class="flex items-start gap-2.5">
                            <div class="w-5 h-5 rounded-full bg-pitch-deep text-surface-white text-[10px] font-bold flex items-center justify-center shrink-0 mt-0.5">{{ $i + 1 }}</div>
                            <span class="text-xs text-pitch-deep">{{ $step }}</span>
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>

            {{-- Upload bukti --}}
            <div class="bg-surface-white rounded-2xl border border-surface-container-high p-6 flex flex-col gap-4">
                <div class="flex items-center justify-between">
                    <h3 class="font-headline text-base font-bold text-on-surface flex items-center gap-2">
                        <span class="material-symbols-outlined text-on-surface-variant text-[20px]">upload_file</span>
                        Upload Bukti Pembayaran
                    </h3>
                    @if ($booking->payment?->proof_path)
                        <span class="text-xs text-pitch-emerald bg-pitch-surface px-2.5 py-1 rounded-full font-bold">Bukti Sudah Diunggah</span>
                    @else
                        <span class="text-xs text-on-surface-variant bg-surface-container-low px-2.5 py-1 rounded-full">JPG, PNG, PDF maks 5MB</span>
                    @endif
                </div>

                <form method="POST" action="{{ route('booking.upload-proof', $booking->id) }}" enctype="multipart/form-data">
                    @csrf
                    <div
                        class="border-2 border-dashed border-surface-container-high rounded-xl p-8 flex flex-col items-center gap-3 text-center hover:border-pitch-light transition-colors"
                    >
                        <span class="material-symbols-outlined text-[40px] text-surface-container-highest">add_photo_alternate</span>
                        <div>
                            <p class="text-sm font-semibold text-on-surface">Pilih file bukti transfer Anda</p>
                            <p class="text-xs text-on-surface-variant mt-1">Format JPG, PNG, atau PDF (maksimal 5MB)</p>
                        </div>
                        <input type="file" name="proof" id="proof-input" class="hidden" accept="image/jpeg,image/png,application/pdf" onchange="document.getElementById('file-chosen').textContent = this.files[0]?.name || ''">
                        <span id="file-chosen" class="text-xs text-pitch-deep font-semibold"></span>
                        <div class="flex items-center gap-3 mt-2">
                            <button type="button" onclick="document.getElementById('proof-input').click()" class="text-xs font-semibold text-pitch-deep border border-pitch-light/40 px-4 py-2 rounded-lg hover:bg-pitch-surface transition-colors cursor-pointer">
                                Pilih File
                            </button>
                            <button type="submit" class="text-xs font-bold text-surface-white bg-action-orange hover:bg-tertiary-container px-4 py-2 rounded-lg shadow-sm transition-all cursor-pointer">
                                Unggah Bukti
                            </button>
                        </div>
                    </div>
                    @error('proof')
                        <p class="text-xs text-rose-600 mt-2">{{ $message }}</p>
                    @enderror
                </form>
            </div>

            {{-- Check status button --}}
            <div class="flex flex-col sm:flex-row gap-3">
                <a href="{{ route('booking.sukses', ['code' => $booking->booking_code]) }}" class="flex-1 flex items-center justify-center gap-2 bg-[#0f2444] hover:bg-[#f37920] text-white font-bold text-sm py-3.5 rounded-xl transition-all">
                    <span class="material-symbols-outlined text-[20px]">task_alt</span>
                    Saya Sudah Bayar
                </a>
                <a href="{{ route('user.dashboard') }}" class="flex items-center justify-center gap-2 border border-slate-200 bg-white text-slate-700 font-semibold text-sm px-6 py-3.5 rounded-xl hover:bg-slate-50 transition-all">
                    <span class="material-symbols-outlined text-[18px]">dashboard</span>
                    Nanti Saja (Dashboard)
                </a>
            </div>

        </div>
    </main>
    </x-user-shell>

</body>
</html>

