function loadMaps(key, onFailure) {
    return new Promise((resolve) => {
        const script = document.createElement('script');
        const params = new URLSearchParams({
            key,
            libraries: 'places',
            loading: 'async',
            callback: 'initBookingMaps',
        });
        window.initBookingMaps = () => resolve(window.google.maps);
        window.gm_authFailure = () => {
            onFailure();
            resolve(null);
        };
        script.onerror = () => resolve(null);
        script.src = 'https://maps.googleapis.com/maps/api/js?' + params;
        document.head.append(script);
    });
}

export function setupBookingMaps(form) {
    const fields = [form.elements.pickup_location, form.elements.drop_location];
    const distance = form.elements.distance_km;
    const status = document.getElementById('distance-status');
    const originals = fields.map((field) => field.cloneNode());
    let unavailable = false;

    function clearDistance() {
        if (!distance) return;
        distance.value = '';
        distance.readOnly = false;
        if (status) status.textContent = '';
    }

    function restoreInputs() {
        unavailable = true;
        fields.forEach((field, index) => {
            originals[index].value = field.value;
            field.replaceWith(originals[index]);
            fields[index] = originals[index];
        });
    }

    form.addEventListener('input', (event) => {
        if (fields.includes(event.target)) clearDistance();
    });
    form.addEventListener('reset', clearDistance);

    const key = form.dataset.mapsKey;
    if (!key) return async () => {};

    const ready = loadMaps(key, restoreInputs)
        .then((maps) => {
            if (!maps || unavailable) return null;
            for (const field of fields) {
                const autocomplete = new maps.places.Autocomplete(field, { fields: ['place_id'] });
                autocomplete.addListener('place_changed', clearDistance);
            }
            return maps;
        })
        .catch(restoreInputs);

    async function drivingDistance() {
        const maps = await ready;
        if (!maps || unavailable) return null;
        const result = await new maps.DistanceMatrixService().getDistanceMatrix({
            origins: [fields[0].value.trim()],
            destinations: [fields[1].value.trim()],
            travelMode: maps.TravelMode.DRIVING,
            unitSystem: maps.UnitSystem.METRIC,
        });
        const route = result.rows[0]?.elements[0];
        return route?.status === 'OK' ? route.distance.value / 1000 : null;
    }

    return async function calculateDistance() {
        let timer;
        try {
            const timeout = new Promise((resolve) => {
                timer = setTimeout(() => resolve(null), 8000);
            });
            const km = await Promise.race([drivingDistance(), timeout]);
            if (km > 0 && km <= 5000 && distance) {
                distance.value = Math.max(1, km).toFixed(2);
                distance.readOnly = true;
                if (status) status.textContent = 'Driving distance from Google Maps (minimum 1 km).';
                return;
            }
        } catch {
            // Keep manual entry available when Google rejects a route or the site key.
        } finally {
            clearTimeout(timer);
        }
        if (distance) distance.readOnly = false;
        if (status) status.textContent = 'Route unavailable. Enter the one-way distance manually.';
    };
}
