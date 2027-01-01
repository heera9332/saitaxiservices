import { createRoot } from 'react-dom/client';
import { BookingSelect } from '@/components/booking-select';

export function setupBookingSelects() {
    document.querySelectorAll<HTMLSelectElement>('#trip-review select').forEach((field) => {
        const options = Array.from(field.options, (option) => ({ value: option.value, label: option.text }));
        if (!field.value) return;

        const mount = document.createElement('div');
        field.after(mount);
        field.hidden = true;
        const triggerId = field.id + '-trigger';
        for (const label of Array.from(field.labels)) label.htmlFor = triggerId;

        const root = createRoot(mount);
        function render() {
            root.render(
                <BookingSelect
                    id={triggerId}
                    value={field.value}
                    options={options}
                    onChange={(value) => {
                        field.value = value;
                        field.dispatchEvent(new Event('change', { bubbles: true }));
                    }}
                />,
            );
        }

        field.addEventListener('change', render);
        field.form?.addEventListener('reset', () => queueMicrotask(render));
        render();
    });
}
