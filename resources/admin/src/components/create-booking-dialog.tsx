import { useState, type FormEvent } from 'react';
import { useQuery } from '@tanstack/react-query';
import { BookingSelect } from '@/components/booking-select';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Textarea } from '@/components/ui/textarea';
import { apiRequest } from '@/lib/api';
import type { Car, User } from '@/types';

const trips = [
    { value: 'one_way', label: 'One way' },
    { value: 'round_trip', label: 'Round trip' },
    { value: 'local', label: 'Local' },
];
const payments = [
    { value: 'cod', label: 'Pay to driver (COD)' },
    { value: 'razorpay', label: 'Razorpay' },
];
const assistanceOptions = [
    { value: 'No', label: 'No' },
    { value: 'Yes', label: 'Yes' },
];

type Props = {
    pending: boolean;
    error?: string;
    onClose: () => void;
    onSave: (booking: object) => void;
};

type BookingUserOption = Pick<User, 'id' | 'name' | 'email' | 'phone'>;

type Review = {
    details: Record<string, string | number | null>;
    customer: BookingUserOption;
    driver?: BookingUserOption;
    car: Car;
    fare: number;
};

function formatUserLabel(user: BookingUserOption) {
    const extra = [user.phone, user.email].filter(Boolean).join(' · ');
    return extra ? `${user.name} (${extra})` : user.name;
}

export function CreateBookingDialog({ pending, error, onClose, onSave }: Props) {
    const [customerId, setCustomerId] = useState('');
    const [driverId, setDriverId] = useState('');
    const [trip, setTrip] = useState('one_way');
    const [carId, setCarId] = useState('');
    const [payment, setPayment] = useState('cod');
    const [assistance, setAssistance] = useState('No');
    const [pickup, setPickup] = useState('');
    const [returnAt, setReturnAt] = useState('');
    const invalidReturn = trip === 'round_trip' && !!returnAt && returnAt <= pickup;
    const [review, setReview] = useState<Review | null>(null);

    const fleet = useQuery({
        queryKey: ['admin', 'cars', 'booking-options'],
        queryFn: ({ signal }) => apiRequest<{ cars: Car[] }>('/public/config', { signal }),
    });
    const people = useQuery({
        queryKey: ['admin', 'bookings', 'options'],
        queryFn: ({ signal }) =>
            apiRequest<{ customers: BookingUserOption[]; drivers: BookingUserOption[] }>('/admin/bookings/options', {
                signal,
            }),
    });

    const cars = fleet.data?.cars ?? [];
    const customers = people.data?.customers ?? [];
    const drivers = people.data?.drivers ?? [];
    const car = cars.find((item) => String(item.id) === carId);
    const customer = customers.find((item) => String(item.id) === customerId);
    const driver = drivers.find((item) => String(item.id) === driverId);

    function reviewBooking(event: FormEvent<HTMLFormElement>) {
        event.preventDefault();
        if (!car || !customer || invalidReturn) return;
        const form = event.currentTarget;
        const fields = Object.fromEntries(new FormData(form)) as Record<string, string>;
        const [ride_date, ride_time] = pickup.split('T');
        const [return_date, return_time] = trip === 'round_trip' ? returnAt.split('T') : [];
        const details: Record<string, string | number | null> = {
            ...fields,
            customer_id: Number(customerId),
            driver_id: driver ? driver.id : null,
            ride_date,
            ride_time,
            trip_type: trip,
            car_id: Number(carId),
            payment_method: payment,
            disability_status: assistance,
            ...(return_date ? { return_date, return_time } : {}),
        };
        const distance = Number(fields.distance_km);
        const charge =
            trip === 'local'
                ? Number(fields.duration_hours) * car.hourly_rate
                : trip === 'round_trip'
                  ? 2 * distance * car.round_trip_rate
                  : distance * car.one_way_rate;
        const fare = Math.max(car.base_fare && car.base_fare > 0 ? car.base_fare : 300, Math.round(charge));
        setReview({ details, customer, driver, car, fare });
    }

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !pending) onClose();
            }}
        >
            <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl" showCloseButton={!pending}>
                <DialogHeader>
                    <DialogTitle>{review ? 'Review & Confirm Booking' : 'New booking'}</DialogTitle>
                    <DialogDescription>
                        {review
                            ? 'The ride will be confirmed immediately. Payment will remain pending.'
                            : 'Select a customer, optional driver, and trip details. All times are in IST.'}
                    </DialogDescription>
                </DialogHeader>
                <form hidden={!!review} onSubmit={reviewBooking}>
                    <div className="grid gap-4 sm:grid-cols-2">
                        <label htmlFor="manual-customer" className="min-w-0 sm:col-span-2">
                            Customer
                            <BookingSelect
                                id="manual-customer"
                                options={customers.map((item) => ({
                                    value: String(item.id),
                                    label: formatUserLabel(item),
                                }))}
                                value={customerId}
                                onChange={setCustomerId}
                            />
                        </label>
                        <label htmlFor="manual-driver" className="min-w-0">
                            Assign driver (optional)
                            <BookingSelect
                                id="manual-driver"
                                options={[
                                    { value: '', label: 'Unassigned' },
                                    ...drivers.map((item) => ({
                                        value: String(item.id),
                                        label: formatUserLabel(item),
                                    })),
                                ]}
                                value={driverId}
                                onChange={setDriverId}
                            />
                        </label>
                        <label htmlFor="manual-trip">
                            Trip type
                            <BookingSelect id="manual-trip" options={trips} value={trip} onChange={setTrip} />
                        </label>
                        <label>
                            Pickup location
                            <Input name="pickup_location" required maxLength={255} />
                        </label>
                        <label>
                            Drop location
                            <Input name="drop_location" required maxLength={255} />
                        </label>
                        <label>
                            Pickup date and time
                            <Input
                                type="datetime-local"
                                required
                                value={pickup}
                                onChange={(event) => setPickup(event.target.value)}
                            />
                        </label>
                        {trip === 'round_trip' && (
                            <label>
                                Return date and time
                                <Input
                                    type="datetime-local"
                                    required
                                    min={pickup}
                                    value={returnAt}
                                    onChange={(event) => setReturnAt(event.target.value)}
                                />
                                {invalidReturn && (
                                    <span className="text-destructive">Return must be after pickup.</span>
                                )}
                            </label>
                        )}
                        {trip === 'local' ? (
                            <label>
                                Hours
                                <Input
                                    key="hours"
                                    required
                                    type="number"
                                    name="duration_hours"
                                    min="1"
                                    max="72"
                                    step="0.5"
                                />
                            </label>
                        ) : (
                            <label>
                                One-way distance (km)
                                <Input
                                    key="distance"
                                    required
                                    type="number"
                                    name="distance_km"
                                    min="1"
                                    max="5000"
                                    step="0.01"
                                />
                            </label>
                        )}
                        <label htmlFor="manual-car" className="min-w-0">
                            Car
                            <BookingSelect
                                id="manual-car"
                                options={cars.map((item) => ({
                                    value: String(item.id),
                                    label: item.car_name + ' (' + item.passengers + ' seats)',
                                }))}
                                value={carId}
                                onChange={setCarId}
                            />
                        </label>
                        <label htmlFor="manual-payment">
                            Payment
                            <BookingSelect
                                id="manual-payment"
                                value={payment}
                                onChange={setPayment}
                                options={payments}
                            />
                        </label>
                        <label htmlFor="manual-assistance">
                            Mobility assistance
                            <BookingSelect
                                id="manual-assistance"
                                value={assistance}
                                onChange={setAssistance}
                                options={assistanceOptions}
                            />
                        </label>
                        {assistance === 'Yes' && (
                            <label>
                                Assistance details
                                <Input name="disability_note" maxLength={500} />
                            </label>
                        )}
                        <label className="sm:col-span-2">
                            Notes (optional)
                            <Textarea name="note" maxLength={1000} />
                        </label>
                    </div>
                    {!customers.length && (
                        <p className="mt-3 text-sm text-muted-foreground" role="status">
                            {people.isPending
                                ? 'Loading customers & drivers…'
                                : (people.error?.message ?? 'Create a user with role "customer" under Users first.')}
                        </p>
                    )}
                    {!cars.length && (
                        <p className="mt-2 text-sm text-muted-foreground" role="status">
                            {fleet.isPending
                                ? 'Loading cars…'
                                : (fleet.error?.message ?? 'Activate a car before creating a booking.')}
                        </p>
                    )}
                    <DialogFooter className="mt-4">
                        <Button type="button" variant="outline" onClick={onClose}>
                            Cancel
                        </Button>
                        <Button disabled={!car || !customer || invalidReturn}>Review booking</Button>
                    </DialogFooter>
                </form>
                {review && (
                    <>
                        <dl className="grid gap-3 rounded-lg bg-muted p-4 text-sm wrap-anywhere">
                            {[
                                ['Customer', formatUserLabel(review.customer)],
                                ['Driver', review.driver ? formatUserLabel(review.driver) : 'Unassigned'],
                                ['Route', review.details.pickup_location + ' → ' + review.details.drop_location],
                                ['Pickup', pickup.replace('T', ' ') + ' IST'],
                                ['Return', trip === 'round_trip' ? returnAt.replace('T', ' ') + ' IST' : ''],
                                [
                                    'Trip',
                                    trips.find((item) => item.value === trip)?.label +
                                        ' · ' +
                                        (trip === 'local'
                                            ? review.details.duration_hours + ' hours'
                                            : Number(review.details.distance_km) * (trip === 'round_trip' ? 2 : 1) +
                                              ' km total'),
                                ],
                                ['Car', review.car.car_name],
                                ['Payment', payments.find((item) => item.value === payment)?.label],
                                ['Mobility assistance', String(review.details.disability_note || assistance)],
                                ['Notes', String(review.details.note || '')],
                            ].map(
                                ([label, value]) =>
                                    value && (
                                        <div key={label} className="grid gap-1 sm:grid-cols-[10rem_1fr]">
                                            <dt className="text-muted-foreground">{label}</dt>
                                            <dd>{value}</dd>
                                        </div>
                                    ),
                            )}
                        </dl>
                        <div className="flex justify-between font-semibold">
                            Estimated fare<span>₹{review.fare.toLocaleString('en-IN')}</span>
                        </div>
                        {error && (
                            <p role="alert" className="text-destructive">
                                {error}
                            </p>
                        )}
                        <DialogFooter>
                            <Button variant="outline" disabled={pending} onClick={() => setReview(null)}>
                                Edit details
                            </Button>
                            <Button disabled={pending} onClick={() => onSave(review.details)}>
                                {pending ? 'Saving…' : 'Confirm booking'}
                            </Button>
                        </DialogFooter>
                    </>
                )}
            </DialogContent>
        </Dialog>
    );
}
