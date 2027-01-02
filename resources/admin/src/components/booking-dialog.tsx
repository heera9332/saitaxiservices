import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogFooter,
    DialogHeader,
    DialogTitle,
    DialogClose,
} from '@/components/ui/dialog';
import { Select, SelectTrigger, SelectValue, SelectContent, SelectItem } from '@/components/ui/select';
import { apiRequest } from '@/lib/api';
import type { Booking, User } from '@/types';

export type BookingEdit = { booking: Booking; field: 'status' | 'driver' };

type DriverOption = Pick<User, 'id' | 'name' | 'email' | 'phone'>;

type BookingDialogProps = BookingEdit & {
    pending: boolean;
    error?: string;
    onClose: () => void;
    onSave: (changes: object) => Promise<boolean>;
};

export function BookingDialog({ booking, field, pending, error, onClose, onSave }: BookingDialogProps) {
    const editingStatus = field === 'status';
    const [selectedDriverId, setSelectedDriverId] = useState(booking.driver_id ? String(booking.driver_id) : 'none');

    const options = useQuery({
        queryKey: ['admin', 'bookings', 'options'],
        enabled: !editingStatus,
        queryFn: ({ signal }) =>
            apiRequest<{ customers: DriverOption[]; drivers: DriverOption[] }>('/admin/bookings/options', { signal }),
    });
    const drivers = options.data?.drivers ?? [];

    return (
        <Dialog
            open
            onOpenChange={(open) => {
                if (!open && !pending) onClose();
            }}
        >
            <DialogContent showCloseButton={!pending}>
                <DialogHeader>
                    <DialogTitle>
                        {editingStatus
                            ? 'Change booking status'
                            : booking.driver_name
                              ? 'Edit driver'
                              : 'Assign driver'}
                    </DialogTitle>
                    <DialogDescription>
                        {booking.booking_no} · {booking.name || 'No customer'}
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-4"
                    onSubmit={async (event) => {
                        event.preventDefault();
                        if (editingStatus) {
                            const changes = Object.fromEntries(new FormData(event.currentTarget));
                            if (await onSave(changes)) onClose();
                            return;
                        }
                        const payload = {
                            driver_id: selectedDriverId !== 'none' ? Number(selectedDriverId) : null,
                        };
                        if (await onSave(payload)) onClose();
                    }}
                >
                    {editingStatus ? (
                        <label>
                            Ride status
                            <Select name="status" defaultValue={booking.status} disabled={pending}>
                                <SelectTrigger className="w-full capitalize" aria-label="Ride status">
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    {['pending', 'confirmed', 'completed', 'cancelled'].map((status) => (
                                        <SelectItem key={status} value={status} className="capitalize">
                                            {status}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </label>
                    ) : (
                        <label className="grid gap-1.5">
                            Driver
                            <Select value={selectedDriverId} onValueChange={setSelectedDriverId} disabled={pending}>
                                <SelectTrigger className="w-full" aria-label="Driver">
                                    <SelectValue placeholder="Select a driver" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="none">Unassigned</SelectItem>
                                    {drivers.map((driver) => (
                                        <SelectItem key={driver.id} value={String(driver.id)}>
                                            {driver.name}
                                            {driver.phone ? ` (${driver.phone})` : ''}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            {!drivers.length && (
                                <span className="text-xs text-muted-foreground">
                                    {options.isPending
                                        ? 'Loading drivers…'
                                        : (options.error?.message ??
                                          'Create a user with role "driver" under Users first.')}
                                </span>
                            )}
                        </label>
                    )}
                    {error && (
                        <p role="alert" className="text-sm text-destructive">
                            {error}
                        </p>
                    )}
                    <DialogFooter>
                        <DialogClose asChild>
                            <Button type="button" variant="outline" disabled={pending}>
                                Cancel
                            </Button>
                        </DialogClose>
                        <Button disabled={pending}>
                            {pending ? 'Saving…' : editingStatus ? 'Save status' : 'Save driver'}
                        </Button>
                    </DialogFooter>
                </form>
            </DialogContent>
        </Dialog>
    );
}
