import { useState, useEffect, type ReactNode } from 'react';
import { createRoot } from 'react-dom/client';
import { CarTaxiFront, LayoutDashboard, CalendarDays, Users, Palette, LogOut, RefreshCw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { apiRequest, getToken, setToken } from '@/lib/api';
import { Appearance, type Themes } from '@/Appearance';
import type { User, Booking, Driver, VehicleType, DashboardStats } from '@/types';

const root = document.getElementById('admin-root')!;
const pages = {
    Overview: LayoutDashboard,
    Bookings: CalendarDays,
    Drivers: Users,
    Vehicles: CarTaxiFront,
    Appearance: Palette,
};
type Page = keyof typeof pages;
type Dashboard = { stats: DashboardStats; recent_bookings: Booking[] };
type Records = {
    dashboard: Dashboard;
    drivers: Driver[];
    vehicles: VehicleType[];
    themes: Themes;
    bookings: Booking[];
    lastPage: number;
};
const money = new Intl.NumberFormat('en-IN', { style: 'currency', currency: 'INR' });
function App() {
    const [user, setUser] = useState<User | null>(null);
    const [checking, setChecking] = useState(!!getToken());
    const [error, setError] = useState('');
    useEffect(() => {
        function clear() {
            setUser(null);
        }
        window.addEventListener('auth:unauthorized', clear);
        if (getToken())
            apiRequest<{ user: User }>('/admin/me')
                .then((data) => setUser(data.user))
                .catch((e) => setError(e.message))
                .finally(() => setChecking(false));
        return () => window.removeEventListener('auth:unauthorized', clear);
    }, []);
    if (user)
        return (
            <Panel
                user={user}
                logout={() => {
                    setToken(null);
                    setUser(null);
                }}
            />
        );
    return (
        <main className="grid min-h-dvh place-items-center bg-muted p-5">
            <Card className="w-full max-w-sm p-8">
                <CarTaxiFront className="mb-5 size-12 rounded-xl bg-primary p-2 text-primary-foreground" />
                <h1 className="text-2xl font-bold tracking-tight">{root.dataset.appName}</h1>
                <p className="mb-6 text-sm text-muted-foreground">Staff sign in</p>
                <form
                    className="grid gap-4"
                    onSubmit={async (event) => {
                        event.preventDefault();
                        setChecking(true);
                        setError('');
                        try {
                            const result = await apiRequest<{ token: string; user: User }>('/admin/login', {
                                method: 'POST',
                                body: JSON.stringify(Object.fromEntries(new FormData(event.currentTarget))),
                            });
                            setToken(result.token);
                            setUser(result.user);
                        } catch (e) {
                            setError((e as Error).message);
                        } finally {
                            setChecking(false);
                        }
                    }}
                >
                    <label>
                        Email
                        <input required name="email" type="email" autoComplete="username" />
                    </label>
                    <label>
                        Password
                        <input required name="password" type="password" autoComplete="current-password" />
                    </label>
                    {error && (
                        <p role="alert" className="text-destructive">
                            {error}
                        </p>
                    )}
                    <Button disabled={checking}>{checking ? 'Signing in…' : 'Sign in'}</Button>
                </form>
            </Card>
        </main>
    );
}
async function loadRecords(page: number, search: string): Promise<Records> {
    const [dashboard, drivers, vehicles, themes, bookings] = await Promise.all([
        apiRequest<Dashboard>('/admin/dashboard'),
        apiRequest<{ data: Driver[] }>('/admin/drivers'),
        apiRequest<{ data: VehicleType[] }>('/admin/vehicle-types'),
        apiRequest<Themes>('/admin/settings/theme'),
        apiRequest<{ data: Booking[]; meta: { last_page: number } }>(
            '/admin/bookings?page=' + page + '&search=' + encodeURIComponent(search),
        ),
    ]);
    return {
        dashboard,
        drivers: drivers.data,
        vehicles: vehicles.data,
        themes,
        bookings: bookings.data,
        lastPage: bookings.meta.last_page,
    };
}
function Panel({ user, logout }: { user: User; logout: () => void }) {
    const [page, setPage] = useState<Page>('Overview');
    const [number, setNumber] = useState(1);
    const [search, setSearch] = useState('');
    const [revision, refresh] = useState(0);
    const [records, setRecords] = useState<Records>();
    const [error, setError] = useState('');
    const [busy, setBusy] = useState(true);
    useEffect(() => {
        let current = true;
        setBusy(true);
        setError('');
        loadRecords(number, search)
            .then((data) => {
                if (current) setRecords(data);
            })
            .catch((e) => {
                if (current) setError(e.message);
            })
            .finally(() => {
                if (current) setBusy(false);
            });
        return () => {
            current = false;
        };
    }, [revision, number, search]);
    async function write(path: string, body: object, method = 'PATCH') {
        setBusy(true);
        setError('');
        try {
            await apiRequest('/admin/' + path, { method, body: JSON.stringify(body) });
            refresh((value) => value + 1);
            return true;
        } catch (e) {
            setError((e as Error).message);
            setBusy(false);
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
                        {records?.drivers.map((driver) => (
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
    return (
        <div className="min-h-dvh bg-muted/40 lg:grid lg:grid-cols-[15rem_1fr]">
            <aside className="flex flex-col gap-6 border-r border-sidebar-border bg-sidebar p-5 text-sidebar-foreground">
                <h1 className="flex items-center gap-2 font-bold">
                    <CarTaxiFront className="size-9 rounded-lg bg-sidebar-primary p-2 text-sidebar-primary-foreground" />
                    {root.dataset.appName}
                </h1>
                <nav className="flex flex-wrap gap-1 lg:flex-col">
                    {(Object.keys(pages) as Page[]).map((key) => {
                        const Icon = pages[key];
                        return (
                            <Button
                                variant="ghost"
                                className="justify-start aria-current:bg-sidebar-accent aria-current:text-sidebar-accent-foreground"
                                aria-current={key === page ? 'page' : undefined}
                                key={key}
                                onClick={() => setPage(key)}
                            >
                                <Icon />
                                {key}
                            </Button>
                        );
                    })}
                </nav>
                <div className="mt-auto text-sm">
                    {user.name}
                    <Button
                        variant="ghost"
                        onClick={async () => {
                            if (await write('logout', {}, 'POST')) logout();
                        }}
                    >
                        <LogOut />
                        Sign out
                    </Button>
                </div>
            </aside>
            <main className="mx-auto w-full max-w-6xl min-w-0 p-4 md:p-9">
                <header className="mb-6 flex items-center justify-between">
                    <h2 className="text-3xl font-bold tracking-tight">{page}</h2>
                    <Button disabled={busy} variant="outline" onClick={() => refresh((v) => v + 1)}>
                        <RefreshCw />
                        {busy ? 'Loading…' : 'Refresh'}
                    </Button>
                </header>
                {error && (
                    <p role="alert" className="mb-4 text-destructive">
                        {error}
                    </p>
                )}
                {records && (
                    <fieldset disabled={busy} className="grid min-w-0 gap-3 text-sm">
                        {page === 'Overview' && (
                            <>
                                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                    {Object.entries(records.dashboard.stats).map(([key, value]) => (
                                        <Card key={key} className="p-5">
                                            <p className="capitalize text-muted-foreground">
                                                {key.replaceAll('_', ' ')}
                                            </p>
                                            <strong className="text-2xl">
                                                {key === 'completed_revenue' ? money.format(value) : value}
                                            </strong>
                                        </Card>
                                    ))}
                                </div>
                                <h3 className="mt-5 text-lg font-semibold">Recent bookings</h3>
                                {records.dashboard.recent_bookings.map(ride)}
                                {!records.dashboard.recent_bookings.length && 'No bookings yet.'}
                            </>
                        )}
                        {page === 'Bookings' && (
                            <>
                                <form
                                    className="flex flex-wrap gap-2"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        setNumber(1);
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
                                {records.bookings.map(ride)}
                                {!records.bookings.length && 'No matching bookings.'}
                                <div className="flex items-center gap-3">
                                    <Button disabled={number === 1} onClick={() => setNumber(number - 1)}>
                                        Previous
                                    </Button>
                                    {number} / {records.lastPage}
                                    <Button
                                        disabled={number >= records.lastPage}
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
                                                    {records.vehicles.map((v) => (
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
                            records.drivers.map((d) => (
                                <Card key={d.id} className="flex flex-wrap items-center justify-between gap-2 p-4">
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
                            records.vehicles.map((v) => (
                                <Card key={v.id} className="flex flex-wrap items-center justify-between gap-2 p-4">
                                    <div>
                                        <strong>{v.name}</strong> · {v.capacity} seats
                                        <p>
                                            {money.format(v.base_fare)} + {money.format(v.per_km_rate)}/km
                                        </p>
                                    </div>
                                    <Button
                                        variant="outline"
                                        onClick={() => write('vehicle-types/' + v.id, { is_active: !v.is_active })}
                                    >
                                        {v.is_active ? 'Deactivate' : 'Activate'}
                                    </Button>
                                </Card>
                            ))}
                        {page === 'Appearance' && (
                            <Appearance
                                initial={records.themes}
                                onSaved={(themes) => setRecords({ ...records, themes })}
                            />
                        )}
                    </fieldset>
                )}
            </main>
        </div>
    );
}
createRoot(root).render(<App />);
