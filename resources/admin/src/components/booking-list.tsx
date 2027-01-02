import { useListing } from '@/hooks/use-listing';
import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { DataTable, type Listing } from '@/components/data-table';
import type { ColumnDef } from '@tanstack/react-table';
import { CalendarDays } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { RowActions } from '@/components/row-actions';
import { StatusBadge } from '@/components/status-badge';
import { CreateBookingDialog } from '@/components/create-booking-dialog';
import { BookingDialog, type BookingEdit } from '@/components/booking-dialog';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { apiRequest } from '@/lib/api';
import type { Booking } from '@/types';
import { AdminPage } from '@/components/admin-page';
import { useResource, useAdminMutation } from '@/hooks/use-admin-api';
import { money } from '@/lib/money';
import type { ReactNode } from 'react';

type BookingListProps = {
    recent?: Listing<Booking>;
    title: string;
    loading?: boolean;
    error?: string;
    children?: ReactNode;
};

export function BookingList({ title, recent, loading, error, children }: BookingListProps) {
    const [creatingBooking, setCreatingBooking] = useState(false);
    const [edit, setEdit] = useState<BookingEdit | null>(null);
    const { params, search, pagination, resetPage, tableProps: listingProps } = useListing(recent ? 6 : 20);
    const client = useQueryClient();
    const showRecent = !!recent && !search && pagination.pageIndex === 0 && pagination.pageSize === 6;
    const bookings = useResource<Listing<Booking>>('bookings', params, !showRecent);
    const { mutation, write } = useAdminMutation();
    const bookingResult = showRecent ? recent : bookings.data;
    const createBooking = useMutation({
        mutationFn: (details: object) =>
            apiRequest<{ data: Booking }>('/admin/bookings', { method: 'POST', body: JSON.stringify(details) }),
        onSuccess: async () => {
            listingProps.onSearch('');
            resetPage();
            await Promise.all(
                ['bookings', 'dashboard', 'cars'].map((key) => client.invalidateQueries({ queryKey: ['admin', key] })),
            );
        },
    });
    const bookingColumns: ColumnDef<Booking>[] = [
        {
            header: 'Booking',
            cell: ({ row: { original: booking } }) => (
                <div>
                    <small className="font-mono text-muted-foreground">{booking.booking_no}</small>
                    <div className="font-semibold">{booking.name}</div>
                    {booking.phone}
                </div>
            ),
        },
        {
            header: 'Trip',
            cell: ({ row: { original: booking } }) => (
                <div className="min-w-48 max-w-xs whitespace-normal wrap-anywhere">
                    <strong>
                        {booking.pickup_location} → {booking.drop_location}
                    </strong>
                    <p>
                        {booking.ride_date} {booking.ride_time}
                    </p>
                    <p className="text-muted-foreground">{booking.vehicle_type}</p>
                    {booking.note}
                </div>
            ),
        },
        {
            header: 'Fare / payment',
            cell: ({ row: { original: booking } }) => (
                <div className="flex flex-col items-start gap-1">
                    {money.format(booking.fare)}
                    <StatusBadge status={booking.payment_status} />
                </div>
            ),
        },
        { header: 'Status', cell: ({ row }) => <StatusBadge status={row.original.status} /> },
        { header: 'Driver', cell: ({ row }) => row.original.driver_name || 'Unassigned' },
        {
            header: 'Actions',
            cell: ({ row: { original: booking } }) => (
                <RowActions label={booking.booking_no}>
                    <DropdownMenuItem
                        onSelect={() => {
                            mutation.reset();
                            setEdit({ booking, field: 'status' });
                        }}
                    >
                        Change status
                    </DropdownMenuItem>
                    <DropdownMenuItem
                        onSelect={() => {
                            mutation.reset();
                            setEdit({ booking, field: 'driver' });
                        }}
                    >
                        {booking.driver_name ? 'Edit driver' : 'Assign driver'}
                    </DropdownMenuItem>
                </RowActions>
            ),
        },
    ];

    return (
        <AdminPage
            title={title}
            error={mutation.error?.message || error || bookings.error?.message}
            pending={mutation.isPending}
            loading={loading || bookings.isFetching}
            actions={
                <Button
                    disabled={mutation.isPending || createBooking.isPending}
                    onClick={() => {
                        mutation.reset();
                        createBooking.reset();
                        setCreatingBooking(true);
                    }}
                >
                    <CalendarDays aria-hidden="true" />
                    Add booking
                </Button>
            }
        >
            {createBooking.data && (
                <p role="status" className="mb-4 text-sm">
                    Booking <strong>{createBooking.data.data.booking_no}</strong> confirmed ·{' '}
                    {money.format(createBooking.data.data.fare)}
                </p>
            )}
            {children}
            <DataTable
                {...listingProps}
                loading={loading || bookings.isFetching || listingProps.loading}
                label="bookings"
                placeholder="Customer, phone, booking code or route"
                result={bookingResult}
                columns={bookingColumns}
            />
            {creatingBooking && (
                <CreateBookingDialog
                    pending={createBooking.isPending}
                    error={createBooking.error?.message}
                    onClose={() => setCreatingBooking(false)}
                    onSave={(details) => createBooking.mutate(details, { onSuccess: () => setCreatingBooking(false) })}
                />
            )}
            {edit && (
                <BookingDialog
                    {...edit}
                    pending={mutation.isPending}
                    error={mutation.error?.message}
                    onSave={(changes) => write('bookings/' + edit.booking.id, changes)}
                    onClose={() => {
                        setEdit(null);
                        mutation.reset();
                    }}
                />
            )}
        </AdminPage>
    );
}
