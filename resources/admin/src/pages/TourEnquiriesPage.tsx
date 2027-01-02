import { useListing } from '@/hooks/use-listing';
import { useState } from 'react';
import { DataTable, type Listing } from '@/components/data-table';
import { RowActions } from '@/components/row-actions';
import { StatusBadge } from '@/components/status-badge';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { TourEnquiry } from '@/types';
import { AdminPage } from '@/components/admin-page';
import { useResource } from '@/hooks/use-admin-api';

export default function TourEnquiriesPage() {
    const [enquiry, setEnquiry] = useState<TourEnquiry | null>(null);
    const { params, tableProps: listingProps } = useListing();
    const enquiries = useResource<Listing<TourEnquiry>>('tour-management', params);
    return (
        <AdminPage title="Tour enquiries" loading={enquiries.isFetching} error={enquiries.error?.message}>
            <DataTable
                {...listingProps}
                loading={listingProps.loading || enquiries.isFetching}
                label="tour enquiries"
                placeholder="Customer, phone, city, driver or package"
                result={enquiries.data}
                columns={[
                    { header: 'Customer', accessorKey: 'client_name' },
                    { header: 'Phone', accessorKey: 'contact_number' },
                    { header: 'Trip start', accessorKey: 'trip_start_date' },
                    {
                        header: 'Package',
                        cell: ({ row }) => (
                            <div className="min-w-40 max-w-xs whitespace-normal wrap-anywhere">
                                {row.original.package_details}
                            </div>
                        ),
                    },
                    {
                        header: 'Status',
                        cell: ({ row }) => <StatusBadge status={row.original.booking_status} />,
                    },
                    {
                        header: 'Actions',
                        cell: ({ row }) => (
                            <RowActions label={row.original.client_name}>
                                <DropdownMenuItem onSelect={() => setEnquiry(row.original)}>
                                    View details
                                </DropdownMenuItem>
                            </RowActions>
                        ),
                    },
                ]}
            />
            {enquiry && (
                <Dialog
                    open
                    onOpenChange={(open) => {
                        if (!open) setEnquiry(null);
                    }}
                >
                    <DialogContent>
                        <DialogHeader>
                            <DialogTitle>{enquiry.client_name}</DialogTitle>
                            <DialogDescription>
                                Tour enquiry · {enquiry.trip_start_date || 'Date pending'}
                            </DialogDescription>
                        </DialogHeader>
                        <div>
                            <StatusBadge status={enquiry.booking_status} />
                        </div>
                        <p>{enquiry.contact_number || 'No contact number'}</p>
                        <p className="max-h-[50vh] overflow-y-auto whitespace-pre-wrap wrap-anywhere">
                            {enquiry.package_details || 'No package details'}
                        </p>
                    </DialogContent>
                </Dialog>
            )}
        </AdminPage>
    );
}
