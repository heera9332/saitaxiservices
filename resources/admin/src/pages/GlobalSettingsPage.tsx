import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { AdminPage } from '@/components/admin-page';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { useResource } from '@/hooks/use-admin-api';
import { apiRequest } from '@/lib/api';
import type { Post } from '@/types';

type Selection = { home_page_id: number | null; blog_page_id: number | null };
type Settings = Selection & { pages: Pick<Post, 'id' | 'title' | 'slug'>[] };

export default function GlobalSettingsPage() {
    const client = useQueryClient();
    const settings = useResource<Settings>('settings/global');
    const [draft, setDraft] = useState<Selection>();
    const selection = draft ?? settings.data;
    const save = useMutation({
        mutationFn: (changes: Selection) =>
            apiRequest<Settings>('/admin/settings/global', {
                method: 'PUT',
                body: JSON.stringify(changes),
            }),
        onSuccess: (result) => {
            client.setQueryData(['admin', 'settings/global', ''], result);
            setDraft(undefined);
        },
    });

    return (
        <AdminPage
            title="Global Settings"
            loading={settings.isFetching}
            pending={save.isPending}
            error={settings.error?.message || save.error?.message}
        >
            {settings.isPending && <p>Loading settings…</p>}
            {settings.data && selection && (
                <Card className="grid max-w-2xl gap-5 p-6">
                    <div className="grid gap-1">
                        <h2 className="text-lg font-semibold">Homepage and blog</h2>
                        <p className="text-muted-foreground">
                            Choose separate published pages.{' '}
                            <Link className="underline" to="/pages">
                                Manage pages
                            </Link>
                        </p>
                    </div>
                    {(['home_page_id', 'blog_page_id'] as const).map((key) => {
                        const home = key === 'home_page_id';
                        const other = home ? selection.blog_page_id : selection.home_page_id;
                        return (
                            <label className="grid gap-2 font-medium" key={key}>
                                {home ? 'Homepage' : 'Blog page'}
                                <select
                                    className="w-full rounded-md border bg-background p-2 font-normal"
                                    value={selection[key] ?? ''}
                                    onChange={(event) => {
                                        save.reset();
                                        setDraft({
                                            home_page_id: selection.home_page_id,
                                            blog_page_id: selection.blog_page_id,
                                            [key]: Number(event.target.value) || null,
                                        });
                                    }}
                                >
                                    <option value="">
                                        {home ? 'Default booking homepage' : 'No separate blog page'}
                                    </option>
                                    {settings.data?.pages.map((page) => (
                                        <option key={page.id} value={page.id} disabled={other === page.id}>
                                            {page.title} (/{page.slug})
                                        </option>
                                    ))}
                                </select>
                                <span className="font-normal text-muted-foreground">
                                    {home
                                        ? 'Visitors see this page at the site root. Book a Cab still opens the booking form.'
                                        : 'Published posts appear below this page’s content, newest first.'}
                                </span>
                            </label>
                        );
                    })}
                    <div className="flex flex-wrap items-center gap-4">
                        <Button disabled={!draft || save.isPending} onClick={() => draft && save.mutate(draft)}>
                            {save.isPending ? 'Saving…' : 'Save changes'}
                        </Button>
                        {save.isSuccess && <span role="status">Settings saved.</span>}
                    </div>
                </Card>
            )}
        </AdminPage>
    );
}
