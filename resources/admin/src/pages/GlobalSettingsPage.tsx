import { useState } from 'react';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { Link } from 'react-router-dom';
import { Plus, Trash2 } from 'lucide-react';
import { AdminPage } from '@/components/admin-page';
import { Button } from '@/components/ui/button';
import { Card } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Tabs, TabsContent, TabsList, TabsTrigger } from '@/components/ui/tabs';
import { Textarea } from '@/components/ui/textarea';
import { useResource } from '@/hooks/use-admin-api';
import { apiRequest } from '@/lib/api';
import type { Post } from '@/types';

type TripType = 'local' | 'one_way' | 'round_trip';

type CompanyService = {
    icon: string;
    title: string;
    description: string;
    trip_type: TripType;
};

type CompanyRoute = {
    from: string;
    to: string;
    distance: string;
    duration: string;
    trip_type: TripType;
};

type CompanyBenefit = {
    icon: string;
    title: string;
    description: string;
};

type CompanyFaq = {
    question: string;
    answer: string;
};

type CompanyConfig = {
    name: string;
    tagline: string;
    phone: string;
    phone_href: string;
    whatsapp: string;
    email: string;
    address: string;
    city: string;
    region: string;
    country: string;
    social: {
        facebook: string;
        instagram: string;
        twitter: string;
    };
    locations: string[];
    services: CompanyService[];
    routes: CompanyRoute[];
    benefits: CompanyBenefit[];
    faqs: CompanyFaq[];
};

type Payload = {
    home_page_id: number | null;
    blog_page_id: number | null;
    company: CompanyConfig;
};

type Settings = Payload & { pages: Pick<Post, 'id' | 'title' | 'slug'>[] };

const SERVICE_ICONS = ['map-pin', 'route', 'plane', 'arrow-right', 'briefcase', 'sparkles', 'clock', 'compass'];

export default function GlobalSettingsPage() {
    const client = useQueryClient();
    const settings = useResource<Settings>('settings/global');
    const [draft, setDraft] = useState<Payload | null>(null);
    const [locationInput, setLocationInput] = useState('');

    const form: Payload | null =
        draft ??
        (settings.data
            ? {
                  home_page_id: settings.data.home_page_id,
                  blog_page_id: settings.data.blog_page_id,
                  company: settings.data.company,
              }
            : null);

    const save = useMutation({
        mutationFn: (changes: Payload) =>
            apiRequest<Settings>('/admin/settings/global', {
                method: 'PUT',
                body: JSON.stringify(changes),
            }),
        onSuccess: (result) => {
            client.setQueryData(['admin', 'settings/global', ''], result);
            setDraft(null);
        },
    });

    function updateCompany(updater: (company: CompanyConfig) => CompanyConfig) {
        if (!form) return;
        save.reset();
        setDraft({
            ...form,
            company: updater(form.company),
        });
    }

    function addLocation() {
        const value = locationInput.trim();
        if (!value || !form) return;
        if (!form.company.locations.includes(value)) {
            updateCompany((company) => ({ ...company, locations: [...company.locations, value] }));
        }
        setLocationInput('');
    }

    return (
        <AdminPage
            title="Global Settings"
            loading={settings.isFetching}
            pending={save.isPending}
            error={settings.error?.message || save.error?.message}
        >
            {settings.isPending && <p className="text-sm text-muted-foreground">Loading settings…</p>}
            {settings.data && form && (
                <form
                    className="grid max-w-5xl gap-6"
                    onSubmit={(event) => {
                        event.preventDefault();
                        save.mutate(form);
                    }}
                >
                    <Tabs defaultValue="pages" className="grid gap-4">
                        <TabsList className="flex h-auto w-full flex-wrap justify-start gap-1">
                            <TabsTrigger value="pages">Pages</TabsTrigger>
                            <TabsTrigger value="company">Company &amp; Contact</TabsTrigger>
                            <TabsTrigger value="services">Services</TabsTrigger>
                            <TabsTrigger value="routes">Routes</TabsTrigger>
                            <TabsTrigger value="benefits">Benefits</TabsTrigger>
                            <TabsTrigger value="faqs">FAQs</TabsTrigger>
                        </TabsList>

                        <TabsContent value="pages">
                            <Card className="grid gap-5 p-4 sm:p-6">
                                <div className="grid gap-1">
                                    <h2 className="text-lg font-semibold">Homepage and blog</h2>
                                    <p className="text-sm text-muted-foreground">
                                        Choose separate published pages.{' '}
                                        <Link className="underline" to="/pages">
                                            Manage pages
                                        </Link>
                                    </p>
                                </div>
                                {(['home_page_id', 'blog_page_id'] as const).map((key) => {
                                    const home = key === 'home_page_id';
                                    const other = home ? form.blog_page_id : form.home_page_id;
                                    return (
                                        <label className="grid gap-2 text-sm font-medium" key={key}>
                                            {home ? 'Homepage' : 'Blog page'}
                                            <select
                                                className="w-full rounded-md border bg-background p-2 font-normal"
                                                value={form[key] ?? ''}
                                                onChange={(event) => {
                                                    save.reset();
                                                    setDraft({
                                                        ...form,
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
                                            <span className="text-xs font-normal text-muted-foreground">
                                                {home
                                                    ? 'Uses this published page’s SEO metadata on the homepage.'
                                                    : 'Published posts appear below this page’s content, newest first.'}
                                            </span>
                                        </label>
                                    );
                                })}
                            </Card>
                        </TabsContent>

                        <TabsContent value="company">
                            <Card className="grid gap-5 p-4 sm:p-6">
                                <div>
                                    <h2 className="text-lg font-semibold">Company &amp; Contact Information</h2>
                                    <p className="text-sm text-muted-foreground">
                                        Shown in the website header, hero, About Us, CTA, footer, WhatsApp button, and
                                        SEO schema.
                                    </p>
                                </div>
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <label className="grid gap-1 text-sm font-medium sm:col-span-2">
                                        Business name
                                        <Input
                                            required
                                            value={form.company.name}
                                            onChange={(e) =>
                                                updateCompany((c) => ({ ...c, name: e.target.value }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium sm:col-span-2">
                                        Tagline / Description
                                        <Textarea
                                            rows={2}
                                            value={form.company.tagline}
                                            onChange={(e) =>
                                                updateCompany((c) => ({ ...c, tagline: e.target.value }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        Phone number
                                        <Input
                                            required
                                            value={form.company.phone}
                                            onChange={(e) =>
                                                updateCompany((c) => ({
                                                    ...c,
                                                    phone: e.target.value,
                                                    phone_href: e.target.value.replace(/[^+\d]/g, ''),
                                                }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        WhatsApp number (digits with country code)
                                        <Input
                                            placeholder="919800000000"
                                            value={form.company.whatsapp}
                                            onChange={(e) =>
                                                updateCompany((c) => ({ ...c, whatsapp: e.target.value }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        Email address
                                        <Input
                                            type="email"
                                            value={form.company.email}
                                            onChange={(e) =>
                                                updateCompany((c) => ({ ...c, email: e.target.value }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        Country code (2 letters)
                                        <Input
                                            maxLength={2}
                                            value={form.company.country}
                                            onChange={(e) =>
                                                updateCompany((c) => ({
                                                    ...c,
                                                    country: e.target.value.toUpperCase(),
                                                }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium sm:col-span-2">
                                        Office address
                                        <Input
                                            value={form.company.address}
                                            onChange={(e) =>
                                                updateCompany((c) => ({ ...c, address: e.target.value }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        City
                                        <Input
                                            value={form.company.city}
                                            onChange={(e) =>
                                                updateCompany((c) => ({ ...c, city: e.target.value }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        State / Region
                                        <Input
                                            value={form.company.region}
                                            onChange={(e) =>
                                                updateCompany((c) => ({ ...c, region: e.target.value }))
                                            }
                                        />
                                    </label>
                                </div>

                                <div className="grid gap-4 border-t pt-4 sm:grid-cols-3">
                                    <label className="grid gap-1 text-sm font-medium">
                                        Facebook URL
                                        <Input
                                            type="url"
                                            placeholder="https://facebook.com/..."
                                            value={form.company.social.facebook}
                                            onChange={(e) =>
                                                updateCompany((c) => ({
                                                    ...c,
                                                    social: { ...c.social, facebook: e.target.value },
                                                }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        Instagram URL
                                        <Input
                                            type="url"
                                            placeholder="https://instagram.com/..."
                                            value={form.company.social.instagram}
                                            onChange={(e) =>
                                                updateCompany((c) => ({
                                                    ...c,
                                                    social: { ...c.social, instagram: e.target.value },
                                                }))
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-1 text-sm font-medium">
                                        Twitter / X URL
                                        <Input
                                            type="url"
                                            placeholder="https://x.com/..."
                                            value={form.company.social.twitter}
                                            onChange={(e) =>
                                                updateCompany((c) => ({
                                                    ...c,
                                                    social: { ...c.social, twitter: e.target.value },
                                                }))
                                            }
                                        />
                                    </label>
                                </div>

                                <div className="grid gap-3 border-t pt-4">
                                    <h3 className="text-sm font-semibold">Service Locations</h3>
                                    <div className="flex flex-wrap gap-2">
                                        {form.company.locations.map((loc, idx) => (
                                            <span
                                                key={`${loc}-${idx}`}
                                                className="inline-flex items-center gap-1.5 rounded-md border bg-muted px-2.5 py-1 text-xs font-medium"
                                            >
                                                {loc}
                                                <button
                                                    type="button"
                                                    aria-label={`Remove ${loc}`}
                                                    className="text-muted-foreground hover:text-destructive"
                                                    onClick={() =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            locations: c.locations.filter((_, i) => i !== idx),
                                                        }))
                                                    }
                                                >
                                                    ×
                                                </button>
                                            </span>
                                        ))}
                                    </div>
                                    <div className="flex gap-2">
                                        <Input
                                            placeholder="Add city (e.g. Faridabad)"
                                            value={locationInput}
                                            onChange={(e) => setLocationInput(e.target.value)}
                                            onKeyDown={(e) => {
                                                if (e.key === 'Enter') {
                                                    e.preventDefault();
                                                    addLocation();
                                                }
                                            }}
                                        />
                                        <Button type="button" variant="outline" onClick={addLocation}>
                                            <Plus className="size-4" /> Add
                                        </Button>
                                    </div>
                                </div>
                            </Card>
                        </TabsContent>

                        <TabsContent value="services">
                            <Card className="grid gap-4 p-4 sm:p-6">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-lg font-semibold">Services</h2>
                                        <p className="text-sm text-muted-foreground">Displayed on the homepage.</p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            updateCompany((c) => ({
                                                ...c,
                                                services: [
                                                    ...c.services,
                                                    { icon: 'map-pin', title: '', description: '', trip_type: 'one_way' },
                                                ],
                                            }))
                                        }
                                    >
                                        <Plus className="size-4" /> Add service
                                    </Button>
                                </div>
                                <div className="grid gap-4">
                                    {form.company.services.map((service, idx) => (
                                        <div key={idx} className="grid gap-3 rounded-lg border p-4 sm:grid-cols-2">
                                            <label className="grid gap-1 text-xs font-medium">
                                                Title
                                                <Input
                                                    required
                                                    value={service.title}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            services: c.services.map((item, i) =>
                                                                i === idx ? { ...item, title: e.target.value } : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <div className="grid grid-cols-2 gap-2">
                                                <label className="grid gap-1 text-xs font-medium">
                                                    Icon
                                                    <select
                                                        className="h-9 rounded-md border bg-background px-2 text-sm font-normal"
                                                        value={service.icon}
                                                        onChange={(e) =>
                                                            updateCompany((c) => ({
                                                                ...c,
                                                                services: c.services.map((item, i) =>
                                                                    i === idx
                                                                        ? { ...item, icon: e.target.value }
                                                                        : item,
                                                                ),
                                                            }))
                                                        }
                                                    >
                                                        {SERVICE_ICONS.map((icon) => (
                                                            <option key={icon} value={icon}>
                                                                {icon}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </label>
                                                <label className="grid gap-1 text-xs font-medium">
                                                    Trip type
                                                    <select
                                                        className="h-9 rounded-md border bg-background px-2 text-sm font-normal"
                                                        value={service.trip_type}
                                                        onChange={(e) =>
                                                            updateCompany((c) => ({
                                                                ...c,
                                                                services: c.services.map((item, i) =>
                                                                    i === idx
                                                                        ? {
                                                                              ...item,
                                                                              trip_type: e.target.value as TripType,
                                                                          }
                                                                        : item,
                                                                ),
                                                            }))
                                                        }
                                                    >
                                                        <option value="local">Local</option>
                                                        <option value="one_way">One Way</option>
                                                        <option value="round_trip">Round Trip</option>
                                                    </select>
                                                </label>
                                            </div>
                                            <label className="grid gap-1 text-xs font-medium sm:col-span-2">
                                                Description
                                                <Textarea
                                                    rows={2}
                                                    value={service.description}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            services: c.services.map((item, i) =>
                                                                i === idx
                                                                    ? { ...item, description: e.target.value }
                                                                    : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <div className="flex justify-end sm:col-span-2">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    className="text-destructive"
                                                    onClick={() =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            services: c.services.filter((_, i) => i !== idx),
                                                        }))
                                                    }
                                                >
                                                    <Trash2 className="size-4" /> Remove
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </Card>
                        </TabsContent>

                        <TabsContent value="routes">
                            <Card className="grid gap-4 p-4 sm:p-6">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-lg font-semibold">Popular Routes</h2>
                                        <p className="text-sm text-muted-foreground">
                                            Clicking a route on the homepage pre-fills the booking form.
                                        </p>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            updateCompany((c) => ({
                                                ...c,
                                                routes: [
                                                    ...c.routes,
                                                    {
                                                        from: '',
                                                        to: '',
                                                        distance: '',
                                                        duration: '',
                                                        trip_type: 'one_way',
                                                    },
                                                ],
                                            }))
                                        }
                                    >
                                        <Plus className="size-4" /> Add route
                                    </Button>
                                </div>
                                <div className="grid gap-4">
                                    {form.company.routes.map((route, idx) => (
                                        <div key={idx} className="grid gap-3 rounded-lg border p-4 sm:grid-cols-5">
                                            <label className="grid gap-1 text-xs font-medium">
                                                From
                                                <Input
                                                    required
                                                    value={route.from}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            routes: c.routes.map((item, i) =>
                                                                i === idx ? { ...item, from: e.target.value } : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <label className="grid gap-1 text-xs font-medium">
                                                To
                                                <Input
                                                    required
                                                    value={route.to}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            routes: c.routes.map((item, i) =>
                                                                i === idx ? { ...item, to: e.target.value } : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <label className="grid gap-1 text-xs font-medium">
                                                Distance
                                                <Input
                                                    placeholder="~160 km"
                                                    value={route.distance}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            routes: c.routes.map((item, i) =>
                                                                i === idx
                                                                    ? { ...item, distance: e.target.value }
                                                                    : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <label className="grid gap-1 text-xs font-medium">
                                                Duration
                                                <Input
                                                    placeholder="~3 hrs"
                                                    value={route.duration}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            routes: c.routes.map((item, i) =>
                                                                i === idx
                                                                    ? { ...item, duration: e.target.value }
                                                                    : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <label className="grid gap-1 text-xs font-medium">
                                                Trip type
                                                <select
                                                    className="h-9 rounded-md border bg-background px-2 text-sm font-normal"
                                                    value={route.trip_type}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            routes: c.routes.map((item, i) =>
                                                                i === idx
                                                                    ? {
                                                                          ...item,
                                                                          trip_type: e.target.value as TripType,
                                                                      }
                                                                    : item,
                                                            ),
                                                        }))
                                                    }
                                                >
                                                    <option value="local">Local</option>
                                                    <option value="one_way">One Way</option>
                                                    <option value="round_trip">Round Trip</option>
                                                </select>
                                            </label>
                                            <div className="flex justify-end sm:col-span-5">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    className="text-destructive"
                                                    onClick={() =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            routes: c.routes.filter((_, i) => i !== idx),
                                                        }))
                                                    }
                                                >
                                                    <Trash2 className="size-4" /> Remove
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </Card>
                        </TabsContent>

                        <TabsContent value="benefits">
                            <Card className="grid gap-4 p-4 sm:p-6">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-lg font-semibold">Why Choose Us (Benefits)</h2>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            updateCompany((c) => ({
                                                ...c,
                                                benefits: [
                                                    ...c.benefits,
                                                    { icon: 'shield-check', title: '', description: '' },
                                                ],
                                            }))
                                        }
                                    >
                                        <Plus className="size-4" /> Add benefit
                                    </Button>
                                </div>
                                <div className="grid gap-4">
                                    {form.company.benefits.map((benefit, idx) => (
                                        <div key={idx} className="grid gap-3 rounded-lg border p-4">
                                            <label className="grid gap-1 text-xs font-medium">
                                                Title
                                                <Input
                                                    required
                                                    value={benefit.title}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            benefits: c.benefits.map((item, i) =>
                                                                i === idx ? { ...item, title: e.target.value } : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <label className="grid gap-1 text-xs font-medium">
                                                Description
                                                <Textarea
                                                    rows={2}
                                                    value={benefit.description}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            benefits: c.benefits.map((item, i) =>
                                                                i === idx
                                                                    ? { ...item, description: e.target.value }
                                                                    : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <div className="flex justify-end">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    className="text-destructive"
                                                    onClick={() =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            benefits: c.benefits.filter((_, i) => i !== idx),
                                                        }))
                                                    }
                                                >
                                                    <Trash2 className="size-4" /> Remove
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </Card>
                        </TabsContent>

                        <TabsContent value="faqs">
                            <Card className="grid gap-4 p-4 sm:p-6">
                                <div className="flex flex-wrap items-center justify-between gap-2">
                                    <div>
                                        <h2 className="text-lg font-semibold">Frequently Asked Questions</h2>
                                    </div>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        onClick={() =>
                                            updateCompany((c) => ({
                                                ...c,
                                                faqs: [...c.faqs, { question: '', answer: '' }],
                                            }))
                                        }
                                    >
                                        <Plus className="size-4" /> Add FAQ
                                    </Button>
                                </div>
                                <div className="grid gap-4">
                                    {form.company.faqs.map((faq, idx) => (
                                        <div key={idx} className="grid gap-3 rounded-lg border p-4">
                                            <label className="grid gap-1 text-xs font-medium">
                                                Question
                                                <Input
                                                    required
                                                    value={faq.question}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            faqs: c.faqs.map((item, i) =>
                                                                i === idx
                                                                    ? { ...item, question: e.target.value }
                                                                    : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <label className="grid gap-1 text-xs font-medium">
                                                Answer
                                                <Textarea
                                                    rows={3}
                                                    required
                                                    value={faq.answer}
                                                    onChange={(e) =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            faqs: c.faqs.map((item, i) =>
                                                                i === idx ? { ...item, answer: e.target.value } : item,
                                                            ),
                                                        }))
                                                    }
                                                />
                                            </label>
                                            <div className="flex justify-end">
                                                <Button
                                                    type="button"
                                                    variant="ghost"
                                                    size="sm"
                                                    className="text-destructive"
                                                    onClick={() =>
                                                        updateCompany((c) => ({
                                                            ...c,
                                                            faqs: c.faqs.filter((_, i) => i !== idx),
                                                        }))
                                                    }
                                                >
                                                    <Trash2 className="size-4" /> Remove
                                                </Button>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </Card>
                        </TabsContent>
                    </Tabs>

                    <div className="flex flex-wrap items-center gap-4">
                        <Button type="submit" disabled={!draft || save.isPending}>
                            {save.isPending ? 'Saving…' : 'Save changes'}
                        </Button>
                        {save.isSuccess && (
                            <span role="status" className="text-sm text-emerald-600 dark:text-emerald-400">
                                Settings saved.
                            </span>
                        )}
                    </div>
                </form>
            )}
        </AdminPage>
    );
}
