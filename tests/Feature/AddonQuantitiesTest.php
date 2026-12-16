<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Support\QuotePricing;
use App\Support\Services;
use App\Support\ServiceSnapshot;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AddonQuantitiesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    private function payload(array $overrides = []): array
    {
        return [
            'service' => 'deep-cleaning',
            'date' => Carbon::now()->next(Carbon::SATURDAY)->toDateString(),
            'time' => Booking::MORNING_SLOT,
            'name' => 'Test Client',
            'phone' => '0821234567',
            'email' => 'client@example.com',
            ...$overrides,
        ];
    }

    public function test_window_and_door_panel_addons_are_priced_per_item(): void
    {
        $addons = collect(Services::addons())->keyBy('key');

        $this->assertSame([50.0, 'window'], [$addons['windows']['price'], $addons['windows']['unit']]);
        $this->assertSame([80.0, 'panel'], [$addons['stacking-door-panels']['price'], $addons['stacking-door-panels']['unit']]);
        $this->assertSame([80.0, 'panel'], [$addons['sliding-door-panels']['price'], $addons['sliding-door-panels']['unit']]);
        $this->assertNull($addons['balcony']['unit'] ?? null, 'Flat add-ons stay flat');
    }

    public function test_booking_saves_quantities_and_the_quote_multiplies_them(): void
    {
        $this->postJson('/book/reserve', $this->payload([
            'addons' => ['windows', 'sliding-door-panels', 'balcony'],
            'addon_quantities' => ['windows' => 12, 'sliding-door-panels' => 4, 'balcony' => 9],
        ]))->assertOk();

        $booking = Booking::sole();

        $this->assertSame(['windows', 'sliding-door-panels', 'balcony'], $booking->addons);
        $this->assertSame(['windows' => 12, 'sliding-door-panels' => 4], $booking->addon_quantities, 'Flat add-ons never carry a quantity');

        $lines = collect(QuotePricing::lineItems($booking))->keyBy('description');

        $this->assertSame([12, 50.0, 600.0], [$lines['Windows (inside & out) (per window)']['qty'], $lines['Windows (inside & out) (per window)']['unit_price'], $lines['Windows (inside & out) (per window)']['total']]);
        $this->assertSame([4, 80.0, 320.0], [$lines['Sliding glass doors (per panel)']['qty'], $lines['Sliding glass doors (per panel)']['unit_price'], $lines['Sliding glass doors (per panel)']['total']]);
    }

    public function test_post_construction_charges_windows_separately_and_does_not_list_them_as_included(): void
    {
        $this->postJson('/book/reserve', $this->payload([
            'service' => 'post-construction',
            'addons' => ['windows', 'sliding-door-panels'],
            'addon_quantities' => ['windows' => 10, 'sliding-door-panels' => 3],
        ]))->assertOk();

        $lines = collect(QuotePricing::lineItems(Booking::sole()))->keyBy('description');

        $this->assertSame(500.0, $lines['Windows (inside & out) (per window)']['total']);
        $this->assertSame(240.0, $lines['Sliding glass doors (per panel)']['total']);

        $this->assertNotContains('Windows & frames polished', Services::find('post-construction')['inclusions'] ?? []);
        $this->get('/services/post-construction')->assertOk()
            ->assertDontSee('Windows &amp; frames polished', false)
            ->assertSee('Are windows included in the price?');
    }

    public function test_end_of_tenancy_charges_windows_separately_and_does_not_list_them_as_included(): void
    {
        $this->postJson('/book/reserve', $this->payload([
            'service' => 'end-of-tenancy',
            'addons' => ['windows'],
            'addon_quantities' => ['windows' => 8],
        ]))->assertOk();

        $lines = collect(QuotePricing::lineItems(Booking::sole()))->keyBy('description');

        $this->assertSame(400.0, $lines['Windows (inside & out) (per window)']['total']);

        $this->assertNotContains('Windows & tracks cleaned', Services::find('end-of-tenancy')['inclusions'] ?? []);
        $this->get('/services/end-of-tenancy')->assertOk()
            ->assertDontSee('Windows &amp; tracks cleaned', false)
            ->assertSee('Are windows included in the price?');
    }

    public function test_per_item_addon_with_no_quantity_is_dropped(): void
    {
        $this->postJson('/book/reserve', $this->payload([
            'addons' => ['windows', 'stacking-door-panels', 'not-a-real-addon'],
            'addon_quantities' => ['windows' => 0],
        ]))->assertOk();

        $booking = Booking::sole();

        $this->assertSame([], $booking->addons);
        $this->assertNull($booking->addon_quantities);
    }

    public function test_older_flat_window_addon_keeps_its_frozen_price(): void
    {
        $booking = Booking::create([
            'service' => 'deep-cleaning', 'date' => now()->toDateString(), 'time' => '9:00 AM',
            'name' => 'Old', 'phone' => '0820000000', 'addons' => ['windows'],
            'service_snapshot' => [
                'name' => 'Deep Cleaning', 'description' => null, 'inclusions' => [], 'avg_hours' => null, 'unit_label' => null,
                'addons' => [['key' => 'windows', 'label' => 'Interior windows', 'price' => 200.0, 'description' => null]],
            ],
        ]);

        $line = collect(QuotePricing::lineItems($booking))->firstWhere('description', 'Interior windows');

        $this->assertSame([1, 200.0, 200.0], [$line['qty'], $line['unit_price'], $line['total']]);
    }

    public function test_snapshot_records_the_quantity(): void
    {
        $booking = Booking::create([
            'service' => 'deep-cleaning', 'date' => now()->toDateString(), 'time' => Booking::MORNING_SLOT,
            'name' => 'New', 'phone' => '0820000000',
            'addons' => ['stacking-door-panels'], 'addon_quantities' => ['stacking-door-panels' => 6],
        ]);

        $addon = ServiceSnapshot::build($booking)['addons'][0];

        $this->assertSame(['stacking-door-panels', 80.0, 'panel', 6], [$addon['key'], $addon['price'], $addon['unit_label'], $addon['qty']]);
    }

    public function test_admin_booking_saves_quantities(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))
            ->post(route('admin.bookings.store'), [
                'name' => 'Phone lead', 'phone' => '0841111111', 'service' => 'deep-cleaning',
                'date' => Carbon::now()->next(Carbon::SATURDAY)->toDateString(), 'time' => Booking::AFTERNOON_SLOT,
                'addons' => ['windows'], 'addon_quantities' => ['windows' => 8],
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(['windows' => 8], Booking::sole()->addon_quantities);
    }

    public function test_window_cleaning_is_a_bookable_per_item_service_with_a_minimum_call_out(): void
    {
        $service = Services::find('window-cleaning');

        $this->assertTrue($service['bookable']);
        $this->assertTrue(Services::isItemPriced($service));
        $this->assertSame([0.0, 0.0, 500.0], [$service['base_price'], $service['service_fee'], $service['minimum_price']]);
        $this->assertSame(500.0, Services::startingAmount($service));
        $this->assertArrayHasKey('window-cleaning', Services::bookable());
    }

    public function test_a_window_cleaning_booking_is_priced_from_its_windows_and_panels_on_the_server(): void
    {
        // The browser's numbers and room fields are ignored: the price is worked out from the items booked.
        $this->postJson('/book/reserve', $this->payload([
            'service' => 'window-cleaning',
            'bedrooms' => '4', 'bathrooms' => '2', 'extra_rooms' => '1',
            'addons' => ['windows', 'sliding-door-panels', 'balcony'],
            'addon_quantities' => ['windows' => 10, 'sliding-door-panels' => 6],
            'subtotal' => 1, 'total' => 1,
        ]))->assertOk();

        $booking = Booking::sole();

        $this->assertSame(['windows', 'sliding-door-panels'], $booking->addons, 'Flat extras are not offered with Window Cleaning');
        $this->assertSame(['windows' => 10, 'sliding-door-panels' => 6], $booking->addon_quantities);
        $this->assertNull($booking->bedrooms);
        $this->assertSame([980.0, 980.0], [(float) $booking->subtotal, (float) $booking->total]);
        $this->assertTrue($booking->isItemPriced());

        $lines = QuotePricing::lineItems($booking);
        $this->assertSame(['Windows (inside & out) (per window)', 'Sliding glass doors (per panel)'], array_column($lines, 'description'), 'No base-rate, room or R0 fee lines');
        $this->assertSame(980.0, QuotePricing::total($lines));

        $labels = array_column(ServiceSnapshot::jobDetails($booking), 'label');
        $this->assertNotContains('Bedrooms', $labels);
        $this->assertNotContains('Flooring', $labels);
    }

    public function test_a_small_window_job_is_charged_the_minimum_call_out(): void
    {
        $this->postJson('/book/reserve', $this->payload([
            'service' => 'window-cleaning',
            'addons' => ['windows'],
            'addon_quantities' => ['windows' => 3],
        ]))->assertOk();

        $booking = Booking::sole();
        $this->assertSame([150.0, 500.0], [(float) $booking->subtotal, (float) $booking->total]);

        $lines = collect(QuotePricing::lineItems($booking))->keyBy('description');
        $this->assertSame(350.0, $lines['Minimum call-out top-up']['total']);
        $this->assertSame(500.0, QuotePricing::total($lines->values()->all()), 'The quote lines add up to the price charged');
    }

    public function test_a_window_cleaning_booking_needs_at_least_one_window_or_panel(): void
    {
        $this->postJson('/book/reserve', $this->payload([
            'service' => 'window-cleaning',
            'addons' => ['balcony'],
        ]))->assertStatus(422)->assertJsonValidationErrors('addons');

        $this->assertSame(0, Booking::count());
    }

    public function test_admin_can_record_a_window_cleaning_booking(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'admin']))->post(route('admin.bookings.store'), $this->payload([
            'service' => 'window-cleaning',
            'addons' => ['windows', 'sliding-door-panels'],
            'addon_quantities' => ['windows' => 10, 'sliding-door-panels' => 6],
        ]))->assertRedirect();

        $this->assertSame(980.0, (float) Booking::sole()->total);
    }

    public function test_existing_bookings_without_a_minimum_keep_their_price(): void
    {
        $this->postJson('/book/reserve', $this->payload())->assertOk();

        $booking = Booking::sole();
        $booking->update(['price_rates' => collect($booking->price_rates)->except(['minimum_price', 'pricing'])->all()]);

        $descriptions = array_column(QuotePricing::lineItems($booking->fresh()), 'description');
        $this->assertNotContains('Minimum call-out top-up', $descriptions);
        $this->assertStringContainsString('base rate', $descriptions[0]);
    }
}
