import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Link, Navigate, useLocation } from 'react-router-dom';
import { AdminPanelSkeleton } from '@/components/admin-panel-skeleton';
import { AuthCard } from '@/components/auth-card';
import { Input } from '@/components/ui/input';
import { Button } from '@/components/ui/button';
import { useProfile } from '@/hooks/use-profile';
import { apiRequest } from '@/lib/api';
import { useAdminStore } from '@/lib/store';
import type { User } from '@/types';

export function SignInPage({ appName }: { appName: string }) {
    const location = useLocation();
    const { token, profile } = useProfile();
    const client = useQueryClient();
    const setSession = useAdminStore((state) => state.setSession);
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

    if (token && profile.isPending) return <AdminPanelSkeleton />;
    if (token && profile.data) return <Navigate to={location.state?.from ?? '/'} replace />;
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
