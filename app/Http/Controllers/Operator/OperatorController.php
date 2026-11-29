<?php

namespace App\Http\Controllers\Operator;

use App\Enums\BookingStatus;
use App\Enums\CourtStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SlotBlockType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Operator\BlockSlotRequest;
use App\Http\Requests\Operator\CancelBookingRequest;
use App\Http\Requests\Operator\RejectBookingRequest;
use App\Models\Booking;
use App\Models\Court;
use App\Models\CourtSlot;
use App\Models\Payment;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use App\Services\ExpireStaleBookings;
use App\Services\ReportExportService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperatorController extends Controller
{
    public function __construct(
        protected BookingService $bookingService,
        protected ExpireStaleBookings $expireStaleBookings,
        protected ReportExportService $reportExportService,
    ) {}

    /**
     * Resolve the single venue that the operator / cashier is strictly assigned to.
     * Prevents cross-venue tampering or access.
     *
     * @return array{activeVenue: Venue, accessibleVenues: Collection<int, Venue>}
     */
    protected function resolveVenues(User $user, ?int $requestedVenueId = null): array
    {
        if ($user->isSuperAdmin()) {
            $accessibleVenues = Venue::all();

            if ($requestedVenueId) {
                // Remember the super admin's operator-panel venue so later pages and POST actions stay in context.
                session(['operator.active_venue_id' => $requestedVenueId]);
            } else {
                $requestedVenueId = (int) session('operator.active_venue_id') ?: null;
            }

            $activeVenue = $requestedVenueId
                ? ($accessibleVenues->firstWhere('id', $requestedVenueId) ?? $accessibleVenues->first())
                : $accessibleVenues->first();

            if (! $activeVenue) {
                abort(404, 'Venue belum terdaftar dalam sistem.');
            }

            return ['activeVenue' => $activeVenue, 'accessibleVenues' => $accessibleVenues];
        }

        // KASIR / OPERATOR: WAJIB TERIKAT HANYA PADA VENUE TEMPATNYA BERTUGAS
        abort_if(! $user->venue_id, 403, 'Akun kasir Anda belum ditugaskan ke venue manapun. Silakan hubungi pemilik venue.');

        // Proteksi anti lintas venue: Kasir dilarang memanipulasi parameter venue_id
        if ($requestedVenueId && (int) $requestedVenueId !== (int) $user->venue_id) {
            abort(403, 'Akses ditolak: Anda hanya berwenang mengakses venue tempat Anda ditugaskan.');
        }

        $venue = Venue::find($user->venue_id);
        if (! $venue) {
            abort(404, 'Venue penugasan tidak ditemukan.');
        }

        return ['activeVenue' => $venue, 'accessibleVenues' => collect([$venue])];
    }

    /**
     * Venue chosen through the operator-panel venue switcher, if any.
     */
    protected function requestedVenueId(Request $request): ?int
    {
        return $request->filled('venue_id') ? (int) $request->query('venue_id') : null;
    }

    /**
     * Display operator dashboard with KPIs and today's incoming bookings for their assigned venue.
     */
    public function dashboard(Request $request): View
    {
        $user = $request->user();
        ['activeVenue' => $venue, 'accessibleVenues' => $accessibleVenues] = $this->resolveVenues($user, $this->requestedVenueId($request));

        $today = Carbon::today()->toDateString();
        $now = Carbon::now();

        // Trigger lazy cleaner for today's venue slots
        $this->expireStaleBookings->handle(null, $today);

        // KPI 1: Today's Bookings Count
        $todayBookingsCount = Booking::where('venue_id', $venue->id)
            ->whereHas('items', fn ($q) => $q->whereDate('booking_date', $today))
            ->count();

        // KPI 2: Cash received today, scoped to this cashier's own shift.
        // Venue-wide revenue is owner-only, so it is never exposed on the operator dashboard.
        $todayCollectedQuery = Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('venue_id', $venue->id))
            ->where('status', PaymentStatus::Paid)
            ->whereBetween('verified_at', [Carbon::today()->startOfDay(), Carbon::today()->endOfDay()]);

        if (! $user->isSuperAdmin()) {
            $todayCollectedQuery->where('verified_by', $user->id);
        }

        $todayCollected = (int) (clone $todayCollectedQuery)->sum('amount');
        $todayCollectedCount = (clone $todayCollectedQuery)->count();

        // KPI 3: Pending verification / confirmation queue
        $pendingVerificationCount = Booking::where('venue_id', $venue->id)
            ->where(function ($q) {
                $q->whereIn('status', [BookingStatus::Pending, BookingStatus::PendingPayment])
                    ->orWhereHas('payment', fn ($pq) => $pq->where('status', PaymentStatus::PendingVerification));
            })
            ->count();

        // KPI 4: Cancelled / Expired bookings today
        $todayCancelledCount = Booking::where('venue_id', $venue->id)
            ->whereIn('status', [BookingStatus::Cancelled, BookingStatus::Expired])
            ->whereHas('items', fn ($q) => $q->whereDate('booking_date', $today))
            ->count();

        // Incoming bookings today (latest 10)
        $todayBookings = Booking::with(['items.court', 'user', 'payment', 'payments'])
            ->where('venue_id', $venue->id)
            ->whereHas('items', fn ($q) => $q->whereDate('booking_date', $today))
            ->latest()
            ->take(10)
            ->get();

        // Operating hours count for occupancy calculation
        $openHour = (int) substr($venue->open_time, 0, 2);
        $closeHour = (int) substr($venue->close_time, 0, 2);
        $totalOperatingHours = max(1, $closeHour - $openHour);

        // Occupancy per court today (single grouped query to avoid N+1)
        $courts = Court::where('venue_id', $venue->id)->get();
        $slotCountsByCourt = CourtSlot::whereIn('court_id', $courts->pluck('id'))
            ->whereDate('booking_date', $today)
            ->where(function ($q) use ($now) {
                $q->whereNull('locked_until')
                    ->orWhere('locked_until', '>', $now);
            })
            ->selectRaw('court_id, COUNT(*) as total')
            ->groupBy('court_id')
            ->pluck('total', 'court_id');

        $courtOccupancies = [];
        foreach ($courts as $court) {
            if ($court->status === CourtStatus::Maintenance) {
                $courtOccupancies[] = [
                    'court' => $court,
                    'rate' => 0,
                    'is_maintenance' => true,
                ];

                continue;
            }

            $bookedSlotsCount = (int) ($slotCountsByCourt[$court->id] ?? 0);

            $rate = min(100, (int) round(($bookedSlotsCount / $totalOperatingHours) * 100));
            $courtOccupancies[] = [
                'court' => $court,
                'rate' => $rate,
                'is_maintenance' => false,
            ];
        }

        // 7-day cash summary for this cashier's own shift
        $weekStart = Carbon::today()->subDays(6)->startOfDay();
        $weekEnd = Carbon::today()->endOfDay();

        $weeklyCollectedQuery = Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('venue_id', $venue->id))
            ->where('status', PaymentStatus::Paid)
            ->whereBetween('verified_at', [$weekStart, $weekEnd]);

        if (! $user->isSuperAdmin()) {
            $weeklyCollectedQuery->where('verified_by', $user->id);
        }

        $collectedByDay = $weeklyCollectedQuery
            ->selectRaw('DATE(verified_at) as day, SUM(amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $weeklyCollected = [];
        $weeklyCollectedTotal = 0;
        for ($i = 6; $i >= 0; $i--) {
            $dayDate = Carbon::today()->subDays($i)->toDateString();
            $dayAmount = (int) ($collectedByDay[$dayDate] ?? 0);

            $weeklyCollected[] = [
                'date' => $dayDate,
                'label' => Carbon::parse($dayDate)->isoFormat('dd'),
                'amount' => $dayAmount,
            ];

            $weeklyCollectedTotal += $dayAmount;
        }

        return view('operator.dashboard', compact(
            'venue',
            'accessibleVenues',
            'todayBookingsCount',
            'todayCollected',
            'todayCollectedCount',
            'pendingVerificationCount',
            'todayCancelledCount',
            'todayBookings',
            'courtOccupancies',
            'weeklyCollected',
            'weeklyCollectedTotal'
        ));
    }

    /**
     * Validate e-ticket QR/token or booking code for customer check-in at the venue.
     */
    public function checkIn(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'token' => ['required', 'string', 'max:120'],
        ]);

        $token = trim($validated['token']);
        ['accessibleVenues' => $accessibleVenues] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));
        $venueIds = $accessibleVenues->pluck('id')->all();

        $booking = Booking::with(['items.court', 'venue'])
            ->whereIn('venue_id', $venueIds)
            ->where(function ($q) use ($token) {
                $q->where('checkin_token', $token)
                    ->orWhere('booking_code', $token);
            })
            ->first();

        if (! $booking) {
            return back()->withErrors(['checkin' => 'Token Check-In atau Kode Booking tidak ditemukan di venue Anda.']);
        }

        if (in_array($booking->status, [BookingStatus::Cancelled, BookingStatus::Expired, BookingStatus::Pending, BookingStatus::PendingPayment], true)) {
            return back()->withErrors(['checkin' => "Booking #{$booking->booking_code} belum lunas / sudah dibatalkan, tidak dapat melakukan check-in."]);
        }

        if ($booking->status === BookingStatus::DpPaid && $booking->remaining_amount > 0) {
            return back()->withErrors(['checkin' => "Booking #{$booking->booking_code} masih berstatus DP. Harap proses pelunasan Rp ".number_format($booking->remaining_amount, 0, ',', '.').' di kasir terlebih dahulu.']);
        }

        if ($booking->checked_in_at !== null) {
            return back()->withErrors(['checkin' => "Booking #{$booking->booking_code} sudah melakukan check-in pada ".$booking->checked_in_at->format('d M Y H:i').'.']);
        }

        // Validate check-in time window: allowed starting 1 hour before play time until session ends
        $sortedItems = $booking->items->sortBy('start_time');
        $firstItem = $sortedItems->first();
        $lastItem = $sortedItems->last();

        if ($firstItem && $lastItem) {
            $now = Carbon::now();
            $startDateTime = Carbon::parse($firstItem->booking_date)->setTimeFromTimeString($firstItem->start_time);
            $endDateTime = Carbon::parse($lastItem->booking_date)->setTimeFromTimeString($lastItem->end_time);
            if ($lastItem->end_time === '00:00:00') {
                $endDateTime->addDay();
            }

            $earliestCheckIn = $startDateTime->copy()->subHour();
            if ($now->lt($earliestCheckIn)) {
                return back()->withErrors([
                    'checkin' => "Belum waktunya check-in. Check-in booking #{$booking->booking_code} baru dibuka mulai ".$earliestCheckIn->translatedFormat('d M Y, H:i').' WIB (1 jam sebelum main).',
                ]);
            }

            if ($now->gt($endDateTime)) {
                return back()->withErrors([
                    'checkin' => "Jadwal bermain untuk booking #{$booking->booking_code} sudah berakhir pada ".$endDateTime->translatedFormat('d M Y, H:i').' WIB.',
                ]);
            }
        }

        $booking->checked_in_at = Carbon::now();
        $booking->checked_in_by = $request->user()->id;
        $booking->save();

        return back()->with('status', "Check-In berhasil! Booking #{$booking->booking_code} ({$booking->customer_name}) tervalidasi.");
    }

    /**
     * Operator confirms a pending booking for their venue only.
     */
    public function confirm(Booking $booking, Request $request): RedirectResponse
    {
        ['activeVenue' => $venue] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));
        abort_if((int) $booking->venue_id !== (int) $venue->id, 403, 'Akses ditolak: Anda hanya berwenang pada venue Anda.');

        $this->bookingService->confirmByOperator($booking, $request->user());

        return back()->with('status', "Booking {$booking->booking_code} berhasil diverifikasi & dikonfirmasi.");
    }

    /**
     * Process on-site settlement for a DP-paid booking in their venue only.
     */
    public function settle(Booking $booking, Request $request): RedirectResponse
    {
        $user = $request->user();
        ['activeVenue' => $venue] = $this->resolveVenues($user, $this->requestedVenueId($request));

        abort_if((int) $booking->venue_id !== (int) $venue->id, 403, 'Akses ditolak: Anda hanya berwenang memproses pelunasan di venue tempat Anda ditugaskan.');

        $validated = $request->validate([
            'settlement_method' => ['required', 'string', 'in:cash,qris,manual_transfer'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $remaining = $booking->remaining_amount;

        $this->bookingService->settlePaymentByOperator(
            $booking,
            $user,
            $validated['settlement_method'],
            $validated['notes'] ?? null
        );

        return back()->with('status', "Pelunasan sisa tagihan booking {$booking->booking_code} sebesar Rp ".number_format($remaining, 0, ',', '.').' berhasil dicatat oleh Kasir!');
    }

    /**
     * Operator rejects a pending booking in their venue only.
     */
    public function reject(Booking $booking, RejectBookingRequest $request): RedirectResponse
    {
        ['activeVenue' => $venue] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));
        abort_if((int) $booking->venue_id !== (int) $venue->id, 403, 'Akses ditolak: Anda hanya berwenang pada venue Anda.');

        $this->bookingService->rejectByOperator($booking, $request->user(), $request->validated('reason'));

        return back()->with('status', "Booking {$booking->booking_code} berhasil ditolak.");
    }

    /**
     * Operator cancels a confirmed booking in their venue only.
     */
    public function cancel(Booking $booking, CancelBookingRequest $request): RedirectResponse
    {
        ['activeVenue' => $venue] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));
        abort_if((int) $booking->venue_id !== (int) $venue->id, 403, 'Akses ditolak: Anda hanya berwenang pada venue Anda.');

        $this->bookingService->cancelConfirmedByOperator($booking, $request->user(), $request->validated('reason'));

        return back()->with('status', "Booking {$booking->booking_code} telah dibatalkan dan menunggu proses refund manual.");
    }

    /**
     * Display operator booking list strictly for their assigned venue.
     */
    public function bookingList(Request $request): View
    {
        ['activeVenue' => $venue, 'accessibleVenues' => $accessibleVenues] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));

        $search = $request->query('search', '');
        $activeFilter = $request->query('status', 'all');

        $query = Booking::with(['venue', 'items.court', 'user', 'payment', 'payments', 'settledBy'])
            ->where('venue_id', $venue->id);

        if ($activeFilter !== 'all' && ! empty($activeFilter)) {
            if ($activeFilter === 'pending') {
                $query->whereIn('status', [BookingStatus::Pending, BookingStatus::PendingPayment]);
            } elseif ($activeFilter === 'confirmed') {
                $query->whereIn('status', [BookingStatus::Confirmed, BookingStatus::PaidInFull]);
            } elseif ($activeFilter === 'done') {
                $query->whereIn('status', [BookingStatus::Done, BookingStatus::Completed]);
            } else {
                $query->where('status', $activeFilter);
            }
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $allBookings = $query->latest()->paginate(10)->withQueryString();

        return view('operator.booking', compact('venue', 'accessibleVenues', 'allBookings', 'search', 'activeFilter'));
    }

    /**
     * Shift recap for the cashier: only cash movements and check-ins handled by this operator.
     * Venue-wide revenue figures are intentionally excluded because net revenue belongs to the owner.
     */
    public function laporan(Request $request): View
    {
        $user = $request->user();
        ['activeVenue' => $venue, 'accessibleVenues' => $accessibleVenues] = $this->resolveVenues(
            $user,
            $this->requestedVenueId($request)
        );

        $period = $request->query('period', 'harian');
        $today = Carbon::today();

        switch ($period) {
            case 'harian':
                $startDate = $today->copy()->startOfDay();
                $endDate = $today->copy()->endOfDay();
                $periodLabel = 'Hari Ini ('.$today->translatedFormat('d F Y').')';
                break;
            case 'mingguan':
                $startDate = Carbon::now()->startOfWeek();
                $endDate = Carbon::now()->endOfWeek();
                $periodLabel = 'Minggu Ini ('.$startDate->translatedFormat('d M').' - '.$endDate->translatedFormat('d M Y').')';
                break;
            case 'custom':
                $startDate = $request->query('start_date') ? Carbon::parse($request->query('start_date'))->startOfDay() : Carbon::now()->startOfMonth();
                $endDate = $request->query('end_date') ? Carbon::parse($request->query('end_date'))->endOfDay() : Carbon::now()->endOfDay();
                $periodLabel = 'Periode '.$startDate->translatedFormat('d M Y').' s/d '.$endDate->translatedFormat('d M Y');
                break;
            case 'bulanan':
            default:
                $period = 'bulanan';
                $startDate = Carbon::now()->startOfMonth();
                $endDate = Carbon::now()->endOfMonth();
                $periodLabel = 'Bulan Ini ('.Carbon::now()->translatedFormat('F Y').')';
                break;
        }

        // Cash ledger of this shift: payments verified/handled by the operator (super admin sees the whole venue).
        $shiftPaymentQuery = Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('venue_id', $venue->id))
            ->where('status', PaymentStatus::Paid)
            ->whereBetween('verified_at', [$startDate, $endDate]);

        if (! $user->isSuperAdmin()) {
            $shiftPaymentQuery->where('verified_by', $user->id);
        }

        $shiftPaymentCount = (clone $shiftPaymentQuery)->count();
        $totalCollected = (int) (clone $shiftPaymentQuery)->sum('amount');
        $cashCollected = (int) (clone $shiftPaymentQuery)
            ->where('payment_method', PaymentMethod::Cash->value)
            ->sum('amount');
        $cashlessCollected = $totalCollected - $cashCollected;
        $downPaymentCollected = (int) (clone $shiftPaymentQuery)
            ->whereIn('payment_type', ['dp', 'full'])
            ->sum('amount');
        $settlementCollected = (int) (clone $shiftPaymentQuery)
            ->where('payment_type', 'settlement')
            ->sum('amount');

        $checkInQuery = Booking::query()
            ->where('venue_id', $venue->id)
            ->whereBetween('checked_in_at', [$startDate, $endDate]);

        if (! $user->isSuperAdmin()) {
            $checkInQuery->where('checked_in_by', $user->id);
        }

        $checkInCount = $checkInQuery->count();

        $shiftPayments = (clone $shiftPaymentQuery)
            ->with(['booking.items.court'])
            ->latest('verified_at')
            ->paginate(15)
            ->withQueryString();

        return view('operator.laporan', compact(
            'venue',
            'accessibleVenues',
            'period',
            'periodLabel',
            'startDate',
            'endDate',
            'shiftPaymentCount',
            'totalCollected',
            'cashCollected',
            'cashlessCollected',
            'downPaymentCollected',
            'settlementCollected',
            'checkInCount',
            'shiftPayments'
        ));
    }

    /**
     * Export filtered bookings to CSV or formal text-based PDF for their venue only.
     */
    public function exportCsv(Request $request): StreamedResponse|Response
    {
        $user = $request->user();
        ['activeVenue' => $venue] = $this->resolveVenues($user, $this->requestedVenueId($request));

        $search = (string) $request->query('search', '');
        $activeFilter = (string) $request->query('status', 'all');
        $format = strtolower((string) $request->query('format', 'csv'));

        $query = Booking::with(['venue', 'items.court', 'payment', 'payments', 'settledBy'])
            ->where('venue_id', $venue->id);

        if ($activeFilter !== 'all' && ! empty($activeFilter)) {
            if ($activeFilter === 'pending') {
                $query->whereIn('status', [BookingStatus::Pending, BookingStatus::PendingPayment]);
            } elseif ($activeFilter === 'confirmed') {
                $query->whereIn('status', [BookingStatus::Confirmed, BookingStatus::PaidInFull]);
            } elseif ($activeFilter === 'done') {
                $query->whereIn('status', [BookingStatus::Done, BookingStatus::Completed]);
            } else {
                $query->where('status', $activeFilter);
            }
        }

        if (! empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('booking_code', 'like', "%{$search}%")
                    ->orWhere('customer_name', 'like', "%{$search}%")
                    ->orWhere('customer_phone', 'like', "%{$search}%");
            });
        }

        $bookings = $query->latest()->get();
        $timestamp = now()->format('Ymd-His');

        if ($format === 'pdf') {
            $filterParts = ['Status: '.($activeFilter === 'all' ? 'Semua' : strtoupper($activeFilter))];
            if ($search !== '') {
                $filterParts[] = 'Pencarian: "'.$search.'"';
            }

            return $this->reportExportService->exportBookingsPdf(
                "operator-booking-{$timestamp}.pdf",
                [
                    'title' => 'Laporan Daftar Transaksi Booking',
                    'subtitle' => 'Data reservasi operasional kasir / operator venue',
                    'scope' => $venue->name,
                    'filter' => implode(' | ', $filterParts),
                    'printed_by' => $user->name.' ('.$user->role->label().')',
                    'printed_at' => now()->translatedFormat('d M Y H:i'),
                ],
                $this->reportExportService->buildSummary($bookings),
                $bookings,
                false
            );
        }

        return $this->reportExportService->exportBookingsCsv(
            "kasir-booking-{$timestamp}.csv",
            $bookings,
            false
        );
    }

    /**
     * Export the operator's own shift recap (cash ledger) as CSV or PDF.
     */
    public function exportLaporan(Request $request): StreamedResponse|Response
    {
        $user = $request->user();
        ['activeVenue' => $venue] = $this->resolveVenues(
            $user,
            $this->requestedVenueId($request)
        );

        [
            'startDate' => $startDate,
            'endDate' => $endDate,
            'periodLabel' => $periodLabel,
        ] = $this->reportExportService->resolvePeriod($request);

        $format = strtolower((string) $request->query('format', 'csv'));

        $shiftPaymentQuery = Payment::query()
            ->whereHas('booking', fn ($q) => $q->where('venue_id', $venue->id))
            ->where('status', PaymentStatus::Paid)
            ->whereBetween('verified_at', [$startDate, $endDate]);

        if (! $user->isSuperAdmin()) {
            $shiftPaymentQuery->where('verified_by', $user->id);
        }

        $payments = (clone $shiftPaymentQuery)
            ->with(['booking.items.court'])
            ->latest('verified_at')
            ->get();

        $checkInQuery = Booking::query()
            ->where('venue_id', $venue->id)
            ->whereBetween('checked_in_at', [$startDate, $endDate]);

        if (! $user->isSuperAdmin()) {
            $checkInQuery->where('checked_in_by', $user->id);
        }

        $totalCollected = (int) $payments->sum('amount');
        $cashCollected = (int) $payments
            ->filter(fn (Payment $payment) => $payment->payment_method === PaymentMethod::Cash)
            ->sum('amount');

        $summary = [
            'Transaksi Kas' => $payments->count().' transaksi',
            'Total Kas Masuk' => 'Rp '.number_format($totalCollected, 0, ',', '.'),
            'Kas Tunai' => 'Rp '.number_format($cashCollected, 0, ',', '.'),
            'Kas Non-Tunai' => 'Rp '.number_format($totalCollected - $cashCollected, 0, ',', '.'),
            'Check-In' => $checkInQuery->count().' booking',
        ];

        $timestamp = now()->format('Ymd-His');

        if ($format === 'pdf') {
            return $this->reportExportService->exportShiftRecapPdf(
                "operator-rekap-shift-{$timestamp}.pdf",
                [
                    'title' => 'Rekap Shift Kasir',
                    'subtitle' => 'Catatan transaksi kas dan check-in yang ditangani pada periode ini',
                    'scope' => $venue->name,
                    'filter' => $periodLabel,
                    'printed_by' => $user->name.' ('.$user->role->label().')',
                    'printed_at' => now()->translatedFormat('d M Y H:i'),
                ],
                $summary,
                $payments
            );
        }

        return $this->reportExportService->exportShiftRecapCsv(
            "operator-rekap-shift-{$timestamp}.csv",
            $payments
        );
    }

    /**
     * Display multi-court schedule grid for their venue only.
     */
    public function jadwal(Request $request): View
    {
        ['activeVenue' => $venue, 'accessibleVenues' => $accessibleVenues] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));

        // The schedule view lists every court of the venue, including when a single court is filtered.
        $venue->load('courts');

        $selectedDate = $request->query('date', Carbon::today()->toDateString());
        $selectedCourt = $request->query('court', 'all');

        // Lazy cleanup for this venue and date
        $this->expireStaleBookings->handle(null, $selectedDate);

        $openHour = (int) substr($venue->open_time, 0, 2);
        $closeHour = (int) substr($venue->close_time, 0, 2);
        $hours = range($openHour, $closeHour - 1);

        $courtsQuery = Court::where('venue_id', $venue->id);
        if ($selectedCourt !== 'all' && is_numeric($selectedCourt)) {
            $courtsQuery->where('id', (int) $selectedCourt);
        }
        $courts = $courtsQuery->get();

        $slots = CourtSlot::with(['booking'])
            ->whereIn('court_id', $courts->pluck('id'))
            ->whereDate('booking_date', $selectedDate)
            ->get();

        return view('operator.jadwal', compact(
            'venue',
            'accessibleVenues',
            'courts',
            'hours',
            'selectedDate',
            'selectedCourt',
            'slots'
        ));
    }

    /**
     * Operator manually blocks a free slot for their venue only.
     */
    public function blockSlot(BlockSlotRequest $request): RedirectResponse
    {
        ['activeVenue' => $venue] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));
        $court = Court::where('id', $request->validated('court_id'))
            ->where('venue_id', $venue->id)
            ->firstOrFail();

        $bookingDate = $request->validated('booking_date');
        $rawStartTime = $request->validated('start_time');
        $carbonStart = Carbon::createFromTimeString($rawStartTime);
        $startTime = $carbonStart->format('H:i:00');
        $endTime = $carbonStart->copy()->addHour()->format('H:i:00');

        $blockType = SlotBlockType::tryFrom((string) $request->validated('block_type')) ?? SlotBlockType::Maintenance;

        $now = Carbon::now();

        // Check if slot is occupied
        $occupied = CourtSlot::where('court_id', $court->id)
            ->whereDate('booking_date', $bookingDate)
            ->where('start_time', $startTime)
            ->where(function ($q) use ($now) {
                $q->whereNull('locked_until')
                    ->orWhere('locked_until', '>', $now);
            })
            ->exists();

        if ($occupied) {
            return back()->withErrors(['slot' => 'Slot waktu tersebut sudah terisi atau diblokir.']);
        }

        CourtSlot::create([
            'court_id' => $court->id,
            'booking_id' => null,
            'booking_date' => $bookingDate,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'block_type' => $blockType,
            'locked_until' => null,
            'note' => $request->validated('note'),
        ]);

        return back()->with('status', "Slot {$startTime} pada {$court->name} berhasil diblokir.");
    }

    /**
     * Operator unblocks a previously blocked slot for their venue only.
     */
    public function unblockSlot(int $id, Request $request): RedirectResponse
    {
        ['activeVenue' => $venue] = $this->resolveVenues($request->user(), $this->requestedVenueId($request));

        $slot = CourtSlot::where('id', $id)
            ->whereHas('court', fn ($q) => $q->where('venue_id', $venue->id))
            ->whereIn('block_type', [SlotBlockType::Maintenance, SlotBlockType::Event])
            ->first();

        if (! $slot) {
            return back()->withErrors(['error' => 'Slot ini bukan blokir manual, sehingga tidak dapat dibuka dari menu ini.']);
        }

        $slot->delete();

        return back()->with('status', 'Blokir slot berhasil dibuka.');
    }
}
