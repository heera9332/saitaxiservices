import { lazy, Suspense, useState } from 'react';
import { AdminPage } from '@/components/admin-page';
import { DataTable, type Listing } from '@/components/data-table';
import { StatusBadge } from '@/components/status-badge';
import { Button } from '@/components/ui/button';
import { useResource } from '@/hooks/use-admin-api';
import { useListing } from '@/hooks/use-listing';
import { money } from '@/lib/money';
import type { Order } from '@/types';

const OrderDetailDialog = lazy(() => import('@/components/order-detail-dialog'));

export default function OrdersPage() {
    const [selectedOrderId, setSelectedOrderId] = useState<number | null>(null);
    const [status, setStatus] = useState('');
    const [paymentMethod, setPaymentMethod] = useState('');
    const { params, tableProps, resetPage } = useListing();
    const filters = new URLSearchParams({ status, payment_method: paymentMethod });
    const orders = useResource<Listing<Order>>('orders', params + '&' + filters);

    return (
        <AdminPage title="Orders" loading={orders.isFetching} error={orders.error?.message}>
            <div className="grid grid-cols-1 gap-2 sm:flex sm:flex-wrap">
                <select
                    aria-label="Filter by order status"
                    className="w-full rounded-md border bg-background p-2 sm:w-auto"
                    value={status}
                    onChange={(event) => {
                        setStatus(event.target.value);
                        resetPage();
                    }}
                >
                    <option value="">All statuses</option>
                    <option value="pending">Pending payment</option>
                    <option value="processing">Processing</option>
                    <option value="on-hold">On hold</option>
                    <option value="completed">Completed</option>
                    <option value="cancelled">Cancelled</option>
                    <option value="refunded">Refunded</option>
                    <option value="failed">Failed</option>
                </select>
                <select
                    aria-label="Filter by payment method"
                    className="w-full rounded-md border bg-background p-2 sm:w-auto"
                    value={paymentMethod}
                    onChange={(event) => {
                        setPaymentMethod(event.target.value);
                        resetPage();
                    }}
                >
                    <option value="">All payment methods</option>
                    <option value="cod">Cash on Delivery</option>
                    <option value="razorpay">Razorpay</option>
                </select>
            </div>
            <DataTable
                {...tableProps}
                loading={tableProps.loading || orders.isFetching}
                label="orders"
                placeholder="Search order #, email, phone or transaction ID"
                result={orders.data}
                columns={[
                    {
                        header: 'Order',
                        cell: ({ row: { original: order } }) => (
                            <div className="grid gap-0.5">
                                <button
                                    type="button"
                                    className="w-fit font-mono font-semibold hover:underline"
                                    onClick={() => setSelectedOrderId(order.id)}
                                >
                                    {order.order_number}
                                </button>
                                <span className="text-xs text-muted-foreground">
                                    {order.booking ? order.booking.booking_no : order.created_via}
                                </span>
                            </div>
                        ),
                    },
                    {
                        header: 'Customer',
                        cell: ({ row: { original: order } }) => (
                            <div className="grid gap-0.5">
                                <span className="font-medium">
                                    {order.billing_address
                                        ? [order.billing_address.first_name, order.billing_address.last_name]
                                              .filter(Boolean)
                                              .join(' ')
                                        : '—'}
                                </span>
                                <span className="text-xs text-muted-foreground">{order.billing_email || '—'}</span>
                            </div>
                        ),
                    },
                    {
                        header: 'Status',
                        cell: ({ row: { original: order } }) => <StatusBadge status={order.status_label} />,
                    },
                    {
                        header: 'Payment',
                        cell: ({ row: { original: order } }) => (
                            <div className="grid gap-1">
                                <span className="text-xs font-medium">{order.payment_method_title || '—'}</span>
                                <StatusBadge status={order.payment_status} />
                            </div>
                        ),
                    },
                    {
                        header: 'Total',
                        cell: ({ row: { original: order } }) => (
                            <span className="font-semibold">{money.format(order.total_amount)}</span>
                        ),
                    },
                    {
                        header: 'Date',
                        cell: ({ row: { original: order } }) => (
                            <span className="text-xs text-muted-foreground">
                                {order.created_at ? new Date(order.created_at).toLocaleDateString('en-IN') : '—'}
                            </span>
                        ),
                    },
                    {
                        header: 'Actions',
                        cell: ({ row: { original: order } }) => (
                            <Button variant="outline" size="sm" onClick={() => setSelectedOrderId(order.id)}>
                                View
                            </Button>
                        ),
                    },
                ]}
            />
            {selectedOrderId !== null && (
                <Suspense fallback={null}>
                    <OrderDetailDialog orderId={selectedOrderId} onClose={() => setSelectedOrderId(null)} />
                </Suspense>
            )}
        </AdminPage>
    );
}
