<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Homes with 5+ bedrooms get a custom quote: no automatic price online, the admin sets it. */
class CustomQuoteForLargeHomesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function reserve(string $bedrooms): Booking
    {
        $this->postJson('/book/reserve', [
            'service' => 'deep-cleaning',
            'date' => Carbon::now()->next(Carbon::SATURDAY)->toDateString(),
            'time' => Booking::MORNING_SLOT,
            'name' => 'Big House', 'phone' => '0821234567', 'email' => 'big@example.com',
            'bedrooms' => $bedrooms, 'bathrooms' => '3', 'extra_rooms' => '2',
            // A browser (or an old cached page) may still send a price: it must be ignored for 5+.
            'subtotal' => 3300, 'total' => 3360,
        ])->assertOk();

        return Booking::sole();
    }

    public function test_a_5_plus_bedroom_booking_is_saved_without_a_price(): void
    {
        $booking = $this->reserve('5+');

        $this->assertTrue($booking->isCustomQuoteSize());
        $this->assertNull($booking->total);
        $this->assertNull($booking->subtotal);
    }

    public function test_a_4_bedroom_booking_keeps_its_price(): void
    {
        $booking = $this->reserve('4');

        $this->assertFalse($booking->isCustomQuoteSize());
        $this->assertEquals(3360, (float) $booking->total);
    }

    public function test_admin_is_asked_to_set_the_price_not_offered_a_r0_quote(): void
    {
        $booking = $this->reserve('5+');
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get(route('admin.bookings.show', $booking))->assertOk()
            ->assertSee('Custom quote (5+ bed): set the price')
            ->assertDontSee('Send Quote — R0.00')
            ->assertDontSee('Send Quote &middot; R0.00', false);
    }

    public function test_the_booking_forms_say_5_plus_is_a_custom_quote(): void
    {
        $this->get('/book')->assertOk()->assertSee('5+ bedrooms gets a custom quote');
        $this->get('/')->assertOk()->assertSee('get customQuote()', false)->assertSee('Request my quote');
        $this->get('/faq')->assertOk()->assertSee('Homes with 5 or more bedrooms get a custom quote.');
    }
}
