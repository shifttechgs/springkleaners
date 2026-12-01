<?php

namespace Tests\Feature;

use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Dates in config/open_dates.php can be booked even though they fall outside the weekend. */
class OpenDatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_16_to_18_december_2026_are_open(): void
    {
        foreach (['2026-12-16', '2026-12-17', '2026-12-18'] as $date) {
            $this->assertTrue(Booking::isBookableDay(Carbon::parse($date)), $date);
        }
        // Other weekdays stay closed.
        $this->assertFalse(Booking::isBookableDay(Carbon::parse('2026-12-15')));
        $this->assertFalse(Booking::isBookableDay(Carbon::parse('2026-12-22')));
    }

    public function test_a_closed_date_beats_an_open_date(): void
    {
        config(['open_dates' => ['2026-12-16' => 'x'], 'closed_dates' => ['2026-12-16' => 'y']]);
        $this->assertFalse(Booking::isBookableDay(Carbon::parse('2026-12-16')));
    }

    public function test_an_open_weekday_can_be_reserved(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00'));

        $this->getJson('/book/availability?month=2026-12-01')
            ->assertOk()
            ->assertJsonPath('open.2026-12-17', 'Extra pre-Christmas day');

        $this->assertStringContainsString('2026-12-17', $this->get('/book')->getContent());
        $this->assertStringContainsString('2026-12-17', $this->get('/')->getContent());
    }

    public function test_phone_sheet_mentions_the_extra_days_until_they_pass(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 09:00'));
        $this->assertStringContainsString('We clean on weekends, plus Wed 16, Thu 17 and Fri 18 Dec.', $this->get('/')->getContent());

        $this->travelTo(Carbon::parse('2026-12-19 09:00'));
        $this->assertStringContainsString('We clean on Saturdays and Sundays.', $this->get('/')->getContent());
    }
}
