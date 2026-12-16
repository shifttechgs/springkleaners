<?php

namespace Tests\Feature;

use App\Http\Controllers\BookingController;
use App\Mail\NewBookingAlertMail;
use App\Models\Booking;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** POST /book/reserve is public and every success holds a slot for days, so it must resist scripted abuse. */
class BookingAbuseLimitsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function payload(int $weeksAhead, string $time = Booking::MORNING_SLOT, array $overrides = []): array
    {
        return [
            'service' => 'deep-cleaning',
            'date' => Carbon::now()->next(Carbon::SATURDAY)->addWeeks($weeksAhead)->toDateString(),
            'time' => $time,
            'name' => 'Test Client',
            'phone' => '082123456'.$weeksAhead,
            'email' => 'client@example.com',
            ...$overrides,
        ];
    }

    public function test_one_visitor_cannot_hold_more_than_the_daily_number_of_slots(): void
    {
        config(['cleaning_services.booking_limits.bookings_per_day' => 3]);

        foreach ([0, 1, 2] as $week) {
            $this->postJson('/book/reserve', $this->payload($week))->assertOk();
        }

        $this->postJson('/book/reserve', $this->payload(3))
            ->assertStatus(429)
            ->assertJson(['status' => 'too_many', 'message' => BookingController::TOO_MANY_MESSAGE]);

        $this->assertSame(3, Booking::count());
    }

    public function test_failed_attempts_do_not_use_up_the_booking_allowance(): void
    {
        config(['cleaning_services.booking_limits.bookings_per_day' => 1]);
        $this->postJson('/book/reserve', $this->payload(0))->assertOk();
        $this->travel(25)->hours();

        // Someone else took that slot: the visitor tries it, then picks the free one.
        $this->postJson('/book/reserve', $this->payload(0, Booking::MORNING_SLOT, ['phone' => '0839999999']))->assertStatus(409);
        $this->postJson('/book/reserve', $this->payload(0, Booking::AFTERNOON_SLOT, ['phone' => '0839999999']))->assertOk();
    }

    public function test_the_allowance_is_per_visitor(): void
    {
        config(['cleaning_services.booking_limits.bookings_per_day' => 1]);

        $from = fn (string $ip) => $this->withServerVariables(['REMOTE_ADDR' => $ip]);

        $from('10.0.0.1')->postJson('/book/reserve', $this->payload(0))->assertOk();
        $from('10.0.0.1')->postJson('/book/reserve', $this->payload(1))->assertStatus(429);
        $from('10.0.0.2')->postJson('/book/reserve', $this->payload(1))->assertOk();
        $this->assertSame(2, Booking::count());
    }

    public function test_the_allowance_resets_after_a_day(): void
    {
        config(['cleaning_services.booking_limits.bookings_per_day' => 1]);

        $this->postJson('/book/reserve', $this->payload(0))->assertOk();
        $this->postJson('/book/reserve', $this->payload(1))->assertStatus(429);

        $this->travel(25)->hours();
        $this->postJson('/book/reserve', $this->payload(2))->assertOk();
    }

    public function test_rapid_repeat_requests_are_throttled(): void
    {
        config(['cleaning_services.booking_limits.attempts_per_minute' => 6]);

        // Invalid requests still count: this is about hammering the endpoint, not about bookings made.
        for ($i = 0; $i < 6; $i++) {
            $this->postJson('/book/reserve', ['service' => 'deep-cleaning'])->assertStatus(422);
        }

        $this->postJson('/book/reserve', $this->payload(0))
            ->assertStatus(429)
            ->assertJson(['status' => 'too_many']);
        $this->assertSame(0, Booking::count());
    }

    public function test_a_filled_honeypot_looks_successful_but_saves_and_sends_nothing(): void
    {
        $this->postJson('/book/reserve', $this->payload(0, Booking::MORNING_SLOT, [BookingController::HONEYPOT_FIELD => 'https://spam.example']))
            ->assertOk()
            ->assertJson(['status' => 'ok']);

        $this->assertSame(0, Booking::count());
        Mail::assertNothingSent();
        Mail::assertNotSent(NewBookingAlertMail::class);
    }

    public function test_an_empty_honeypot_books_normally(): void
    {
        $this->postJson('/book/reserve', $this->payload(0, Booking::MORNING_SLOT, [BookingController::HONEYPOT_FIELD => '']))->assertOk();

        $this->assertSame(1, Booking::count());
    }

    public function test_both_booking_forms_render_the_hidden_honeypot_field(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        foreach (['/book', '/'] as $url) {
            $this->get($url)->assertOk()->assertSee('x-model="form.website"', false);
        }
    }

    public function test_the_honeypot_does_not_look_like_a_field_browsers_autofill(): void
    {
        $this->seed(\Database\Seeders\DatabaseSeeder::class);

        foreach (['/book', '/'] as $url) {
            $html = $this->get($url)->assertOk()->getContent();

            preg_match_all('#<div class="absolute -left-\[9999px\][^>]*>(.*?)</div>#s', $html, $traps);
            $this->assertNotEmpty($traps[1], "No honeypot on {$url}");

            foreach ($traps[1] as $trap) {
                // Autofill matches on words like these in the label/id/name: a filled trap drops a real booking.
                $this->assertDoesNotMatchRegularExpression('/website|company|url|email|phone|name|address/i', strip_tags($trap).' '.implode(' ', preg_match_all('/(?:id|for|name)="([^"]*)"/', $trap, $m) ? $m[1] : []));
                $this->assertStringContainsString('data-1p-ignore', $trap);
            }
        }
    }
}
