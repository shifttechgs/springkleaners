{{-- The instant quote + booking logic, shared by every layout that books (hero card, mobile app sheet), so prices,
     availability, slot rules, tracking and photo consent can't drift apart. Data comes from App\Support\QuoteFlow.
     Registered before Alpine starts (Alpine loads deferred; this runs while the page is parsed). --}}
@once
@push('scripts')
<script>
document.addEventListener('alpine:init', function () {
    Alpine.data('quoteFlow', function (cfg) {
        return {
            cfg: cfg,
            steps: cfg.steps,
            stepNames: cfg.stepNames,
            step: 1, dir: 1,
            done: false, submitting: false, serverError: '',
            suburbs: cfg.suburbs, popularSuburbs: cfg.popularSuburbs,
            suburbQuery: '', filteredSuburbs: [], showSuggestions: false, selectedSuburb: '', locationStatus: null,
            services: cfg.services, serviceKey: cfg.defaultService,
            propertyType: 'House', bedrooms: 2, bathrooms: 1, extraRooms: 0,
            addonsList: cfg.addons || [], selectedAddons: [], addonQty: {},
            date: '', slot: '',
            slotLabels: cfg.slotLabels, bookableDays: cfg.bookableDays, closedDates: cfg.closedDates || {}, openDates: cfg.openDates || {},
            counts: {}, taken: {}, capacity: 2, loadingDates: false, loadedMonths: [], datePage: 0,
            form: { name: '', phone: '', email: '', address: '', website: '' },
            photoConsent: false,
            errors: {},
            started: false, reached: [1],

            // The component's own element, kept at start-up: steps that move on by themselves (after a short delay,
            // or from a nested scope) can't rely on $root being available.
            init() { this._el = this.$el; },
            rootEl() { return this._el || this.$root; },

            // Analytics (GA4, via the gtag already on every page): quote_start → quote_step → generate_lead, plus
            // drop-outs. Never sends name, phone, email, address or typed text.
            track(name, params = {}) {
                try { if (typeof window.gtag === 'function') window.gtag('event', name, Object.assign({ form_location: this.cfg.location }, params)); } catch (e) {}
            },
            start() { if (this.started) return; this.started = true; this.track('quote_start', { service: this.serviceKey }); },

            get stepKey() { return this.steps[this.step - 1] },
            get stepCount() { return this.steps.length },
            indexOf(key) { return this.steps.indexOf(key) + 1 },

            get service() { return this.services[this.serviceKey] || null },
            // Window Cleaning: no rooms, priced only from the windows and glass door panels, with a minimum call-out.
            get itemPriced() { return !!this.service && this.service.pricing === 'items' },
            get subtotal() {
                const s = this.service; if (!s) return 0;
                if (this.itemPriced) return this.addonsCost;
                return s.base_price
                    + Math.max(0, this.bedrooms - s.included_bedrooms) * s.bedroom_price
                    + Math.max(0, this.bathrooms - s.included_bathrooms) * s.bathroom_price
                    + this.extraRooms * s.extra_room_price
                + this.addonsCost;
            },

            // Add-ons: flat ones are on/off; per-item ones (windows, glass door panels) carry a count. Same pricing
            // and payload as the full booking form, so the quote and invoice match what the client saw here.
            addonOf(key) { return this.addonsList.find(a => a.key === key) },
            // The extras this service offers: a per-item service only takes the per-item ones (windows, door panels).
            get visibleAddons() { return this.itemPriced ? this.addonsList.filter(a => a.unit) : this.addonsList },
            // What's booked and priced: extras chosen before switching to Window Cleaning that it doesn't offer drop out.
            get activeAddons() { return this.selectedAddons.filter(k => this.visibleAddons.some(a => a.key === k)) },
            isOn(key) { return this.selectedAddons.includes(key) },
            qtyOf(key) { return this.addonQty[key] || 1 },
            addonCost(key) { const a = this.addonOf(key); return a ? a.price * (a.unit ? this.qtyOf(key) : 1) : 0 },
            get addonsCost() { return this.activeAddons.reduce((sum, key) => sum + this.addonCost(key), 0) },
            addonPriceLabel(a) { return '+' + this.money(a.price) + (a.unit ? ' / ' + a.unit : '') },
            addonLineLabel(key) { const a = this.addonOf(key); return a ? (a.unit ? a.label + ' × ' + this.qtyOf(key) : a.label) : '' },
            toggleAddon(key) {
                if (this.isOn(key)) { this.selectedAddons = this.selectedAddons.filter(k => k !== key); delete this.addonQty[key]; return; }
                this.selectedAddons.push(key);
                if (this.addonOf(key)?.unit) this.addonQty[key] = this.addonQty[key] || 1;
            },
            setQty(key, q) {
                q = Math.min(200, Math.max(0, parseInt(q, 10) || 0));
                if (q < 1) { this.selectedAddons = this.selectedAddons.filter(k => k !== key); delete this.addonQty[key]; return; }
                this.addonQty[key] = q;
                if (!this.isOn(key)) this.selectedAddons.push(key);
            },
            get addonQuantities() { const out = {}; this.activeAddons.forEach(k => { if (this.addonOf(k)?.unit) out[k] = this.qtyOf(k); }); return out },
            get extrasSummary() { return this.activeAddons.map(k => this.addonLineLabel(k)).join(', ') },
            get total() { const s = this.service; return s ? Math.max(this.subtotal + s.service_fee, s.minimum_price || 0) : 0 },
            // The minimum call-out applies: the windows and panels chosen come to less than it.
            get minimumApplies() { const s = this.service; return !!s && s.minimum_price > 0 && this.subtotal + s.service_fee < s.minimum_price },
            // 5+ bedrooms: no automatic price, we send a custom quote (Booking::CUSTOM_QUOTE_BEDROOMS).
            get customQuote() { return !this.itemPriced && this.bedrooms >= 5 },
            get priceLabel() { return this.customQuote ? 'Custom quote' : this.money(this.total) },
            money(n) { return 'R' + Math.round(n).toLocaleString('en-US') },
            fromPrice(key) { const s = this.services[key]; return s ? this.money(s.pricing === 'items' ? s.minimum_price : s.base_price + s.service_fee) : '' },
            sizeLabel(n, max) { return n >= max ? max + '+' : String(n) },

            // Suburb: typed (with suggestions) or tapped.
            filterSuburbs() {
                this.locationStatus = null; this.selectedSuburb = '';
                const q = this.suburbQuery.trim().toLowerCase();
                if (!q) { this.filteredSuburbs = []; this.showSuggestions = false; return; }
                this.filteredSuburbs = this.suburbs.filter(s => s.toLowerCase().includes(q));
                this.showSuggestions = this.filteredSuburbs.length > 0;
                // Typed in full (any case)? Count it as chosen. If longer names still match (Parklands → Parklands
                // North) the list stays open so those can still be picked.
                const exact = this.suburbs.find(s => s.toLowerCase() === q);
                if (exact) {
                    if (this.filteredSuburbs.length === 1) this.selectSuburb(exact);
                    else { this.selectedSuburb = exact; this.locationStatus = 'valid'; this.errors.suburb = false; }
                }
            },
            suburbBlur() {
                setTimeout(() => {
                    this.showSuggestions = false;
                    if (this.suburbQuery.trim() && this.locationStatus !== 'valid') this.checkLocation();
                }, 150);
            },
            // Chosen on pointerdown, before the field loses focus: on phones the keyboard closing shifts the page and
            // a plain click could land after the list has gone.
            pickSuburb(s) { this.selectSuburb(s); this.$nextTick(() => this.rootEl().querySelector('[data-suburb-input]')?.blur()); },
            selectSuburb(s) { this.selectedSuburb = s; this.suburbQuery = s; this.showSuggestions = false; this.locationStatus = 'valid'; this.errors.suburb = false; },
            checkLocation() {
                this.showSuggestions = false;
                if (!this.suburbQuery.trim()) { this.locationStatus = 'required'; return; }
                const m = this.suburbs.find(s => s.toLowerCase() === this.suburbQuery.trim().toLowerCase());
                if (m) { this.selectSuburb(m); } else { this.locationStatus = 'invalid'; this.track('quote_out_of_area'); }
            },

            // Is the current step complete? Shows its errors if not.
            stepValid() {
                const k = this.stepKey;
                if (k === 'clean' || k === 'where') {
                    if (this.locationStatus !== 'valid') this.checkLocation();
                    if (this.locationStatus !== 'valid') return false;
                }
                if (k === 'clean' || k === 'service') {
                    this.errors.service = !this.service;
                    if (this.errors.service) return false;
                }
                if (k === 'extras' && this.itemPriced) {
                    this.errors.extras = !this.activeAddons.length;
                    if (this.errors.extras) return false;
                }
                if (k === 'when') {
                    this.errors.when = !this.date || !this.slot;
                    if (this.errors.when) return false;
                }
                return true;
            },
            next() {
                this.serverError = '';
                if (!this.stepValid()) return;
                let n = this.step + 1;
                // Window Cleaning has no rooms to size: straight on to how many windows and panels.
                if (this.steps[n - 1] === 'size' && this.itemPriced) n++;
                // A suburb already chosen (e.g. from the "do we clean in your suburb?" check) doesn't need asking again.
                if (this.steps[n - 1] === 'where' && this.locationStatus === 'valid') n++;
                this.go(n);
            },
            back() {
                if (this.step <= 1) return;
                let n = this.step - 1;
                if (this.steps[n - 1] === 'size' && this.itemPriced && n > 1) n--;
                this.go(n);
            },
            // Tap-first steps (app): choosing the only thing on the step moves on by itself.
            chooseService(key) { this.serviceKey = key; this.errors.service = false; setTimeout(() => this.next(), 180); },
            chooseSuburb(s) { this.selectSuburb(s); setTimeout(() => this.next(), 180); },

            go(n) {
                this.dir = n >= this.step ? 1 : -1;
                this.step = n;
                // Each step counts once per visit, so going Back and forward again doesn't inflate the funnel.
                if (!this.reached.includes(n)) {
                    this.reached.push(n);
                    this.track('quote_step', { step_number: n, step_name: this.stepNames[n - 1], service: this.serviceKey, property_type: this.propertyType, addons: this.activeAddons.length, custom_quote: this.customQuote, value: this.customQuote ? 0 : Math.round(this.total), currency: 'ZAR' });
                }
                if (this.steps[n - 1] === 'when') this.loadDates();
                this.$nextTick(() => {
                    this.keepInView();
                    // No auto-focus on touch screens: focusing a text field would pop the keyboard up unasked.
                    if (!window.matchMedia('(pointer: coarse)').matches) this.$refs['step' + n]?.querySelector('input, button, select')?.focus({ preventScroll: true });
                });
            },
            // Opened from elsewhere on the page (a service tile, a suburb check) with a choice already made.
            openWith(d) {
                if (this.done) this.reset();
                if (this.step !== 1) return;
                if (d.suburb && this.suburbs.includes(d.suburb)) this.selectSuburb(d.suburb);
                if (d.service && this.services[d.service]) {
                    this.serviceKey = d.service; this.errors.service = false;
                    if (this.stepKey === 'service') this.go(this.steps[1] === 'size' && this.itemPriced ? 3 : 2);
                }
            },
            // Back to a fresh first step for another booking; availability is fetched again so the slot just
            // booked shows as taken.
            reset() {
                Object.assign(this, {
                    done: false, step: 1, dir: 1, serverError: '', errors: {},
                    suburbQuery: '', selectedSuburb: '', locationStatus: null, showSuggestions: false,
                    serviceKey: this.cfg.defaultService,
                    propertyType: 'House', bedrooms: 2, bathrooms: 1, extraRooms: 0,
                    selectedAddons: [], addonQty: {},
                    date: '', slot: '', loadedMonths: [], counts: {}, taken: {}, datePage: 0,
                    form: { name: '', phone: '', email: '', address: '', website: '' }, photoConsent: false,
                    started: false, reached: [1],
                });
                this.$nextTick(() => { this.keepInView(); this.$refs.title?.focus({ preventScroll: true }); });
            },
            // After a step change, bring the top of the flow back into view: inside a sheet scroll the sheet, on a
            // phone page keep the card's top clear of the floating navbar.
            keepInView() {
                const sheet = this.rootEl().closest('[data-sheet-scroll]') || this.rootEl().querySelector('[data-sheet-scroll]');
                if (sheet) { sheet.scrollTo({ top: 0, behavior: 'smooth' }); return; }
                if (window.innerWidth >= 1024) return;
                const top = this.rootEl().getBoundingClientRect().top;
                if (top < 88 || top > window.innerHeight * 0.5) window.scrollTo({ top: window.scrollY + top - 96, behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
            },

            // Availability for every month the dates on the current page fall in (first page: this month and next).
            async loadDates() {
                const months = [...new Set(this.dateOptions.map(o => o.iso.slice(0, 7) + '-01'))];
                const todo = months.filter(m => !this.loadedMonths.includes(m));
                if (!todo.length) return;
                this.loadingDates = true;
                try {
                    for (const m of todo) {
                        const json = await (await fetch(this.cfg.availabilityUrl + '?month=' + m)).json();
                        Object.assign(this.counts, json.counts || {});
                        Object.assign(this.taken, json.times || {});
                        Object.assign(this.closedDates, json.closed || {});
                        Object.assign(this.openDates, json.open || {});
                        this.capacity = json.capacity || this.capacity;
                        this.loadedMonths.push(m);
                    }
                } catch (e) {}
                this.loadingDates = false;
            },
            iso(d) { return d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0') },
            // Bookable dates up to about six months ahead, shown 8 at a time ("Later dates" / "Earlier").
            get allDateOptions() {
                const out = [];
                const d = new Date(); d.setHours(0, 0, 0, 0);
                for (let i = 0; i < 183; i++, d.setDate(d.getDate() + 1)) {
                    const iso = this.iso(d);
                    // Weekends, plus any extra days in config/open_dates.php.
                    if (!this.bookableDays.includes(d.getDay()) && !Object.prototype.hasOwnProperty.call(this.openDates, iso)) continue;
                    const used = Math.max(this.counts[iso] || 0, (this.taken[iso] || []).length);
                    // Closed dates (config/closed_dates.php) stay in the list, marked Closed, so nobody wonders where they went.
                    const closed = Object.prototype.hasOwnProperty.call(this.closedDates, iso);
                    out.push({ iso, closed, day: d.toLocaleDateString('en-GB', { weekday: 'short' }), date: d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }), left: closed ? 0 : Math.max(0, this.capacity - used) });
                }
                return out;
            },
            get dateOptions() { return this.allDateOptions.slice(this.datePage * 8, this.datePage * 8 + 8) },
            get datePageCount() { return Math.max(1, Math.ceil(this.allDateOptions.length / 8)) },
            get dateRangeLabel() {
                const o = this.dateOptions; if (!o.length) return '';
                const m = iso => new Date(iso + 'T00:00:00');
                const a = m(o[0].iso), b = m(o[o.length - 1].iso);
                const mon = x => x.toLocaleDateString('en-GB', { month: 'short' });
                if (a.getMonth() === b.getMonth()) return mon(a) + ' ' + a.getFullYear();
                return mon(a) + (a.getFullYear() !== b.getFullYear() ? ' ' + a.getFullYear() : '') + ' – ' + mon(b) + ' ' + b.getFullYear();
            },
            pageDates(dir) {
                const n = Math.min(this.datePageCount - 1, Math.max(0, this.datePage + dir));
                if (n === this.datePage) return;
                this.datePage = n; this.loadDates();
                this.$nextTick(() => this.rootEl().querySelectorAll('[data-date-scroll]').forEach(el => el.scrollTo({ left: 0 })));
            },
            slotTaken(s) { return (this.taken[this.date] || []).includes(s) },
            pickDate(o) { if (o.left < 1) return; this.date = o.iso; if (this.slot && this.slotTaken(this.slot)) this.slot = ''; this.errors.when = false; },
            get whenLabel() {
                if (!this.date) return '';
                return new Date(this.date + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }) + (this.slot ? ', ' + this.slot : '');
            },
            get fullFormLink() {
                const p = new URLSearchParams();
                if (this.serviceKey) p.set('service', this.serviceKey);
                if (this.selectedSuburb) p.set('suburb', this.selectedSuburb);
                return this.cfg.fullFormUrl + (p.toString() ? '?' + p.toString() : '');
            },

            async submit() {
                if (this.submitting) return;
                const f = this.form;
                this.errors = {
                    name: !f.name.trim(),
                    phone: f.phone.replace(/\D/g, '').length < 9,
                    email: !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(f.email.trim()),
                    address: !f.address.trim(),
                };
                if (Object.values(this.errors).some(Boolean)) return;
                this.submitting = true; this.serverError = '';
                try {
                    const res = await fetch(this.cfg.reserveUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content },
                        body: JSON.stringify({
                            service: this.serviceKey, date: this.date, time: this.slot,
                            name: f.name.trim(), phone: f.phone.trim(), email: f.email.trim(), address: f.address.trim(), suburb: this.selectedSuburb,
                            property_type: this.propertyType, photo_consent: this.photoConsent,
                            bedrooms: this.itemPriced ? null : this.sizeLabel(this.bedrooms, 5), bathrooms: this.itemPriced ? null : this.sizeLabel(this.bathrooms, 4), extra_rooms: this.itemPriced ? null : this.sizeLabel(this.extraRooms, 4),
                            addons: this.activeAddons, addon_quantities: this.addonQuantities,
                            booking_type: 'once-off', subtotal: this.customQuote ? null : this.subtotal, total: this.customQuote ? null : this.total,
                            company_website: f.website,
                        }),
                    });
                    const json = await res.json().catch(() => ({}));
                    if (res.ok && json.status === 'ok') {
                        this.done = true;
                        this.track('generate_lead', { service: this.serviceKey, property_type: this.propertyType, addons: this.activeAddons.length, custom_quote: this.customQuote, value: this.customQuote ? 0 : Math.round(this.total), currency: 'ZAR' });
                        this.$nextTick(() => this.keepInView()); return;
                    }
                    this.track('quote_error', { reason: json.status || ('http_' + res.status), step_number: this.step });
                    if (['time_taken', 'full', 'invalid_day', 'closed'].includes(json.status)) {
                        this.loadedMonths = []; await this.loadDates();
                        this.slot = ''; if (json.status !== 'time_taken') this.date = '';
                        this.serverError = json.status === 'time_taken' ? 'That slot was just booked — please pick another.'
                            : (json.status === 'closed' ? (json.message || 'We are closed that day. Please pick another date.') : 'That date just filled up — please pick another.');
                        this.dir = -1; this.step = this.indexOf('when'); this.$nextTick(() => this.keepInView()); return;
                    }
                    this.serverError = json.message || 'Something went wrong — please try again, or WhatsApp us on +27 81 527 4711.';
                } catch (e) {
                    this.track('quote_error', { reason: 'network', step_number: this.step });
                    this.serverError = 'Something went wrong — please try again, or WhatsApp us on +27 81 527 4711.';
                } finally {
                    this.submitting = false;
                }
            },
        };
    });
});
</script>
@endpush
@endonce
