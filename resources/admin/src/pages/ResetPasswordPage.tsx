import { Link, useLocation } from 'react-router-dom';
import { AuthCard } from '@/components/auth-card';
import { PasswordRecovery } from '@/components/password-recovery';
import { Input } from '@/components/ui/input';
import { useAdminStore } from '@/lib/store';

export function ResetPasswordPage({ appName }: { appName: string }) {
    const { hash, key } = useLocation();
    const params = new URLSearchParams(hash.slice(1));
    const token = params.get('token');
    const setSession = useAdminStore((state) => state.setSession);
    return (
        <AuthCard appName={appName} title="Reset password">
            {token ? (
                <PasswordRecovery
                    key={key}
                    endpoint="/public/reset-password"
                    submitLabel="Reset password"
                    email={params.get('email') ?? ''}
                    onSuccess={() => setSession(null)}
                >
                    <input name="token" type="hidden" value={token} />
                    <label>
                        New password
                        <Input
                            name="password"
                            type="password"
                            required
                            minLength={8}
                            maxLength={72}
                            autoComplete="new-password"
                        />
                        <span className="text-xs text-muted-foreground">Use at least 8 characters.</span>
                    </label>
                    <label>
                        Confirm password
                        <Input
                            name="password_confirmation"
                            type="password"
                            required
                            minLength={8}
                            maxLength={72}
                            autoComplete="new-password"
                        />
                    </label>
                </PasswordRecovery>
            ) : (
                <p role="alert">Open the link in your email or request a new one.</p>
            )}
            <Link className="text-sm underline" to="/forgot-password" replace>
                Request a new link
            </Link>
        </AuthCard>
    );
}
