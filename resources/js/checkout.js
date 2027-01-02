const RAZORPAY_SCRIPT = 'https://checkout.razorpay.com/v1/checkout.js';

let scriptPromise = null;

function loadRazorpay() {
    if (window.Razorpay) {
        return Promise.resolve();
    }
    if (!scriptPromise) {
        scriptPromise = new Promise((resolve, reject) => {
            const script = document.createElement('script');
            script.src = RAZORPAY_SCRIPT;
            script.async = true;
            script.onload = () => resolve();
            script.onerror = () => {
                scriptPromise = null;
                reject(new Error('Failed to load Razorpay checkout.'));
            };
            document.head.appendChild(script);
        });
    }
    return scriptPromise;
}

function showError(el, message) {
    if (!el) return;
    el.className = 'mt-4 rounded-lg border border-destructive/30 bg-destructive/10 p-3 text-sm text-destructive';
    el.textContent = message;
    el.classList.remove('hidden');
}

async function openRazorpay({ razorpay, orderNumber, orderKey, verifyUrl, failUrl, redirectUrl, feedback }) {
    await loadRazorpay();

    const options = {
        key: razorpay.key_id,
        amount: razorpay.amount,
        currency: razorpay.currency,
        name: razorpay.name || 'Sai Taxi Services',
        description: razorpay.description || `Order ${orderNumber}`,
        order_id: razorpay.order_id,
        prefill: razorpay.prefill || {},
        handler: async (response) => {
            try {
                const verifyRes = await fetch(verifyUrl, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({
                        order_number: orderNumber,
                        order_key: orderKey,
                        razorpay_order_id: response.razorpay_order_id,
                        razorpay_payment_id: response.razorpay_payment_id,
                        razorpay_signature: response.razorpay_signature,
                    }),
                });
                const payload = await verifyRes.json();
                if (!verifyRes.ok) {
                    showError(feedback, payload?.message || 'Payment verification failed.');
                    return;
                }
                window.location.href = payload.redirect_url || redirectUrl;
            } catch {
                showError(feedback, 'Network error while verifying payment. Please refresh your order page.');
            }
        },
        modal: {
            ondismiss: async () => {
                try {
                    await fetch(failUrl, {
                        method: 'POST',
                        headers: {
                            Accept: 'application/json',
                            'Content-Type': 'application/json',
                        },
                        body: JSON.stringify({
                            order_number: orderNumber,
                            order_key: orderKey,
                            reason: 'Payment window closed by customer.',
                        }),
                    });
                } catch {
                    // Ignore network failure during dismissal
                }
                window.location.href = redirectUrl;
            },
        },
    };

    const instance = new window.Razorpay(options);
    instance.on('payment.failed', async (event) => {
        const reason = event?.error?.description || 'Payment failed.';
        try {
            await fetch(failUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_number: orderNumber,
                    order_key: orderKey,
                    reason,
                }),
            });
        } catch {
            // Ignore network error
        }
        showError(feedback, reason);
    });
    instance.open();
}

function formatCurrency(value) {
    return new Intl.NumberFormat('en-IN', {
        style: 'currency',
        currency: 'INR',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);
}

function updateCheckoutFare(form) {
    if (form.dataset.mode !== 'trip') return;

    const tripType = form.dataset.tripType || 'round_trip';
    const carSelect = document.getElementById('car_id');
    const distance = Math.max(parseFloat(document.getElementById('distance_km')?.value || '0') || 0, 0);
    const hours = Math.max(parseFloat(document.getElementById('duration_hours')?.value || '0') || 0, 0);
    const fareEl = document.getElementById('estimated-fare');
    const subtotalEl = document.getElementById('order-subtotal');
    const summarySubtotalEl = document.getElementById('summary-subtotal');
    const breakdownEl = document.getElementById('fare-breakdown');
    const summaryCarEl = document.getElementById('summary-car');

    if (!carSelect || !fareEl || !breakdownEl) return;

    const option = carSelect.options[carSelect.selectedIndex];
    if (!option?.value) {
        fareEl.textContent = formatCurrency(0);
        if (subtotalEl) subtotalEl.textContent = formatCurrency(0);
        if (summarySubtotalEl) summarySubtotalEl.textContent = formatCurrency(0);
        breakdownEl.textContent = 'Select a car to estimate fare';
        return;
    }

    if (summaryCarEl) {
        summaryCarEl.textContent = option.textContent.trim();
    }

    if (tripType !== 'local' && !distance) {
        fareEl.textContent = '—';
        if (subtotalEl) subtotalEl.textContent = '—';
        if (summarySubtotalEl) summarySubtotalEl.textContent = '—';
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

    const formatted = formatCurrency(fare);
    fareEl.textContent = formatted;
    if (subtotalEl) subtotalEl.textContent = formatted;
    if (summarySubtotalEl) summarySubtotalEl.textContent = formatted;
    breakdownEl.textContent = label;
}

export function setupCheckout() {
    const form = document.getElementById('checkout-form');
    if (form) {
        const feedback = document.getElementById('checkout-feedback');
        const submitBtn = document.getElementById('checkout-submit');

        if (form.dataset.mode === 'trip') {
            document.getElementById('car_id')?.addEventListener('change', () => updateCheckoutFare(form));
            document.getElementById('distance_km')?.addEventListener('input', () => updateCheckoutFare(form));
            document.getElementById('duration_hours')?.addEventListener('input', () => updateCheckoutFare(form));
            document.getElementById('disability_status')?.addEventListener('change', (event) => {
                document.getElementById('disability-note-wrap')?.classList.toggle('hidden', event.target.value !== 'Yes');
            });
            updateCheckoutFare(form);
        }

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            feedback?.classList.add('hidden');
            if (!submitBtn || submitBtn.disabled) return;

            const fd = new FormData(form);
            const fullName = String(fd.get('full_name') || '').trim();
            const [firstName, ...rest] = fullName.split(/\s+/);
            const lastName = rest.join(' ') || null;
            const payload = {
                payment_method: String(fd.get('payment_method') || 'cod'),
                customer_note: String(fd.get('customer_note') || '').trim() || null,
                billing: {
                    first_name: firstName || '',
                    last_name: lastName,
                    email: String(fd.get('email') || '').trim(),
                    phone: String(fd.get('phone') || '').trim(),
                    address_1: String(fd.get('address_1') || '').trim() || null,
                    city: String(fd.get('city') || '').trim() || null,
                    state: String(fd.get('state') || '').trim() || null,
                    postcode: String(fd.get('postcode') || '').trim() || null,
                    country: String(fd.get('country') || 'IN').trim().toUpperCase(),
                },
            };

            if (form.dataset.mode === 'trip') {
                const tripType = form.dataset.tripType || 'round_trip';
                payload.trip = {
                    trip_type: tripType,
                    pickup_location: form.dataset.pickupLocation,
                    drop_location: form.dataset.dropLocation,
                    ride_date: form.dataset.rideDate,
                    ride_time: form.dataset.rideTime || null,
                    return_date: tripType === 'round_trip' ? form.dataset.returnDate || null : null,
                    return_time: tripType === 'round_trip' ? form.dataset.returnTime || null : null,
                    distance_km: tripType !== 'local' && fd.get('distance_km') ? Number(fd.get('distance_km')) : null,
                    duration_hours: tripType === 'local' && fd.get('duration_hours') ? Number(fd.get('duration_hours')) : null,
                    car_id: fd.get('car_id') ? Number(fd.get('car_id')) : null,
                    disability_status: String(fd.get('disability_status') || 'No'),
                    disability_note: fd.get('disability_status') === 'Yes' ? String(fd.get('disability_note') || '').trim() || null : null,
                    note: String(fd.get('note') || '').trim() || null,
                };
            } else {
                payload.booking_no = form.dataset.bookingNo;
            }

            submitBtn.disabled = true;
            submitBtn.textContent = 'Placing order…';

            try {
                const res = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify(payload),
                });
                const json = await res.json();

                if (!res.ok) {
                    if (res.status === 409 && json?.redirect_url) {
                        window.location.href = json.redirect_url;
                        return;
                    }
                    const errors = json?.errors ? Object.values(json.errors).flat().join(' ') : null;
                    showError(feedback, errors || json?.message || 'Unable to place order.');
                    return;
                }

                if (json.razorpay) {
                    await openRazorpay({
                        razorpay: json.razorpay,
                        orderNumber: json.data.order_number,
                        orderKey: json.data.order_key,
                        verifyUrl: form.dataset.verifyUrl,
                        failUrl: form.dataset.failUrl,
                        redirectUrl: json.redirect_url,
                        feedback,
                    });
                    return;
                }

                window.location.href = json.redirect_url;
            } catch (error) {
                showError(feedback, error?.message || 'Network error while placing order.');
            } finally {
                submitBtn.disabled = false;
                submitBtn.textContent = 'Place Order';
            }
        });
    }

    const retryBox = document.getElementById('retry-razorpay-box');
    const retryBtn = document.getElementById('retry-razorpay-btn');
    if (retryBox && retryBtn) {
        const feedback = document.getElementById('checkout-feedback');
        retryBtn.addEventListener('click', async () => {
            retryBtn.disabled = true;
            try {
                await openRazorpay({
                    razorpay: {
                        key_id: retryBox.dataset.keyId,
                        order_id: retryBox.dataset.razorpayOrderId,
                        amount: Number(retryBox.dataset.amount),
                        currency: retryBox.dataset.currency,
                        name: retryBox.dataset.name,
                        description: `Order ${retryBox.dataset.orderNumber}`,
                        prefill: {
                            name: retryBox.dataset.customerName || '',
                            email: retryBox.dataset.email || '',
                            contact: retryBox.dataset.phone || '',
                        },
                    },
                    orderNumber: retryBox.dataset.orderNumber,
                    orderKey: retryBox.dataset.orderKey,
                    verifyUrl: retryBox.dataset.verifyUrl,
                    failUrl: retryBox.dataset.failUrl,
                    redirectUrl: window.location.href,
                    feedback,
                });
            } catch (error) {
                showError(feedback, error?.message || 'Unable to launch Razorpay.');
            } finally {
                retryBtn.disabled = false;
            }
        });
    }
}
