import { setupBookingMaps } from './booking-maps.js';

const MODE_KEY = 'sai-taxi-website-mode';

function formatCurrency(value) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);
}

function escapeHtml(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;');
}

function indiaTime() {
    return new Intl.DateTimeFormat('sv-SE', {
        timeZone: 'Asia/Kolkata',
        dateStyle: 'short',
        timeStyle: 'short',
    })
        .format(new Date())
        .replace(' ', 'T');
}

function setupSchedule() {
    const pickup = document.getElementById('pickup_at');
    const returnAt = document.getElementById('return_at');
    pickup.min = indiaTime();

    function syncReturn() {
        returnAt.min = pickup.value || pickup.min;
        returnAt.setCustomValidity(
            returnAt.value && returnAt.value <= pickup.value ? 'Return must be after pickup.' : '',
        );
    }

    pickup.addEventListener('input', syncReturn);
    returnAt.addEventListener('input', syncReturn);
    syncReturn();
}

function setupThemeToggle() {
    const button = document.getElementById('theme-toggle');
    button?.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        try {
            localStorage.setItem(MODE_KEY, isDark ? 'dark' : 'light');
        } catch {
            // Ignore storage quota errors
        }
    });
}

function setTripType(tripType) {
    const hidden = document.getElementById('trip_type');
    if (hidden) {
        hidden.value = tripType;
    }

    document.querySelectorAll('[data-trip-tab]').forEach((tab) => {
        const active = tab.getAttribute('data-trip-tab') === tripType;
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
        if (active) {
            document.getElementById('trip-panel').setAttribute('aria-labelledby', tab.id);
        }
    });

    for (const [wrapper, input, visible] of [
        ['return-wrap', 'return_at', tripType === 'round_trip'],
        ['duration-wrap', 'duration_hours', tripType === 'local'],
    ]) {
        document.getElementById(wrapper).classList.toggle('hidden', !visible);
        document.getElementById(input).disabled = !visible;
    }
}

function setupMobileMenu() {
    const toggle = document.getElementById('mobile-menu-toggle');
    const menu = document.getElementById('mobile-nav');
    if (!toggle || !menu) return;

    toggle.addEventListener('click', () => {
        const isOpen = !menu.classList.toggle('hidden');
        toggle.setAttribute('aria-expanded', String(isOpen));
    });

    menu.querySelectorAll('a').forEach((link) => {
        link.addEventListener('click', () => {
            menu.classList.add('hidden');
            toggle.setAttribute('aria-expanded', 'false');
        });
    });
}

function setupFormControls() {
    const tabs = document.querySelectorAll('[data-trip-tab]');
    tabs.forEach((tab, index) => {
        tab.addEventListener('click', () => setTripType(tab.dataset.tripTab));
        tab.addEventListener('keydown', (event) => {
            const target = {
                ArrowLeft: (index + tabs.length - 1) % tabs.length,
                ArrowRight: (index + 1) % tabs.length,
                Home: 0,
                End: tabs.length - 1,
            }[event.key];
            if (target === undefined) return;
            event.preventDefault();
            tabs[target].focus();
            setTripType(tabs[target].dataset.tripTab);
        });
    });

    document.querySelectorAll('[data-select-car]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const carInput = document.getElementById('car_id');
            const carId = btn.getAttribute('data-select-car');
            if (carInput && carId) {
                carInput.value = carId;
                document.getElementById('book')?.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    document.querySelectorAll('[data-prefill-trip]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tripType = btn.getAttribute('data-prefill-trip');
            if (tripType) {
                setTripType(tripType);
            }
            const from = btn.getAttribute('data-prefill-from');
            const to = btn.getAttribute('data-prefill-to');
            const pickupInput = document.getElementById('pickup_location');
            const dropInput = document.getElementById('drop_location');
            if (from && pickupInput) pickupInput.value = from;
            if (to && dropInput) dropInput.value = to;
            document.getElementById('book')?.scrollIntoView({ behavior: 'smooth' });
            pickupInput?.focus({ preventScroll: true });
        });
    });
}

function showFeedback(el, type, html) {
    el.className = 'rounded-lg border p-3.5 text-sm';
    if (type === 'success') {
        el.classList.add(
            'border-emerald-500/30',
            'bg-emerald-500/10',
            'text-emerald-800',
            'dark:text-emerald-200',
        );
    } else {
        el.classList.add('border-destructive/30', 'bg-destructive/10', 'text-destructive');
    }
    el.innerHTML = html;
    el.classList.remove('hidden');
}

function setupBookingForm() {
    const form = document.getElementById('booking-form');
    const feedback = document.getElementById('booking-feedback');
    const submitBtn = document.getElementById('booking-submit');

    if (!form || !feedback || !submitBtn) {
        return;
    }

    const calculateDistance = setupBookingMaps(form);

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        feedback.classList.add('hidden');
        if (submitBtn.disabled) return;

        const fd = new FormData(form);
        const tripType = String(fd.get('trip_type') || 'round_trip');
        const pickup = String(fd.get('pickup_at') || '');
        if (pickup <= indiaTime()) {
            showFeedback(feedback, 'error', 'Choose a future pickup time.');
            return;
        }

        if (tripType !== 'local') {
            submitBtn.disabled = true;
            submitBtn.textContent = 'Continuing to checkout…';
            try {
                await calculateDistance();
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Continue to Checkout →';
            }
        }

        const params = new URLSearchParams({
            trip_type: tripType,
            pickup_location: String(fd.get('pickup_location') || '').trim(),
            drop_location: String(fd.get('drop_location') || '').trim(),
            pickup_at: pickup,
        });

        const returnAt = String(fd.get('return_at') || '');
        if (tripType === 'round_trip' && returnAt) {
            params.set('return_at', returnAt);
        }
        const durationHours = String(fd.get('duration_hours') || '');
        if (tripType === 'local' && durationHours) {
            params.set('duration_hours', durationHours);
        }
        const distanceKm = String(form.elements.distance_km?.value || '');
        if (tripType !== 'local' && distanceKm) {
            params.set('distance_km', distanceKm);
        }
        const carId = String(form.elements.car_id?.value || '');
        if (carId) {
            params.set('car_id', carId);
        }

        window.location.href = `${form.action}?${params.toString()}`;
    });
}

function setupTrackForm() {
    const form = document.getElementById('track-form');
    const input = document.getElementById('booking_no_input');
    const result = document.getElementById('track-result');
    const submitBtn = document.getElementById('track-submit');

    if (!form || !input || !result || !submitBtn) {
        return;
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const code = input.value.trim().toUpperCase();
        if (!code) {
            return;
        }

        submitBtn.disabled = true;
        submitBtn.textContent = 'Searching...';
        result.classList.add('hidden');

        try {
            const response = await fetch(`/api/public/bookings/${encodeURIComponent(code)}`, {
                headers: { Accept: 'application/json' },
            });

            if (!response.ok) {
                showFeedback(result, 'error', `No booking found for <strong>${escapeHtml(code)}</strong>.`);
                return;
            }

            const { data } = await response.json();
            const driverHtml = data.driver_name
                ? `<div class="mt-4 rounded-lg border border-border bg-background p-3">
                    <p class="text-xs font-medium text-muted-foreground">Assigned Driver</p>
                    <p class="mt-1 font-semibold text-foreground">${escapeHtml(data.driver_name)}</p>
                    <p class="text-xs text-muted-foreground">${escapeHtml(data.driver_phone || '')}</p>
                   </div>`
                : `<p class="mt-4 text-xs text-muted-foreground">Driver details will be updated shortly before pickup.</p>`;

            result.className = 'mt-6 rounded-xl border border-border bg-muted/50 p-5 text-sm';
            result.innerHTML = `
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                    <div>
                        <p class="text-xs text-muted-foreground">Booking Number</p>
                        <p class="font-mono text-base font-bold text-foreground">${escapeHtml(data.booking_no)}</p>
                    </div>
                    <span class="rounded-md bg-primary px-2.5 py-1 text-xs font-semibold capitalize text-primary-foreground">${escapeHtml(data.status)}</span>
                </div>
                <div class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                    <div>
                        <p class="text-xs text-muted-foreground">Pickup</p>
                        <p class="font-medium text-foreground">${escapeHtml(data.pickup_location)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Drop-off</p>
                        <p class="font-medium text-foreground">${escapeHtml(data.drop_location)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Ride Date &amp; Time</p>
                        <p class="font-medium text-foreground">${escapeHtml(data.ride_date || '')} ${escapeHtml(data.ride_time || '')}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Car / Fare</p>
                        <p class="font-medium text-foreground">${escapeHtml(data.vehicle_type || 'Standard')} &bull; ${escapeHtml(formatCurrency(data.fare))}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Trip Type</p>
                        <p class="font-medium capitalize text-foreground">${escapeHtml((data.trip_type || '').replace('_', ' '))}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Payment</p>
                        <p class="font-medium uppercase text-foreground">${escapeHtml(data.payment_method || 'cod')} (${escapeHtml(data.payment_status || 'pending')})</p>
                    </div>
                </div>
                ${driverHtml}
            `;
            result.classList.remove('hidden');
        } catch {
            showFeedback(result, 'error', 'Unable to fetch booking status right now.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Track Ride';
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    setupThemeToggle();
    setupMobileMenu();
    if (document.getElementById('checkout-form') || document.getElementById('retry-razorpay-box')) {
        import('./checkout.js').then(({ setupCheckout }) => setupCheckout());
    }
    if (!document.getElementById('booking-form')) return;

    setupSchedule();
    setTripType('round_trip');
    setupFormControls();
    setupBookingForm();
    setupTrackForm();
});
