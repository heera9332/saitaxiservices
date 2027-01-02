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
            <DialogContent className="max-h-[90vh] max-w-4xl overflow-y-auto">
                <DialogHeader>
                    <DialogTitle className="flex flex-wrap items-center gap-3">
                        <span>{order ? `Order ${order.order_number}` : 'Order details'}</span>
                        {order && <StatusBadge status={order.status_label} />}
                    </DialogTitle>
                </DialogHeader>

                {detail.isPending && <p className="text-sm text-muted-foreground">Loading order…</p>}
                {(detail.error || updateOrder.error || addNote.error || deleteOrder.error) && (
                    <div className="rounded-md border border-destructive/30 bg-destructive/10 p-3 text-sm text-destructive">
                        {detail.error?.message ||
                            updateOrder.error?.message ||
                            addNote.error?.message ||
                            deleteOrder.error?.message}
                    </div>
                )}

                {order && (
                    <div className="grid gap-6">
                        <div className="grid gap-4 rounded-lg border bg-muted/30 p-4 sm:grid-cols-3">
                            <label className="grid gap-1 text-xs font-medium">
                                Order status
                                <select
                                    className="rounded-md border bg-background p-2 text-sm font-normal"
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
                            <label className="grid gap-1 text-xs font-medium">
                                Payment status
                                <select
                                    className="rounded-md border bg-background p-2 text-sm font-normal"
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
                            <div className="flex items-end gap-2">
                                <Button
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

                        <div className="grid gap-4 sm:grid-cols-2">
                            <section className="rounded-lg border p-4 text-sm">
                                <h3 className="font-semibold">Billing</h3>
                                {order.billing_address ? (
                                    <div className="mt-2 space-y-1 text-muted-foreground">
                                        <p className="font-medium text-foreground">
                                            {[order.billing_address.first_name, order.billing_address.last_name]
                                                .filter(Boolean)
                                                .join(' ')}
                                        </p>
                                        {order.billing_address.address_1 && <p>{order.billing_address.address_1}</p>}
                                        <p>
                                            {[
                                                order.billing_address.city,
                                                order.billing_address.state,
                                                order.billing_address.postcode,
                                            ]
                                                .filter(Boolean)
                                                .join(', ')}
                                        </p>
                                        <p>{order.billing_address.email}</p>
                                        <p>{order.billing_address.phone}</p>
                                    </div>
                                ) : (
                                    <p className="mt-2 text-muted-foreground">{order.billing_email || '—'}</p>
                                )}
                            </section>

                            <section className="rounded-lg border p-4 text-sm">
                                <h3 className="font-semibold">Payment</h3>
                                <dl className="mt-2 space-y-1 text-muted-foreground">
                                    <div className="flex justify-between gap-2">
                                        <dt>Method</dt>
                                        <dd className="font-medium text-foreground">
                                            {order.payment_method_title || order.payment_method || '—'}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-2">
                                        <dt>Status</dt>
                                        <dd>
                                            <StatusBadge status={order.payment_status} />
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-2">
                                        <dt>Transaction ID</dt>
                                        <dd className="font-mono text-xs text-foreground">
                                            {order.transaction_id || '—'}
                                        </dd>
                                    </div>
                                    <div className="flex justify-between gap-2">
                                        <dt>Total</dt>
                                        <dd className="font-bold text-foreground">
                                            {money.format(order.total_amount)}
                                        </dd>
                                    </div>
                                </dl>
                            </section>
                        </div>

                        {order.items && order.items.length > 0 && (
                            <section className="rounded-lg border">
                                <div className="border-b px-4 py-3 text-sm font-semibold">Line items</div>
                                <div className="divide-y">
                                    {order.items.map((item) => (
                                        <div key={item.id} className="flex flex-wrap items-start justify-between gap-3 p-4 text-sm">
                                            <div className="space-y-1">
                                                <p className="font-medium">
                                                    {item.item_name} × {item.quantity}
                                                </p>
                                                {item.meta && item.meta.length > 0 && (
                                                    <div className="flex flex-wrap gap-x-4 gap-y-1 text-xs text-muted-foreground">
                                                        {item.meta.map((entry) => (
                                                            <span key={entry.meta_key}>
                                                                <strong className="font-mono">{entry.meta_key}</strong>:{' '}
                                                                {entry.meta_value}
                                                            </span>
                                                        ))}
                                                    </div>
                                                )}
                                            </div>
                                            <span className="font-semibold">{money.format(item.total)}</span>
                                        </div>
                                    ))}
                                </div>
                            </section>
                        )}

                        {order.meta && order.meta.length > 0 && (
                            <section className="rounded-lg border p-4 text-sm">
                                <h3 className="font-semibold">Order meta</h3>
                                <dl className="mt-2 grid gap-1 text-xs sm:grid-cols-2">
                                    {order.meta.map((entry) => (
                                        <div key={entry.meta_key} className="truncate">
                                            <dt className="inline font-mono font-medium">{entry.meta_key}: </dt>
                                            <dd className="inline text-muted-foreground">{entry.meta_value || '—'}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </section>
                        )}

                        <section className="space-y-3 rounded-lg border p-4">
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
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <label className="flex items-center gap-2 text-xs text-muted-foreground">
                                        <input
                                            type="checkbox"
                                            checked={isCustomerNote}
                                            onChange={(e) => setIsCustomerNote(e.target.checked)}
                                        />
                                        Note visible to customer
                                    </label>
                                    <Button type="submit" size="sm" disabled={addNote.isPending || !noteText.trim()}>
                                        {addNote.isPending ? 'Adding…' : 'Add note'}
                                    </Button>
                                </div>
                            </form>
                            <ul className="space-y-2 text-sm">
                                {(order.notes ?? []).map((note) => (
                                    <li
                                        key={note.id}
                                        className={`rounded-md border p-3 ${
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
