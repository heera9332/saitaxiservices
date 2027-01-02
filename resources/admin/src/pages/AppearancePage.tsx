import { useResource } from '@/hooks/use-admin-api';
import { AdminPage } from '@/components/admin-page';
import { Select, SelectTrigger, SelectValue, SelectContent, SelectItem } from '@/components/ui/select';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { apiRequest } from '@/lib/api';
import { applyThemeToDocument, RADIUS_OPTIONS, TOKEN_GROUPS } from '@/lib/theme';
import type { ThemeConfig, ThemeScope, ThemePreset, ThemeMode } from '@/types';

type Themes = Record<ThemeScope, ThemeConfig> & { presets: Record<string, ThemePreset> };

export default function AppearancePage() {
    const themes = useResource<Themes>('settings/theme');
    return (
        <AdminPage title="Appearance" loading={themes.isFetching} error={themes.error?.message}>
            {themes.data && <Appearance themes={themes.data} />}
        </AdminPage>
    );
}

function Appearance({ themes }: { themes: Themes }) {
    const client = useQueryClient();
    const [drafts, setDrafts] = useState<Partial<Record<ThemeScope, ThemeConfig>>>({});
    const [scope, setScope] = useState<ThemeScope>('admin');
    const [palette, setPalette] = useState<'light' | 'dark'>('light');
    const theme = drafts[scope] ?? themes[scope];
    const mutation = useMutation({
        mutationFn: (reset: boolean) =>
            apiRequest<{ theme: ThemeConfig; message: string }>(
                '/admin/settings/theme/' + scope + (reset ? '/reset' : ''),
                reset ? { method: 'POST' } : { method: 'PUT', body: JSON.stringify(theme) },
            ),
        onSuccess: async (result) => {
            const key = ['admin', 'settings/theme', ''];
            await client.cancelQueries({ queryKey: key });
            client.setQueryData<Themes>(key, (current) => current && { ...current, [scope]: result.theme });
            setDrafts((current) => ({ ...current, [scope]: undefined }));
            if (scope === 'admin') applyThemeToDocument(result.theme);
        },
    });
    function edit(changes: Partial<ThemeConfig>) {
        mutation.reset();
        setDrafts({ ...drafts, [scope]: { ...theme, ...changes } });
    }
    return (
        <fieldset disabled={mutation.isPending} className="grid min-w-0 gap-5">
            <div className="flex flex-wrap items-center gap-2">
                {(['admin', 'website'] as const).map((key) => (
                    <Button
                        key={key}
                        variant={scope === key ? 'default' : 'outline'}
                        onClick={() => {
                            setScope(key);
                            mutation.reset();
                        }}
                    >
                        {key === 'admin' ? 'Admin panel' : 'Public website'}
                    </Button>
                ))}
            </div>
            <Card className="grid gap-5 p-5">
                <div className="flex flex-wrap gap-2">
                    {Object.entries(themes.presets).map(([name, preset]) => (
                        <Button
                            key={name}
                            variant="outline"
                            aria-pressed={theme.preset === name}
                            className="aria-pressed:ring-2 aria-pressed:ring-ring"
                            onClick={() => edit({ preset: name, light: preset.light, dark: preset.dark })}
                        >
                            <span className="size-4 rounded-full" style={{ background: preset.swatch }} />
                            {preset.label}
                        </Button>
                    ))}
                </div>
                <div className="flex gap-4">
                    <label>
                        Default mode
                        <Select value={theme.mode} onValueChange={(mode) => edit({ mode: mode as ThemeMode })}>
                            <SelectTrigger aria-label="Default mode" className="w-full capitalize">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {['light', 'dark', 'system'].map((mode) => (
                                    <SelectItem key={mode} value={mode} className="capitalize">
                                        {mode}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </label>
                    <label>
                        Corner radius
                        <Select value={theme.radius} onValueChange={(radius) => edit({ radius })}>
                            <SelectTrigger aria-label="Corner radius" className="w-full">
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {RADIUS_OPTIONS.map((item) => (
                                    <SelectItem key={item.value} value={item.value}>
                                        {item.value}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </label>
                </div>
                <div className="flex items-center gap-2">
                    Edit palette{' '}
                    {(['light', 'dark'] as const).map((key) => (
                        <Button
                            key={key}
                            variant={key === palette ? 'secondary' : 'outline'}
                            onClick={() => setPalette(key)}
                        >
                            {key}
                        </Button>
                    ))}
                </div>
                <div
                    className="flex flex-wrap items-center justify-between gap-3 border p-5"
                    style={{
                        background: theme[palette]['--background'],
                        color: theme[palette]['--foreground'],
                        borderRadius: theme.radius,
                    }}
                >
                    Sai Taxi Services
                    <span
                        className="px-4 py-2 text-sm"
                        style={{
                            background: theme[palette]['--primary'],
                            color: theme[palette]['--primary-foreground'],
                            borderRadius: theme.radius,
                        }}
                    >
                        Book a ride
                    </span>
                </div>
                {TOKEN_GROUPS.filter((group) => !group.scope || group.scope === scope).map((group) => (
                    <details key={group.title}>
                        <summary className="cursor-pointer font-semibold">{group.title}</summary>
                        <div className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {group.tokens.map(({ key, label }) => (
                                <label key={key} className="flex items-center gap-2">
                                    <input
                                        className="h-9 w-12 p-1"
                                        type="color"
                                        value={theme[palette][key]}
                                        onChange={(e) =>
                                            edit({
                                                preset: 'custom',
                                                [palette]: { ...theme[palette], [key]: e.target.value },
                                            })
                                        }
                                    />
                                    {label}
                                </label>
                            ))}
                        </div>
                    </details>
                ))}
                <div className="flex flex-wrap items-center gap-3">
                    <Button onClick={() => mutation.mutate(false)}>Save {scope} theme</Button>
                    <Button variant="outline" onClick={() => mutation.mutate(true)}>
                        Restore defaults
                    </Button>
                    <span role="status">{mutation.error?.message ?? mutation.data?.message}</span>
                </div>
            </Card>
        </fieldset>
    );
}
