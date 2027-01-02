import { useIsFetching, useIsMutating, useMutation, useQueryClient } from '@tanstack/react-query';
import { ChevronRight, RefreshCw } from 'lucide-react';
import { Button } from '@/components/ui/button';
import { apiRequest } from '@/lib/api';
import type { User } from '@/types';
import { Link, matchPath, Outlet, useLocation } from 'react-router-dom';
import { AppSidebar, SidebarTrigger, sections } from '@/components/app-sidebar';
import { useAdminStore } from '@/lib/store';

export default function AdminLayout({ appName, user }: { appName: string; user: User }) {
    const location = useLocation();
    const page = sections.find(({ path }) => matchPath(path, location.pathname))?.page;
    const client = useQueryClient();
    const setSession = useAdminStore((state) => state.setSession);
    const logout = useMutation({
        mutationFn: () => apiRequest('/admin/logout', { method: 'POST' }),
        onSuccess: () => setSession(null),
    });
    const sidebar = { appName, user, logout: () => logout.mutate() };
    const fetching = useIsFetching({ queryKey: ['admin'] });
    const mutating = useIsMutating();
    const busy = fetching > 0 || mutating > 0;
    function refresh() {
        logout.reset();
        void client.refetchQueries({ queryKey: ['admin'], type: 'active' });
    }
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
                    {logout.error && (
                        <p role="alert" className="mb-4 text-destructive">
                            {logout.error.message}
                        </p>
                    )}
                    <Outlet context={user} />
                </div>
            </main>
        </div>
    );
}
