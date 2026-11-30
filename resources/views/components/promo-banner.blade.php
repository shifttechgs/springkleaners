{{-- Seasonal strip above the navbar (config/promo_banner.php). Flat brand navy with a hairline, a yellow small-caps
     label and one yellow call to action: quiet, so it reads premium rather than "sale". One fixed height on every
     screen (the copy shortens on phones instead of wrapping), so the page never jumps.

     It sits in the page flow and pushes the page down; the fixed navbar is moved down by the same amount and slides
     back to the top as the strip scrolls away (see the navbar script in layouts/app). Closing it is remembered per
     banner id. --}}
@php($promo = \App\Support\PromoBanner::current())
@if ($promo)
<div id="promoBar" data-promo="{{ $promo['id'] }}"
     class="promo-bar relative border-b border-white/10 bg-[#081d3a] text-white print:hidden {{ $__env->hasSection('promo_banner_desktop_only') ? 'max-lg:hidden' : '' }}">
    <a href="{{ $promo['href'] }}" class="group mx-auto flex h-10 max-w-7xl items-center justify-center gap-3 px-10 text-[12.5px] sm:h-11 sm:px-12 sm:gap-4 sm:text-[13.5px]">
        <span class="hidden text-[10.5px] font-bold uppercase tracking-[0.2em] text-[#f6e304] md:inline">{{ $promo['label'] }}</span>
        <span class="hidden h-3.5 w-px bg-white/20 md:block" aria-hidden="true"></span>
        <span class="truncate font-semibold tracking-tight">
            <span class="sm:hidden">{{ $promo['short'] }}</span>
            <span class="max-sm:hidden">{{ $promo['headline'] }}</span>
        </span>
        <span class="hidden whitespace-nowrap text-white/60 lg:inline">{{ $promo['sub'] }}</span>
        <span class="inline-flex flex-shrink-0 items-center gap-2 whitespace-nowrap font-semibold text-[#f6e304]">
            <span class="promo-cta max-sm:hidden">{{ $promo['cta'] }}</span>
            <span class="flex h-5 w-5 items-center justify-center rounded-full bg-[#f6e304] text-[#081d3a]" aria-hidden="true"><svg class="h-2.5 w-2.5 transition-transform duration-300 group-hover:-translate-y-px group-hover:translate-x-px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"><path d="M7 17L17 7M8 7h9v9"/></svg></span>
        </span>
    </a>
    <button type="button" aria-label="Close this message" data-promo-close
            class="absolute right-2 top-1/2 flex h-8 w-8 -translate-y-1/2 items-center justify-center rounded-full text-white/50 transition-colors hover:bg-white/10 hover:text-white sm:right-4">
        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.25" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
    </button>
</div>
<script>
    // Runs as soon as the strip is parsed, before the first paint: a strip someone already closed never flashes,
    // and the navbar starts below the strip instead of covering it.
    (function () {
        var bar = document.getElementById('promoBar');
        var root = document.documentElement;
        function measure() { root.style.setProperty('--promo-h', (bar.isConnected ? bar.offsetHeight : 0) + 'px'); }
        try { if (localStorage.getItem('promo-closed') === bar.dataset.promo) { bar.remove(); return; } } catch (e) {}
        measure();
        window.addEventListener('resize', measure, { passive: true });
        bar.querySelector('[data-promo-close]').addEventListener('click', function () {
            try { localStorage.setItem('promo-closed', bar.dataset.promo); } catch (e) {}
            bar.remove();
            measure();
            window.dispatchEvent(new Event('scroll'));
        });
    })();
</script>
@endif
