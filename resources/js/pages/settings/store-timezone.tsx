import { Head, useForm } from '@inertiajs/react';
import { useEffect, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { edit, update } from '@/routes/store-timezone';
import type { BreadcrumbItem } from '@/types';

type Zone = { id: string; label: string };
type Country = { code: string; name: string; zones: Zone[] };

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Store time zone', href: edit() },
];

const selectClass =
    'mt-1 block h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50 focus-visible:outline-none';

/** The time in a zone right now, e.g. "Tue, 8 Dec 2026, 18:05". */
function nowIn(timeZone: string): string {
    try {
        return new Intl.DateTimeFormat(undefined, {
            weekday: 'short',
            day: 'numeric',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit',
            timeZone,
        }).format(new Date());
    } catch {
        return '';
    }
}

/**
 * Settings → Store time zone (administrators only). The store's country and time zone; admin pages read and show
 * dates in it (Newsletter: date range, list and CSV), whoever looks and wherever their computer is.
 */
export default function StoreTimezone({
    current,
    countries,
    utc,
}: {
    current: {
        timezone: string;
        country: string | null;
        label: string;
        chosen: boolean;
    };
    countries: Country[];
    utc: Zone;
}) {
    const form = useForm({
        country: current.country ?? '',
        timezone: current.timezone,
    });
    const zones =
        countries.find((c) => c.code === form.data.country)?.zones ?? [];
    // Re-render every 30 seconds so the "time there now" line stays current.
    const [, setTick] = useState(0);
    const clock = nowIn(form.data.timezone);

    useEffect(() => {
        const timer = window.setInterval(() => setTick((n) => n + 1), 30000);

        return () => window.clearInterval(timer);
    }, []);

    function chooseCountry(code: string) {
        const list = countries.find((c) => c.code === code)?.zones ?? [];
        // A country with one time zone needs no second choice; with several, the admin picks one.
        form.setData({
            country: code,
            timezone:
                code === '' ? utc.id : list.length === 1 ? list[0].id : '',
        });
    }

    function submit(event: React.FormEvent) {
        event.preventDefault();
        // "No country" is sent as null (UTC belongs to no country).
        form.transform((data) => ({
            ...data,
            country: data.country || null,
        }));
        form.patch(update().url, { preserveScroll: true });
    }

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Store time zone" />

            <h1 className="sr-only">Store time zone</h1>

            <SettingsLayout>
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Store time zone"
                        description="The country and time zone the admin pages use for dates, for every administrator wherever they are."
                    />

                    <div className="rounded-lg border p-4 text-sm">
                        <p className="text-muted-foreground">Now in use</p>
                        <p className="mt-1 font-medium">{current.label}</p>
                        {!current.chosen && (
                            <p className="mt-2 text-amber-800 dark:text-amber-300">
                                No store time zone has been chosen yet, so UTC
                                is used. Choose the store&apos;s country and
                                time zone below.
                            </p>
                        )}
                    </div>

                    <form onSubmit={submit} className="space-y-6">
                        <div className="grid gap-2">
                            <Label htmlFor="store-country">Country</Label>
                            <select
                                id="store-country"
                                className={selectClass}
                                value={form.data.country}
                                onChange={(e) => chooseCountry(e.target.value)}
                                aria-invalid={Boolean(form.errors.country)}
                            >
                                <option value="">No country (use UTC)</option>
                                {countries.map((c) => (
                                    <option key={c.code} value={c.code}>
                                        {c.name}
                                    </option>
                                ))}
                            </select>
                            <InputError message={form.errors.country} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="store-timezone">Time zone</Label>
                            <select
                                id="store-timezone"
                                className={selectClass}
                                value={form.data.timezone}
                                onChange={(e) =>
                                    form.setData('timezone', e.target.value)
                                }
                                disabled={form.data.country === ''}
                                aria-invalid={Boolean(form.errors.timezone)}
                                aria-describedby="store-timezone-help"
                            >
                                {form.data.country === '' ? (
                                    <option value={utc.id}>{utc.label}</option>
                                ) : (
                                    <>
                                        {zones.length > 1 && (
                                            <option value="" disabled>
                                                Choose one of {zones.length}{' '}
                                                time zones
                                            </option>
                                        )}
                                        {zones.map((z) => (
                                            <option key={z.id} value={z.id}>
                                                {z.label}
                                            </option>
                                        ))}
                                    </>
                                )}
                            </select>
                            <p
                                id="store-timezone-help"
                                className="text-sm text-muted-foreground"
                            >
                                {form.data.timezone
                                    ? `Time there now: ${clock}. Summer time is followed automatically.`
                                    : 'This country has several time zones: choose the one the store is in.'}
                            </p>
                            <InputError message={form.errors.timezone} />
                        </div>

                        <p className="text-sm text-muted-foreground">
                            Used for: Newsletter (date range, the dates in the
                            list and the store-time column of the CSV). The
                            storefront and customer emails are not changed.
                        </p>

                        <div className="flex items-center gap-4">
                            <Button
                                type="submit"
                                disabled={
                                    form.processing || form.data.timezone === ''
                                }
                            >
                                {form.processing ? 'Saving…' : 'Save'}
                            </Button>
                        </div>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
