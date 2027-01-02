import { useEffect, useState } from 'react';
import * as Dialog from '@radix-ui/react-dialog';
import { NavLink, useLocation } from 'react-router-dom';
import {
    CarTaxiFront,
    LayoutDashboard,
    CalendarDays,
    CreditCard,
    ShoppingBag,
    Users,
    UserRoundCog,
    Palette,
    Images,
    Newspaper,
    FileText,
    FolderTree,
    Settings,
    LogOut,
    PanelLeft,
    ChevronRight,
    ChevronsUpDown,
    ExternalLink,
    CarFront,
    X,
} from 'lucide-react';
import { Button } from '@/components/ui/button';
import { cn } from '@/lib/utils';
import { useSidebar } from '@/lib/store';
import type { User } from '@/types';

export const sections = [
    { page: 'Overview', path: '/', Icon: LayoutDashboard },
    { page: 'Bookings', path: '/bookings', Icon: CalendarDays },
    { page: 'Tour enquiries', path: '/tour-management', Icon: Users },
    { page: 'Cars', path: '/cars', Icon: CarFront },
    { page: 'Media library', path: '/media', Icon: Images },
    { page: 'Appearance', path: '/appearance', Icon: Palette },
    { page: 'Users', path: '/users', Icon: UserRoundCog },
    { page: 'Posts', path: '/posts', Icon: Newspaper },
    { page: 'Pages', path: '/pages', Icon: FileText },
    { page: 'Global Settings', path: '/settings/global', Icon: Settings },
    { page: 'Categories', path: '/categories', Icon: FolderTree },
    { page: 'Orders', path: '/orders', Icon: ShoppingBag },
    { page: 'Payments', path: '/settings/payments', Icon: CreditCard },
] as const;
type Props = { appName: string; user: User; logout: () => void };

const row =
    'flex h-8 w-full items-center gap-2 rounded-md px-2 text-sm hover:bg-sidebar-accent hover:text-sidebar-accent-foreground focus-visible:outline-sidebar-ring [&_svg]:size-4 [&_svg]:shrink-0';

function Navigation({
    appName,
    user,
    logout,
    compact = false,
    close,
}: Props & { compact?: boolean; close?: () => void }) {
    const [menu, setMenu] = useState<'account' | 'workspace' | null>(null);
    const [fleet, setFleet] = useState(true);
    const { pathname } = useLocation();
    useEffect(() => {
        if (pathname === '/tour-management' || pathname === '/cars') setFleet(true);
        setMenu(null);
    }, [pathname]);
    const initials = user.name
        .trim()
        .split(/\s+/)
        .slice(0, 2)
        .map((part) => part[0])
        .join('');
    function link({ page, path, Icon }: (typeof sections)[number]) {
        return (
            <NavLink
                key={path}
                end
                to={path}
                title={page}
                aria-label={page}
                onClick={close}
                className={cn(
                    row,
                    'aria-current:bg-sidebar-accent aria-current:font-medium aria-current:text-sidebar-accent-foreground',
                )}
            >
                <Icon />
                {!compact && page}
            </NavLink>
        );
    }
    const popup = 'absolute z-30 w-56 rounded-lg border bg-popover p-1 text-popover-foreground shadow-lg';
    return (
        <div
            className="flex h-full flex-col gap-2 bg-sidebar p-2 text-sidebar-foreground"
            onKeyDown={(e) => {
                if (e.key === 'Escape' && menu) {
                    e.preventDefault();
                    setMenu(null);
                }
            }}
            onBlur={(e) => {
                if (!e.currentTarget.contains(e.relatedTarget)) setMenu(null);
            }}
        >
            <div
                className="relative"
                onBlur={(e) => {
                    if (!e.currentTarget.contains(e.relatedTarget)) setMenu(null);
                }}
            >
                <button
                    aria-label="Switch workspace"
                    aria-expanded={menu === 'workspace'}
                    title={appName}
                    onClick={() => setMenu(menu === 'workspace' ? null : 'workspace')}
                    className={cn(
                        'flex w-full items-center gap-2 rounded-md text-left hover:bg-sidebar-accent',
                        !compact && 'p-2',
                    )}
                >
                    <CarTaxiFront className="size-8 shrink-0 rounded-lg bg-sidebar-primary p-1.5 text-sidebar-primary-foreground" />
                    {!compact && (
                        <>
                            <span className="grid min-w-0 flex-1 text-sm">
                                <strong className="truncate">{appName}</strong>
                                <span className="text-xs">Admin panel</span>
                            </span>
                            <ChevronsUpDown className="size-4" />
                        </>
                    )}
                </button>
                {menu === 'workspace' && (
                    <div className={cn(popup, 'top-full mt-1', compact && 'left-full ml-2 top-0')}>
                        <a className={row} href="/">
                            <ExternalLink />
                            Public website
                        </a>
                    </div>
                )}
            </div>
            <nav aria-label="Admin" className="flex min-h-0 flex-1 flex-col gap-1 overflow-y-auto">
                {!compact && <p className="px-2 py-2 text-xs font-medium opacity-70">Operations</p>}
                {link(sections[0])}
                {link(sections[1])}
                {link(sections[11])}
                {compact ? (
                    <>
                        {link(sections[2])}
                        {link(sections[3])}
                    </>
                ) : (
                    <>
                        <button className={row} aria-expanded={fleet} onClick={() => setFleet(!fleet)}>
                            <CarFront />
                            Fleet & tours
                            <ChevronRight className={cn('ml-auto transition-transform', fleet && 'rotate-90')} />
                        </button>
                        {fleet && (
                            <div className="ml-4 grid gap-1 border-l border-sidebar-border pl-3">
                                {link(sections[2])}
                                {link(sections[3])}
                            </div>
                        )}
                    </>
                )}
                {!compact && <p className="mt-4 px-2 py-2 text-xs font-medium opacity-70">Content</p>}
                {link(sections[7])}
                {link(sections[10])}
                {link(sections[8])}
                {link(sections[4])}
                {!compact && <p className="mt-4 px-2 py-2 text-xs font-medium opacity-70">Settings</p>}
                {link(sections[9])}
                {link(sections[12])}
                {user.role === 'admin' && link(sections[6])}
                {link(sections[5])}
            </nav>
            <div
                className="relative"
                onBlur={(e) => {
                    if (!e.currentTarget.contains(e.relatedTarget)) setMenu(null);
                }}
            >
                <button
                    aria-expanded={menu === 'account'}
                    aria-label="Account menu"
                    title={user.name}
                    onClick={() => setMenu(menu === 'account' ? null : 'account')}
                    className={cn(
                        'flex w-full items-center gap-2 rounded-md text-left hover:bg-sidebar-accent',
                        !compact && 'p-2',
                    )}
                >
                    <span className="grid size-8 shrink-0 place-items-center rounded-lg bg-muted text-xs font-semibold text-foreground">
                        {initials}
                    </span>
                    {!compact && (
                        <>
                            <span className="grid min-w-0 flex-1 text-sm">
                                <strong className="truncate">{user.name}</strong>
                                <span className="truncate text-xs">{user.email}</span>
                            </span>
                            <ChevronsUpDown className="size-4" />
                        </>
                    )}
                </button>
                {menu === 'account' && (
                    <div className={cn(popup, 'bottom-full mb-1', compact && 'left-full ml-2 bottom-0')}>
                        <p className="truncate border-b p-2 text-xs">{user.email}</p>
                        <button
                            className={row}
                            onClick={() => {
                                close?.();
                                logout();
                            }}
                        >
                            <LogOut />
                            Sign out
                        </button>
                    </div>
                )}
            </div>
        </div>
    );
}

export function AppSidebar(props: Props) {
    const { collapsed, toggle } = useSidebar();
    return (
        <aside
            className={cn(
                'sticky top-0 z-20 hidden h-dvh shrink-0 border-r border-sidebar-border transition-[width] md:block',
                collapsed ? 'w-[3.0625rem]' : 'w-64',
            )}
        >
            <Navigation {...props} compact={collapsed} />
            <button
                aria-label="Toggle sidebar"
                tabIndex={-1}
                onClick={toggle}
                className="absolute inset-y-0 -right-1 w-2 cursor-ew-resize hover:bg-sidebar-border/50"
            />
        </aside>
    );
}

export function SidebarTrigger(props: Props) {
    const { collapsed, toggle, mobile, setMobile } = useSidebar();
    useEffect(() => {
        const desktop = matchMedia('(min-width: 48rem)');
        function shortcut(e: KeyboardEvent) {
            if ((e.metaKey || e.ctrlKey) && e.key.toLowerCase() === 'b') {
                e.preventDefault();
                if (desktop.matches) toggle();
                else setMobile(!useSidebar.getState().mobile);
            }
        }
        const close = () => setMobile(false);
        desktop.addEventListener('change', close);
        window.addEventListener('keydown', shortcut);
        return () => {
            desktop.removeEventListener('change', close);
            window.removeEventListener('keydown', shortcut);
        };
    }, [toggle, setMobile]);
    return (
        <>
            <Button
                className="hidden size-7 md:inline-flex"
                variant="ghost"
                size="icon"
                aria-expanded={!collapsed}
                aria-label="Toggle sidebar"
                title="Toggle sidebar (Ctrl/⌘ B)"
                onClick={toggle}
            >
                <PanelLeft />
            </Button>
            <Dialog.Root open={mobile} onOpenChange={setMobile}>
                <Dialog.Trigger asChild>
                    <Button className="size-7 md:hidden" variant="ghost" size="icon" aria-label="Open navigation">
                        <PanelLeft />
                    </Button>
                </Dialog.Trigger>
                <Dialog.Portal>
                    <Dialog.Overlay className="fixed inset-0 z-40 bg-black/50" />
                    <Dialog.Content
                        aria-describedby={undefined}
                        className="fixed inset-y-0 left-0 z-50 w-72 max-w-[90vw] bg-sidebar pt-9"
                    >
                        <Dialog.Title className="sr-only">Admin navigation</Dialog.Title>
                        <Dialog.Close
                            className="absolute right-3 top-2 text-sidebar-foreground"
                            aria-label="Close navigation"
                        >
                            <X className="size-5" />
                        </Dialog.Close>
                        <Navigation {...props} close={() => setMobile(false)} />
                    </Dialog.Content>
                </Dialog.Portal>
            </Dialog.Root>
        </>
    );
}
