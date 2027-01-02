import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { AdminPage } from '@/components/admin-page';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Switch } from '@/components/ui/switch';
import { Textarea } from '@/components/ui/textarea';
import { useResource } from '@/hooks/use-admin-api';
import { apiRequest } from '@/lib/api';
import type { PaymentSettings } from '@/types';

type Draft = {
    currency: string;
    cod: { enabled: boolean; title: string; description: string };
    razorpay: {
        enabled: boolean;
        title: string;
        description: string;
        key_id: string;
        key_secret: string;
        webhook_secret: string;
        sandbox: boolean;
    };
};

export default function PaymentSettingsPage() {
    const client = useQueryClient();
    const settings = useResource<PaymentSettings>('settings/payments');
    const [draft, setDraft] = useState<Draft | null>(null);

    const form: Draft | null =
        draft ??
        (settings.data
            ? {
                  currency: settings.data.currency,
                  cod: { ...settings.data.cod },
                  razorpay: {
                      enabled: settings.data.razorpay.enabled,
                      title: settings.data.razorpay.title,
                      description: settings.data.razorpay.description,
                      key_id: settings.data.razorpay.key_id,
                      key_secret: '',
                      webhook_secret: '',
                      sandbox: settings.data.razorpay.sandbox,
                  },
              }
            : null);

    const save = useMutation({
        mutationFn: (payload: Draft) =>
            apiRequest<PaymentSettings>('/admin/settings/payments', {
                method: 'PUT',
                body: JSON.stringify(payload),
            }),
        onSuccess: (result) => {
            client.setQueryData(['admin', 'settings/payments', ''], result);
            setDraft(null);
        },
    });

    function update(updater: (current: Draft) => Draft) {
        if (!form) return;
        save.reset();
        setDraft(updater(form));
    }

    return (
        <AdminPage
            title="Payment Settings"
            loading={settings.isFetching}
            pending={save.isPending}
            error={settings.error?.message || save.error?.message}
        >
            {settings.isPending && <p>Loading payment settings…</p>}
            {form && settings.data && (
                <form
                    className="grid max-w-3xl gap-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        save.mutate(form);
                    }}
                >
                    <Card className="grid gap-4 p-6">
                        <div className="flex items-center justify-between gap-4">
                            <div>
                                <h2 className="text-lg font-semibold">Cash on Delivery (COD)</h2>
                                <p className="text-sm text-muted-foreground">
                                    Let customers confirm their order now and pay cash to the driver.
                                </p>
                            </div>
                            <Switch
                                checked={form.cod.enabled}
                                onCheckedChange={(enabled) =>
                                    update((current) => ({ ...current, cod: { ...current.cod, enabled } }))
                                }
                            />
                        </div>
                        <label className="grid gap-1 text-sm font-medium">
                            Method title
                            <Input
                                value={form.cod.title}
                                onChange={(e) =>
                                    update((current) => ({ ...current, cod: { ...current.cod, title: e.target.value } }))
                                }
                            />
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Description
                            <Textarea
                                rows={2}
                                value={form.cod.description}
                                onChange={(e) =>
                                    update((current) => ({
                                        ...current,
                                        cod: { ...current.cod, description: e.target.value },
                                    }))
                                }
                            />
                        </label>
                    </Card>

                    <Card className="grid gap-4 p-6">
                        <div className="flex items-center justify-between gap-4">
                            <div>
                                <h2 className="text-lg font-semibold">Razorpay</h2>
                                <p className="text-sm text-muted-foreground">
                                    Accept online payments via UPI, cards, net banking, and wallets.
                                </p>
                            </div>
                            <Switch
                                checked={form.razorpay.enabled}
                                onCheckedChange={(enabled) =>
                                    update((current) => ({
                                        ...current,
                                        razorpay: { ...current.razorpay, enabled },
                                    }))
                                }
                            />
                        </div>
                        <label className="grid gap-1 text-sm font-medium">
                            Method title
                            <Input
                                value={form.razorpay.title}
                                onChange={(e) =>
                                    update((current) => ({
                                        ...current,
                                        razorpay: { ...current.razorpay, title: e.target.value },
                                    }))
                                }
                            />
                        </label>
                        <label className="grid gap-1 text-sm font-medium">
                            Description
                            <Textarea
                                rows={2}
                                value={form.razorpay.description}
                                onChange={(e) =>
                                    update((current) => ({
                                        ...current,
                                        razorpay: { ...current.razorpay, description: e.target.value },
                                    }))
                                }
                            />
                        </label>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="grid gap-1 text-sm font-medium">
                                Key ID
                                <Input
                                    placeholder="rzp_test_..."
                                    value={form.razorpay.key_id}
                                    onChange={(e) =>
                                        update((current) => ({
                                            ...current,
                                            razorpay: { ...current.razorpay, key_id: e.target.value },
                                        }))
                                    }
                                />
                            </label>
                            <label className="grid gap-1 text-sm font-medium">
                                Key Secret{' '}
                                <span className="text-xs font-normal text-muted-foreground">
                                    {settings.data.razorpay.has_key_secret ? '(Saved — leave blank to keep)' : ''}
                                </span>
                                <Input
                                    type="password"
                                    autoComplete="new-password"
                                    placeholder={
                                        settings.data.razorpay.has_key_secret ? '••••••••••••' : 'Enter Key Secret'
                                    }
                                    value={form.razorpay.key_secret}
                                    onChange={(e) =>
                                        update((current) => ({
                                            ...current,
                                            razorpay: { ...current.razorpay, key_secret: e.target.value },
                                        }))
                                    }
                                />
                            </label>
                            <label className="grid gap-1 text-sm font-medium sm:col-span-2">
                                Webhook Secret{' '}
                                <span className="text-xs font-normal text-muted-foreground">
                                    {settings.data.razorpay.has_webhook_secret ? '(Saved — leave blank to keep)' : ''}
                                </span>
                                <Input
                                    type="password"
                                    autoComplete="new-password"
                                    placeholder={
                                        settings.data.razorpay.has_webhook_secret
                                            ? '••••••••••••'
                                            : 'Enter Webhook Secret'
                                    }
                                    value={form.razorpay.webhook_secret}
                                    onChange={(e) =>
                                        update((current) => ({
                                            ...current,
                                            razorpay: { ...current.razorpay, webhook_secret: e.target.value },
                                        }))
                                    }
                                />
                            </label>
                        </div>
                        <div className="flex items-center justify-between rounded-md border bg-muted/40 p-3 text-sm">
                            <span>Sandbox / Test mode</span>
                            <Switch
                                checked={form.razorpay.sandbox}
                                onCheckedChange={(sandbox) =>
                                    update((current) => ({
                                        ...current,
                                        razorpay: { ...current.razorpay, sandbox },
                                    }))
                                }
                            />
                        </div>
                        <div className="text-xs text-muted-foreground">
                            Webhook URL:{' '}
                            <code className="rounded bg-muted px-1.5 py-0.5 font-mono text-foreground">
                                {settings.data.razorpay.webhook_url}
                            </code>
                        </div>
                    </Card>

                    <div className="flex flex-wrap items-center gap-4">
                        <Button type="submit" disabled={!draft || save.isPending}>
                            {save.isPending ? 'Saving…' : 'Save payment settings'}
                        </Button>
                        {save.isSuccess && <span role="status">Payment settings saved.</span>}
                    </div>
                </form>
            )}
        </AdminPage>
    );
}
