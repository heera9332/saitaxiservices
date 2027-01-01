import { UserDialog } from '@/components/user-dialog';
import { CarDialog } from '@/components/car-dialog';
import { Badge } from '@/components/ui/badge';
import { MediaLibrary } from '@/MediaLibrary';
import { useListing } from '@/hooks/use-listing';
import { useState } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { DataTable, type Listing } from '@/components/data-table';
import type { ColumnDef } from '@tanstack/react-table';
import { Link, Navigate, Route, Routes } from 'react-router-dom';
import { ChevronRight, RefreshCw, CalendarDays, CarFront, IndianRupee, ArrowUpRight, Pencil } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { RowActions } from '@/components/row-actions';
import { StatusBadge } from '@/components/status-badge';
import { CreateBookingDialog } from '@/components/create-booking-dialog';
import { BookingDialog, type BookingEdit } from '@/components/booking-dialog';
import { DropdownMenuItem } from '@/components/ui/dropdown-menu';
import { Dialog, DialogContent, DialogDescription, DialogHeader, DialogTitle } from '@/components/ui/dialog';
import { Card } from '@/components/ui/card';
import { apiRequest } from '@/lib/api';
import { Appearance, type Themes } from '@/Appearance';
import type { User, Booking, TourEnquiry, Car, DashboardStats } from '@/types';

import { AppSidebar, SidebarTrigger, sections, type Page } from '@/components/app-sidebar';

type Dashboard = { stats: DashboardStats; recent_bookings: Booking[] };
const money = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

type Change = { path: string; body: object; method: string };

function useResource<T>(path: string, enabled: boolean, params = '') {
    return useQuery({
        queryKey: ['admin', path, params],
        enabled,
        queryFn: ({ signal }) => apiRequest<T>('/admin/' + path + params, { signal }),
    });
}

type PanelProps = { appName: string; user: User; logout: () => void };
export function AdminRoutes(props: PanelProps) {
    return (
        <Routes>
            {sections.filter(({ page }) => page !== 'Users' || props.user.role === 'admin').map(({ page, path }) => (
                <Route key={page} path={path} element={<Panel key={page} {...props} page={page} />} />
            ))}
            <Route path="/vehicles" element={<Navigate to="/cars" replace />} />
            <Route path="/drivers" element={<Navigate to="/bookings" replace />} />
            <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
    );
}

function Panel({ appName, user, logout, page }: PanelProps & { page: Page }) {
    const [creatingBooking, setCreatingBooking] = useState(false);
    const [edit, setEdit] = useState<BookingEdit | null>(null);
    const [enquiry, setEnquiry] = useState<TourEnquiry | null>(null);
    const [editingUser, setEditingUser] = useState<User | 'new' | null>(null);
    const [editingCar, setEditingCar] = useState<Car | 'new' | null>(null);
    const [imageTarget, setImageTarget] = useState<Car | null>(null);
    const {
        params,
        search,
        pagination,
        resetPage,
        tableProps: listingProps,
    } = useListing(page === 'Overview' ? 6 : 20);
    const client = useQueryClient();
    const dashboard = useResource<Dashboard>('dashboard', page === 'Overview');
    const users = useResource<Listing<User>>('users', page === 'Users', params);
    const cars = useResource<Listing<Car>>('cars', page === 'Cars', params);
    const enquiries = useResource<Listing<TourEnquiry>>('tour-management', page === 'Tour enquiries', params);
    const themes = useResource<Themes>('settings/theme', page === 'Appearance');
    const showRecent = page === 'Overview' && !search && pagination.pageIndex === 0 && pagination.pageSize === 6;
    const bookings = useResource<Listing<Booking>>(
        'bookings',
        page === 'Bookings' || (page === 'Overview' && !showRecent),
        params,
    );
    const bookingResult =
        showRecent && dashboard.data
            ? { data: dashboard.data.recent_bookings, meta: { total: dashboard.data.stats.total_bookings } }
            : bookings.data;
    const active = [dashboard, users, cars, enquiries, themes, bookings].filter((query) => query.isEnabled);
    const mutation = useMutation({
        gcTime: 0,
        mutationFn: ({ path, body, method }: Change) =>
            apiRequest('/admin/' + path, { method, body: JSON.stringify(body) }),
        onSuccess: async (_, { path }) => {
            if (path === 'logout') return;
            const group = path.split('/')[0];
            if (group === 'users') {
                await client.invalidateQueries({ queryKey: ['admin', 'users'] });
                if (path === 'users/' + user.id) await client.invalidateQueries({ queryKey: ['profile'] });
                return;
            }
            const affected = new Set([group, 'dashboard']);
            if (group !== 'bookings') affected.add('bookings');
            await Promise.all([...affected].map((key) => client.invalidateQueries({ queryKey: ['admin', key] })));
        },
    });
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
    const fetching = active.some((query) => query.isFetching);
    const busy = mutation.isPending || fetching;
    const tableProps = { ...listingProps, loading: fetching || listingProps.loading };
    const error = mutation.error?.message || active.find((query) => query.error)?.error?.message;
    function refresh() {
        mutation.reset();
        if (page === 'Media library') void client.invalidateQueries({ queryKey: ['admin', 'media'] });
        active.forEach((query) => void query.refetch());
    }
    async function write(path: string, body: object, method = 'PATCH') {
        try {
            await mutation.mutateAsync({ path, body, method });
            return true;
        } catch {
            return false;
        }
    }
    function openUserDialog(account: User | 'new') {
        mutation.reset();
        setEditingUser(account);
    }
    async function deleteUser(account: User) {
        if (!window.confirm('Permanently delete ' + account.name + ' (' + account.email + ')?')) return;
        if ((await write('users/' + account.id, {}, 'DELETE')) && users.data?.data.length === 1 && pagination.pageIndex > 0) {
            listingProps.onPaginationChange({ ...pagination, pageIndex: pagination.pageIndex - 1 });
        }
    }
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
    const bookingTable = (
        <DataTable
            {...tableProps}
            label="bookings"
            placeholder="Customer, phone, booking code or route"
            result={bookingResult}
            columns={bookingColumns}
        />
    );
    const sidebar = {
        appName,
        user,
        logout: async () => {
            if (await write('logout', {}, 'POST')) logout();
        },
    };
    const stats = dashboard.data?.stats;
    return (
        <div className="flex min-h-dvh">
            <AppSidebar {...sidebar} />
            <main className="min-w-0 flex-1">
                <header className="sticky top-0 z-10 flex h-14 items-center gap-3 border-b bg-background px-4">
                    <SidebarTrigger {...sidebar} />
                    <span className="h-4 border-l" />
                    <nav aria-label="Breadcrumb" className="flex items-center gap-2 text-sm">
                        <Link to="/" className="hidden text-muted-foreground hover:text-foreground sm:block">
                            Dashboard
                        </Link>
                        <ChevronRight className="hidden size-4 text-muted-foreground sm:block" />
                        <span aria-current="page">{page}</span>
                    </nav>
                    <Button className="ml-auto" size="sm" disabled={busy} variant="outline" onClick={refresh}>
                        <RefreshCw className={busy ? 'animate-spin' : ''} />
                        {busy ? 'Loading…' : 'Refresh'}
                    </Button>
                </header>
                <div className="mx-auto max-w-7xl p-4 lg:p-6">
                    <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                        <h1 className="text-2xl font-semibold tracking-tight">
                            {page === 'Overview' ? 'Dashboard' : page}
                        </h1>
                        {(page === 'Overview' || page === 'Bookings') && (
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
                        )}
                    </div>
                    {createBooking.data && (
                        <p role="status" className="mb-4 text-sm">
                            Booking <strong>{createBooking.data.data.booking_no}</strong> confirmed ·{' '}
                            {money.format(createBooking.data.data.fare)}
                        </p>
                    )}
                    {error && (
                        <p role="alert" className="mb-4 text-destructive">
                            {error}
                        </p>
                    )}
                    <fieldset
                        disabled={mutation.isPending}
                        aria-busy={busy}
                        className="grid min-w-0 grid-cols-1 gap-3 text-sm"
                    >
                        {page === 'Overview' && (
                            <>
                                {stats && (
                                    <div className="grid gap-4 lg:grid-cols-3">
                                        {[
                                            {
                                                label: 'Total bookings',
                                                value: stats.total_bookings,
                                                detail: stats.pending_bookings + ' pending',
                                                Icon: CalendarDays,
                                            },
                                            {
                                                label: 'Active cars',
                                                value: stats.active_cars,
                                                detail: stats.tour_enquiries + ' tour enquiries',
                                                Icon: CarFront,
                                            },
                                            {
                                                label: 'Confirmed revenue',
                                                value: money.format(stats.confirmed_revenue),
                                                detail: 'Confirmed and completed bookings',
                                                Icon: IndianRupee,
                                            },
                                        ].map(({ label, value, detail, Icon }) => (
                                            <Card key={label} className="grid gap-2 p-5">
                                                <div className="flex items-center justify-between font-medium">
                                                    {label}
                                                    <Icon className="size-4 text-muted-foreground" />
                                                </div>
                                                <strong className="break-words text-2xl tracking-tight tabular-nums">
                                                    {value}
                                                </strong>
                                                <span className="text-xs text-muted-foreground">{detail}</span>
                                            </Card>
                                        ))}
                                    </div>
                                )}
                                <div className="mt-4 flex items-center justify-between">
                                    <h2 className="text-lg font-semibold">Recent bookings</h2>
                                    <Button asChild variant="ghost" size="sm">
                                        <Link to="/bookings">
                                            View all
                                            <ArrowUpRight />
                                        </Link>
                                    </Button>
                                </div>
                                {bookingTable}
                            </>
                        )}
                        {page === 'Bookings' && bookingTable}
                        {page === 'Tour enquiries' && (
                            <DataTable
                                {...tableProps}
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
                        )}
                        {page === 'Cars' && (
                            <>
                                <div className="flex justify-end">
                                    <Button onClick={() => openCarDialog('new')}>Add car</Button>
                                </div>
                                <DataTable
                                    {...tableProps}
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
                                                    {car.car_model && (
                                                        <p className="text-xs text-muted-foreground">{car.car_model}</p>
                                                    )}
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
                                            cell: ({ row }) => (
                                                <StatusBadge status={row.original.status ? 'Active' : 'Inactive'} />
                                            ),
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
                                                    <DropdownMenuItem onSelect={() => openCarDialog(car)}>
                                                        Edit
                                                    </DropdownMenuItem>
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
                                                    <DropdownMenuItem
                                                        variant="destructive"
                                                        onSelect={() => void deleteCar(car)}
                                                    >
                                                        Delete
                                                    </DropdownMenuItem>
                                                </RowActions>
                                            ),
                                        },
                                    ]}
                                />
                            </>
                        )}
                        {page === 'Users' && (
                            <>
                                <div className="flex justify-end">
                                    <Button onClick={() => openUserDialog('new')}>Add user</Button>
                                </div>
                                <DataTable
                                    {...tableProps}
                                    label="users"
                                    placeholder="Search by name, email, phone or role"
                                    result={users.data}
                                    columns={[
                                        { header: 'Name', accessorKey: 'name' },
                                        { header: 'Email', accessorKey: 'email' },
                                        { header: 'Phone', cell: ({ row }) => row.original.phone || '—' },
                                        {
                                            header: 'Role',
                                            cell: ({ row }) => (
                                                <Badge variant="secondary" className="capitalize">{row.original.role}</Badge>
                                            ),
                                        },
                                        {
                                            header: 'Actions',
                                            cell: ({ row: { original: account } }) => (
                                                <div className="flex gap-2">
                                                    <Button size="sm" variant="outline" onClick={() => openUserDialog(account)}>
                                                        Edit
                                                    </Button>
                                                    {account.id !== user.id && (
                                                        <Button size="sm" variant="destructive" onClick={() => void deleteUser(account)}>
                                                            Delete
                                                        </Button>
                                                    )}
                                                </div>
                                            ),
                                        },
                                    ]}
                                />
                            </>
                        )}
                        {page === 'Media library' && <MediaLibrary />}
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
                                        <DialogDescription>
                                            Upload an image or select one from the media library.
                                        </DialogDescription>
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
                        {page === 'Appearance' && themes.data && <Appearance themes={themes.data} />}
                    </fieldset>
                    {editingUser && (
                        <UserDialog
                            account={editingUser === 'new' ? undefined : editingUser}
                            currentUserId={user.id}
                            pending={mutation.isPending}
                            error={mutation.error?.message}
                            onClose={() => {
                                setEditingUser(null);
                                mutation.reset();
                            }}
                            onSave={async (details) => {
                                if (editingUser !== 'new') return write('users/' + editingUser.id, details);
                                if (!(await write('users', details, 'POST'))) return false;
                                listingProps.onSearch('');
                                resetPage();
                                return true;
                            }}
                        />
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
                                editingCar === 'new'
                                    ? write('cars', changes, 'POST')
                                    : write('cars/' + editingCar.id, changes)
                            }
                        />
                    )}
                    {creatingBooking && (
                        <CreateBookingDialog
                            pending={createBooking.isPending}
                            error={createBooking.error?.message}
                            onClose={() => setCreatingBooking(false)}
                            onSave={(details) =>
                                createBooking.mutate(details, { onSuccess: () => setCreatingBooking(false) })
                            }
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
                </div>{' '}
            </main>
        </div>
    );
}
