<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Enums\CourtStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SportCategory;
use App\Enums\UserRole;
use App\Enums\UserStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ComprehensiveWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected Venue $venue;

    protected Venue $otherVenue;

    protected Court $court;

    protected User $owner;

    protected User $operator;

    protected User $otherOperator;

    protected User $customer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'name' => 'Owner Test',
            'role' => UserRole::Owner,
            'status' => UserStatus::Active,
        ]);

        $this->venue = Venue::create([
            'owner_id' => $this->owner->id,
            'name' => 'Senayan Arena',
            'slug' => 'senayan-arena',
            'city' => 'Jakarta Selatan',
            'address' => 'Jl. Asia Afrika No. 1, Jakarta Selatan',
            'phone' => '081233334444',
            'open_time' => '08:00:00',
            'close_time' => '22:00:00',
            'prime_start_time' => '17:00:00',
            'prime_end_time' => '22:00:00',
            'slot_lock_duration_minutes' => 15,
        ]);

        $this->otherVenue = Venue::create([
            'name' => 'Kelapa Gading Arena',
            'slug' => 'kelapa-gading-arena',
            'city' => 'Jakarta Utara',
            'address' => 'Jl. Boulevard Barat No. 55, Jakarta Utara',
            'phone' => '081255556666',
            'open_time' => '08:00:00',
            'close_time' => '22:00:00',
            'prime_start_time' => '17:00:00',
            'prime_end_time' => '22:00:00',
            'slot_lock_duration_minutes' => 15,
        ]);

        $this->court = Court::create([
            'venue_id' => $this->venue->id,
            'name' => 'Futsal Indoor 1',
            'slug' => 'futsal-indoor-1',
            'sport_category' => SportCategory::Futsal,
            'surface_type' => 'Vinyl',
            'price_regular' => 100000,
            'price_prime' => 150000,
            'status' => CourtStatus::Active,
        ]);

        $this->operator = User::factory()->create([
            'name' => 'Operator Senayan',
            'role' => UserRole::Operator,
            'venue_id' => $this->venue->id,
            'status' => UserStatus::Active,
        ]);

        $this->otherOperator = User::factory()->create([
            'name' => 'Operator Kelapa Gading',
            'role' => UserRole::Operator,
            'venue_id' => $this->otherVenue->id,
            'status' => UserStatus::Active,
        ]);

        $this->customer = User::factory()->create([
            'name' => 'Customer Workflow',
            'role' => UserRole::Customer,
            'status' => UserStatus::Active,
        ]);
    }

    public function test_public_static_pages_and_customer_court_finder_load_correctly(): void
    {
        $this->get(route('tentang'))->assertOk();
        $this->get(route('kontak'))->assertOk();

        $this->actingAs($this->customer)
            ->get(route('user.cari-lapangan', [
                'category' => 'futsal',
                'region' => 'Jakarta Selatan',
                'search' => 'Futsal',
            ]))
            ->assertOk()
            ->assertSee('Futsal Indoor 1');
    }

    public function test_end_to_end_dp_booking_upload_confirm_and_cashier_settlement_workflow(): void
    {
        Storage::fake('local');
        Carbon::setTestNow('2026-11-09 08:00:00');

        $bookingDate = Carbon::tomorrow()->toDateString();

        // 1. Customer submits checkout with DP scheme
        $checkoutRes = $this->actingAs($this->customer)->post(route('booking.checkout.store', $this->court->slug), [
            'booking_date' => $bookingDate,
            'slots' => ['10:00', '11:00'],
            'payment_method' => PaymentMethod::Qris->value,
            'payment_type' => 'dp',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '081234567890',
            'customer_email' => 'budi@example.com',
        ]);

        $booking = Booking::latest('id')->first();
        $this->assertNotNull($booking);
        $checkoutRes->assertRedirect(route('booking.konfirmasi', ['code' => $booking->booking_code]));

        $this->assertEquals('dp', $booking->payment_type);
        $this->assertEquals(200000, $booking->total_amount);
        $this->assertGreaterThan(0, $booking->dp_amount);
        $this->assertEquals(BookingStatus::Pending, $booking->status);

        // 2. Customer views confirmation page & uploads proof
        $this->actingAs($this->customer)
            ->get(route('booking.konfirmasi', ['code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee($booking->booking_code);

        $proof = UploadedFile::fake()->image('dp-proof.jpg');
        $uploadRes = $this->actingAs($this->customer)
            ->post(route('booking.upload-proof', $booking->id), [
                'proof' => $proof,
            ]);

        $uploadRes->assertRedirect(route('booking.sukses', ['code' => $booking->booking_code]));

        $this->actingAs($this->customer)
            ->get(route('booking.sukses', ['code' => $booking->booking_code]))
            ->assertOk()
            ->assertSee($booking->booking_code);

        // 3. Customer views dashboard and booking detail
        $this->actingAs($this->customer)
            ->get(route('user.dashboard'))
            ->assertOk()
            ->assertSee($booking->booking_code);

        $this->actingAs($this->customer)
            ->get(route('user.booking.detail', $booking->id))
            ->assertOk()
            ->assertSee($booking->booking_code);

        // 4. Operator confirms DP payment -> status becomes DpPaid
        $this->actingAs($this->operator)
            ->post(route('operator.booking.confirm', $booking->id))
            ->assertRedirect();

        $booking->refresh();
        $this->assertEquals(BookingStatus::DpPaid, $booking->status);
        $this->assertEquals($booking->dp_amount, $booking->paid_amount);
        $this->assertEquals($booking->total_amount - $booking->dp_amount, $booking->remaining_amount);

        // 5. Cross-venue operator cannot settle this booking (403)
        $this->actingAs($this->otherOperator)
            ->post(route('operator.booking.settle', $booking->id), [
                'settlement_method' => 'cash',
            ])
            ->assertForbidden();

        // 6. Assigned operator settles remaining balance -> status becomes PaidInFull
        $this->actingAs($this->operator)
            ->post(route('operator.booking.settle', $booking->id), [
                'settlement_method' => 'cash',
                'notes' => 'Pelunasan tunai di kasir',
            ])
            ->assertRedirect()
            ->assertSessionHas('status');

        $booking->refresh();
        $this->assertEquals(BookingStatus::PaidInFull, $booking->status);
        $this->assertEquals($booking->total_amount, $booking->paid_amount);
        $this->assertEquals(0, $booking->remaining_amount);
        $this->assertEquals(PaymentStatus::Paid, $booking->payment->status);
    }

    public function test_operator_checkin_workflow_enforces_status_and_1_hour_window(): void
    {
        Carbon::setTestNow('2026-11-09 08:00:00');
        $bookingDate = Carbon::tomorrow()->toDateString(); // 2026-11-10

        $service = app(BookingService::class);
        $booking = $service->createPending(
            user: $this->customer,
            court: $this->court,
            bookingDate: $bookingDate,
            startTimes: ['14:00'],
            paymentMethod: PaymentMethod::Qris,
            customerData: ['name' => 'Checkin Player', 'phone' => '081234567890'],
            paymentType: 'dp'
        );

        // Cannot check-in while pending_payment
        $this->actingAs($this->operator)
            ->post(route('operator.booking.checkin'), ['token' => $booking->checkin_token])
            ->assertSessionHasErrors('checkin');

        // Confirm DP -> still cannot check-in until settled
        $service->confirmByOperator($booking, $this->operator);
        $this->actingAs($this->operator)
            ->post(route('operator.booking.checkin'), ['token' => $booking->checkin_token])
            ->assertSessionHasErrors('checkin');

        // Settle remaining balance -> PaidInFull
        $service->settlePaymentByOperator($booking->fresh(), $this->operator, 'cash');

        // Too early (> 1 hour before 14:00 on 2026-11-10)
        Carbon::setTestNow('2026-11-10 12:30:00');
        $this->actingAs($this->operator)
            ->post(route('operator.booking.checkin'), ['token' => $booking->checkin_token])
            ->assertSessionHasErrors('checkin');

        // Within 1-hour window (13:15 for 14:00 match) -> succeeds
        Carbon::setTestNow('2026-11-10 13:15:00');
        $this->actingAs($this->operator)
            ->post(route('operator.booking.checkin'), ['token' => $booking->checkin_token])
            ->assertRedirect()
            ->assertSessionHas('status');

        $booking->refresh();
        $this->assertNotNull($booking->checked_in_at);
        $this->assertEquals($this->operator->id, $booking->checked_in_by);

        // Duplicate check-in is rejected
        $this->actingAs($this->operator)
            ->post(route('operator.booking.checkin'), ['token' => $booking->booking_code])
            ->assertSessionHasErrors('checkin');

        // Invalid token is rejected
        $this->actingAs($this->operator)
            ->post(route('operator.booking.checkin'), ['token' => 'INVALID-TOKEN-XYZ'])
            ->assertSessionHasErrors('checkin');
    }

    public function test_owner_portal_access_and_dashboard_workflow(): void
    {
        $this->get(route('owner.dashboard'))->assertRedirect(route('login'));
        $this->actingAs($this->customer)->get(route('owner.dashboard'))->assertForbidden();
        $this->actingAs($this->operator)->get(route('owner.dashboard'))->assertForbidden();

        $this->actingAs($this->owner)
            ->get(route('owner.dashboard'))
            ->assertOk()
            ->assertSee('Senayan Arena');

        $this->actingAs($this->owner)
            ->get(route('owner.booking'))
            ->assertOk();
    }
}
