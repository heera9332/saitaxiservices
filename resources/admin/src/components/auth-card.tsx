import type { ReactNode } from 'react';
import { CarTaxiFront } from 'lucide-react';
import { Link } from 'react-router-dom';
import { Card } from '@/components/ui/card';

type AuthCardProps = {
    appName: string;
    title: string;
    children: ReactNode;
    signIn?: boolean;
};

export function AuthCard({ appName, title, children, signIn }: AuthCardProps) {
    return (
        <main className="grid min-h-dvh place-items-center bg-muted p-5">
            <Card className="grid w-full max-w-sm gap-5 p-6 sm:p-8">
                <div className="flex items-center gap-3">
                    <CarTaxiFront className="size-11 rounded-xl bg-primary p-2 text-primary-foreground" />
                    <span className="font-semibold">{appName}</span>
                </div>
                <h1 className="text-2xl font-bold tracking-tight">{title}</h1>
                {children}
                <div className="flex flex-wrap justify-between gap-3 border-t pt-4 text-sm underline-offset-4">
                    {signIn ? (
                        <Link className="font-medium underline" to="/signup">Sign up</Link>
                    ) : (
                        <Link className="font-medium underline" to="/signin" replace>Staff sign in</Link>
                    )}
                    <a className="text-muted-foreground hover:underline" href="/">Go to website</a>
                </div>
            </Card>
        </main>
    );
}
