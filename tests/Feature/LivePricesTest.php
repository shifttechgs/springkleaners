<?php

namespace Tests\Feature;

use App\Models\Service;
use App\Models\ServiceAddon;
use App\Support\Prices;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Prices in FAQ/blog/meta copy are {price:…} placeholders filled from Admin (App\Support\Prices). */
class LivePricesTest extends TestCase
{
    use RefreshDatabase;

    public function test_placeholders_become_live_prices_including_worked_examples(): void
    {
        Service::where('slug', 'deep-cleaning')->update(['base_price' => 1800, 'bathroom_price' => 150]);
        ServiceAddon::where('key', 'windows')->update(['price' => 50]);
        ServiceAddon::where('key', 'sliding-door-panels')->update(['price' => 80]);
        Prices::flush();

        $this->assertSame(
            'From R1,800, R150 per bathroom; 12 windows and 4 panels: R920',
            Prices::fill('From {price:deep-cleaning}, {price:deep-cleaning.bathroom} per bathroom; 12 windows and 4 panels: {price:12*addon.windows + 4*addon.sliding-door-panels}')
        );
        $this->assertSame('{price:no-such-service}', Prices::fill('{price:no-such-service}'));
    }

    public function test_a_price_change_in_admin_shows_on_the_faq_and_blog_straight_away(): void
    {
        $this->get('/faq')->assertOk();

        Service::where('slug', 'end-of-tenancy')->first()->update(['base_price' => 2345]);

        $this->get('/faq')->assertOk()->assertSee('From R2,345 for 2 bedrooms');
        $this->get('/blog/end-of-tenancy-cleaning-cost-cape-town')->assertOk()->assertSee('R2,345');
    }

    public function test_no_public_page_shows_a_raw_placeholder(): void
    {
        $urls = ['/', '/faq', '/about', '/areas', '/blog', '/llms.txt', '/sitemap.xml'];
        foreach (array_keys(config('service_pages')) as $slug) {
            $urls[] = '/services/'.$slug;
        }
        foreach (array_keys(config('locations')) as $slug) {
            $urls[] = '/areas/'.$slug;
        }
        foreach (config('blog.posts') as $post) {
            $urls[] = '/blog/'.$post['slug'];
        }

        foreach ($urls as $url) {
            $response = $this->get($url);
            if ($response->status() === 404) {
                continue; // e.g. a service page whose service isn't in the test database
            }
            $response->assertOk();
            $this->assertStringNotContainsString('{price:', $response->getContent(), "Raw price placeholder on $url");
        }
    }
}
