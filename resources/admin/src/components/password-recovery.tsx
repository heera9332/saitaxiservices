import { useMutation } from '@tanstack/react-query';
import type { ReactNode } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { apiRequest } from '@/lib/api';

type PasswordRecoveryProps = {
    endpoint: '/public/forgot-password' | '/public/reset-password';
    submitLabel: string;
    email?: string;
    onSuccess?: () => void;
    children?: ReactNode;
};

export function PasswordRecovery({ endpoint, submitLabel, email, onSuccess, children }: PasswordRecoveryProps) {
    const recovery = useMutation({
        gcTime: 0,
        mutationFn: (fields: FormData) =>
            apiRequest<{ message: string }>(endpoint, {
                method: 'POST',
                body: JSON.stringify(Object.fromEntries(fields)),
            }),
        onSuccess,
    });

    if (recovery.data) return <p role="status">{recovery.data.message}</p>;

    return (
        <form
            className="grid gap-4"
            onSubmit={(event) => {
                event.preventDefault();
                recovery.mutate(new FormData(event.currentTarget));
            }}
        >
            <label>
                Email
                <Input name="email" type="email" required autoComplete="username" defaultValue={email} />
            </label>
            {children}
            {recovery.error && (
                <p role="alert" className="text-destructive">
                    {recovery.error.message}
                </p>
            )}
            <Button disabled={recovery.isPending}>{recovery.isPending ? 'Please wait…' : submitLabel}</Button>
        </form>
    );
}
