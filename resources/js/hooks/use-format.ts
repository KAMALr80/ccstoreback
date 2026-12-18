import { usePage } from '@inertiajs/react';
import { useMemo } from 'react';

type Value = string | number | null | undefined;

/**
 * Money and dates for admin pages, written the way the storefront writes them: "$13.47" (other currencies get their
 * own sign), and dates in the store time zone (Settings → Store time zone), not the viewer's browser zone.
 */
export function useFormat() {
    const { storeTimezone } = usePage().props;
    const timeZone = storeTimezone || 'UTC';

    return useMemo(() => {
        const moneyFormats = new Map<string, Intl.NumberFormat>();
        const calendarFmt = new Intl.DateTimeFormat('en-US', { timeZone: 'UTC', year: 'numeric', month: 'short', day: 'numeric' });
        const dateFmt = new Intl.DateTimeFormat('en-US', { timeZone, year: 'numeric', month: 'short', day: 'numeric' });
        const dateTimeFmt = new Intl.DateTimeFormat('en-US', { timeZone, year: 'numeric', month: 'short', day: 'numeric', hour: 'numeric', minute: '2-digit' });
        const toDate = (value: Value) => {
            if (value === null || value === undefined || value === '') {
return null;
}

            const date = new Date(value);

            return Number.isNaN(date.getTime()) ? null : date;
        };

        return {
            timeZone,
            money(value: Value, currency = 'USD'): string {
                const amount = typeof value === 'number' ? value : parseFloat(String(value ?? ''));

                if (!Number.isFinite(amount)) {
return '—';
}

                const code = (currency || 'USD').toUpperCase();

                if (!moneyFormats.has(code)) {
                    try {
                        moneyFormats.set(code, new Intl.NumberFormat('en-US', { style: 'currency', currency: code }));
                    } catch {
                        moneyFormats.set(code, new Intl.NumberFormat('en-US', { style: 'currency', currency: 'USD' }));
                    }
                }

                return moneyFormats.get(code)!.format(amount);
            },
            date(value: Value): string {
                // A bare calendar date ("2026-12-15") is already a store-day: never shift it into another zone.
                if (typeof value === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(value)) {
                    const d = toDate(`${value}T00:00:00Z`);

                    return d ? calendarFmt.format(d) : '—';
                }

                const d = toDate(value);

                return d ? dateFmt.format(d) : '—';
            },
            dateTime(value: Value): string {
                const d = toDate(value);

                return d ? dateTimeFmt.format(d) : '—';
            },
        };
    }, [timeZone]);
}
