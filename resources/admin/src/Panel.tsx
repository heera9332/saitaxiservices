import type { ReactNode } from 'react';
import { useQuery, useMutation, useQueryClient } from '@tanstack/react-query';
import { useAdminStore } from '@/lib/store';
import { Link, Navigate, Route, Routes } from 'react-router-dom';
import { ChevronRight, RefreshCw, CalendarDays, CarFront, IndianRupee, ArrowUpRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { apiRequest } from '@/lib/api';
import { Appearance, type Themes } from '@/Appearance';
import type { User, Booking, TourEnquiry, Car, DashboardStats } from '@/types';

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
            <Route path="/vehicles" element={<Navigate to="/cars" replace />} />
            <Route path="/drivers" element={<Navigate to="/bookings" replace />} />
            <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
    );
}

function Panel({ appName, user, logout, page }: PanelProps & { page: Page }) {
    const { number, search, setNumber, setSearch } = useAdminStore();
    const client = useQueryClient();
    const dashboard = useResource<Dashboard>('dashboard', page === 'Overview');
    const cars = useResource<{ data: Car[] }>('cars', page === 'Cars');
    const enquiries = useResource<{ data: TourEnquiry[] }>('tour-management', page === 'Tour enquiries');
    const themes = useResource<Themes>('settings/theme', page === 'Appearance');
    const bookings = useResource<BookingPage>(
        'bookings',
        page === 'Bookings',
        '?page=' + number + '&search=' + encodeURIComponent(search),
    );
    const active = [dashboard, cars, enquiries, themes, bookings].filter((query) => query.isEnabled);
    const mutation = useMutation({
        mutationFn: ({ path, body, method }: Change) =>
            apiRequest('/admin/' + path, { method, body: JSON.stringify(body) }),
        onSuccess: async (_, { path }) => {
            if (path === 'logout') return;
            const group = path.split('/')[0];
            const affected = new Set([group, 'dashboard']);
            if (group !== 'bookings') affected.add('bookings');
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
            <Card key={booking.id} className="grid items-center gap-3 p-4 lg:grid-cols-[1fr_1.5fr_auto]">
                <div>
                    <small className="font-mono text-muted-foreground">{booking.booking_no}</small>
                    <h3 className="font-semibold">{booking.name}</h3>
                    {booking.phone}
                </div>
                <div>
                    <strong>
                        {booking.pickup_location} → {booking.drop_location}
                    </strong>
                    <p>
                        {booking.ride_date} {booking.ride_time}
                    </p>
                    <p className="text-muted-foreground">
                        {booking.vehicle_type} · {money.format(booking.fare)} · Payment{' '}
                        {booking.payment_status ?? 'unknown'}
                    </p>
                    {booking.note}
                </div>
                <div className="grid gap-2">
                    <select
                        aria-label="Ride status"
                        value={booking.status}
                        onChange={(e) => write(path, { status: e.target.value })}
                    >
                        {['pending', 'confirmed', 'completed', 'cancelled'].map((status) => (
                            <option key={status}>{status}</option>
                        ))}
                    </select>
                    <details>
                        <summary className="cursor-pointer">{booking.driver_name || 'Assign driver'}</summary>
                        <form
                            key={JSON.stringify([booking.driver_name, booking.driver_phone])}
                            className="mt-2 grid gap-2"
                            onSubmit={(e) => {
                                e.preventDefault();
                                write(path, Object.fromEntries(new FormData(e.currentTarget)));
                            }}
                        >
                            <label>
                                Driver name
                                <input
                                    name="driver_name"
                                    maxLength={120}
                                    defaultValue={booking.driver_name ?? ''}
                                />
                            </label>
                            <label>
                                Driver phone
                                <input
                                    type="tel"
                                    name="driver_phone"
                                    maxLength={30}
                                    defaultValue={booking.driver_phone ?? ''}
                                />
                            </label>
                            <Button>Save driver</Button>
                        </form>
                    </details>
                </div>
            </Card>
        );
    }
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
                            {page === 'Tour enquiries' && enquiries.data && (
                                <>
                                    {!enquiries.data.data.length && 'No tour enquiries yet.'}
                                    {enquiries.data.data.map((item) => (
                                        <Card key={item.id} className="p-4">
                                            <strong>{item.client_name}</strong> · {item.contact_number}
                                            <p>
                                                {item.trip_start_date} · {item.booking_status}
                                            </p>
                                            <p>{item.package_details}</p>
                                        </Card>
                                    ))}
                                </>
                            )}
                            {page === 'Cars' && (
                                <>
                                    <Card className="p-5">
                                        <form
                                            className="grid items-end gap-4 md:grid-cols-2"
                                            onSubmit={async (e) => {
                                                e.preventDefault();
                                                const form = e.currentTarget;
                                                if (
                                                    await write(
                                                        'cars',
                                                        Object.fromEntries(new FormData(form)),
                                                        'POST',
                                                    )
                                                )
                                                    form.reset();
                                            }}
                                        >
                                            <label>
                                                Car name
                                                <input required name="car_name" />
                                            </label>
                                            <label>
                                                Seats
                                                <input required type="number" min="1" max="50" name="passengers" />
                                            </label>
                                            <label>
                                                Minimum fare (₹)
                                                <input
                                                    required
                                                    type="number"
                                                    min="0"
                                                    step=".01"
                                                    name="base_fare"
                                                />
                                            </label>
                                            <label>
                                                One-way (₹/km)
                                                <input
                                                    required
                                                    type="number"
                                                    min="0"
                                                    step=".01"
                                                    name="price_per_km_one_way"
                                                />
                                            </label>
                                            <label>
                                                Round trip (₹/km)
                                                <input
                                                    required
                                                    type="number"
                                                    min="0"
                                                    step=".01"
                                                    name="price_per_km"
                                                />
                                            </label>
                                            <label>
                                                Local (₹/hour)
                                                <input
                                                    required
                                                    type="number"
                                                    min="0"
                                                    step=".01"
                                                    name="price_per_hour"
                                                />
                                            </label>
                                            <Button>Add car</Button>
                                        </form>
                                    </Card>
                                    {cars.data?.data.map((car) => (
                                        <Card
                                            key={car.id}
                                            className="flex flex-wrap items-center justify-between gap-3 p-4"
                                        >
                                            <div>
                                                <strong>{car.car_name}</strong> · {car.passengers} seats
                                                <p>
                                                    One-way {money.format(car.one_way_rate)}/km · Round trip{' '}
                                                    {money.format(car.round_trip_rate)}/km · Local{' '}
                                                    {money.format(car.hourly_rate)}/hr
                                                </p>
                                            </div>
                                            <Button
                                                variant="outline"
                                                onClick={() =>
                                                    write('cars/' + car.id, {
                                                        car_name: car.car_name,
                                                        status: !car.status,
                                                    })
                                                }
                                            >
                                                {car.status ? 'Deactivate' : 'Activate'}
                                            </Button>
                                        </Card>
                                    ))}
                                </>
                            )}
                            {page === 'Appearance' && themes.data && <Appearance themes={themes.data} />}
                        </fieldset>
                    )}
                </div>{' '}
            </main>
        </div>
    );
}
