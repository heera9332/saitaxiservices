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

export function setupCheckout() {
    const form = document.getElementById('checkout-form');
    if (form) {
        const feedback = document.getElementById('checkout-feedback');
        const submitBtn = document.getElementById('checkout-submit');

        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            feedback?.classList.add('hidden');
            if (!submitBtn || submitBtn.disabled) return;

            const fd = new FormData(form);
            const payload = {
                booking_no: form.dataset.bookingNo,
                payment_method: String(fd.get('payment_method') || 'cod'),
                customer_note: String(fd.get('customer_note') || '').trim() || null,
                billing: {
                    first_name: String(fd.get('first_name') || '').trim(),
                    last_name: String(fd.get('last_name') || '').trim() || null,
                    email: String(fd.get('email') || '').trim(),
                    phone: String(fd.get('phone') || '').trim(),
                    address_1: String(fd.get('address_1') || '').trim() || null,
                    city: String(fd.get('city') || '').trim() || null,
                    state: String(fd.get('state') || '').trim() || null,
                    postcode: String(fd.get('postcode') || '').trim() || null,
                    country: String(fd.get('country') || 'IN').trim().toUpperCase(),
                },
            };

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
