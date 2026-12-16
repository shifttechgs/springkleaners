@extends('layouts.app')
@section('no_app_shell', '1')
@section('no_promo_banner', '1')

@section('title', 'Book Your Clean Online — SpringKleaners Cape Town')
@section('description', 'Book Deep Cleaning, End-of-Tenancy or Post Construction cleaning online in minutes. Instant estimate, transparent pricing, no hidden fees.')

@push('styles')
<style>
    .bk-body { background: #f8f9fc; }

    .fi {
        width: 100%;
        background: #fff;
        border: 1.5px solid #e8eaf0;
        border-radius: 12px;
        padding: 13px 16px;
        color: #081d3a;
        font-size: 14px;
        transition: border-color 0.2s, box-shadow 0.2s;
        letter-spacing: -0.01em;
        appearance: none;
    }
    .fi::placeholder { color: #adb5c4; }
    .fi:focus { outline: none; border-color: #081d3a; box-shadow: 0 0 0 3px rgba(8,29,58,0.07); }
    .fi-error { border-color: #fca5a5 !important; background: #fef9f9; }
    .fl {
        display: block;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        color: #5b6779;
        margin-bottom: 7px;
    }
    .req { color: #f43f5e; }
    .field-err { display: flex; align-items: center; gap: 5px; color: #ef4444; font-size: 12px; font-weight: 600; margin-top: 6px; }
    .fs-label {
        font-size: 11px;
        font-weight: 700;
        letter-spacing: 0.14em;
        text-transform: uppercase;
        color: #5b6779;
    }
    .type-btn {
        flex: 1; padding: 11px 12px; border-radius: 9999px;
        font-size: 13px; font-weight: 600; cursor: pointer;
        transition: all 0.18s; border: 1.5px solid #e8eaf0;
        text-align: center;
    }
    .type-inactive { background: #fff; color: #5b6779; }
    .type-active   { background: #081d3a; color: #fff; border-color: #081d3a; }

    .service-pick {
        padding: 12px 14px; border-radius: 10px; text-align: left;
        border: 1.5px solid #e8eaf0; cursor: pointer; transition: all 0.18s; background: #fff;
    }
    .service-pick-active { background: #081d3a; border-color: #081d3a; }
    .sp-name { font-size: 13.5px; font-weight: 700; color: #081d3a; }
    .service-pick-active .sp-name { color: #fff; }
    .sp-sub { font-size: 11px; color: #5b6779; margin-top: 2px; }
    .service-pick-active .sp-sub { color: rgba(255,255,255,0.6); }

    .pill-btn {
        padding: 9px 14px; border-radius: 999px; font-size: 12.5px; font-weight: 600;
        border: 1.5px solid #e8eaf0; cursor: pointer; transition: all 0.18s; color: #5b6779; background: #fff;
        white-space: nowrap;
    }
    .pill-active { background: #081d3a; color: #fff; border-color: #081d3a; }

    .addon-card {
        border: 1.5px solid #e8eaf0; border-radius: 14px; padding: 14px 16px;
        cursor: pointer; transition: all 0.15s; background: #fff;
    }
    .addon-card:hover { border-color: #c9cedb; }
    .addon-active { border-color: #081d3a; background: #f8f9fc; }

    .cal-cell {
        width: 100%; aspect-ratio: 1; display: flex; align-items: center; justify-content: center;
        border-radius: 10px; font-size: 13px; font-weight: 600; color: #081d3a; cursor: pointer;
        transition: all 0.15s;
    }
    .cal-cell:hover:not(.cal-disabled):not(.cal-selected) { background: #f0f2f7; }
    .cal-disabled { color: #d5d9e2; cursor: not-allowed; }
    .cal-disabled.cal-full { background: #fef2f2; color: #fca5a5; }
    .cal-selected { background: #081d3a; color: #fff; }
    .cal-cell { flex-direction: column; gap: 2px; }
    .cal-pill {
        font-size: 7.5px; font-weight: 700; line-height: 1; letter-spacing: 0.02em; text-transform: uppercase;
        padding: 2px 4px; border-radius: 999px; background: #f0f2f7; color: #5b6779;
    }

    .time-slot {
        padding: 11px 8px; border-radius: 10px; border: 1.5px solid #e8eaf0; text-align: center;
        font-size: 13px; font-weight: 600; color: #081d3a; cursor: pointer; transition: all 0.15s; background: #fff;
    }
    .time-slot:hover { border-color: #c9cedb; }
    .time-selected { background: #081d3a; color: #fff; border-color: #081d3a; }
    .time-taken { background: #f8f9fc; color: #d5d9e2; cursor: not-allowed; }
    .time-taken:hover { border-color: #e8eaf0; }
    .slot-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; text-align: left; padding: 13px 14px; }
    .slot-name { display: block; font-size: 13px; font-weight: 700; }
    .slot-time { display: block; font-size: 12px; font-weight: 600; opacity: .7; margin-top: 2px; }
    .slot-tag { flex-shrink: 0; font-size: 10.5px; font-weight: 700; padding: 3px 8px; border-radius: 999px; background: #ecfdf3; color: #067647; }
    .time-taken .slot-tag { background: #fef2f2; color: #e5484d; }
    .time-selected .slot-tag { background: rgba(255,255,255,.15); color: #fff; }

    .step-dot {
        width: 34px; height: 34px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-size: 13px; font-weight: 800; flex-shrink: 0; transition: all 0.2s;
    }
    .step-dot-done { background: #f6e304; color: #081d3a; }
    .step-dot-current { background: #fff; color: #081d3a; border: 2px solid #f6e304; }
    .step-dot-upcoming { background: rgba(255,255,255,0.1); color: rgba(255,255,255,0.4); }
    .step-line { flex: 1; height: 1px; background: rgba(255,255,255,0.15); max-width: 80px; }
    .step-line-done { background: #f6e304; }

    .summary-row { display: flex; align-items: flex-start; gap: 12px; padding: 16px 0; border-bottom: 1px solid #edf0f5; }
    .summary-icon { width: 38px; height: 38px; border-radius: 10px; background: #f0f2f7; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }

    [x-cloak] { display: none !important; }
</style>
@endpush

@section('content')
<div x-data="{
        step: 1,
        submitted: false,
        services: {{ Illuminate\Support\Js::from($services) }},
        selectedService: {{ Illuminate\Support\Js::from($selectedSlug) }},
        get service() { return this.services[this.selectedService]; },
        // Window Cleaning: no rooms, priced only from the windows and glass door panels, with a minimum call-out.
        get itemPriced() { return !!this.service && this.service.pricing === 'items' },
        fromAmount(svc) { return svc.pricing === 'items' ? svc.minimum_price : svc.base_price + svc.service_fee },
        // The extras this service offers, and the chosen ones it prices (a per-item service only takes per-item ones).
        get visibleAddons() { return this.itemPriced ? this.addonsList.filter(a => a.unit) : this.addonsList },
        get activeAddons() { return this.selectedAddons.filter(k => this.visibleAddons.some(a => a.key === k)) },
        addonsList: {{ Illuminate\Support\Js::from($addons) }},
        suburbs: {{ Illuminate\Support\Js::from(config('served_suburbs')) }},
        suburbQuery: '', filteredSuburbs: [], showSuggestions: false, selectedSuburb: '', locationStatus: null,
        form: {
            name: '', phone: '', email: '', website: '', propertyType: 'House', bedrooms: '2', bathrooms: '1', extraRooms: '0',
            lastCleaned: '', floorTypes: [], pets: false, notes: '', address: '', accessInstructions: '', parking: '',
            photoConsent: false
        },
        floorTypeOptions: ['Carpet', 'Tile', 'Hardwood', 'Laminate', 'Vinyl', 'Epoxy'],
        toggleFloorType(type) {
            if (this.form.floorTypes.includes(type)) { this.form.floorTypes = this.form.floorTypes.filter(t => t !== type); }
            else { this.form.floorTypes.push(type); }
        },
        selectedAddons: [],
        addonQty: {},
        addonOf(key) { return this.addonsList.find(a => a.key === key) },
        isUnitAddon(key) { const a = this.addonOf(key); return !!(a && a.unit); },
        qtyOf(key) { return this.addonQty[key] || 1 },
        addonCost(key) { const a = this.addonOf(key); return a ? a.price * (a.unit ? this.qtyOf(key) : 1) : 0 },
        addonLineLabel(key) { const a = this.addonOf(key); if (!a) return ''; return a.unit ? a.label + ' × ' + this.qtyOf(key) : a.label },
        addonPriceLabel(a) { return '+R' + a.price + (a.unit ? ' / ' + a.unit : '') },
        setQty(key, value) {
            const q = Math.max(0, Math.min(200, parseInt(value, 10) || 0));
            if (q < 1) { this.selectedAddons = this.selectedAddons.filter(k => k !== key); delete this.addonQty[key]; return; }
            this.addonQty[key] = q;
            if (!this.selectedAddons.includes(key)) this.selectedAddons.push(key);
        },
        get unitAddonQuantities() { const out = {}; this.activeAddons.forEach(k => { if (this.isUnitAddon(k)) out[k] = this.qtyOf(k); }); return out },
        bookingType: 'once-off', frequency: 'Weekly',
        calMonth: (new Date()).getMonth(), calYear: (new Date()).getFullYear(),
        selectedDate: null, selectedTime: null,
        timeSlots: {{ \Illuminate\Support\Js::from(\App\Models\Booking::TIME_SLOTS) }},
        availability: {}, bookedTimes: {}, capacity: 2, nextAvailable: null, dateError: '', checkingDate: false,

        init() {
            this.fetchAvailability();
            const params = new URLSearchParams(window.location.search);
            const name = params.get('name');
            const phone = params.get('phone');
            const email = params.get('email');
            const suburb = params.get('suburb');
            if (name) this.form.name = name;
            if (phone) this.form.phone = phone;
            if (email) this.form.email = email;
            if (suburb) {
                const match = this.suburbs.find(s => s.toLowerCase() === suburb.toLowerCase());
                this.selectedSuburb = match || suburb;
                this.suburbQuery = this.selectedSuburb;
                this.locationStatus = 'valid';
            }
        },
        selectService(slug) {
            if (!this.services[slug]) return;
            this.selectedService = slug;
            const url = new URL(window.location.href);
            url.searchParams.set('service', slug);
            window.history.replaceState(null, '', url);
        },
        bedroomMap: {'1':1,'2':2,'3':3,'4':4,'5+':5},
        bathroomMap: {'1':1,'2':2,'3':3,'4+':4},
        roomMap: {'0':0,'1':1,'2':2,'3':3,'4+':4},

        get bedroomCount() { return this.bedroomMap[this.form.bedrooms] ?? 0 },
        get bathroomCount() { return this.bathroomMap[this.form.bathrooms] ?? 0 },
        get extraRoomsCount() { return this.roomMap[this.form.extraRooms] ?? 0 },
        get extraBedroomCost() { return Math.max(0, this.bedroomCount - this.service.included_bedrooms) * this.service.bedroom_price },
        get extraBathroomCost() { return Math.max(0, this.bathroomCount - this.service.included_bathrooms) * this.service.bathroom_price },
        get extraRoomsCost() { return this.extraRoomsCount * this.service.extra_room_price },
        get addonsCost() { return this.activeAddons.reduce((sum, key) => sum + this.addonCost(key), 0) },
        get subtotal() { return this.itemPriced ? this.addonsCost : this.service.base_price + this.extraBedroomCost + this.extraBathroomCost + this.extraRoomsCost + this.addonsCost },
        get total() { return Math.max(this.subtotal + this.service.service_fee, this.service.minimum_price || 0) },
        // The windows and panels chosen come to less than the minimum call-out, so the minimum is charged.
        get minimumTopUp() { return Math.max(0, (this.service.minimum_price || 0) - (this.subtotal + this.service.service_fee)) },
        // 5+ bedrooms: no automatic price, we send a custom quote (Booking::CUSTOM_QUOTE_BEDROOMS).
        get customQuote() { return !this.itemPriced && this.form.bedrooms === '5+' },

        toggleAddon(key) {
            if (this.selectedAddons.includes(key)) { this.selectedAddons = this.selectedAddons.filter(k => k !== key); }
            else { this.selectedAddons.push(key); if (this.isUnitAddon(key)) this.addonQty[key] = this.addonQty[key] || 1; }
        },

        filterSuburbs() {
            if (this.suburbQuery.length < 1) { this.filteredSuburbs = []; this.showSuggestions = false; return; }
            this.filteredSuburbs = this.suburbs.filter(s => s.toLowerCase().includes(this.suburbQuery.toLowerCase()));
            this.showSuggestions = this.filteredSuburbs.length > 0;
            this.locationStatus = null;
        },
        selectSuburb(s) { this.selectedSuburb = s; this.suburbQuery = s; this.showSuggestions = false; this.locationStatus = 'valid'; },
        checkLocation() {
            this.showSuggestions = false;
            if (!this.suburbQuery.trim()) return;
            const m = this.suburbs.find(s => s.toLowerCase() === this.suburbQuery.toLowerCase());
            if (m) { this.selectedSuburb = m; this.locationStatus = 'valid'; } else { this.locationStatus = 'invalid'; }
        },

        get calDays() {
            const days = [];
            const first = new Date(this.calYear, this.calMonth, 1);
            const startDow = (first.getDay() + 6) % 7;
            const daysInMonth = new Date(this.calYear, this.calMonth + 1, 0).getDate();
            for (let i = 0; i < startDow; i++) days.push(null);
            for (let d = 1; d <= daysInMonth; d++) days.push(d);
            return days;
        },
        get calMonthLabel() { return new Date(this.calYear, this.calMonth, 1).toLocaleDateString('en-US', { month: 'long', year: 'numeric' }); },
        isPast(d) {
            if (!d) return false;
            const dt = new Date(this.calYear, this.calMonth, d);
            const today = new Date(); today.setHours(0,0,0,0);
            return dt < today;
        },
        dateISO(date) {
            const y = date.getFullYear();
            const m = String(date.getMonth() + 1).padStart(2, '0');
            const dd = String(date.getDate()).padStart(2, '0');
            return y + '-' + m + '-' + dd;
        },
        dateKey(d) { return this.dateISO(new Date(this.calYear, this.calMonth, d)); },
        bookedCount(d) { return this.availability[this.dateKey(d)] || 0; },
        isFull(d) { return d ? this.bookedCount(d) >= this.capacity : false; },
        bookableDays: {{ \Illuminate\Support\Js::from(\App\Models\Booking::BOOKABLE_DAYS) }},
        // Extra days we're open outside the weekend (config/open_dates.php).
        openDates: {{ \Illuminate\Support\Js::from((object) \App\Models\Booking::openDates()) }},
        isClosedDay(d) { return !!d && !this.bookableDays.includes(new Date(this.calYear, this.calMonth, d).getDay()) && !Object.prototype.hasOwnProperty.call(this.openDates, this.dateKey(d)); },
        // Holidays / days off (config/closed_dates.php), shown as Closed. (No double quotes in here: this is inside x-data.)
        closedDates: {{ \Illuminate\Support\Js::from((object) \App\Models\Booking::closedDates()) }},
        isHoliday(d) { return !!d && Object.prototype.hasOwnProperty.call(this.closedDates, this.dateKey(d)); },
        isSelectable(d) { return !!d && !this.isPast(d) && !this.isClosedDay(d) && !this.isHoliday(d) && !this.isFull(d); },
        isTimeTaken(t) {
            if (!this.selectedDate) return false;
            return (this.bookedTimes[this.dateISO(this.selectedDate)] || []).includes(t);
        },
        isSelected(d) {
            if (!d || !this.selectedDate) return false;
            return this.selectedDate.getFullYear() === this.calYear && this.selectedDate.getMonth() === this.calMonth && this.selectedDate.getDate() === d;
        },
        prevMonth() { this.calMonth--; if (this.calMonth < 0) { this.calMonth = 11; this.calYear--; } this.fetchAvailability(); },
        nextMonth() { this.calMonth++; if (this.calMonth > 11) { this.calMonth = 0; this.calYear++; } this.fetchAvailability(); },
        pickDate(d) {
            if (!d || this.isPast(d)) return;
            if (this.isHoliday(d)) {
                this.dateError = 'We are closed on that day. Please choose another date.';
                return;
            }
            if (this.isClosedDay(d)) {
                this.dateError = 'That date is booked — please choose a Saturday or Sunday.';
                return;
            }
            if (this.isFull(d)) {
                this.dateError = 'That date already has ' + this.bookedCount(d) + '/' + this.capacity + ' clients booked — please choose another date.';
                return;
            }
            this.selectedDate = new Date(this.calYear, this.calMonth, d);
            this.selectedTime = null;
            this.dateError = '';
            this.errors.dateTime = false;
        },
        get selectedDateLabel() { return this.selectedDate ? this.selectedDate.toLocaleDateString('en-US', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }) : ''; },
        get selectedDateBookedCount() { return this.selectedDate ? (this.availability[this.dateISO(this.selectedDate)] || 0) : 0; },

        errors: { name: false, phone: false, email: false, address: false, suburb: false, service: false, addons: false, dateTime: false },

        validateStep1() {
            this.errors.name = !this.form.name.trim();
            this.errors.phone = !this.form.phone.trim();
            this.errors.email = !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(this.form.email.trim());
            this.errors.address = !this.form.address.trim();
            this.errors.service = !this.selectedService || !this.services[this.selectedService];
            if (this.suburbQuery.trim()) { this.checkLocation(); } else { this.locationStatus = null; }
            this.errors.suburb = !this.suburbQuery.trim() || this.locationStatus !== 'valid';
            this.errors.addons = this.itemPriced && !this.activeAddons.length;
            return !this.errors.name && !this.errors.phone && !this.errors.email && !this.errors.address && !this.errors.service && !this.errors.suburb && !this.errors.addons;
        },
        validateStep2() {
            this.errors.dateTime = !this.selectedDate || !this.selectedTime;
            return !this.errors.dateTime;
        },

        goStep(n) { this.step = n; window.scrollTo({ top: 260, behavior: 'smooth' }); },

        async fetchAvailability() {
            const month = this.calYear + '-' + String(this.calMonth + 1).padStart(2, '0') + '-01';
            try {
                const res = await fetch('{{ route('booking.availability') }}?month=' + month);
                const json = await res.json();
                this.availability = json.counts || {};
                this.bookedTimes = json.times || {};
                this.capacity = json.capacity || this.capacity;
                this.nextAvailable = json.next_available || null;
                if (this.selectedTime && this.isTimeTaken(this.selectedTime)) {
                    this.selectedTime = null;
                }
            } catch (e) {}
        },

        get nextAvailableLabel() {
            if (!this.nextAvailable) return '';
            const [y, m, d] = this.nextAvailable.split('-').map(Number);
            return new Date(y, m - 1, d).toLocaleDateString('en-US', { weekday: 'long', day: 'numeric', month: 'long' });
        },
        get isNextAvailableAlreadySelected() {
            return !!(this.selectedDate && this.nextAvailable && this.dateISO(this.selectedDate) === this.nextAvailable);
        },
        goToNextAvailable() {
            if (!this.nextAvailable) return;
            const [y, m, d] = this.nextAvailable.split('-').map(Number);
            this.calYear = y; this.calMonth = m - 1;
            this.selectedDate = new Date(y, m - 1, d);
            this.selectedTime = null;
            this.dateError = '';
            this.errors.dateTime = false;
            this.fetchAvailability();
        },

        submitForm() {
            if (this.checkingDate || !this.selectedDate || !this.selectedTime) return;
            this.checkingDate = true;
            this.dateError = '';

            fetch('{{ route('booking.reserve') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                },
                body: JSON.stringify({
                    service: this.service.slug,
                    date: this.dateISO(this.selectedDate),
                    time: this.selectedTime,
                    name: this.form.name,
                    phone: this.form.phone,
                    email: this.form.email,
                    address: this.form.address,
                    suburb: this.selectedSuburb,
                    property_type: this.form.propertyType,
                    bedrooms: this.form.bedrooms,
                    bathrooms: this.form.bathrooms,
                    extra_rooms: this.form.extraRooms,
                    last_cleaned: this.form.lastCleaned,
                    floor_types: this.form.floorTypes,
                    pets: this.form.pets,
                    notes: this.form.notes,
                    access_instructions: this.form.accessInstructions,
                    parking: this.form.parking,
                    photo_consent: this.form.photoConsent,
                    addons: this.activeAddons,
                    addon_quantities: this.unitAddonQuantities,
                    booking_type: this.bookingType,
                    frequency: this.bookingType === 'recurring' ? this.frequency : null,
                    subtotal: this.customQuote ? null : this.subtotal,
                    total: this.customQuote ? null : this.total,
                    company_website: this.form.website,
                }),
            })
            .then(res => res.json().then(json => ({ ok: res.ok, json })))
            .then(({ ok, json }) => {
                this.checkingDate = false;
                if (!ok || json.status !== 'ok') {
                    if (json.status === 'too_many') {
                        // Rate limited: keep their date and details; nothing about the calendar changed.
                        this.dateError = json.message;
                        return;
                    }
                    if (json.status === 'closed') {
                        this.dateError = json.message || 'We are closed on that day. Please choose another date.';
                        this.selectedDate = null;
                        this.selectedTime = null;
                    } else if (json.status === 'invalid_day') {
                        this.dateError = 'We only take bookings on Saturdays and Sundays — please choose a weekend date.';
                        this.selectedDate = null;
                        this.selectedTime = null;
                    } else if (json.status === 'time_taken') {
                        this.dateError = 'That time slot was just taken — please pick another.';
                        this.selectedTime = null;
                    } else {
                        this.nextAvailable = json.next_available || this.nextAvailable;
                        this.dateError = 'That date just got fully booked — please choose another date below.';
                        this.selectedDate = null;
                        this.selectedTime = null;
                    }
                    this.goStep(2);
                    this.fetchAvailability();
                    return;
                }
                this.submitted = true;
            })
            .catch(() => {
                this.checkingDate = false;
                this.dateError = 'Something went wrong — please try again or WhatsApp us directly.';
            });
        }
     }">

    <div class="bg-[#081d3a] pt-20 pb-8 relative overflow-hidden">
        @include('components.navbar')

        <div class="relative z-10 section-wrap pt-10 pb-2 text-center">
            <p class="text-white/60 text-[11px] font-semibold uppercase tracking-[0.22em] mb-3">Book Online</p>
            <h1 class="text-white text-3xl sm:text-4xl font-extrabold tracking-tight leading-tight mb-8" x-text="service.name">{{ $services[$selectedSlug]['name'] ?? 'Book a clean' }}</h1>
        </div>
    </div>

    <div class="bk-body">

    {{-- Step indicator --}}
    <div class="bg-[#081d3a] pb-8">
        <div class="section-wrap">
            <div class="flex items-center justify-center gap-3 sm:gap-4 max-w-md mx-auto">
                @foreach (['Details', 'Schedule', 'Review'] as $idx => $label)
                    <div class="flex items-center gap-3 sm:gap-4 {{ $idx < 2 ? 'flex-1' : '' }}">
                        <div class="flex flex-col items-center gap-2 flex-shrink-0">
                            <div class="step-dot"
                                 :class="step > {{ $idx }} + 1 ? 'step-dot-done' : (step === {{ $idx }} + 1 ? 'step-dot-current' : 'step-dot-upcoming')">
                                <svg x-show="step > {{ $idx }} + 1" x-cloak class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                <span x-show="step <= {{ $idx }} + 1">{{ $idx + 1 }}</span>
                            </div>
                            <span class="text-[11px] font-semibold" :class="step >= {{ $idx }} + 1 ? 'text-white/80' : 'text-white/60'">{{ $label }}</span>
                        </div>
                        @if ($idx < 2)
                            <div class="step-line" :class="step > {{ $idx }} + 1 ? 'step-line-done' : ''"></div>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="section-wrap py-14 lg:py-16">
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 xl:gap-12 items-start">

            {{-- ══ LEFT: WIZARD ══ --}}
            <div class="lg:col-span-7">

                {{-- Success screen --}}
                <div x-show="submitted" x-cloak
                     x-transition:enter="transition ease-out duration-500"
                     x-transition:enter-start="opacity-0 scale-95"
                     x-transition:enter-end="opacity-100 scale-100"
                     class="bg-white rounded-3xl p-10 sm:p-16 text-center shadow-sm border border-[#edf0f5]">
                    <div class="w-20 h-20 rounded-full bg-[#f6e304] mx-auto mb-7 flex items-center justify-center">
                        <svg class="w-9 h-9 text-[#081d3a]" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <h2 class="text-[#081d3a] text-3xl font-black tracking-tight mb-3">Booking request sent!</h2>
                    <p class="text-[#5b6779] text-[15px] leading-relaxed max-w-sm mx-auto">
                        We've emailed you a confirmation — our team will confirm availability and your final price within a few hours.
                    </p>
                    <div class="mt-8">
                        <a href="/" class="inline-flex items-center gap-2 text-[#081d3a] text-[13.5px] font-semibold hover:text-[#f6e304] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                            </svg>
                            Back to home
                        </a>
                    </div>
                </div>

                <div x-show="!submitted">

                {{-- ── STEP 1: DETAILS ── --}}
                <div x-show="step === 1" class="bg-white rounded-3xl border border-[#edf0f5] shadow-sm p-6 sm:p-8">
                    <h2 class="text-[#081d3a] text-[22px] font-black tracking-tight">Your details</h2>
                    <p class="text-[#5b6779] text-[13.5px] mt-1 mb-7">Tell us about the property and what you need cleaned.</p>

                    <div class="mb-7">
                        <label class="fl">Which service do you need?</label>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            <template x-for="(svc, slug) in services" :key="slug">
                                <button type="button" @click="selectService(slug); errors.service = false"
                                        class="service-pick" :class="selectedService === slug ? 'service-pick-active' : (errors.service ? 'fi-error' : '')">
                                    <span class="sp-name block" x-text="svc.name"></span>
                                    <span class="sp-sub block" x-text="'From R' + fromAmount(svc).toLocaleString()"></span>
                                </button>
                            </template>
                        </div>
                        <p x-show="errors.service" x-cloak class="field-err">
                            <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                            Please choose a service
                        </p>
                    </div>

                    <div class="h-px bg-[#edf0f5] mb-7"></div>

                    <p class="fs-label mb-4">About the clean</p>

                    <div class="mb-5">
                        <label class="fl">Property type</label>
                        <div class="flex gap-2">
                            <button type="button" @click="form.propertyType = 'House'" :class="form.propertyType === 'House' ? 'type-active' : 'type-inactive'" class="type-btn">House</button>
                            <button type="button" @click="form.propertyType = 'Apartment / Flat'" :class="form.propertyType === 'Apartment / Flat' ? 'type-active' : 'type-inactive'" class="type-btn">Apartment / Flat</button>
                            <button type="button" @click="form.propertyType = 'Townhouse'" :class="form.propertyType === 'Townhouse' ? 'type-active' : 'type-inactive'" class="type-btn">Townhouse</button>
                        </div>
                    </div>

                    <div x-show="!itemPriced" class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
                        <div>
                            <label class="fl">Bedrooms</label>
                            <select x-model="form.bedrooms" aria-label="Bedrooms" class="fi cursor-pointer">
                                <option value="1">Studio / 1 Bed</option>
                                <option value="2">2 Bedrooms</option>
                                <option value="3">3 Bedrooms</option>
                                <option value="4">4 Bedrooms</option>
                                <option value="5+">5+ Bedrooms</option>
                            </select>
                            <p x-show="customQuote" x-cloak class="mt-1.5 text-[#081d3a] text-[12px] font-semibold">5+ bedrooms gets a custom quote — we'll send your price.</p>
                        </div>
                        <div>
                            <label class="fl">Bathrooms</label>
                            <select x-model="form.bathrooms" aria-label="Bathrooms" class="fi cursor-pointer">
                                <option value="1">1 Bathroom</option>
                                <option value="2">2 Bathrooms</option>
                                <option value="3">3 Bathrooms</option>
                                <option value="4+">4+ Bathrooms</option>
                            </select>
                        </div>
                        <div>
                            <label class="fl">Extra rooms</label>
                            <select x-model="form.extraRooms" aria-label="Extra rooms" class="fi cursor-pointer">
                                <option value="0">None</option>
                                <option value="1">1 Extra Room</option>
                                <option value="2">2 Extra Rooms</option>
                                <option value="3">3 Extra Rooms</option>
                                <option value="4+">4+ Extra Rooms</option>
                            </select>
                        </div>
                    </div>

                    <div x-show="!itemPriced" class="mb-5">
                        <label class="fl">When was it last professionally cleaned?</label>
                        <div class="flex flex-wrap gap-2">
                            <button type="button" @click="form.lastCleaned = 'Never / unsure'" :class="form.lastCleaned === 'Never / unsure' ? 'pill-active' : ''" class="pill-btn">Never / unsure</button>
                            <button type="button" @click="form.lastCleaned = '6+ months ago'" :class="form.lastCleaned === '6+ months ago' ? 'pill-active' : ''" class="pill-btn">6+ months ago</button>
                            <button type="button" @click="form.lastCleaned = '3-6 months ago'" :class="form.lastCleaned === '3-6 months ago' ? 'pill-active' : ''" class="pill-btn">3–6 months ago</button>
                            <button type="button" @click="form.lastCleaned = '1-3 months ago'" :class="form.lastCleaned === '1-3 months ago' ? 'pill-active' : ''" class="pill-btn">1–3 months ago</button>
                        </div>
                    </div>

                    <div x-show="!itemPriced" class="mb-5">
                        <label class="fl">Main flooring type(s) <span class="normal-case tracking-normal text-[#5b6779]">(select all that apply)</span></label>
                        <div class="flex flex-wrap gap-2">
                            <template x-for="ft in floorTypeOptions" :key="ft">
                                <button type="button" @click="toggleFloorType(ft)" class="pill-btn inline-flex items-center gap-1.5" :class="form.floorTypes.includes(ft) ? 'pill-active' : ''">
                                    <span class="w-3.5 h-3.5 rounded border flex items-center justify-center flex-shrink-0"
                                          :class="form.floorTypes.includes(ft) ? 'bg-white border-white' : 'border-[#c9cedb]'">
                                        <svg x-show="form.floorTypes.includes(ft)" class="w-2.5 h-2.5 text-[#081d3a]" fill="none" stroke="currentColor" stroke-width="3.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </span>
                                    <span x-text="ft"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    <div class="flex items-center justify-between mb-6 bg-[#f8f9fc] rounded-xl px-4 py-3.5">
                        <span class="text-[#081d3a] text-[13.5px] font-semibold">Do you have any pets?</span>
                        <button type="button" @click="form.pets = !form.pets" aria-label="Pets in the home" :aria-pressed="form.pets ? 'true' : 'false'"
                                class="w-11 h-6 rounded-full relative transition-colors flex-shrink-0"
                                :class="form.pets ? 'bg-[#081d3a]' : 'bg-[#dbe0ea]'">
                            <span class="absolute top-0.5 w-5 h-5 bg-white rounded-full shadow transition-all" :class="form.pets ? 'left-[22px]' : 'left-0.5'"></span>
                        </button>
                    </div>

                    <div class="mb-7">
                        <label class="fl">Special instructions <span class="normal-case tracking-normal text-[#5b6779]">(optional)</span></label>
                        <textarea x-model="form.notes" rows="2" placeholder="Any areas to focus on or avoid..." class="fi resize-none"></textarea>
                    </div>

                    <div class="h-px bg-[#edf0f5] mb-7"></div>

                    <p class="fs-label mb-4">Property address</p>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 mb-5">
                        <div>
                            <label class="fl">Full name <span class="req">*</span></label>
                            <input type="text" x-model="form.name" @input="errors.name = false" placeholder="Jane Smith" class="fi" :class="errors.name ? 'fi-error' : ''">
                            <p x-show="errors.name" x-cloak class="field-err">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                Please enter your name
                            </p>
                        </div>
                        <div>
                            <label class="fl">Phone / WhatsApp <span class="req">*</span></label>
                            <input type="tel" x-model="form.phone" @input="errors.phone = false" placeholder="+27 81 000 0000" class="fi" :class="errors.phone ? 'fi-error' : ''">
                            <p x-show="errors.phone" x-cloak class="field-err">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                Please enter a phone number
                            </p>
                        </div>
                        {{-- Honeypot: hidden from people and screen readers; only bots fill it (BookingController::HONEYPOT_FIELD). Its label and id
                             must not look like a website/company field: browsers and password managers autofill those, which silently
                             threw away real bookings. --}}
                        <div class="absolute -left-[9999px] w-px h-px overflow-hidden" aria-hidden="true">
                            <label for="book-hp-field">Leave this empty</label>
                            <input id="book-hp-field" type="text" x-model="form.website" tabindex="-1" autocomplete="off" data-1p-ignore data-lpignore="true" data-bwignore data-form-type="other">
                        </div>
                        <div>
                            <label class="fl">Email <span class="req">*</span></label>
                            <input type="email" x-model="form.email" @input="errors.email = false" placeholder="jane@email.com" class="fi" :class="errors.email ? 'fi-error' : ''">
                            <p x-show="errors.email" x-cloak class="field-err">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                Please enter a valid email
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-5">
                        <div>
                            <label class="fl">Street address <span class="req">*</span></label>
                            <input type="text" x-model="form.address" @input="errors.address = false" placeholder="e.g. 12 Ocean View Drive" class="fi" :class="errors.address ? 'fi-error' : ''">
                            <p x-show="errors.address" x-cloak class="field-err">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                Please enter your street address
                            </p>
                        </div>
                        <div class="relative">
                            <label class="fl">Suburb <span class="req">*</span></label>
                            <input type="text"
                                   x-model="suburbQuery"
                                   @input="filterSuburbs(); errors.suburb = false"
                                   @blur="setTimeout(() => { showSuggestions = false; checkLocation(); errors.suburb = suburbQuery.trim() && locationStatus !== 'valid' }, 300)"
                                   @keydown.enter.prevent="checkLocation(); errors.suburb = suburbQuery.trim() && locationStatus !== 'valid'"
                                   placeholder="e.g. Milnerton, Table View..."
                                   class="fi" :class="errors.suburb ? 'fi-error' : ''">
                            <div x-show="showSuggestions" x-cloak class="absolute left-0 right-0 top-full mt-1 bg-white border border-[#e8eaf0] rounded-xl shadow-lg z-50 max-h-48 overflow-y-auto">
                                <template x-for="s in filteredSuburbs" :key="s">
                                    <div @click="selectSuburb(s)" class="px-4 py-2.5 text-[13.5px] text-[#4a5568] hover:bg-[#f4f6fb] hover:text-[#081d3a] cursor-pointer" x-text="s"></div>
                                </template>
                            </div>
                            <p x-show="errors.suburb && !suburbQuery.trim()" x-cloak class="field-err">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                Please enter your suburb
                            </p>
                            <p x-show="errors.suburb && suburbQuery.trim() && locationStatus === 'invalid'" x-cloak class="field-err">
                                <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                                We don't currently service this suburb — please choose one from the list.
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-8">
                        <div>
                            <label class="fl">Access instructions <span class="normal-case tracking-normal text-[#5b6779]">(optional)</span></label>
                            <input type="text" x-model="form.accessInstructions" placeholder="e.g. Ring bell, use side gate..." class="fi">
                        </div>
                        <div>
                            <label class="fl">Parking <span class="normal-case tracking-normal text-[#5b6779]">(optional)</span></label>
                            <input type="text" x-model="form.parking" placeholder="Street parking, driveway..." class="fi">
                        </div>
                    </div>

                    <div class="h-px bg-[#edf0f5] mb-7"></div>

                    <p class="fs-label mb-1" x-text="itemPriced ? 'Windows & glass doors' : 'Add-on extras'">Add-on extras</p>
                    <p x-show="!itemPriced" class="text-[#5b6779] text-[13px] mb-4">Optional — added to your estimate below.</p>
                    <p x-show="itemPriced" x-cloak class="text-[13px] mb-4" :class="errors.addons ? 'text-rose-600 font-semibold' : 'text-[#5b6779]'">
                        Tick what you need cleaned and say how many. <span x-text="'R' + (service ? service.minimum_price : 0).toLocaleString()"></span> minimum call-out.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 mb-8">
                        <template x-for="addon in visibleAddons" :key="addon.key">
                            <div @click="toggleAddon(addon.key)" class="addon-card" :class="selectedAddons.includes(addon.key) ? 'addon-active' : ''">
                                <div class="flex items-start gap-3">
                                    <div class="w-5 h-5 rounded-md border-2 flex items-center justify-center flex-shrink-0 mt-0.5 transition-colors"
                                         :class="selectedAddons.includes(addon.key) ? 'bg-[#081d3a] border-[#081d3a]' : 'border-[#dbe0ea]'">
                                        <svg x-show="selectedAddons.includes(addon.key)" class="w-3 h-3 text-white" fill="none" stroke="currentColor" stroke-width="3" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
                                    </div>
                                    <div class="flex-1 min-w-0">
                                        <div class="flex items-center justify-between gap-2">
                                            <span class="text-[#081d3a] font-bold text-[13.5px]" x-text="addon.label"></span>
                                            <span class="text-[#081d3a] font-bold text-[13px] flex-shrink-0" x-text="addonPriceLabel(addon)"></span>
                                        </div>
                                        <p class="text-[#5b6779] text-[12px] mt-0.5" x-text="addon.desc"></p>
                                        <div x-show="addon.unit && selectedAddons.includes(addon.key)" x-cloak @click.stop class="flex items-center gap-2 mt-2.5">
                                            <button type="button" @click="setQty(addon.key, qtyOf(addon.key) - 1)" class="w-8 h-8 rounded-lg border border-[#dbe0ea] bg-white text-[#081d3a] font-bold text-[16px] leading-none hover:border-[#081d3a]" :aria-label="'Fewer ' + addon.unit + 's'">−</button>
                                            <input type="number" min="1" max="200" inputmode="numeric" :value="qtyOf(addon.key)" @change="setQty(addon.key, $event.target.value)"
                                                   class="w-14 text-center border border-[#dbe0ea] rounded-lg py-1.5 text-[13px] font-bold text-[#081d3a] focus:outline-none focus:border-[#081d3a]" :aria-label="'Number of ' + addon.unit + 's'">
                                            <button type="button" @click="setQty(addon.key, qtyOf(addon.key) + 1)" class="w-8 h-8 rounded-lg border border-[#dbe0ea] bg-white text-[#081d3a] font-bold text-[16px] leading-none hover:border-[#081d3a]" :aria-label="'More ' + addon.unit + 's'">+</button>
                                            <span class="text-[12px] text-[#5b6779]" x-text="addon.unit + (qtyOf(addon.key) === 1 ? '' : 's') + ' = R' + addonCost(addon.key)"></span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>

                    <p x-show="errors.name || errors.phone || errors.email || errors.address || errors.suburb || errors.service || errors.addons" x-cloak
                       class="flex items-center gap-2 bg-rose-50 text-rose-600 text-[13px] font-semibold rounded-lg px-4 py-3 mb-4">
                        <svg class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m9-.75a9 9 0 11-18 0 9 9 0 0118 0zm-9 3.75h.008v.008H12v-.008z"/></svg>
                        Please fill in the highlighted fields above to continue.
                    </p>

                    <div class="flex items-center justify-between gap-4">
                        <a href="/#services" class="inline-flex items-center gap-2 text-[#5b6779] text-[13.5px] font-semibold hover:text-[#081d3a] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            Back to services
                        </a>
                        <button type="button" @click="if (validateStep1()) goStep(2)"
                                class="inline-flex items-center gap-2 bg-[#f6e304] text-[#081d3a] font-bold px-6 py-3.5 rounded-full hover:bg-yellow-300 active:scale-95 transition-all text-[14px]">
                            Continue
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ── STEP 2: SCHEDULE ── --}}
                <div x-show="step === 2" x-cloak class="bg-white rounded-3xl border border-[#edf0f5] shadow-sm p-6 sm:p-8">
                    <h2 class="text-[#081d3a] text-[22px] font-black tracking-tight">Choose your date &amp; time</h2>
                    <p class="text-[#5b6779] text-[13.5px] mt-1 mb-7">We currently take bookings on Saturdays and Sundays, with two slots per day: 8am–12pm and 1pm–5pm. Pick a weekend date below.</p>

                    <div x-show="nextAvailable && !isNextAvailableAlreadySelected" x-cloak
                         class="flex items-center justify-between gap-3 bg-[#f8f9fc] border border-[#e8eaf0] rounded-xl px-4 py-3 mb-6">
                        <div class="min-w-0">
                            <p class="text-[#081d3a] text-[13px] font-bold">Next available date</p>
                            <p class="text-[#5b6779] text-[12px]" x-text="nextAvailableLabel"></p>
                        </div>
                        <button type="button" @click="goToNextAvailable()" class="flex-shrink-0 bg-[#081d3a] text-white text-[12.5px] font-bold px-4 py-2 rounded-full hover:bg-[#0d2a4a] transition-colors">
                            Select this date
                        </button>
                    </div>

                    <div class="mb-7">
                        <label class="fl">Booking type</label>
                        <div class="flex gap-2 max-w-xs">
                            <button type="button" @click="bookingType = 'once-off'" :class="bookingType === 'once-off' ? 'type-active' : 'type-inactive'" class="type-btn">Once-off</button>
                            <button type="button" @click="bookingType = 'recurring'" :class="bookingType === 'recurring' ? 'type-active' : 'type-inactive'" class="type-btn">Recurring</button>
                        </div>
                        <div x-show="bookingType === 'recurring'" x-cloak class="flex gap-2 mt-3">
                            <template x-for="freq in ['Weekly','Bi-weekly','Monthly']" :key="freq">
                                <button type="button" @click="frequency = freq" :class="frequency === freq ? 'pill-active' : ''" class="pill-btn" x-text="freq"></button>
                            </template>
                        </div>
                    </div>

                    <label class="fl">Date &amp; time <span class="req">*</span></label>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-5">
                        <div class="border rounded-2xl p-4" :class="errors.dateTime ? 'fi-error' : 'border-[#edf0f5]'">
                            <div class="flex items-center justify-between mb-4">
                                <button type="button" @click="prevMonth()" class="w-8 h-8 rounded-lg hover:bg-[#f4f6fb] flex items-center justify-center text-[#5b6779]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                                </button>
                                <span class="text-[#081d3a] font-bold text-[13.5px]" x-text="calMonthLabel"></span>
                                <button type="button" @click="nextMonth()" class="w-8 h-8 rounded-lg hover:bg-[#f4f6fb] flex items-center justify-center text-[#5b6779]">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                                </button>
                            </div>
                            <div class="grid grid-cols-7 gap-1 mb-1">
                                <template x-for="(d, i) in ['M','T','W','T','F','S','S']" :key="i">
                                    <div class="text-center text-[10.5px] font-bold text-[#5b6779] py-1" x-text="d"></div>
                                </template>
                            </div>
                            <div class="grid grid-cols-7 gap-1">
                                <template x-for="(d, i) in calDays" :key="i">
                                    <div>
                                        <div x-show="d" @click="pickDate(d)" class="cal-cell"
                                             :class="{
                                                'cal-disabled': d && !isSelectable(d) && !isSelected(d),
                                                'cal-full': d && !isPast(d) && isFull(d),
                                                'cal-selected': isSelected(d)
                                             }"
                                             :title="d && !isPast(d) && isHoliday(d) ? 'Closed' : (d && !isPast(d) && isClosedDay(d) ? 'Booked' : (d && !isPast(d) && isFull(d) ? 'Fully booked' : ''))">
                                            <span x-text="d"></span>
                                            <span x-show="d && !isPast(d) && isHoliday(d)" class="cal-pill">Closed</span>
                                            <span x-show="d && !isPast(d) && isClosedDay(d) && !isHoliday(d)" class="cal-pill">Booked</span>
                                        </div>
                                    </div>
                                </template>
                            </div>
                            <div class="flex items-center gap-4 mt-3 pt-3 border-t border-[#f0f2f7]">
                                <span class="flex items-center gap-1.5 text-[11px] text-[#5b6779]"><span class="w-2.5 h-2.5 rounded-full bg-[#081d3a] inline-block"></span> Selected</span>
                                <span class="flex items-center gap-1.5 text-[11px] text-[#5b6779]"><span class="w-2.5 h-2.5 rounded-full bg-[#fef2f2] border border-[#fca5a5] inline-block"></span> Fully booked</span>
                            </div>
                        </div>

                        <div>
                            <p class="fl mb-3">Pick a time</p>
                            <div x-show="!selectedDate" class="text-[#5b6779] text-[13px] bg-[#f8f9fc] rounded-xl p-5 text-center">Choose a date first.</div>
                            <div x-show="selectedDate" x-cloak>
                                <p class="text-[#5b6779] text-[11.5px] font-semibold mb-2" x-text="(capacity - selectedDateBookedCount > 0 ? (capacity - selectedDateBookedCount) : 0) + ' of ' + capacity + ' slots available on ' + selectedDateLabel"></p>
                                <div class="grid grid-cols-1 gap-2">
                                    <template x-for="(t, i) in timeSlots" :key="t">
                                        <div @click="if (!isTimeTaken(t)) { selectedTime = t; errors.dateTime = false; }"
                                             class="time-slot slot-row" :class="isTimeTaken(t) ? 'time-taken' : (selectedTime === t ? 'time-selected' : '')"
                                             :title="isTimeTaken(t) ? 'Already booked' : ''">
                                            <span>
                                                <span class="slot-name" x-text="i === 0 ? 'Morning' : 'Afternoon'"></span>
                                                <span class="slot-time" x-text="t"></span>
                                            </span>
                                            <span class="slot-tag" x-text="isTimeTaken(t) ? 'Booked' : (selectedTime === t ? 'Selected' : 'Available')"></span>
                                        </div>
                                    </template>
                                </div>
                            </div>
                            <p class="text-[#5b6779] text-[12px] mt-4">Each job is a 4-hour slot. One booking per slot, so your time is reserved for you only.</p>
                        </div>
                    </div>

                    <p x-show="dateError" x-cloak x-text="dateError" class="text-rose-500 text-[12.5px] font-semibold mt-5 bg-rose-50 rounded-lg px-4 py-3"></p>
                    <p x-show="errors.dateTime && !dateError" x-cloak class="field-err mt-5 bg-rose-50 rounded-lg px-4 py-3">
                        <svg class="w-3.5 h-3.5 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd"/></svg>
                        Please select an available date and a time.
                    </p>

                    <div class="flex items-center justify-between gap-4 mt-8">
                        <button type="button" @click="goStep(1)" class="inline-flex items-center gap-2 text-[#5b6779] text-[13.5px] font-semibold hover:text-[#081d3a] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            Back
                        </button>
                        <button type="button" @click="if (validateStep2()) goStep(3)"
                                class="inline-flex items-center gap-2 bg-[#f6e304] text-[#081d3a] font-bold px-6 py-3.5 rounded-full hover:bg-yellow-300 active:scale-95 transition-all text-[14px]">
                            Continue
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 8l4 4m0 0l-4 4m4-4H3"/></svg>
                        </button>
                    </div>
                </div>

                {{-- ── STEP 3: REVIEW ── --}}
                <div x-show="step === 3" x-cloak class="bg-white rounded-3xl border border-[#edf0f5] shadow-sm p-6 sm:p-8">
                    <h2 class="text-[#081d3a] text-[22px] font-black tracking-tight">Review your booking</h2>
                    <p class="text-[#5b6779] text-[13.5px] mt-1 mb-7">Everything look right? You can still make changes before you send it.</p>

                    <div class="space-y-4 mb-7">

                        <div class="border border-[#edf0f5] rounded-2xl p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="fs-label">Location</span>
                                <button type="button" @click="goStep(1)" class="text-[#081d3a] text-[12.5px] font-bold hover:text-[#f6e304] transition-colors">Edit</button>
                            </div>
                            <p class="text-[#081d3a] font-semibold text-[14px]" x-text="form.address"></p>
                            <p class="text-[#5b6779] text-[13px]" x-text="selectedSuburb + ', Cape Town'"></p>
                        </div>

                        <div class="border border-[#edf0f5] rounded-2xl p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="fs-label">Clean details</span>
                                <button type="button" @click="goStep(1)" class="text-[#081d3a] text-[12.5px] font-bold hover:text-[#f6e304] transition-colors">Edit</button>
                            </div>
                            <div class="grid grid-cols-2 gap-y-2 text-[13.5px]">
                                <span class="text-[#5b6779]">Property type</span><span class="text-[#081d3a] font-semibold" x-text="form.propertyType"></span>
                                <template x-if="!itemPriced">
                                    <div class="contents">
                                        <span class="text-[#5b6779]">Bedrooms</span><span class="text-[#081d3a] font-semibold" x-text="form.bedrooms"></span>
                                        <span class="text-[#5b6779]">Bathrooms</span><span class="text-[#081d3a] font-semibold" x-text="form.bathrooms"></span>
                                        <span class="text-[#5b6779]">Flooring</span><span class="text-[#081d3a] font-semibold" x-text="form.floorTypes.length ? form.floorTypes.join(', ') : 'Not specified'"></span>
                                    </div>
                                </template>
                                <span class="text-[#5b6779]">Pets on premises</span><span class="text-[#081d3a] font-semibold" x-text="form.pets ? 'Yes' : 'No'"></span>
                                <span class="text-[#5b6779]">Before &amp; after photos</span><span class="text-[#081d3a] font-semibold" x-text="form.photoConsent ? 'Yes' : 'No'"></span>
                            </div>
                        </div>

                        <div class="border border-[#edf0f5] rounded-2xl p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="fs-label">Schedule</span>
                                <button type="button" @click="goStep(2)" class="text-[#081d3a] text-[12.5px] font-bold hover:text-[#f6e304] transition-colors">Edit</button>
                            </div>
                            <p class="text-[#081d3a] font-semibold text-[14px]" x-text="selectedDateLabel"></p>
                            <p class="text-[#5b6779] text-[13px]" x-text="selectedTime + ' · ' + (bookingType === 'recurring' ? ('Recurring — ' + frequency) : 'Once-off')"></p>
                        </div>

                        <div class="border border-[#edf0f5] rounded-2xl p-5">
                            <div class="flex items-center justify-between mb-3">
                                <span class="fs-label" x-text="itemPriced ? 'Windows & glass doors' : 'Add-ons'">Add-ons</span>
                                <button type="button" @click="goStep(1)" class="text-[#081d3a] text-[12.5px] font-bold hover:text-[#f6e304] transition-colors">Edit</button>
                            </div>
                            <p x-show="activeAddons.length === 0" class="text-[#5b6779] text-[13.5px]">No add-ons selected.</p>
                            <ul x-show="activeAddons.length > 0" class="space-y-1.5">
                                <template x-for="key in activeAddons" :key="key">
                                    <li class="flex items-center justify-between text-[13.5px]">
                                        <span class="text-[#081d3a]" x-text="addonLineLabel(key)"></span>
                                        <span class="text-[#081d3a] font-semibold" x-text="'+R' + addonCost(key)"></span>
                                    </li>
                                </template>
                            </ul>
                        </div>

                        <x-photo-consent model="form.photoConsent" id="book-photo-consent" class="rounded-2xl border-[#edf0f5] p-5" />

                    </div>

                    {{-- Errors that keep the visitor on this step (rate limit, network); date problems send them back to step 2 --}}
                    <p x-show="dateError" x-cloak x-text="dateError" role="alert" class="text-rose-500 text-[12.5px] font-semibold mb-5 bg-rose-50 rounded-lg px-4 py-3"></p>

                    <div class="flex items-center justify-between gap-4">
                        <button type="button" @click="goStep(2)" class="inline-flex items-center gap-2 text-[#5b6779] text-[13.5px] font-semibold hover:text-[#081d3a] transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10 19l-7-7m0 0l7-7m-7 7h18"/></svg>
                            Back
                        </button>
                        <button type="button" @click="submitForm()" :disabled="checkingDate"
                                class="inline-flex items-center gap-2 bg-[#f6e304] text-[#081d3a] font-bold px-6 py-3.5 rounded-full hover:bg-yellow-300 active:scale-95 transition-all text-[14px] shadow-lg disabled:opacity-60 disabled:cursor-wait">
                            <svg x-show="!checkingDate" class="w-4 h-4 flex-shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h4m3 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <span x-text="checkingDate ? 'Checking availability…' : (customQuote ? 'Request My Custom Quote' : 'Get My Instant Quote')"></span>
                        </button>
                    </div>
                </div>

                </div>
            </div>

            {{-- ══ RIGHT: STICKY SUMMARY ══ --}}
            <div class="lg:col-span-5">
                <div class="lg:sticky lg:top-28 bg-white rounded-3xl border border-[#edf0f5] shadow-sm p-6 sm:p-7">

                    <div class="flex items-center gap-3 pb-5 border-b border-[#edf0f5]">
                        <div class="w-11 h-11 rounded-xl bg-[#081d3a] flex items-center justify-center flex-shrink-0">
                            <svg x-show="service.icon === 'deep'" class="w-5 h-5 text-[#f6e304]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/></svg>
                            <svg x-show="service.icon === 'eot'" class="w-5 h-5 text-[#f6e304]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h12m0 0l-4-4m4 4l-4 4m0 6H4m0 0l4 4m-4-4l4-4"/></svg>
                            <svg x-show="service.icon === 'construction'" class="w-5 h-5 text-[#f6e304]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                            <svg x-show="service.icon === 'window'" class="w-5 h-5 text-[#f6e304]" fill="none" stroke="currentColor" viewBox="0 0 24 24"><rect x="4" y="3" width="16" height="18" rx="1.5" stroke-width="1.8"/><path stroke-linecap="round" stroke-width="1.8" d="M12 3v18M4 12h16"/></svg>
                        </div>
                        <div>
                            <p class="text-[#081d3a] font-black text-[16px] tracking-tight" x-text="service.name"></p>
                            <p class="text-[#5b6779] text-[12px]" x-text="'Est. ' + service.avg_hours + ' hrs'"></p>
                        </div>
                    </div>

                    <div x-show="step >= 1 && form.address" x-cloak class="summary-row">
                        <div class="summary-icon">
                            <svg class="w-4 h-4 text-[#5b6779]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="fs-label mb-1">Location</p>
                            <p class="text-[#081d3a] font-semibold text-[13.5px] truncate" x-text="form.address"></p>
                            <p class="text-[#5b6779] text-[12.5px]" x-text="selectedSuburb"></p>
                        </div>
                    </div>

                    <div x-show="selectedDate" x-cloak class="summary-row">
                        <div class="summary-icon">
                            <svg class="w-4 h-4 text-[#5b6779]" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        </div>
                        <div class="min-w-0">
                            <p class="fs-label mb-1">Date &amp; time</p>
                            <p class="text-[#081d3a] font-semibold text-[13.5px]" x-text="selectedDateLabel"></p>
                            <p class="text-[#5b6779] text-[12.5px]" x-text="selectedTime"></p>
                        </div>
                    </div>

                    <div x-show="customQuote" x-cloak class="mt-5 bg-[#f8f9fc] rounded-2xl p-5">
                        <p class="text-[#081d3a] font-black text-[15px]">Custom quote</p>
                        <p class="text-[#5b6779] text-[12.5px] mt-1.5 leading-relaxed">Homes with 5 or more bedrooms get a custom quote. Send your request with your date and we'll come back with your price for sign-off. Nothing is confirmed until you approve it.</p>
                    </div>

                    <div x-show="!customQuote" class="pt-5">
                        <p class="fs-label mb-3">Price breakdown</p>
                        <div class="space-y-2 text-[13.5px]">
                            <div x-show="!itemPriced" class="flex items-center justify-between">
                                <span class="text-[#5b6779]" x-text="service.name + ' (base)'"></span>
                                <span class="text-[#081d3a] font-semibold" x-text="'R' + service.base_price.toLocaleString()"></span>
                            </div>
                            <div class="flex items-center justify-between" x-show="extraBedroomCost > 0" x-cloak>
                                <span class="text-[#5b6779]" x-text="bedroomCount + ' bedrooms'"></span>
                                <span class="text-[#081d3a] font-semibold" x-text="'R' + extraBedroomCost.toLocaleString()"></span>
                            </div>
                            <div class="flex items-center justify-between" x-show="extraBathroomCost > 0" x-cloak>
                                <span class="text-[#5b6779]" x-text="bathroomCount + ' bathrooms'"></span>
                                <span class="text-[#081d3a] font-semibold" x-text="'R' + extraBathroomCost.toLocaleString()"></span>
                            </div>
                            <div class="flex items-center justify-between" x-show="extraRoomsCost > 0" x-cloak>
                                <span class="text-[#5b6779]" x-text="extraRoomsCount + ' extra room(s)'"></span>
                                <span class="text-[#081d3a] font-semibold" x-text="'R' + extraRoomsCost.toLocaleString()"></span>
                            </div>
                            <template x-for="key in activeAddons" :key="key">
                                <div class="flex items-center justify-between">
                                    <span class="text-[#5b6779]" x-text="addonLineLabel(key)"></span>
                                    <span class="text-[#081d3a] font-semibold" x-text="'R' + addonCost(key)"></span>
                                </div>
                            </template>
                            <div x-show="itemPriced && !activeAddons.length" x-cloak class="text-[#5b6779]">Add your windows and glass doors to see your price.</div>
                            <div class="flex items-center justify-between" x-show="minimumTopUp > 0" x-cloak>
                                <span class="text-[#5b6779]">Minimum call-out top-up</span>
                                <span class="text-[#081d3a] font-semibold" x-text="'R' + minimumTopUp.toLocaleString()"></span>
                            </div>
                            <div x-show="service.service_fee > 0" class="flex items-center justify-between">
                                <span class="text-[#5b6779]">Service fee</span>
                                <span class="text-[#081d3a] font-semibold" x-text="'R' + service.service_fee"></span>
                            </div>
                        </div>
                    </div>

                    <div x-show="!customQuote" class="mt-5 bg-[#f8f9fc] rounded-2xl p-5">
                        <div class="flex items-center justify-between">
                            <span class="text-[#081d3a] font-black text-[15px]">Estimated total</span>
                            <span class="text-[#081d3a] font-black text-[26px] tracking-tight" x-text="'R' + total.toLocaleString()"></span>
                        </div>
                        <p class="text-[#5b6779] text-[11.5px] mt-2 leading-relaxed">
                            This is an estimate only. Prices may be adjusted after a quick property check — never without your sign-off, and never a surprise.
                        </p>
                    </div>

                    <div class="grid grid-cols-3 gap-2 mt-5">
                        <div class="text-center">
                            <div class="w-9 h-9 rounded-lg bg-emerald-50 flex items-center justify-center mx-auto mb-1.5">
                                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                            </div>
                            <p class="text-[#081d3a] text-[10.5px] font-bold leading-tight">Vetted<br>cleaners</p>
                        </div>
                        <div class="text-center">
                            <div class="w-9 h-9 rounded-lg bg-blue-50 flex items-center justify-center mx-auto mb-1.5">
                                <svg class="w-4 h-4 text-blue-600" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 7h6m-6 4h6m-7 8h8a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            </div>
                            <p class="text-[#081d3a] text-[10.5px] font-bold leading-tight">Transparent<br>pricing</p>
                        </div>
                        <div class="text-center">
                            <div class="w-9 h-9 rounded-lg bg-amber-50 flex items-center justify-center mx-auto mb-1.5">
                                <svg class="w-4 h-4 text-amber-500" fill="currentColor" viewBox="0 0 20 20"><path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.951.69h4.914c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.196-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118L2.575 9.101c-.783-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/></svg>
                            </div>
                            <p class="text-[#081d3a] text-[10.5px] font-bold leading-tight">Satisfaction<br>guarantee</p>
                        </div>
                    </div>

                </div>
            </div>

        </div>
    </div>
    </div>
</div>

@include('components.footer')
@endsection
