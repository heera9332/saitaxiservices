import { useState } from 'react';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { apiRequest } from '@/lib/api';
import { applyThemeToDocument, RADIUS_OPTIONS, TOKEN_GROUPS } from '@/lib/theme';
import type { ThemeConfig, ThemeScope, ThemePreset, ThemeMode } from '@/types';

export type Themes = Record<ThemeScope, ThemeConfig> & { presets: Record<string, ThemePreset> };

export function Appearance({ initial, onSaved }: { initial: Themes; onSaved: (themes: Themes) => void }) {
    const [themes, setThemes] = useState(initial);
    const [scope, setScope] = useState<ThemeScope>('admin');
    const [palette, setPalette] = useState<'light' | 'dark'>('light');
    const [message, setMessage] = useState('');
    const [busy, setBusy] = useState(false);
    const theme = themes[scope];
    function edit(changes: Partial<ThemeConfig>) {
        setMessage('');
        setThemes({ ...themes, [scope]: { ...theme, ...changes } });
    }
    async function save(reset: boolean) {
        setBusy(true);
        try {
            const result = await apiRequest<{ theme: ThemeConfig; message: string }>(
                '/admin/settings/theme/' + scope + (reset ? '/reset' : ''),
                reset ? { method: 'POST' } : { method: 'PUT', body: JSON.stringify(theme) },
            );
            edit(result.theme);
            onSaved({ ...initial, [scope]: result.theme });
            if (scope === 'admin') applyThemeToDocument(result.theme);
            setMessage(result.message);
        } catch (error) {
            setMessage(String(error));
        } finally {
            setBusy(false);
        }
    }
    return (
        <fieldset disabled={busy} className="grid min-w-0 gap-5">
            <div className="flex flex-wrap items-center gap-2">
                {(['admin', 'website'] as const).map((key) => (
                    <Button
                        key={key}
                        variant={scope === key ? 'default' : 'outline'}
                        onClick={() => {
                            setScope(key);
                            setMessage('');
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
                        <select value={theme.mode} onChange={(e) => edit({ mode: e.target.value as ThemeMode })}>
                            {['light', 'dark', 'system'].map((mode) => (
                                <option key={mode}>{mode}</option>
                            ))}
                        </select>
                    </label>
                    <label>
                        Corner radius
                        <select value={theme.radius} onChange={(e) => edit({ radius: e.target.value })}>
                            {RADIUS_OPTIONS.map((item) => (
                                <option key={item.value}>{item.value}</option>
                            ))}
                        </select>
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
                    <Button onClick={() => save(false)}>Save {scope} theme</Button>
                    <Button variant="outline" onClick={() => save(true)}>
                        Restore defaults
                    </Button>
                    <span role="status">{message}</span>
                </div>
            </Card>
        </fieldset>
    );
}
