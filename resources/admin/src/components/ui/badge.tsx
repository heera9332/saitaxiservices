import * as React from 'react';
import { Slot } from '@radix-ui/react-slot';
import { cva, type VariantProps } from 'class-variance-authority';
import { cn } from '@/lib/utils';

export const badgeVariants = cva(
    'inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-medium transition-colors capitalize',
    {
        variants: {
            variant: {
                default: 'border-transparent bg-primary text-primary-foreground',
                secondary: 'border-transparent bg-secondary text-secondary-foreground',
                destructive: 'border-transparent bg-destructive text-destructive-foreground',
                outline: 'border-border text-foreground',
                ghost: 'border-transparent hover:bg-accent hover:text-accent-foreground',
                link: 'border-transparent text-primary underline-offset-4 hover:underline',
                success: 'border-emerald-500/20 bg-emerald-500/15 text-emerald-700 dark:text-emerald-300',
                warning: 'border-amber-500/25 bg-amber-500/15 text-amber-800 dark:text-amber-300',
                info: 'border-blue-500/20 bg-blue-500/15 text-blue-700 dark:text-blue-300',
            },
        },
        defaultVariants: {
            variant: 'default',
        },
    },
);

export interface BadgeProps extends React.HTMLAttributes<HTMLDivElement>, VariantProps<typeof badgeVariants> {
    asChild?: boolean;
}

export function Badge({ className, variant = 'default', asChild = false, ...props }: BadgeProps) {
    const Comp = asChild ? Slot : 'div';
    return (
        <Comp
            data-slot="badge"
            data-variant={variant}
            className={cn(badgeVariants({ variant }), className)}
            {...props}
        />
    );
}
