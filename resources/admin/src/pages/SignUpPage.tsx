import { useMutation } from '@tanstack/react-query';
import { AuthCard } from '@/components/auth-card';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { apiRequest } from '@/lib/api';

export function SignUpPage({ appName }: { appName: string }) {
    const signup = useMutation({
        gcTime: 0,
        mutationFn: (fields: FormData) =>
            apiRequest<{ message: string }>('/public/signup', {
                method: 'POST',
                body: JSON.stringify(Object.fromEntries(fields)),
            }),
    });

    return (
        <AuthCard appName={appName} title={signup.data ? 'Account created' : 'Sign up'}>
            {signup.data ? (
                <>
                    <p role="status" className="text-sm">
                        {signup.data.message}
                    </p>
                    <Button asChild>
                        <a href="/#book">Book a ride</a>
                    </Button>
                </>
            ) : (
                <form
                    className="grid gap-4"
                    onSubmit={(event) => {
                        event.preventDefault();
                        signup.mutate(new FormData(event.currentTarget));
                    }}
                >
                    <p className="text-sm text-muted-foreground">
                        Create a customer account. Staff access requires approval from an administrator.
                    </p>
                    <label>
                        Full name
                        <Input name="name" required autoComplete="name" maxLength={255} />
                    </label>
                    <label>
                        Email
                        <Input name="email" type="email" required autoComplete="email" maxLength={255} />
                    </label>
                    <label>
                        Phone (optional)
                        <Input name="phone" type="tel" autoComplete="tel" maxLength={30} />
                    </label>
                    <label>
                        Password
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
                    {signup.error && (
                        <p role="alert" className="text-destructive">
                            {signup.error.message}
                        </p>
                    )}
                    <Button disabled={signup.isPending}>
                        {signup.isPending ? 'Creating account…' : 'Create account'}
                    </Button>
                </form>
            )}
        </AuthCard>
    );
}
