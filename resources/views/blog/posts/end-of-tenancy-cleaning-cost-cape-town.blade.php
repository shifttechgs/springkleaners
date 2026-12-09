<p class="text-navy/80 text-[17px] leading-[1.8] font-medium mb-8">
    End-of-tenancy cleaning in Cape Town starts from {price:end-of-tenancy} for a 2-bedroom, 1-bathroom property, plus {price:end-of-tenancy.bedroom} for each extra bedroom and {price:end-of-tenancy.bathroom} for each extra bathroom. That's the SpringKleaners rate — other companies price differently, but the scaling logic (base rate plus per-room extras) is fairly standard across the market.
</p>

<h2 class="text-2xl md:text-[28px] font-extrabold text-navy tracking-tight mt-12 mb-4">How the price is built up</h2>
<x-blog.checklist :items="[
    'Base rate — {price:end-of-tenancy} covers 2 bedrooms and 1 bathroom as standard',
    'Extra bedrooms — +{price:end-of-tenancy.bedroom} each',
    'Extra bathrooms — +{price:end-of-tenancy.bathroom} each',
    'Condition — heavier grime, neglected ovens, or mould add time, confirmed at a free inspection',
    'Add-ons — windows (priced per window, plus per glass door panel), balcony/patio, or wall mark removal, priced separately',
]" />

<x-blog.callout label="What's included as standard">
    A proper end-of-tenancy clean covers everything in a Deep Clean, plus walls wiped and marks removed, window frames, sills and tracks cleaned (glass is priced per window as an extra), inside all cupboards and wardrobes, kitchen appliances deep cleaned, and a condition checklist you can hand to your landlord or agent.
</x-blog.callout>

<h2 class="text-2xl md:text-[28px] font-extrabold text-navy tracking-tight mt-12 mb-4">Why the final number isn't fixed online</h2>
<p class="text-muted text-[15.5px] leading-[1.85] mb-5">
    Two identical apartments can need very different amounts of work depending on how they were maintained during the tenancy. We confirm the exact scope — and the exact price — with a free inspection before you commit, so the number you're quoted is the number you pay.
</p>

<x-blog.cta service="end-of-tenancy" heading="Get an accurate end-of-tenancy quote" text="Free inspection, itemised quote, book online in minutes." />

<h2 class="text-2xl md:text-[28px] font-extrabold text-navy tracking-tight mt-12 mb-4">Protect your deposit before you book</h2>
<p class="text-muted text-[15.5px] leading-[1.85] mb-5">
    A poor final clean is one of the most common reasons Cape Town landlords deduct from a deposit. We put together a free, printable checklist covering exactly what letting agents check during a move-out inspection — grab it on our <a href="{{ route('services.show', 'end-of-tenancy') }}" class="text-navy font-semibold underline">End-of-Tenancy Cleaning</a> page before your move-out date.
</p>

<x-blog.faq :items="[
    ['q' => 'Will this guarantee I get my deposit back?', 'a' => 'No cleaning company can guarantee a landlord\'s deposit decision — but a poor final clean is the single biggest factor in most deposit disputes, so we clean to the standard landlords and letting agents actually inspect against, and provide a condition checklist as proof of scope.'],
    ['q' => 'Do you clean appliances as part of end-of-tenancy?', 'a' => 'Yes — kitchen appliances are deep cleaned as standard, on top of everything included in a Deep Clean.'],
    ['q' => 'Can you work around a tight moving timeline?', 'a' => 'In most cases yes — message us on WhatsApp with your move-out date and we\'ll confirm availability immediately.'],
]" />

<p class="text-muted text-[15.5px] leading-[1.85]">
    Moving into a new place instead of out of one? <a href="{{ route('services.show', 'move-in-cleaning') }}" class="text-navy font-semibold underline">Move-In Cleaning</a> uses a similar pricing model, scoped for a fresh start rather than a handover inspection.
</p>
