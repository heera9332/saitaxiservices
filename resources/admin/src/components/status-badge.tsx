import { Badge, type BadgeProps } from '@/components/ui/badge';

const variants: Record<string, BadgeProps['variant']> = {
    active: 'success',
    published: 'success',
    scheduled: 'info',
    draft: 'warning',
    completed: 'success',
    paid: 'success',
    processing: 'info',
    'on-hold': 'warning',
    'on hold': 'warning',
    'pending payment': 'warning',
    confirmed: 'info',
    'in progress': 'info',
    pending: 'warning',
    cancelled: 'destructive',
    failed: 'destructive',
    refunded: 'outline',
};

export function StatusBadge({ status }: { status: string | null }) {
    const label = status || 'Unknown';
    return <Badge variant={variants[label.toLowerCase()] ?? 'secondary'}>{label}</Badge>;
}
