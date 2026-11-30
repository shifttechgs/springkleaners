<p class="text-navy/80 text-[17px] leading-[1.8] font-medium mb-8">
    Window cleaning with us is {price:addon.windows} per window, inside and out, and {price:addon.sliding-door-panels} per glass panel for folding/stacking and sliding doors. That's the easy part. The harder question for anyone within a few streets of the coast is how often you actually need to book it — because sea air does more damage to glass than most people realise.
</p>

<h2 class="text-2xl md:text-[28px] font-extrabold text-navy tracking-tight mt-12 mb-4">How window cleaning is priced</h2>
<x-blog.checklist :items="[
    'Windows — {price:addon.windows} per window, cleaned inside and out',
    'Folding / stacking glass doors — {price:addon.stacking-door-panels} per glass panel',
    'Sliding glass doors — {price:addon.sliding-door-panels} per glass panel',
    'Frames, sills & tracks — cleared of sand and grit, included as standard',
    'Example — 12 windows and a 4-panel sliding door comes to {price:12*addon.windows + 4*addon.sliding-door-panels}',
]" />

<x-blog.callout label="What's included as standard">
    Every job covers interior and exterior glass, frames and sills wiped down, tracks cleared of sand and grit before the glass gets washed, a streak-free squeegee finish, and screens cleaned where they're removable. Accessible upper floors are handled with an extension pole system — jobs needing rope access or scaffolding get quoted separately with the right safety equipment.
</x-blog.callout>

<h2 class="text-2xl md:text-[28px] font-extrabold text-navy tracking-tight mt-12 mb-4">Why coastal windows need cleaning more often</h2>
<p class="text-muted text-[15.5px] leading-[1.85] mb-5">
    Salt-laden air leaves fine crystalline deposits on glass that attract moisture — left long enough, that combination can etch and permanently haze the surface rather than just sitting on top of it ready to be wiped away. In Bloubergstrand, Big Bay and Table View, the southeaster carries that salt (plus fine beach sand into window tracks) far more aggressively than suburbs even a few kilometres further inland. As a general guide, homes within a kilometre or two of the coast hold up better on a 2-4 week cleaning rhythm, while inland properties can usually stretch to monthly or every 6 weeks — with either schedule tightened up after a bout of strong wind or a southeaster storm.
</p>

<x-blog.cta heading="Add windows to your clean" text="Choose how many windows and door panels when you book, and see your total straight away." />

<h2 class="text-2xl md:text-[28px] font-extrabold text-navy tracking-tight mt-12 mb-4">Signs your windows need attention now</h2>
<x-blog.checklist :items="[
    'A hazy film that a normal wipe-down doesn\'t shift — early salt etching, best treated before it sets further',
    'Tracks gritty enough that windows stick or drag when you open them',
    'Visible white spotting on the glass after rain or sprinkler overspray',
    'Frames and sills with a chalky, crusted residue near the coast-facing side of the house',
    'It\'s been over 6 weeks since the last proper clean on a coastal-facing property',
]" />

<h2 class="text-2xl md:text-[28px] font-extrabold text-navy tracking-tight mt-12 mb-4">Working out your price</h2>
<p class="text-muted text-[15.5px] leading-[1.85] mb-5">
    Count your windows and the glass panels in any folding/stacking or sliding doors, then multiply: {price:addon.windows} per window and {price:addon.sliding-door-panels} per door panel. When you book a clean online, add them under the extras, enter how many you have, and the total updates as you go. For a windows-only job, request a quote with the same counts. Jobs that need rope access or scaffolding are quoted separately.
</p>

<x-blog.faq :items="[
    ['q' => 'How is window cleaning priced?', 'a' => '{price:addon.windows} per window, cleaned inside and out, and {price:addon.sliding-door-panels} per glass panel for folding/stacking doors and sliding doors. For example, 12 windows and a 4-panel sliding door comes to {price:12*addon.windows + 4*addon.sliding-door-panels}. Add them as extras when you book a clean online, or request a quote for a windows-only job.'],
    ['q' => 'Do you clean upper-floor windows safely?', 'a' => 'Yes, accessible upper floors are cleaned with an extension pole system from the ground or an internal-access point. For properties needing rope access or scaffolding, we\'ll quote that separately with the right safety equipment.'],
    ['q' => 'Can you get rid of salt residue and hard water marks?', 'a' => 'Yes — salt residue from sea air is one of the most common issues we treat in Bloubergstrand, Big Bay and Table View, along with hard water marks and built-up grime in window tracks.'],
    ['q' => 'Do you clean window frames and tracks too, or just the glass?', 'a' => 'Both. Tracks are cleared of sand and grit before we wash the glass, and frames and sills are wiped down as standard — a clean pane in a gritty track doesn\'t actually solve the problem.'],
]" />

<p class="text-muted text-[15.5px] leading-[1.85]">
    See full pricing on our <a href="{{ route('services.show', 'window-cleaning') }}" class="text-navy font-semibold underline">Window Cleaning</a> page, or check our <a href="{{ route('areas.show', 'bloubergstrand') }}" class="text-navy font-semibold underline">Bloubergstrand</a> area page if you're dealing with the same southeaster and sand further along the coast.
</p>
