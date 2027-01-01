import { lazy, Suspense, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, Navigate, useLocation } from 'react-router-dom';
import { PasswordRecovery } from '@/components/password-recovery';
import { useAdminStore } from '@/lib/store';
import { AuthCard } from '@/components/auth-card';
import { SignUp } from '@/components/sign-up';
import { Input } from '@/components/ui/input';
import type { User } from '@/types';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';
import { apiRequest } from '@/lib/api';

const AdminRoutes = lazy(async () => ({ default: (await import('@/Panel')).AdminRoutes }));

function AdminPanelSkeleton() {
    return (
        <div role="status" className="flex min-h-dvh motion-reduce:**:animate-none">
            <span className="sr-only">Loading admin panel…</span>
            <div className="hidden w-64 flex-col gap-4 border-r bg-sidebar p-4 md:flex">
                <Skeleton className="mb-4 h-9 w-44" />
                {Array.from({ length: 7 }, (_, index) => (
                    <Skeleton key={index} className="h-5 w-36" />
                ))}
                <Skeleton className="mt-auto h-10" />
            </div>
            <div className="min-w-0 flex-1">
                <div className="sticky top-0 z-10 flex h-14 items-center justify-between border-b bg-background px-4">
                    <Skeleton className="h-5 w-36" />
                    <Skeleton className="h-8 w-24" />
                </div>
                <div className="mx-auto grid max-w-7xl gap-5 p-4 lg:p-6">
                    <Skeleton className="h-8 w-40" />
                    <Card className="grid gap-5 p-4">
                        <Skeleton className="h-9 w-full max-w-sm" />
                        {Array.from({ length: 6 }, (_, index) => (
                            <div key={index} className="grid grid-cols-3 gap-6 sm:grid-cols-5">
                                <Skeleton className="h-5" />
                                <Skeleton className="h-5 w-3/4" />
                                <Skeleton className="hidden h-5 sm:block" />
                                <Skeleton className="hidden h-5 w-2/3 sm:block" />
                                <Skeleton className="h-5 w-3/4 justify-self-end" />
                            </div>
                        ))}
                    </Card>
                </div>
            </div>
        </div>
    );
}

export function App({ appName }: { appName: string }) {
    const location = useLocation();
    if (location.pathname === '/signup') return <SignUp appName={appName} />;
    if (location.pathname === '/forgot-password' || location.pathname === '/reset-password') {
        return <PasswordRecovery key={location.key} appName={appName} />;
    }
    return <StaffPanel appName={appName} />;
}

function StaffPanel({ appName }: { appName: string }) {
    const location = useLocation();
    const signingIn = location.pathname === '/signin';
    const client = useQueryClient();
    const token = useAdminStore((state) => state.token);
    const setSession = useAdminStore((state) => state.setSession);
    const profile = useQuery({
        queryKey: ['profile'],
        enabled: !!token,
        queryFn: ({ signal }) => apiRequest<{ user: User }>('/admin/me', { signal }),
    });
    const login = useMutation({
        gcTime: 0,
        mutationFn: (credentials: FormData) =>
            apiRequest<{ token: string; user: User }>('/admin/login', {
                method: 'POST',
                body: JSON.stringify(Object.fromEntries(credentials)),
            }),
        onSuccess: ({ user, token }) => {
            setSession(token);
            client.setQueryData(['profile'], { user });
        },
        onSettled: (): void => login.reset(),
        onError: (error) => setLoginError(error.message),
    });
    const [loginError, setLoginError] = useState('');
    const checking = login.isPending || (!!token && profile.isFetching);
    const error = loginError || profile.error?.message;
    if (!token && !signingIn) {
        return <Navigate to="/signin" replace state={{ from: location.pathname + location.search }} />;
    }
    if (token && profile.isPending) return <AdminPanelSkeleton />;
    if (token && profile.data) {
        if (signingIn) return <Navigate to={location.state?.from ?? '/'} replace />;
        return (
            <Suspense fallback={<AdminPanelSkeleton />}>
                <AdminRoutes appName={appName} user={profile.data.user} logout={() => setSession(null)} />
            </Suspense>
        );
    }
    return (
        <AuthCard appName={appName} title="Staff sign in" signIn>
            <form
                className="grid gap-4"
                onSubmit={(event) => {
                    event.preventDefault();
                    setLoginError('');
                    login.mutate(new FormData(event.currentTarget));
                }}
            >
                <label>
                    Email
                    <Input required name="email" type="email" autoComplete="username" />
                </label>
                <label>
                    Password
                    <Input required name="password" type="password" autoComplete="current-password" />
                </label>
                <Link to="/forgot-password" className="justify-self-end text-sm underline underline-offset-4">
                    Forgot password?
                </Link>
                {error && (
                    <p role="alert" className="text-destructive">
                        {error}
                    </p>
                )}
                <Button disabled={checking}>{checking ? 'Signing in…' : 'Sign in'}</Button>
            </form>
        </AuthCard>
    );
}
