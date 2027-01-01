import { useMutation } from '@tanstack/react-query';
import { Link, useLocation } from 'react-router-dom';
import { AuthCard } from '@/components/auth-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { apiRequest } from '@/lib/api';
import { useAdminStore } from '@/lib/store';

export function PasswordRecovery({ appName }: { appName: string }) {
    const { pathname, hash } = useLocation();
    const resetting = pathname === '/reset-password';
    const params = new URLSearchParams(hash.slice(1));
    const token = params.get('token');
    const missingLink = resetting && !token;
    const recovery = useMutation({
        gcTime: 0,
        mutationFn: (fields: FormData) =>
            apiRequest<{ message: string }>('/public' + pathname, {
                method: 'POST',
                body: JSON.stringify({ ...Object.fromEntries(fields), ...(resetting && { token }) }),
            }),
        onSuccess: () => {
            if (resetting) useAdminStore.getState().setSession(null);
        },
    });

    return (
        <AuthCard appName={appName} title={resetting ? 'Reset password' : 'Forgot password?'}>
            {recovery.data ? (
                <p role="status">{recovery.data.message}</p>
            ) : missingLink ? (
                <p role="alert">Open the link in your email or request a new one.</p>
            ) : (
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        recovery.mutate(new FormData(event.currentTarget));
                    }}
                >
                    <label>
                        Email
                        <Input name="email" type="email" required autoComplete="username" defaultValue={params.get('email') ?? ''} />
                    </label>
                    {resetting && (
                        <>
                            <label>
                                New password
                                <Input name="password" type="password" required minLength={8} maxLength={72} autoComplete="new-password" />
                                <span className="text-xs text-muted-foreground">Use at least 8 characters.</span>
                            </label>
                            <label>
                                Confirm password
                                <Input name="password_confirmation" type="password" required minLength={8} maxLength={72} autoComplete="new-password" />
                            </label>
                        </>
                    )}
                    {recovery.error && <p role="alert" className="text-destructive">{recovery.error.message}</p>}
                    <Button disabled={recovery.isPending}>
                        {recovery.isPending ? 'Please wait…' : resetting ? 'Reset password' : 'Send reset link'}
                    </Button>
                </form>
            )}
            {resetting && !recovery.data && (
                <Link className="text-sm underline" to="/forgot-password" replace>Request a new link</Link>
            )}
        </AuthCard>
    );
}
