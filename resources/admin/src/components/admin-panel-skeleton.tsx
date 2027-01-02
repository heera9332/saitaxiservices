import { Card } from '@/components/ui/card';
import { Skeleton } from '@/components/ui/skeleton';

export function AdminPanelSkeleton() {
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
