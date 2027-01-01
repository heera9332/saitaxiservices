import { lazy, Suspense, useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useAdminStore } from '@/lib/store';
import { CarTaxiFront } from 'lucide-react';
import type { User } from '@/types';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { apiRequest } from '@/lib/api';

const AdminRoutes = lazy(async () => ({ default: (await import('@/Panel')).AdminRoutes }));

export function App({ appName }: { appName: string }) {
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
    if (token && profile.data) {
        return (
            <Suspense fallback={<p role="status" className="p-6">Loading admin panel…</p>}>
                <AdminRoutes appName={appName} user={profile.data.user} logout={() => setSession(null)} />
            </Suspense>
        );
    }
    return (
        <main className="grid min-h-dvh place-items-center bg-muted p-5">
            <Card className="w-full max-w-sm p-8">
                <CarTaxiFront className="mb-5 size-12 rounded-xl bg-primary p-2 text-primary-foreground" />
                <h1 className="text-2xl font-bold tracking-tight">{appName}</h1>
                <p className="mb-6 text-sm text-muted-foreground">Staff sign in</p>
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
