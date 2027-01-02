import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Button } from '@/components/ui/button';
import { Dialog, DialogContent, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { StatusBadge } from '@/components/status-badge';
import { Textarea } from '@/components/ui/textarea';
import { useResource } from '@/hooks/use-admin-api';
import { apiRequest } from '@/lib/api';
import { money } from '@/lib/money';
import type { Order, OrderPaymentStatus, OrderStatus } from '@/types';

const STATUS_OPTIONS: { value: OrderStatus; label: string }[] = [
    { value: 'pending', label: 'Pending payment' },
    { value: 'processing', label: 'Processing' },
    { value: 'on-hold', label: 'On hold' },
    { value: 'completed', label: 'Completed' },
    { value: 'cancelled', label: 'Cancelled' },
    { value: 'refunded', label: 'Refunded' },
    { value: 'failed', label: 'Failed' },
];

const PAYMENT_STATUS_OPTIONS: { value: OrderPaymentStatus; label: string }[] = [
    { value: 'pending', label: 'Pending' },
    { value: 'paid', label: 'Paid' },
    { value: 'failed', label: 'Failed' },
    { value: 'refunded', label: 'Refunded' },
];

export default function OrderDetailDialog({
    orderId,
    onClose,
}: {
    orderId: number | null;
    onClose: () => void;
}) {
    const client = useQueryClient();
    const detail = useResource<{ data: Order }>(`orders/${orderId}`, '', orderId !== null);
    const order = detail.data?.data;

    const [status, setStatus] = useState<OrderStatus | ''>('');
    const [paymentStatus, setPaymentStatus] = useState<OrderPaymentStatus | ''>('');
    const [noteText, setNoteText] = useState('');
    const [isCustomerNote, setIsCustomerNote] = useState(false);

    const refresh = async () => {
        await Promise.all([
            client.invalidateQueries({ queryKey: ['admin', 'orders'] }),
            client.invalidateQueries({ queryKey: ['admin', `orders/${orderId}`] }),
            client.invalidateQueries({ queryKey: ['admin', 'bookings'] }),
            client.invalidateQueries({ queryKey: ['admin', 'dashboard'] }),
        ]);
    };

    const updateOrder = useMutation({
        mutationFn: (body: { status: OrderStatus; payment_status: OrderPaymentStatus }) =>
            apiRequest<{ data: Order }>(`/admin/orders/${orderId}`, {
                method: 'PATCH',
                body: JSON.stringify(body),
            }),
        onSuccess: async () => {
            setStatus('');
            setPaymentStatus('');
            await refresh();
        },
    });

    const addNote = useMutation({
        mutationFn: (body: { content: string; is_customer_note: boolean }) =>
            apiRequest(`/admin/orders/${orderId}/notes`, {
                method: 'POST',
                body: JSON.stringify(body),
            }),
        onSuccess: async () => {
            setNoteText('');
            setIsCustomerNote(false);
            await refresh();
        },
    });

    const deleteOrder = useMutation({
        mutationFn: () => apiRequest(`/admin/orders/${orderId}`, { method: 'DELETE' }),
        onSuccess: async () => {
            await refresh();
            onClose();
        },
    });

    const activeStatus = status || order?.status || 'pending';
    const activePaymentStatus = paymentStatus || order?.payment_status || 'pending';

    return (
        <Dialog open={orderId !== null} onOpenChange={(open) => !open && onClose()}>
            <DialogContent className="max-h-[90dvh] w-[calc(100%-1.5rem)] max-w-4xl overflow-x-hidden overflow-y-auto p-4 sm:w-full sm:max-w-4xl sm:p-6">
                <DialogHeader className="pr-8 text-left">
                    <DialogTitle className="flex flex-wrap items-center gap-2 text-base sm:gap-3 sm:text-lg">
                        <span className="font-mono break-all">
                            {order ? `Order ${order.order_number}` : 'Order details'}
                        </span>
                        {order && <StatusBadge status={order.status_label} />}
                    </DialogTitle>
                    {order && (
                        <p className="text-xs text-muted-foreground">
                            {order.created_at ? new Date(order.created_at).toLocaleString('en-IN') : ''}
                            {order.booking ? ` · Booking ${order.booking.booking_no}` : ''}
                        </p>
                    )}
                </DialogHeader>

                {detail.isPending && <p className="text-sm text-muted-foreground">Loading order…</p>}
                {(detail.error || updateOrder.error || addNote.error || deleteOrder.error) && (
                    <div className="rounded-md border border-destructive/30 bg-destructive/10 p-3 text-sm text-destructive break-words">
                        {detail.error?.message ||
                            updateOrder.error?.message ||
                            addNote.error?.message ||
                            deleteOrder.error?.message}
                    </div>
                )}

                {order && (
                    <div className="grid min-w-0 gap-4 sm:gap-6">
                        <div className="grid min-w-0 grid-cols-1 gap-3 rounded-lg border bg-muted/30 p-3.5 sm:grid-cols-2 sm:gap-4 sm:p-4 lg:grid-cols-[1fr_1fr_auto]">
                            <label className="grid min-w-0 gap-1 text-xs font-medium">
                                Order status
                                <select
                                    className="h-9 w-full rounded-md border bg-background px-2.5 text-sm font-normal"
                                    value={activeStatus}
                                    onChange={(e) => setStatus(e.target.value as OrderStatus)}
                                >
                                    {STATUS_OPTIONS.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <label className="grid min-w-0 gap-1 text-xs font-medium">
                                Payment status
                                <select
                                    className="h-9 w-full rounded-md border bg-background px-2.5 text-sm font-normal"
                                    value={activePaymentStatus}
                                    onChange={(e) => setPaymentStatus(e.target.value as OrderPaymentStatus)}
                                >
                                    {PAYMENT_STATUS_OPTIONS.map((opt) => (
                                        <option key={opt.value} value={opt.value}>
                                            {opt.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                            <div className="flex flex-col gap-2 sm:col-span-2 sm:flex-row sm:items-end lg:col-span-1">
                                <Button
                                    className="w-full sm:w-auto"
                                    disabled={updateOrder.isPending}
                                    onClick={() =>
                                        updateOrder.mutate({
                                            status: activeStatus,
                                            payment_status: activePaymentStatus,
                                        })
                                    }
                                >
                                    {updateOrder.isPending ? 'Saving…' : 'Update order'}
                                </Button>
                                <Button
                                    className="w-full sm:w-auto"
                                    variant="destructive"
                                    disabled={deleteOrder.isPending}
                                    onClick={() => {
                                        if (window.confirm(`Delete order ${order.order_number}?`)) {
                                            deleteOrder.mutate();
                                        }
                                    }}
                                >
                                    Delete
                                </Button>
                            </div>
                        </div>

                        <div className="grid min-w-0 grid-cols-1 gap-4 md:grid-cols-2">
                            <section className="min-w-0 rounded-lg border p-3.5 text-sm sm:p-4">
                                <h3 className="font-semibold">Billing</h3>
                                {order.billing_address ? (
                                    <div className="mt-2 space-y-1 break-words text-muted-foreground">
                                        <p className="font-medium text-foreground">
                                            {[order.billing_address.first_name, order.billing_address.last_name]
                                                .filter(Boolean)
                                                .join(' ')}
                                        </p>
                                        {order.billing_address.address_1 && <p>{order.billing_address.address_1}</p>}
                                        {(order.billing_address.city ||
                                            order.billing_address.state ||
                                            order.billing_address.postcode) && (
                                            <p>
                                                {[
                                                    order.billing_address.city,
                                                    order.billing_address.state,
                                                    order.billing_address.postcode,
                                                ]
                                                    .filter(Boolean)
                                                    .join(', ')}
                                            </p>
                                        )}
                                        {order.billing_address.email && (
                                            <p className="break-all">{order.billing_address.email}</p>
                                        )}
                                        {order.billing_address.phone && <p>{order.billing_address.phone}</p>}
                                    </div>
                                ) : (
                                    <p className="mt-2 break-all text-muted-foreground">{order.billing_email || '—'}</p>
                                )}
                            </section>

                            <section className="min-w-0 rounded-lg border p-3.5 text-sm sm:p-4">
                                <h3 className="font-semibold">Payment</h3>
                                <dl className="mt-2 space-y-2 text-muted-foreground">
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <dt>Method</dt>
                                        <dd className="font-medium text-foreground">
                                            {order.payment_method_title || order.payment_method || '—'}
                                        </dd>
                                    </div>
                                    <div className="flex flex-wrap items-center justify-between gap-2">
                                        <dt>Status</dt>
                                        <dd>
                                            <StatusBadge status={order.payment_status} />
                                        </dd>
                                    </div>
                                    <div className="flex flex-wrap items-start justify-between gap-2">
                                        <dt>Transaction ID</dt>
                                        <dd className="max-w-full font-mono text-xs break-all text-foreground">
                                            {order.transaction_id || '—'}
                                        </dd>
                                    </div>
                                    <div className="flex flex-wrap items-center justify-between gap-2 border-t pt-2">
                                        <dt className="font-medium text-foreground">Total</dt>
                                        <dd className="text-base font-bold text-foreground">
                                            {money.format(order.total_amount)}
                                        </dd>
                                    </div>
                                </dl>
                            </section>
                        </div>

                        {order.booking && (
                            <section className="min-w-0 rounded-lg border p-3.5 text-sm sm:p-4">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <h3 className="font-semibold">Linked Booking</h3>
                                    <StatusBadge status={order.booking.status} />
                                </div>
                                <dl className="mt-2 grid grid-cols-1 gap-2 text-xs sm:grid-cols-2 sm:text-sm">
                                    <div className="min-w-0">
                                        <dt className="text-xs text-muted-foreground">Booking #</dt>
                                        <dd className="font-mono font-medium">{order.booking.booking_no}</dd>
                                    </div>
                                    <div className="min-w-0">
                                        <dt className="text-xs text-muted-foreground">Trip Type</dt>
                                        <dd className="font-medium capitalize">
                                            {(order.booking.trip_type || '—').replace('_', ' ')}
                                        </dd>
                                    </div>
                                    <div className="min-w-0 sm:col-span-2">
                                        <dt className="text-xs text-muted-foreground">Route</dt>
                                        <dd className="font-medium break-words">
                                            {order.booking.pickup_location} → {order.booking.drop_location}
                                        </dd>
                                    </div>
                                    <div className="min-w-0">
                                        <dt className="text-xs text-muted-foreground">Schedule</dt>
                                        <dd className="font-medium">
                                            {order.booking.ride_date || '—'} {order.booking.ride_time || ''}
                                        </dd>
                                    </div>
                                    <div className="min-w-0">
                                        <dt className="text-xs text-muted-foreground">Vehicle</dt>
                                        <dd className="font-medium break-words">
                                            {order.booking.vehicle_type || '—'}
                                        </dd>
                                    </div>
                                </dl>
                            </section>
                        )}

                        {order.items && order.items.length > 0 && (
                            <section className="min-w-0 rounded-lg border">
                                <div className="border-b px-3.5 py-2.5 text-sm font-semibold sm:px-4 sm:py-3">
                                    Line items
                                </div>
                                <div className="divide-y">
                                    {order.items.map((item) => (
                                        <div
                                            key={item.id}
                                            className="flex flex-col justify-between gap-2 p-3.5 text-sm sm:flex-row sm:items-start sm:gap-4 sm:p-4"
                                        >
                                            <div className="min-w-0 flex-1 space-y-1">
                                                <p className="font-medium break-words">
                                                    {item.item_name} × {item.quantity}
                                                </p>
                                                {item.meta && item.meta.length > 0 && (
                                                    <div className="grid grid-cols-1 gap-x-4 gap-y-1 text-xs text-muted-foreground sm:flex sm:flex-wrap">
                                                        {item.meta.map((entry) => (
                                                            <span key={entry.meta_key} className="break-words">
                                                                <strong className="font-mono">{entry.meta_key}</strong>:{' '}
                                                                {entry.meta_value}
                                                            </span>
                                                        ))}
                                                    </div>
                                                )}
                                            </div>
                                            <span className="shrink-0 font-semibold">{money.format(item.total)}</span>
                                        </div>
                                    ))}
                                </div>
                            </section>
                        )}

                        {order.meta && order.meta.length > 0 && (
                            <section className="min-w-0 rounded-lg border p-3.5 text-sm sm:p-4">
                                <h3 className="font-semibold">Order meta</h3>
                                <dl className="mt-2 grid grid-cols-1 gap-1.5 text-xs sm:grid-cols-2">
                                    {order.meta.map((entry) => (
                                        <div key={entry.meta_key} className="min-w-0 break-all">
                                            <dt className="inline font-mono font-medium">{entry.meta_key}: </dt>
                                            <dd className="inline text-muted-foreground">{entry.meta_value || '—'}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </section>
                        )}

                        <section className="min-w-0 space-y-3 rounded-lg border p-3.5 sm:p-4">
                            <h3 className="text-sm font-semibold">Order notes</h3>
                            <form
                                className="space-y-2"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    if (!noteText.trim()) return;
                                    addNote.mutate({ content: noteText.trim(), is_customer_note: isCustomerNote });
                                }}
                            >
                                <Textarea
                                    rows={2}
                                    placeholder="Add a note about this order…"
                                    value={noteText}
                                    onChange={(e) => setNoteText(e.target.value)}
                                />
                                <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                    <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                        <input
                                            type="checkbox"
                                            checked={isCustomerNote}
                                            onChange={(e) => setIsCustomerNote(e.target.checked)}
                                        />
                                        Note visible to customer
                                    </label>
                                    <Button
                                        type="submit"
                                        size="sm"
                                        className="w-full sm:w-auto"
                                        disabled={addNote.isPending || !noteText.trim()}
                                    >
                                        {addNote.isPending ? 'Adding…' : 'Add note'}
                                    </Button>
                                </div>
                            </form>
                            <ul className="space-y-2 text-sm">
                                {(order.notes ?? []).map((note) => (
                                    <li
                                        key={note.id}
                                        className={`rounded-md border p-3 break-words ${
                                            note.is_customer_note ? 'border-primary/30 bg-primary/5' : 'bg-muted/30'
                                        }`}
                                    >
                                        <p>{note.content}</p>
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {note.author_name} ·{' '}
                                            {note.is_customer_note ? 'Customer note' : 'Private note'}
                                            {note.created_at
                                                ? ` · ${new Date(note.created_at).toLocaleString('en-IN')}`
                                                : ''}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        </section>
                    </div>
                )}
            </DialogContent>
        </Dialog>
    );
}
