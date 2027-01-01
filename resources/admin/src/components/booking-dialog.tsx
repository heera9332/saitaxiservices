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
import { Input } from '@/components/ui/input';
import { Select, SelectTrigger, SelectValue, SelectContent, SelectItem } from '@/components/ui/select';
import type { Booking } from '@/types';

export type BookingEdit = { booking: Booking; field: 'status' | 'driver' };

type BookingDialogProps = BookingEdit & {
    pending: boolean;
    error?: string;
    onClose: () => void;
    onSave: (changes: object) => Promise<boolean>;
};

export function BookingDialog({ booking, field, pending, error, onClose, onSave }: BookingDialogProps) {
    const editingStatus = field === 'status';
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
                        {booking.booking_no} · {booking.name}
                    </DialogDescription>
                </DialogHeader>
                <form
                    className="grid gap-4"
                    onSubmit={async (event) => {
                        event.preventDefault();
                        const changes = Object.fromEntries(new FormData(event.currentTarget));
                        if (await onSave(changes)) onClose();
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
                        <>
                            <label>
                                Driver name
                                <Input
                                    name="driver_name"
                                    maxLength={120}
                                    defaultValue={booking.driver_name ?? ''}
                                    disabled={pending}
                                />
                            </label>
                            <label>
                                Driver phone
                                <Input
                                    type="tel"
                                    name="driver_phone"
                                    maxLength={30}
                                    defaultValue={booking.driver_phone ?? ''}
                                    disabled={pending}
                                />
                            </label>
                        </>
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
