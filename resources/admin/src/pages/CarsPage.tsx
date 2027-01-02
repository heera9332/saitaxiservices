import { CarDialog } from '@/components/car-dialog';
import { Badge } from '@/components/ui/badge';
import { MediaLibrary } from '@/components/media-library';
import { useListing } from '@/hooks/use-listing';
import { useState } from 'react';
import { DataTable, type Listing } from '@/components/data-table';
import { CarFront, Pencil } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { RowActions } from '@/components/row-actions';
import { StatusBadge } from '@/components/status-badge';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import type { Car } from '@/types';
import { AdminPage } from '@/components/admin-page';
import { useResource, useAdminMutation } from '@/hooks/use-admin-api';
import { money } from '@/lib/money';

export default function CarsPage() {
    const [editingCar, setEditingCar] = useState<Car | 'new' | null>(null);
    const [imageTarget, setImageTarget] = useState<Car | null>(null);
    const { params, tableProps: listingProps, pagination } = useListing();
    const cars = useResource<Listing<Car>>('cars', params);
    const { mutation, write } = useAdminMutation();
    function openCarDialog(car: Car | 'new') {
        mutation.reset();
        setEditingCar(car);
    }
    async function deleteCar(car: Car) {
        const warning = car.bookings_count ? ' Existing bookings will lose their link to this car.' : '';
        if (!window.confirm('Delete ' + car.car_name + '?' + warning)) return;
        if ((await write('cars/' + car.id, {}, 'DELETE')) && cars.data?.data.length === 1 && pagination.pageIndex > 0) {
            listingProps.onPaginationChange({ ...pagination, pageIndex: pagination.pageIndex - 1 });
        }
    }
    return (
        <AdminPage
            title="Cars"
            loading={cars.isFetching}
            pending={mutation.isPending}
            error={mutation.error?.message || cars.error?.message}
        >
            <div className="flex justify-end">
                <Button onClick={() => openCarDialog('new')}>Add car</Button>
            </div>
            <DataTable
                {...listingProps}
                loading={listingProps.loading || cars.isFetching}
                label="cars"
                placeholder="Search by car name"
                result={cars.data}
                columns={[
                    {
                        header: 'ID',
                        accessorKey: 'id',
                    },
                    {
                        header: 'Image',
                        cell: ({ row: { original: car } }) =>
                            car.car_image ? (
                                <img
                                    src={car.car_image}
                                    alt={car.car_name}
                                    className="h-14 w-20 rounded-md object-contain"
                                />
                            ) : (
                                <div className="grid h-14 w-20 place-items-center rounded-md bg-muted text-muted-foreground">
                                    <CarFront aria-label="No image" />
                                </div>
                            ),
                    },
                    {
                        header: 'Car name',
                        cell: ({ row: { original: car } }) => (
                            <div className="grid max-w-48 justify-items-start gap-1 whitespace-normal">
                                <strong>{car.car_name}</strong>
                                {car.car_model && <p className="text-xs text-muted-foreground">{car.car_model}</p>}
                                <Button
                                    variant="outline"
                                    size="xs"
                                    aria-label={`Edit ${car.car_name}`}
                                    onClick={() => openCarDialog(car)}
                                >
                                    <Pencil aria-hidden="true" />
                                    Edit
                                </Button>
                            </div>
                        ),
                    },
                    { header: 'Passengers', accessorKey: 'passengers' },
                    { header: 'Bags', accessorKey: 'bags' },
                    { header: 'Fuel', cell: ({ row }) => row.original.fuel_type || '—' },
                    { header: 'AC', cell: ({ row }) => row.original.ac_type || '—' },
                    {
                        header: 'Round trip / km',
                        cell: ({ row }) => money.format(row.original.round_trip_rate),
                    },
                    {
                        header: 'One-way / km',
                        cell: ({ row: { original: car } }) => (
                            <Badge variant="info">
                                {money.format(car.one_way_rate)}
                                {!car.price_per_km_one_way && ' (auto)'}
                            </Badge>
                        ),
                    },
                    {
                        header: 'Local / hour',
                        cell: ({ row }) => money.format(row.original.hourly_rate),
                    },
                    {
                        header: 'Status',
                        cell: ({ row }) => <StatusBadge status={row.original.status ? 'Active' : 'Inactive'} />,
                    },
                    {
                        header: 'Featured',
                        cell: ({ row }) => (
                            <Badge variant={row.original.is_featured ? 'info' : 'secondary'}>
                                {row.original.is_featured ? 'Yes' : 'No'}
                            </Badge>
                        ),
                    },
                    {
                        header: 'Actions',
                        cell: ({ row: { original: car } }) => (
                            <RowActions label={car.car_name}>
                                <DropdownMenuItem onSelect={() => openCarDialog(car)}>Edit</DropdownMenuItem>
                                <DropdownMenuItem onSelect={() => setImageTarget(car)}>
                                    {car.car_image ? 'Change image' : 'Choose image'}
                                </DropdownMenuItem>
                                {car.car_image && (
                                    <DropdownMenuItem
                                        onSelect={() =>
                                            void write('cars/' + car.id, {
                                                car_name: car.car_name,
                                                car_image: null,
                                            })
                                        }
                                    >
                                        Remove image
                                    </DropdownMenuItem>
                                )}
                                <DropdownMenuItem
                                    onSelect={() =>
                                        void write('cars/' + car.id, {
                                            car_name: car.car_name,
                                            status: !car.status,
                                        })
                                    }
                                >
                                    {car.status ? 'Deactivate' : 'Activate'}
                                </DropdownMenuItem>
                                <DropdownMenuItem variant="destructive" onSelect={() => void deleteCar(car)}>
                                    Delete
                                </DropdownMenuItem>
                            </RowActions>
                        ),
                    },
                ]}
            />
            {imageTarget && (
                <Dialog
                    open
                    onOpenChange={(open) => {
                        if (!open) setImageTarget(null);
                    }}
                >
                    <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-5xl">
                        <DialogHeader>
                            <DialogTitle>Choose a car image</DialogTitle>
                            <DialogDescription>Upload an image or select one from the media library.</DialogDescription>
                        </DialogHeader>
                        <MediaLibrary
                            onSelect={(url) => {
                                void write('cars/' + imageTarget.id, {
                                    car_name: imageTarget.car_name,
                                    car_image: url,
                                });
                                setImageTarget(null);
                            }}
                        />
                    </DialogContent>
                </Dialog>
            )}
            {editingCar && (
                <CarDialog
                    car={editingCar === 'new' ? undefined : editingCar}
                    pending={mutation.isPending}
                    error={mutation.error?.message}
                    onClose={() => {
                        setEditingCar(null);
                        mutation.reset();
                    }}
                    onSave={(changes) =>
                        editingCar === 'new' ? write('cars', changes, 'POST') : write('cars/' + editingCar.id, changes)
                    }
                />
            )}
        </AdminPage>
    );
}
