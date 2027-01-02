import { Link } from 'react-router-dom';
import { CalendarDays, CarFront, IndianRupee, ArrowUpRight } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import type { Booking, DashboardStats } from '@/types';
import { useResource } from '@/hooks/use-admin-api';
import { money } from '@/lib/money';
import { BookingList } from '@/components/booking-list';

type Dashboard = { stats: DashboardStats; recent_bookings: Booking[] };

export default function DashboardPage() {
    const dashboard = useResource<Dashboard>('dashboard');
    const stats = dashboard.data?.stats;
    return (
        <BookingList
            title="Dashboard"
            recent={{ data: dashboard.data?.recent_bookings ?? [], meta: { total: stats?.total_bookings ?? 0 } }}
            loading={dashboard.isFetching}
            error={dashboard.error?.message}
        >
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
                            <strong className="break-words text-2xl tracking-tight tabular-nums">{value}</strong>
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
        </BookingList>
    );
}
