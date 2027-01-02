import type { ReactNode } from 'react';

type AdminPageProps = {
    title: string;
    children: ReactNode;
    actions?: ReactNode;
    error?: string;
    pending?: boolean;
    loading?: boolean;
};

export function AdminPage({ title, children, actions, error, pending, loading }: AdminPageProps) {
    return (
        <>
            <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
                <h1 className="text-2xl font-semibold tracking-tight">{title}</h1>
                {actions}
            </div>
            {error && (
                <p role="alert" className="mb-4 text-destructive">
                    {error}
                </p>
            )}
            <fieldset
                disabled={pending}
                aria-busy={pending || loading}
                className="grid min-w-0 grid-cols-1 gap-3 text-sm"
            >
                {children}
            </fieldset>
        </>
    );
}
