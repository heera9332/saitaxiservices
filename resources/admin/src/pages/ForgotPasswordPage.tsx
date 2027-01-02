import { AuthCard } from '@/components/auth-card';
import { PasswordRecovery } from '@/components/password-recovery';

export function ForgotPasswordPage({ appName }: { appName: string }) {
    return (
        <AuthCard appName={appName} title="Forgot password?">
            <PasswordRecovery endpoint="/public/forgot-password" submitLabel="Send reset link" />
        </AuthCard>
    );
}
