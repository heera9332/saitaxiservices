import type { ThemeConfig, ThemeMode } from '@/types';

const ADMIN_THEME_STORAGE_KEY = 'sai-taxi-admin-theme';
const ADMIN_MODE_STORAGE_KEY = 'sai-taxi-admin-mode';

export const TOKEN_GROUPS: { title: string; scope?: 'admin'; tokens: { key: string; label: string }[] }[] = [
    {
        title: 'Brand & Actions',
        tokens: [
            { key: '--primary', label: 'Primary' },
            { key: '--primary-foreground', label: 'Primary Foreground' },
            { key: '--secondary', label: 'Secondary' },
            { key: '--secondary-foreground', label: 'Secondary Foreground' },
            { key: '--accent', label: 'Accent' },
            { key: '--accent-foreground', label: 'Accent Foreground' },
            { key: '--destructive', label: 'Destructive' },
            { key: '--destructive-foreground', label: 'Destructive Foreground' },
        ],
    },
    {
        title: 'Surfaces & Borders',
        tokens: [
            { key: '--background', label: 'Background' },
            { key: '--foreground', label: 'Foreground' },
            { key: '--card', label: 'Card' },
            { key: '--card-foreground', label: 'Card Foreground' },
            { key: '--muted', label: 'Muted' },
            { key: '--muted-foreground', label: 'Muted Foreground' },
            { key: '--border', label: 'Border' },
            { key: '--input', label: 'Input' },
            { key: '--ring', label: 'Focus Ring' },
        ],
    },
    {
        title: 'Admin Sidebar',
        scope: 'admin',
        tokens: [
            { key: '--sidebar', label: 'Sidebar BG' },
            { key: '--sidebar-foreground', label: 'Sidebar Text' },
            { key: '--sidebar-primary', label: 'Sidebar Primary' },
            { key: '--sidebar-primary-foreground', label: 'Sidebar Primary Text' },
            { key: '--sidebar-accent', label: 'Sidebar Accent' },
            { key: '--sidebar-accent-foreground', label: 'Sidebar Accent Text' },
            { key: '--sidebar-border', label: 'Sidebar Border' },
        ],
    },
];

export const RADIUS_OPTIONS = [
    { label: '0', value: '0rem' },
    { label: '0.25', value: '0.25rem' },
    { label: '0.375', value: '0.375rem' },
    { label: '0.5', value: '0.5rem' },
    { label: '0.625', value: '0.625rem' },
    { label: '0.75', value: '0.75rem' },
    { label: '1.0', value: '1rem' },
];

export function resolveEffectiveMode(mode: ThemeMode): 'light' | 'dark' {
    if (mode === 'system') {
        return window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
    }
    return mode;
}

export function applyThemeToDocument(theme: ThemeConfig, overrideMode?: ThemeMode): void {
    const root = document.documentElement;
    const mode = resolveEffectiveMode(overrideMode ?? theme.mode ?? 'light');

    root.classList.toggle('dark', mode === 'dark');
    root.style.setProperty('--radius', theme.radius || '0.625rem');

    const palette = mode === 'dark' ? theme.dark : theme.light;
    if (palette) {
        Object.entries(palette).forEach(([token, value]) => {
            root.style.setProperty(token, value);
        });
    }
}

export function saveAdminThemeCache(theme: ThemeConfig): void {
    try {
        localStorage.setItem(ADMIN_THEME_STORAGE_KEY, JSON.stringify(theme));
    } catch {
        // Ignore storage quota errors
    }
}

export function getAdminThemeCache(): ThemeConfig | null {
    try {
        const raw = localStorage.getItem(ADMIN_THEME_STORAGE_KEY);
        return raw ? (JSON.parse(raw) as ThemeConfig) : null;
    } catch {
        return null;
    }
}

export function saveAdminMode(mode: ThemeMode): void {
    try {
        localStorage.setItem(ADMIN_MODE_STORAGE_KEY, mode);
    } catch {
        // Ignore storage quota errors
    }
}

export function getAdminMode(): ThemeMode | null {
    try {
        const raw = localStorage.getItem(ADMIN_MODE_STORAGE_KEY);
        if (raw === 'light' || raw === 'dark' || raw === 'system') {
            return raw;
        }
        return null;
    } catch {
        return null;
    }
}
