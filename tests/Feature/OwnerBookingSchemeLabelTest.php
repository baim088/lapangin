<?php

namespace Tests\Feature;

use App\Enums\CourtStatus;
use App\Enums\PaymentMethod;
use App\Enums\SportCategory;
use App\Enums\UserRole;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use App\Services\BookingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OwnerBookingSchemeLabelTest extends TestCase
{
    use RefreshDatabase;

    protected Venue $venue;

    protected Court $court;

    protected User $owner;

    protected User $customer;

    protected Booking $fullBooking;

    protected Booking $dpBooking;

    protected function setUp(): void
    {
        parent::setUp();

        $this->owner = User::factory()->create([
            'role' => UserRole::Owner,
        ]);

        $this->venue = Venue::create([
            'owner_id' => $this->owner->id,
            'name' => 'LapangIn Scheme Arena',
            'slug' => 'lapangin-scheme-arena',
            'city' => 'Jakarta Selatan',
            'address' => 'Jl. Melati No. 5',
            'phone' => '081234567891',
            'open_time' => '08:00:00',
            'close_time' => '22:00:00',
            'prime_start_time' => '17:00:00',
            'prime_end_time' => '22:00:00',
            'slot_lock_duration_minutes' => 10,
        ]);

        $this->court = Court::create([
            'venue_id' => $this->venue->id,
            'name' => 'Lapangan Futsal Skema',
            'slug' => 'lapangan-futsal-skema',
            'sport_category' => SportCategory::Futsal,
            'price_regular' => 150000,
            'price_prime' => 200000,
            'surface_type' => 'Vinyl',
            'status' => CourtStatus::Active,
        ]);

        $this->customer = User::factory()->create([
            'role' => UserRole::Customer,
        ]);

        $service = app(BookingService::class);
        $bookingDate = now()->addDay()->toDateString();

        $this->fullBooking = $service->createPending(
            user: $this->customer,
            court: $this->court,
            bookingDate: $bookingDate,
            startTimes: ['10:00'],
            paymentMethod: PaymentMethod::Cash,
            customerData: [
                'name' => 'Penyewa Lunas',
                'phone' => '081200001111',
            ]
        );

        $this->dpBooking = $service->createPending(
            user: $this->customer,
            court: $this->court,
            bookingDate: $bookingDate,
            startTimes: ['11:00'],
            paymentMethod: PaymentMethod::Qris,
            customerData: [
                'name' => 'Penyewa DP',
                'phone' => '081200002222',
            ],
            paymentType: 'dp',
            dpPercentage: 50
        );
    }

    public function test_owner_pages_show_the_actual_payment_scheme_of_each_booking(): void
    {
        foreach (['owner.dashboard', 'owner.booking', 'owner.laporan'] as $routeName) {
            $response = $this->actingAs($this->owner)->get(route($routeName));

            $response->assertOk();
            $response->assertSee('Skema DP');
            $response->assertSee('Full Payment');
        }
    }
}
