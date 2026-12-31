import type { ReactNode } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useAdminStore } from '@/lib/store';
import { Link, Navigate, Route, Routes } from 'react-router-dom';
import { ChevronRight, RefreshCw, CalendarDays, Users, IndianRupee, ArrowUpRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { apiRequest } from '@/lib/api';
import { Appearance, type Themes } from '@/Appearance';
import type { User, Booking, Driver, VehicleType, DashboardStats } from '@/types';

import { AppSidebar, SidebarTrigger, sections, type Page } from '@/components/app-sidebar';

type Dashboard = { stats: DashboardStats; recent_bookings: Booking[] };
const money = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });

type BookingPage = { data: Booking[]; meta: { last_page: number } };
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
            {sections.map(({ page, path }) => (
                <Route key={page} path={path} element={<Panel {...props} page={page} />} />
            ))}
            <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
    );
}

function Panel({ appName, user, logout, page }: PanelProps & { page: Page }) {
    const { number, search, setNumber, setSearch } = useAdminStore();
    const client = useQueryClient();
    const dashboard = useResource<Dashboard>('dashboard', page === 'Overview');
    const drivers = useResource<{ data: Driver[] }>('drivers', ['Overview', 'Drivers', 'Bookings'].includes(page));
    const vehicles = useResource<{ data: VehicleType[] }>(
        'vehicle-types',
        page === 'Vehicles' || page === 'Drivers',
    );
    const themes = useResource<Themes>('settings/theme', page === 'Appearance');
    const bookings = useResource<BookingPage>(
        'bookings',
        page === 'Bookings',
        '?page=' + number + '&search=' + encodeURIComponent(search),
    );
    const active = [dashboard, drivers, vehicles, themes, bookings].filter((query) => query.isEnabled);
    const mutation = useMutation({
        mutationFn: ({ path, body, method }: Change) =>
            apiRequest('/admin/' + path, { method, body: JSON.stringify(body) }),
        onSuccess: async (_, { path }) => {
            if (path === 'logout') return;
            const group = path.split('/')[0];
            const affected = new Set([group, 'dashboard']);
            if (group !== 'bookings') affected.add('bookings');
            if (group === 'vehicle-types') affected.add('drivers');
            await Promise.all([...affected].map((key) => client.invalidateQueries({ queryKey: ['admin', key] })));
        },
    });
    const busy = mutation.isPending || active.some((query) => query.isFetching);
    const error = mutation.error?.message || active.find((query) => query.error)?.error?.message;
    function refresh() {
        mutation.reset();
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
    function ride(booking: Booking): ReactNode {
        const path = 'bookings/' + booking.id;
        return (
            <Card key={booking.id} className="grid items-center gap-3 p-4 md:grid-cols-[1fr_1.5fr_auto]">
                <div>
                    <small className="font-mono text-muted-foreground">{booking.booking_code}</small>
                    <h3 className="font-semibold">{booking.customer_name}</h3>
                    {booking.customer_phone}
                </div>
                <div>
                    <strong>
                        {booking.pickup_location} → {booking.dropoff_location}
                    </strong>
                    <p>{new Date(booking.pickup_at).toLocaleString('en-IN')}</p>
                    <p className="text-muted-foreground">
                        {booking.vehicle_type?.name} · {booking.passengers} pax ·{' '}
                        {money.format(booking.estimated_fare)}
                    </p>
                    {booking.notes}
                </div>
                <div className="grid gap-2">
                    <select
                        aria-label="Driver"
                        value={booking.driver_id ?? ''}
                        onChange={(e) =>
                            write(path, {
                                driver_id: Number(e.target.value) || null,
                                status: e.target.value ? 'assigned' : 'pending',
                            })
                        }
                    >
                        <option value="">Unassigned</option>
                        {drivers.data?.data.map((driver) => (
                            <option key={driver.id} value={driver.id}>
                                {driver.name} · {driver.status}
                            </option>
                        ))}
                    </select>
                    <select
                        aria-label="Ride status"
                        value={booking.status}
                        onChange={(e) => write(path, { status: e.target.value })}
                    >
                        {['pending', 'confirmed', 'assigned', 'completed', 'cancelled'].map((status) => (
                            <option disabled={status === 'assigned' && !booking.driver_id} key={status}>
                                {status}
                            </option>
                        ))}
                    </select>
                </div>
            </Card>
        );
    }
    const driversPage = page === 'Drivers';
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
                <header className="flex h-14 items-center gap-3 border-b px-4">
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
                    <h1 className="mb-5 text-2xl font-semibold tracking-tight">
                        {page === 'Overview' ? 'Dashboard' : page}
                    </h1>
                    {error && (
                        <p role="alert" className="mb-4 text-destructive">
                            {error}
                        </p>
                    )}
                    {active.every((query) => query.data !== undefined) && (
                        <fieldset disabled={busy} className="grid min-w-0 gap-3 text-sm">
                            {page === 'Overview' && dashboard.data && stats && (
                                <>
                                    <div className="grid gap-4 lg:grid-cols-3">
                                        {[
                                            {
                                                label: 'Total bookings',
                                                value: stats.total_bookings,
                                                detail: stats.pending_bookings + ' pending',
                                                Icon: CalendarDays,
                                            },
                                            {
                                                label: 'Available drivers',
                                                value: stats.active_drivers,
                                                detail: stats.total_drivers + ' drivers in fleet',
                                                Icon: Users,
                                            },
                                            {
                                                label: 'Completed revenue',
                                                value: money.format(stats.completed_revenue),
                                                detail: stats.vehicle_types + ' active vehicle types',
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
                                    <div className="mt-4 flex items-center justify-between">
                                        <h2 className="text-lg font-semibold">Recent bookings</h2>
                                        <Button asChild variant="ghost" size="sm">
                                            <Link to="/bookings">
                                                View all
                                                <ArrowUpRight />
                                            </Link>
                                        </Button>
                                    </div>
                                    {dashboard.data.recent_bookings.map(ride)}
                                    {!dashboard.data.recent_bookings.length && 'No bookings yet.'}
                                </>
                            )}
                            {page === 'Bookings' && bookings.data && (
                                <>
                                    <form
                                        className="flex flex-wrap gap-2"
                                        onSubmit={(e) => {
                                            e.preventDefault();
                                            setSearch(String(new FormData(e.currentTarget).get('search')));
                                        }}
                                    >
                                        <input
                                            type="search"
                                            name="search"
                                            defaultValue={search}
                                            placeholder="Customer or booking code"
                                        />
                                        <Button>Search</Button>
                                    </form>
                                    {bookings.data.data.map(ride)}
                                    {!bookings.data.data.length && 'No matching bookings.'}
                                    <div className="flex items-center gap-3">
                                        <Button disabled={number === 1} onClick={() => setNumber(number - 1)}>
                                            Previous
                                        </Button>
                                        {number} / {bookings.data.meta.last_page}
                                        <Button
                                            disabled={number >= bookings.data.meta.last_page}
                                            onClick={() => setNumber(number + 1)}
                                        >
                                            Next
                                        </Button>
                                    </div>
                                </>
                            )}
                            {(driversPage || page === 'Vehicles') && (
                                <Card className="p-5">
                                    <form
                                        key={page}
                                        className="grid items-end gap-4 md:grid-cols-2"
                                        onSubmit={async (e) => {
                                            e.preventDefault();
                                            const form = e.currentTarget;
                                            if (
                                                await write(
                                                    driversPage ? 'drivers' : 'vehicle-types',
                                                    Object.fromEntries(new FormData(form)),
                                                    'POST',
                                                )
                                            )
                                                form.reset();
                                        }}
                                    >
                                        <label>
                                            Name
                                            <input required name="name" />
                                        </label>
                                        {driversPage ? (
                                            <>
                                                <label>
                                                    Phone
                                                    <input required name="phone" />
                                                </label>
                                                <label>
                                                    Licence number
                                                    <input required name="license_number" />
                                                </label>
                                                <label>
                                                    Registration
                                                    <input name="vehicle_number" />
                                                </label>
                                                <label>
                                                    Vehicle type
                                                    <select name="vehicle_type_id">
                                                        <option value="">None</option>
                                                        {vehicles.data?.data.map((v) => (
                                                            <option key={v.id} value={v.id}>
                                                                {v.name}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </label>
                                            </>
                                        ) : (
                                            <>
                                                <label>
                                                    Seats
                                                    <input type="number" required min="1" name="capacity" />
                                                </label>
                                                <label>
                                                    Base fare (₹)
                                                    <input
                                                        required
                                                        type="number"
                                                        min="0"
                                                        step=".01"
                                                        name="base_fare"
                                                    />
                                                </label>
                                                <label>
                                                    Rate per km (₹)
                                                    <input
                                                        required
                                                        type="number"
                                                        min="0"
                                                        step=".01"
                                                        name="per_km_rate"
                                                    />
                                                </label>
                                            </>
                                        )}
                                        <Button>{driversPage ? 'Add driver' : 'Add vehicle type'}</Button>
                                    </form>
                                </Card>
                            )}
                            {driversPage &&
                                drivers.data?.data.map((d) => (
                                    <Card
                                        key={d.id}
                                        className="flex flex-wrap items-center justify-between gap-2 p-4"
                                    >
                                        <div>
                                            <strong>{d.name}</strong> · {d.phone}
                                            <p>
                                                {d.vehicle_type?.name} {d.vehicle_number}
                                            </p>
                                        </div>
                                        <select
                                            aria-label={d.name + ' availability'}
                                            value={d.status}
                                            onChange={(e) => write('drivers/' + d.id, { status: e.target.value })}
                                        >
                                            {['available', 'busy', 'offline'].map((status) => (
                                                <option key={status}>{status}</option>
                                            ))}
                                        </select>
                                    </Card>
                                ))}
                            {page === 'Vehicles' &&
                                vehicles.data?.data.map((v) => (
                                    <Card
                                        key={v.id}
                                        className="flex flex-wrap items-center justify-between gap-2 p-4"
                                    >
                                        <div>
                                            <strong>{v.name}</strong> · {v.capacity} seats
                                            <p>
                                                {money.format(v.base_fare)} + {money.format(v.per_km_rate)}/km
                                            </p>
                                        </div>
                                        <Button
                                            variant="outline"
                                            onClick={() =>
                                                write('vehicle-types/' + v.id, { is_active: !v.is_active })
                                            }
                                        >
                                            {v.is_active ? 'Deactivate' : 'Activate'}
                                        </Button>
                                    </Card>
                                ))}
                            {page === 'Appearance' && themes.data && <Appearance themes={themes.data} />}
                        </fieldset>
                    )}
                </div>{' '}
            </main>
        </div>
    );
}
