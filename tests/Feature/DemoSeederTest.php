<?php

namespace Tests\Feature;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\Court;
use App\Models\User;
use App\Models\Venue;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_venues_courts_users_and_demo_bookings(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertGreaterThan(0, Venue::count());
        $this->assertGreaterThan(0, Court::count());
        $this->assertGreaterThan(0, User::count());

        $bookings = Booking::all();
        $this->assertNotEmpty($bookings);

        $statuses = $bookings->pluck('status')->map(fn ($s) => $s->value)->unique()->all();
        $this->assertContains(BookingStatus::PaidInFull->value, $statuses);
        $this->assertContains(BookingStatus::DpPaid->value, $statuses);
        $this->assertContains(BookingStatus::Completed->value, $statuses);
    }
}
