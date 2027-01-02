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

function updateFareEstimate() {
    const tripType = document.getElementById('trip_type')?.value || 'one_way';
    const carSelect = document.getElementById('car_id');
    const distance = Math.max(parseFloat(document.getElementById('distance_km')?.value || '0') || 0, 0);
    const hours = Math.max(parseFloat(document.getElementById('duration_hours')?.value || '0') || 0, 0);
    const fareEl = document.getElementById('estimated-fare');
    const breakdownEl = document.getElementById('fare-breakdown');

    if (!carSelect || !fareEl || !breakdownEl) {
        return;
    }

    const option = carSelect.options[carSelect.selectedIndex];
    if (!option?.value) {
        fareEl.textContent = formatCurrency(0);
        breakdownEl.textContent = 'Select a car to estimate fare';
        return;
    }

    if (tripType !== 'local' && !distance) {
        fareEl.textContent = '—';
        breakdownEl.textContent = 'Enter the one-way distance to calculate your fare.';
        return;
    }

    const baseFare = parseFloat(option.dataset.baseFare || '300');
    const oneWayRate = parseFloat(option.dataset.oneWay || '16');
    const roundTripRate = parseFloat(option.dataset.roundTrip || '12');
    const hourlyRate = parseFloat(option.dataset.hourly || '250');

    let fare = baseFare;
    let label = '';

    if (tripType === 'round_trip') {
        const totalDist = distance * 2;
        fare = Math.max(baseFare, Math.round(totalDist * roundTripRate));
        label = `${totalDist} km round trip × ${formatCurrency(roundTripRate)}/km (min ${formatCurrency(baseFare)})`;
    } else if (tripType === 'local') {
        const effectiveHours = hours > 0 ? hours : 1;
        fare = Math.max(baseFare, Math.round(effectiveHours * hourlyRate));
        label = `${effectiveHours} hrs × ${formatCurrency(hourlyRate)}/hr (min ${formatCurrency(baseFare)})`;
    } else {
        fare = Math.max(baseFare, Math.round(distance * oneWayRate));
        label = `${distance} km one-way × ${formatCurrency(oneWayRate)}/km (min ${formatCurrency(baseFare)})`;
    }

    fareEl.textContent = formatCurrency(fare);
    breakdownEl.textContent = label;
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
        ['distance-wrap', 'distance_km', tripType !== 'local'],
        ['duration-wrap', 'duration_hours', tripType === 'local'],
    ]) {
        document.getElementById(wrapper).classList.toggle('hidden', !visible);
        document.getElementById(input).disabled = !visible;
    }

    updateFareEstimate();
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

    document.getElementById('car_id')?.addEventListener('change', updateFareEstimate);
    document.getElementById('distance_km')?.addEventListener('input', updateFareEstimate);
    document.getElementById('duration_hours')?.addEventListener('input', updateFareEstimate);

    document.getElementById('disability_status')?.addEventListener('change', (event) => {
        const show = event.target.value === 'Yes';
        document.getElementById('disability-note-wrap')?.classList.toggle('hidden', !show);
    });

    document.querySelectorAll('[data-select-car]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const carSelect = document.getElementById('car_id');
            const carId = btn.getAttribute('data-select-car');
            if (carSelect && carId) {
                carSelect.value = carId;
                carSelect.dispatchEvent(new Event('change', { bubbles: true }));
                document.getElementById('book')?.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    updateFareEstimate();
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
    const review = document.getElementById('trip-review');
    const details = document.getElementById('trip-details');
    const title = document.getElementById('booking-title');
    const edit = document.getElementById('edit-trip');

    function showReview(visible) {
        details.classList.toggle('hidden', visible);
        review.classList.toggle('hidden', !visible);
        review.disabled = !visible;
        title.textContent = visible ? 'Review & Confirm Booking' : 'Book Your Ride';
        document.getElementById('booking-step').textContent = visible ? 'Step 2 of 2' : 'Step 1 of 2';
        submitBtn.textContent = visible ? 'Confirm Booking' : 'Review Booking →';
        title.focus();
        if (visible) updateFareEstimate();
    }

    edit.addEventListener('click', () => {
        feedback.classList.add('hidden');
        showReview(false);
    });

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        feedback.classList.add('hidden');
        if (submitBtn.disabled) return;
        const fd = new FormData(form);
        const tripType = fd.get('trip_type');
        const pickup = fd.get('pickup_at');
        const returnAt = fd.get('return_at');
        if (pickup <= indiaTime()) {
            showReview(false);
            showFeedback(feedback, 'error', 'Choose a future pickup time.');
            return;
        }

        if (review.disabled) {
            if (!document.getElementById('car_id').value) {
                showFeedback(feedback, 'error', 'No cars are currently available online. Please call to book.');
                return;
            }
            if (tripType !== 'local') {
                submitBtn.disabled = true;
                details.disabled = true;
                submitBtn.textContent = 'Calculating distance…';
                try {
                    await calculateDistance();
                } finally {
                    details.disabled = false;
                    submitBtn.disabled = false;
                    submitBtn.textContent = 'Review Booking →';
                }
            }
            const format = (value) =>
                new Date(value + '+05:30').toLocaleString('en-IN', {
                    timeZone: 'Asia/Kolkata',
                    dateStyle: 'medium',
                    timeStyle: 'short',
                }) + ' IST';
            const trip = form.querySelector('[aria-selected="true"]').textContent.trim();
            const extra = returnAt
                ? ' · Return ' + format(returnAt)
                : tripType === 'local'
                  ? ' · ' + fd.get('duration_hours') + ' hours'
                  : '';
            document.getElementById('review-route').textContent =
                fd.get('pickup_location') + ' → ' + fd.get('drop_location');
            document.getElementById('review-schedule').textContent = trip + ' · ' + format(pickup) + extra;
            document.getElementById('review-contact').textContent = [
                fd.get('name'),
                fd.get('phone'),
                fd.get('email'),
            ].join(' · ');
            showReview(true);
            return;
        }
        submitBtn.disabled = true;
        review.disabled = true;
        submitBtn.textContent = 'Submitting…';
        const [rideDate, rideTime] = pickup.split('T');
        const [returnDate, returnTime] = returnAt ? returnAt.split('T') : [null, null];

        const payload = {
            name: String(fd.get('name') || '').trim(),
            phone: String(fd.get('phone') || '').trim(),
            email: String(fd.get('email') || '').trim() || null,
            pickup_location: String(fd.get('pickup_location') || '').trim(),
            drop_location: String(fd.get('drop_location') || '').trim(),
            ride_date: rideDate,
            ride_time: rideTime,
            return_date: returnDate,
            return_time: returnTime,
            car_id: fd.get('car_id') ? Number(fd.get('car_id')) : null,
            trip_type: tripType,
            distance_km: tripType !== 'local' && fd.get('distance_km') ? Number(fd.get('distance_km')) : null,
            duration_hours:
                tripType === 'local' && fd.get('duration_hours') ? Number(fd.get('duration_hours')) : null,
            disability_status: String(fd.get('disability_status') || 'No'),
            disability_note: fd.get('disability_status') === 'Yes' ? fd.get('disability_note') : null,
            payment_method: String(fd.get('payment_method') || 'cod'),
            note: String(fd.get('note') || '').trim() || null,
        };

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const json = await response.json();

            if (!response.ok) {
                const errors = json?.errors ? Object.values(json.errors).flat().join(' ') : null;
                showFeedback(
                    feedback,
                    'error',
                    escapeHtml(errors || json?.message || 'Unable to submit booking.'),
                );
                return;
            }

            const booking = json.data;
            const checkoutUrl = `/checkout?booking=${encodeURIComponent(booking.booking_no)}`;
            showFeedback(
                feedback,
                'success',
                `<strong>Booking request received. Awaiting confirmation.</strong> Your booking number is <code class="rounded bg-background px-1.5 py-0.5 font-mono font-bold text-foreground">${escapeHtml(booking.booking_no)}</code>. Estimated fare: <strong>${escapeHtml(formatCurrency(booking.fare))}</strong>. <a href="${checkoutUrl}" class="mt-2 inline-flex items-center rounded-md bg-primary px-3 py-1.5 text-xs font-semibold text-primary-foreground hover:opacity-90 sm:ml-2 sm:mt-0">Proceed to Checkout &rarr;</a>`,
            );

            const trackInput = document.getElementById('booking_no_input');
            if (trackInput && booking.booking_no) {
                trackInput.value = booking.booking_no;
            }

            form.reset();
            showReview(false);
            setTripType('round_trip');
            document.getElementById('return_at').dispatchEvent(new Event('input'));
            feedback.scrollIntoView({ block: 'center' });
            document.getElementById('disability-note-wrap')?.classList.add('hidden');
        } catch {
            showFeedback(feedback, 'error', 'Network error while creating booking. Please try again.');
        } finally {
            submitBtn.disabled = false;
            if (!review.classList.contains('hidden')) {
                review.disabled = false;
                submitBtn.textContent = 'Confirm Booking';
            }
        }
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
    if (document.getElementById('checkout-form') || document.getElementById('retry-razorpay-box')) {
        import('./checkout.js').then(({ setupCheckout }) => setupCheckout());
    }
    if (!document.getElementById('booking-form')) return;

    setupSchedule();
    setTripType('round_trip');
    setupFormControls();
    import('./booking-selects.tsx').then(({ setupBookingSelects }) => setupBookingSelects());
    setupBookingForm();
    setupTrackForm();
});
