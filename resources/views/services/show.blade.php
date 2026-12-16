@extends('layouts.app')
@section('title', $content['meta_title'])
@section('description', $content['meta_description'])
@if (file_exists(public_path("images/og/service-{$slug}.jpg")))
    @section('og_image', url("images/og/service-{$slug}.jpg"))
    @section('og_image_alt', ($content['hero_alt'] ?? $content['label']).', SpringKleaners '.$content['label'].' in Cape Town')
@endif
@section('whatsapp_message', "Hi SpringKleaners, I'd like a quote for {$content['label']}.")
@section('app_tab', 'services')
@if (in_array($content['pricing_mode'] ?? 'wizard', ['wizard', 'items'], true) && ($service['bookable'] ?? false))
    @section('book_url', route('booking.show', ['service' => $slug]))
    @section('book_service', $slug)
@endif
@section('content')
    @php
        $pricingMode = $content['pricing_mode'] ?? 'wizard';
        $isCustomQuote = $pricingMode === 'custom';
        $isQuoteMode = in_array($pricingMode, ['quote', 'custom'], true);
        // Booked online, priced per item (Window Cleaning): the quote-style price card, with booking buttons.
        $isItemsMode = $pricingMode === 'items';
        $quoteWhatsappUrl = \App\Support\WhatsApp::forService($content['label']);

        $serviceJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'Service',
            'serviceType' => $content['label'],
            'name' => $content['label'].' | SpringKleaners',
            'description' => $content['meta_description'],
            'provider' => ['@id' => rtrim(config('app.url'), '/').'/#business'],
            'areaServed' => [
                '@type' => 'City',
                'name' => 'Cape Town, Northern Suburbs',
            ],
        ];

        if (! $isCustomQuote) {
            $serviceJsonLd['offers'] = [
                '@type' => 'Offer',
                'priceCurrency' => 'ZAR',
                // A per-item service (Window Cleaning) has no base rate: it starts at its minimum call-out.
                'price' => \App\Support\Services::isItemPriced($service) ? $service['minimum_price'] : $service['base_price'],
                'url' => url()->current(),
            ];
        }

        $faqJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => collect($content['faqs'])->map(fn ($faq) => [
                '@type' => 'Question',
                'name' => $faq['q'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $faq['a'],
                ],
            ])->all(),
        ];

        $breadcrumbJsonLd = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => url('/')],
                ['@type' => 'ListItem', 'position' => 2, 'name' => 'Services', 'item' => url('/#services')],
                ['@type' => 'ListItem', 'position' => 3, 'name' => $content['label'], 'item' => url()->current()],
            ],
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($serviceJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($faqJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>
    <script type="application/ld+json">{!! json_encode($breadcrumbJsonLd, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) !!}</script>

    @include('components.navbar')

    {{-- Hero --}}
    <section class="app-hero bg-[#081d3a] pt-36 pb-16 lg:pt-44 lg:pb-20 relative overflow-hidden">
        <div class="section-wrap relative z-10">
            <div class="flex items-center gap-2 text-white/60 text-[12px] font-medium mb-6">
                <a href="/" class="hover:text-[#f6e304] transition-colors">Home</a>
                <span>/</span>
                <a href="/#services" class="hover:text-[#f6e304] transition-colors">Services</a>
                <span>/</span>
                <span class="text-white/60">{{ $content['label'] }}</span>
            </div>
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 items-center">
                <div class="lg:col-span-8">
                    <h1 class="font-extrabold text-white leading-[1.1] tracking-tight mb-6 whitespace-normal lg:whitespace-nowrap" style="font-size: clamp(28px, 3.4vw, 46px);">
                        {{ $content['h1_line1'] }}<br>{{ $content['h1_line2'] }}
                    </h1>
                    <p class="text-white/60 text-[16px] leading-relaxed max-w-xl mb-8">
                        {{ $content['intro'] }}
                    </p>
                    <div class="flex flex-wrap gap-4 {{ $isQuoteMode ? '' : 'app-hero-actions' }}">
                        @if ($isQuoteMode)
                        <x-arrow-button href="{{ $quoteWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="flex-shrink-0">{{ $content['cta_label'] ?? 'Request a Quote' }}</x-arrow-button>
                        <x-arrow-button variant="outline" href="mailto:bookings@springkleaners.co.za" class="flex-shrink-0">Email Us</x-arrow-button>
                        @else
                        <x-arrow-button href="{{ route('booking.show', ['service' => $slug]) }}" class="flex-shrink-0">{{ $isItemsMode ? ($content['cta_label'] ?? 'Book This Service') : 'Book This Service' }}</x-arrow-button>
                        <x-arrow-button variant="outline" href="{{ $quoteWhatsappUrl }}" target="_blank" rel="noopener noreferrer" class="flex-shrink-0">WhatsApp Us</x-arrow-button>
                        @endif
                    </div>
                    <x-trust-badges class="mt-6" />
                </div>
                <div class="lg:col-span-4">
                    <div class="rounded-2xl overflow-hidden shadow-2xl aspect-[4/3]">
                        <img src="{{ $content['hero_image'] }}"{!! \App\Support\Img::attrs($content['hero_image'], '(min-width: 1024px) 420px, calc(100vw - 32px)') !!} fetchpriority="high" alt="{{ $content['hero_alt'] ?? $content['label'] . ' — SpringKleaners' }}" class="w-full h-full object-cover">
                    </div>
                </div>
            </div>
        </div>
    </section>

    {{-- What's included + pricing card --}}
    <section class="app-panel bg-white section-py">
        <div class="section-wrap">
            <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14">
                <div class="lg:col-span-7 wow fadeInUp" data-wow-duration="0.7s">
                    <div class="w-8 h-[2px] bg-[#f6e304] mb-3"></div>
                    <span class="text-[#081d3a] text-[11px] font-semibold uppercase tracking-[0.18em]">What's Included</span>
                    <h2 class="text-3xl lg:text-4xl font-extrabold text-[#081d3a] tracking-tight leading-tight mt-3 mb-6">
                        Every {{ strtolower($content['label']) }} covers this as standard.
                    </h2>
                    <ul class="grid grid-cols-1 sm:grid-cols-2 gap-x-6 gap-y-3 mb-8">
                        @foreach ($inclusions as $item)
                        <li class="flex items-start gap-2.5 text-[#081d3a]/75 text-[14px] leading-relaxed">
                            <span class="w-1.5 h-1.5 rounded-full bg-[#f6e304] flex-shrink-0 mt-2"></span>
                            {{ $item }}
                        </li>
                        @endforeach
                    </ul>
                    <p class="text-[#5b6779] text-[14px] leading-relaxed max-w-lg">
                        <span class="font-semibold text-[#081d3a]">Ideal for:</span> {{ $content['ideal_for'] }}
                    </p>
                </div>

                <div class="lg:col-span-5 wow fadeInUp" data-wow-duration="0.7s" data-wow-delay="0.15s">
                    <div class="bg-[#0d1b33] rounded-2xl p-7 lg:p-8 sticky top-28">
                        @if ($isCustomQuote)
                        <span class="text-white/50 text-[12px] font-medium">Pricing</span>
                        <div class="flex items-baseline gap-2 mt-1 mb-5">
                            <span class="text-white text-[32px] font-extrabold tracking-tight leading-none">Get a Custom Quote</span>
                        </div>
                        <ul class="space-y-2.5 mb-6 pb-6 border-b border-white/10">
                            @foreach ($content['pricing_notes'] as $note)
                            <li class="flex items-start gap-2 text-[13px] text-white/70">
                                <span class="w-1 h-1 rounded-full bg-[#f6e304] flex-shrink-0 mt-1.5"></span>
                                {{ $note }}
                            </li>
                            @endforeach
                        </ul>
                        <x-arrow-button block href="{{ $quoteWhatsappUrl }}" target="_blank" rel="noopener noreferrer">{{ $content['cta_label'] ?? 'Get a Custom Quote' }}</x-arrow-button>
                        <p class="text-center text-white/60 text-[11px] mt-3">Free walkthrough · Fixed quote before we start</p>
                        @elseif ($isQuoteMode || $isItemsMode)
                        <span class="text-white/50 text-[12px] font-medium">From</span>
                        <div class="flex items-baseline gap-2 mt-1 mb-5">
                            <span class="text-white text-[42px] font-extrabold tracking-tighter leading-none">{{ $content['pricing_headline'] }}</span>
                            <span class="text-white/50 text-[13px]">{{ $content['pricing_unit'] }}</span>
                        </div>
                        <ul class="space-y-2.5 mb-6 pb-6 border-b border-white/10">
                            @foreach ($content['pricing_notes'] as $note)
                            <li class="flex items-start gap-2 text-[13px] text-white/70">
                                <span class="w-1 h-1 rounded-full bg-[#f6e304] flex-shrink-0 mt-1.5"></span>
                                {{ $note }}
                            </li>
                            @endforeach
                        </ul>
                        @if ($isItemsMode)
                        <x-arrow-button block href="{{ route('booking.show', ['service' => $slug]) }}">{{ $content['cta_label'] ?? 'Book This Service' }}</x-arrow-button>
                        <p class="text-center text-white/60 text-[11px] mt-3">See your price as you book · Confirmed before we start</p>
                        @else
                        <x-arrow-button block href="{{ $quoteWhatsappUrl }}" target="_blank" rel="noopener noreferrer">{{ $content['cta_label'] ?? 'Request a Quote' }}</x-arrow-button>
                        <p class="text-center text-white/60 text-[11px] mt-3">Free walkthrough · Fixed quote before we start</p>
                        @endif
                        @else
                        <span class="text-white/50 text-[12px] font-medium">From</span>
                        <div class="flex items-baseline gap-2 mt-1 mb-5">
                            <span class="text-white text-[42px] font-extrabold tracking-tighter leading-none">R{{ number_format($service['base_price']) }}</span>
                            <span class="text-white/50 text-[13px]">/ {{ $service['unit_label'] }}</span>
                        </div>
                        <ul class="space-y-2.5 mb-6 pb-6 border-b border-white/10">
                            <li class="flex justify-between text-[13px] text-white/70">
                                <span>Includes</span>
                                <span class="text-white font-semibold">{{ $service['included_bedrooms'] }} bed, {{ $service['included_bathrooms'] }} bath</span>
                            </li>
                            <li class="flex justify-between text-[13px] text-white/70">
                                <span>Average time</span>
                                <span class="text-white font-semibold">{{ $service['avg_hours'] }} hrs</span>
                            </li>
                            <li class="flex justify-between text-[13px] text-white/70">
                                <span>Extra bedroom</span>
                                <span class="text-white font-semibold">+R{{ $service['bedroom_price'] }}</span>
                            </li>
                            <li class="flex justify-between text-[13px] text-white/70">
                                <span>Extra bathroom</span>
                                <span class="text-white font-semibold">+R{{ $service['bathroom_price'] }}</span>
                            </li>
                        </ul>
                        <x-arrow-button block href="{{ route('booking.show', ['service' => $slug]) }}">Book This Service</x-arrow-button>
                        <p class="text-center text-white/60 text-[11px] mt-3">Free inspection · Confirmed quote before we start</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </section>

    @include('components.how-it-works')
    <x-before-after-gallery :service="$slug" />
    @include('components.why-us')
    @include('components.testimonials')

    {{-- Service FAQ --}}
    <section class="bg-[#f7f7f5] section-py">
        <div class="section-wrap">
            <div class="text-center max-w-2xl mx-auto mb-12 wow fadeInUp" data-wow-duration="0.7s">
                <div class="w-8 h-[2px] bg-[#f6e304] mb-3 mx-auto"></div>
                <span class="text-[#081d3a] text-[11px] font-semibold uppercase tracking-[0.18em]">FAQ</span>
                <h2 class="text-3xl lg:text-4xl font-extrabold text-[#081d3a] tracking-tight leading-tight mt-3">
                    {{ $content['label'] }} — common questions.
                </h2>
            </div>
            <div class="max-w-2xl mx-auto space-y-2.5 wow fadeInUp" data-wow-duration="0.7s" data-wow-delay="0.1s" x-data="{ active: 0 }">
                @foreach ($content['faqs'] as $i => $faq)
                <div class="rounded-xl transition-all duration-200" :class="active === {{ $i }} ? 'bg-white shadow-sm ring-1 ring-gray-200' : 'bg-white/60 hover:bg-white ring-1 ring-transparent hover:ring-gray-100'">
                    <button @click="active === {{ $i }} ? active = null : active = {{ $i }}" class="w-full flex justify-between items-center px-5 py-4 text-left gap-4">
                        <span class="text-[#081d3a] font-semibold text-[14px] tracking-tight">{{ $faq['q'] }}</span>
                        <span class="w-5 h-5 rounded-full flex items-center justify-center flex-shrink-0 transition-all duration-200" :class="active === {{ $i }} ? 'bg-[#f6e304] text-[#081d3a] rotate-45' : 'border border-gray-300 text-gray-400'">
                            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v12M6 12h12"/></svg>
                        </span>
                    </button>
                    <div x-show="active === {{ $i }}" x-transition class="px-5 pb-4" style="display:none;">
                        <p class="text-[#5b6779] text-[13px] leading-relaxed">{{ $faq['a'] }}</p>
                    </div>
                </div>
                @endforeach
            </div>
            <div class="max-w-2xl mx-auto mt-6 text-center wow fadeInUp" data-wow-duration="0.7s" data-wow-delay="0.15s">
                <a href="{{ route('faq') }}#services" class="text-[#081d3a] font-semibold text-[13px] hover:text-[#a9791f] transition-colors">
                    See more questions in our full FAQ →
                </a>
            </div>
        </div>
    </section>

    @if ($posts->isNotEmpty())
    <section class="bg-white section-py !py-16 border-t border-black/5">
        <div class="section-wrap">
            <div class="flex items-end justify-between mb-10">
                <h2 class="text-2xl lg:text-3xl font-extrabold text-navy tracking-tight">Related reading</h2>
                <a href="{{ route('blog.index') }}" class="text-navy font-bold text-[13px] tracking-tight hidden sm:inline-flex items-center gap-2 hover:opacity-70 transition-opacity">
                    View all posts
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                </a>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-6">
                @foreach ($posts as $post)
                <x-blog-card :post="$post" />
                @endforeach
            </div>
        </div>
    </section>
    @endif

    {{-- Other services --}}
    <section class="bg-[#f8f9fc] section-py !py-16">
        <div class="section-wrap">
            <h2 class="text-2xl lg:text-3xl font-extrabold text-navy tracking-tight mb-10">Other services</h2>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-6">
                @foreach ($allServices as $otherSlug => $other)
                    @continue($otherSlug === $slug)
                    <a href="{{ route('services.show', $otherSlug) }}" class="group flex items-center justify-between gap-4 bg-white border border-gray-100 rounded-2xl p-6 hover:border-[#f6e304] hover:shadow-lg transition-all">
                        <div>
                            <p class="text-[#081d3a] font-bold text-[16px] tracking-tight">{{ $other['name'] }}</p>
                            <p class="text-[#5b6779] text-[13px] mt-1">{{ $other['tagline'] }}</p>
                        </div>
                        <span class="w-9 h-9 rounded-full border border-[#081d3a]/20 flex items-center justify-center flex-shrink-0 group-hover:bg-[#081d3a] group-hover:border-[#081d3a] transition-all">
                            <svg class="w-3.5 h-3.5 text-[#081d3a] group-hover:text-white transition-colors" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 17L17 7M17 7H7M17 7v10"/></svg>
                        </span>
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @if ($slug === 'end-of-tenancy')
    <x-lead-magnet-checklist />
    @endif

    @include('components.final-cta')
    @include('components.footer')
@endsection
