const MODE_KEY = 'sai-taxi-website-mode';

function formatCurrency(value) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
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

function setDefaultPickupTime() {
    const input = document.getElementById('pickup_at');
    if (!input || input.value) {
        return;
    }

    const now = new Date();
    now.setHours(now.getHours() + 1, 0, 0, 0);
    const local = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
    input.value = local.toISOString().slice(0, 16);
}

function setupThemeToggle() {
    const button = document.getElementById('theme-toggle');
    if (!button) {
        return;
    }

    button.addEventListener('click', () => {
        const isDark = document.documentElement.classList.toggle('dark');
        try {
            localStorage.setItem(MODE_KEY, isDark ? 'dark' : 'light');
        } catch {
            // Ignore storage errors
        }
    });
}

function updateFareEstimate() {
    const vehicleSelect = document.getElementById('vehicle_type_id');
    const distanceInput = document.getElementById('distance_km');
    const fareEl = document.getElementById('estimated-fare');
    const breakdownEl = document.getElementById('fare-breakdown');

    if (!vehicleSelect || !fareEl || !breakdownEl) {
        return;
    }

    const selected = vehicleSelect.options[vehicleSelect.selectedIndex];
    const baseFare = parseFloat(selected?.dataset.baseFare || '0');
    const perKm = parseFloat(selected?.dataset.perKm || '0');
    const distance = Math.max(parseFloat(distanceInput?.value || '0') || 0, 0);

    if (!selected?.value) {
        fareEl.textContent = formatCurrency(0);
        breakdownEl.textContent = 'Select a vehicle type';
        return;
    }

    const total = baseFare + distance * perKm;
    fareEl.textContent = formatCurrency(total);
    breakdownEl.textContent = `${formatCurrency(baseFare)} base + ${distance} km × ${formatCurrency(perKm)}`;
}

function setupVehicleSelectors() {
    const vehicleSelect = document.getElementById('vehicle_type_id');
    const distanceInput = document.getElementById('distance_km');

    vehicleSelect?.addEventListener('change', updateFareEstimate);
    distanceInput?.addEventListener('input', updateFareEstimate);

    document.querySelectorAll('[data-select-vehicle]').forEach((btn) => {
        btn.addEventListener('click', () => {
            const vehicleId = btn.getAttribute('data-select-vehicle');
            if (vehicleSelect && vehicleId) {
                vehicleSelect.value = vehicleId;
                updateFareEstimate();
                document.getElementById('book')?.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    updateFareEstimate();
}

function showFeedback(el, type, html) {
    el.className = 'rounded-lg border p-3.5 text-sm';
    if (type === 'success') {
        el.classList.add('border-emerald-500/30', 'bg-emerald-500/10', 'text-emerald-800', 'dark:text-emerald-200');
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

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        feedback.classList.add('hidden');
        submitBtn.disabled = true;
        submitBtn.textContent = 'Submitting...';

        const formData = new FormData(form);
        const payload = {
            customer_name: String(formData.get('customer_name') || '').trim(),
            customer_phone: String(formData.get('customer_phone') || '').trim(),
            pickup_location: String(formData.get('pickup_location') || '').trim(),
            dropoff_location: String(formData.get('dropoff_location') || '').trim(),
            pickup_at: new Date(String(formData.get('pickup_at'))).toJSON(),
            trip_type: String(formData.get('trip_type') || 'one_way'),
            vehicle_type_id: Number(formData.get('vehicle_type_id')),
            passengers: Number(formData.get('passengers') || 1),
            distance_km: formData.get('distance_km') ? Number(formData.get('distance_km')) : 15,
            notes: String(formData.get('notes') || '').trim() || null,
        };

        try {
            const response = await fetch('/api/public/bookings', {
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
                showFeedback(feedback, 'error', escapeHtml(errors || json?.message || 'Unable to submit booking. Please check your details.'));
                return;
            }

            const booking = json.data;
            showFeedback(
                feedback,
                'success',
                `<strong>Booking request received. Awaiting confirmation.</strong> Your tracking code is <code class="rounded bg-background px-1.5 py-0.5 font-mono font-bold text-foreground">${escapeHtml(booking.booking_code)}</code>. Estimated fare: <strong>${escapeHtml(formatCurrency(booking.estimated_fare))}</strong>.`,
            );

            const trackInput = document.getElementById('booking_code_input');
            if (trackInput && booking.booking_code) {
                trackInput.value = booking.booking_code;
            }

            form.reset();
            setDefaultPickupTime();
            updateFareEstimate();
        } catch {
            showFeedback(feedback, 'error', 'Network error while creating booking. Please try again.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Confirm Booking Request';
        }
    });
}

function setupTrackForm() {
    const form = document.getElementById('track-form');
    const input = document.getElementById('booking_code_input');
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
                showFeedback(result, 'error', `No booking found for code <strong>${escapeHtml(code)}</strong>.`);
                return;
            }

            const { data } = await response.json();
            const pickupLabel = data.pickup_at ? new Date(data.pickup_at).toLocaleString() : 'Scheduled';
            const driverHtml = data.driver
                ? `<div class="mt-4 rounded-lg border border-border bg-background p-3">
                    <p class="text-xs font-medium text-muted-foreground">Assigned Driver</p>
                    <p class="mt-1 font-semibold text-foreground">${escapeHtml(data.driver.name)}</p>
                    <p class="text-xs text-muted-foreground">${escapeHtml(data.driver.vehicle_model || '')} ${escapeHtml(data.driver.vehicle_number || '')}</p>
                   </div>`
                : `<p class="mt-4 text-xs text-muted-foreground">A driver will be assigned shortly before pickup.</p>`;

            result.className = 'mt-6 rounded-xl border border-border bg-muted/50 p-5 text-sm';
            result.innerHTML = `
                <div class="flex flex-wrap items-center justify-between gap-2 border-b border-border pb-3">
                    <div>
                        <p class="text-xs text-muted-foreground">Booking Code</p>
                        <p class="font-mono text-base font-bold text-foreground">${escapeHtml(data.booking_code)}</p>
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
                        <p class="font-medium text-foreground">${escapeHtml(data.dropoff_location)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Pickup Time</p>
                        <p class="font-medium text-foreground">${escapeHtml(pickupLabel)}</p>
                    </div>
                    <div>
                        <p class="text-xs text-muted-foreground">Vehicle / Estimated Fare</p>
                        <p class="font-medium text-foreground">${escapeHtml(data.vehicle_type || 'Standard')} &bull; ${escapeHtml(formatCurrency(data.estimated_fare))}</p>
                    </div>
                </div>
                ${driverHtml}
            `;
            result.classList.remove('hidden');
        } catch {
            showFeedback(result, 'error', 'Unable to fetch booking status right now. Please try again.');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = 'Track Ride';
        }
    });
}

document.addEventListener('DOMContentLoaded', () => {
    setDefaultPickupTime();
    setupThemeToggle();
    setupVehicleSelectors();
    setupBookingForm();
    setupTrackForm();
});
