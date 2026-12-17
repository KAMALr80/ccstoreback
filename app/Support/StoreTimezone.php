<?php

namespace App\Support;

use App\Models\StoreSetting;
use DateTimeImmutable;
use DateTimeZone;
use Illuminate\Support\Facades\Schema;
use Throwable;

/**
 * The store's country and time zone, chosen under Settings → Store time zone. Admin pages read and show dates in it
 * (for example the Newsletter date range), so the same dates select the same sign-ups whoever is looking and
 * wherever their computer is.
 *
 * The choices come from the IANA time zone database built into PHP (the standard list every time zone library
 * uses), as known by THIS server: only names it can convert are offered and accepted. Legacy aliases (such as
 * "Asia/Calcutta") are not offered, because not every server knows them. Country names come from the intl
 * extension when it is installed, otherwise the two-letter code is shown.
 *
 * Nothing is fixed to one country: until an administrator chooses, the application time zone (config app.timezone,
 * UTC) is used.
 */
class StoreTimezone
{
    public const KEY = 'store_timezone';

    /** The time zone id to use, always one this server can convert. */
    public static function current(): string
    {
        $chosen = self::stored()['timezone'] ?? null;

        return is_string($chosen) && self::isValid($chosen) ? $chosen : self::fallback();
    }

    /** The chosen country code, or null (none chosen, UTC, or a saved zone this server does not know). */
    public static function country(): ?string
    {
        if (! self::isChosen()) {
            return null;
        }

        $country = self::stored()['country'] ?? null;

        return is_string($country) && preg_match('/^[A-Z]{2}$/', $country) ? $country : null;
    }

    /** True when an administrator has chosen a time zone (otherwise the fallback is in use). */
    public static function isChosen(): bool
    {
        $chosen = self::stored()['timezone'] ?? null;

        return is_string($chosen) && self::isValid($chosen);
    }

    public static function save(?string $country, string $timezone): void
    {
        StoreSetting::updateOrCreate(['key' => self::KEY], ['value' => ['country' => $country, 'timezone' => $timezone]]);
    }

    public static function isValid(string $timezone): bool
    {
        return in_array($timezone, DateTimeZone::listIdentifiers(), true);
    }

    /** The country a time zone belongs to, or null (UTC and other zones without a country). */
    public static function countryOf(string $timezone): ?string
    {
        if (! self::isValid($timezone)) {
            return null;
        }

        $code = (new DateTimeZone($timezone))->getLocation()['country_code'] ?? null;

        return is_string($code) && preg_match('/^[A-Z]{2}$/', $code) ? $code : null;
    }

    /** "India · Asia/Kolkata (UTC+05:30)": what the admin pages show next to dates. */
    public static function describe(?string $timezone = null): string
    {
        $timezone ??= self::current();
        $country = self::countryOf($timezone);

        return ($country ? self::countryName($country).' · ' : '').$timezone.' ('.self::offsetLabel($timezone).')';
    }

    /** "UTC+05:30" now (summer/winter time included). */
    public static function offsetLabel(string $timezone): string
    {
        $seconds = (new DateTimeImmutable('now', new DateTimeZone($timezone)))->getOffset();
        $sign = $seconds < 0 ? '−' : '+';
        $seconds = abs($seconds);

        return sprintf('UTC%s%02d:%02d', $sign, intdiv($seconds, 3600), intdiv($seconds % 3600, 60));
    }

    /**
     * Every country with its time zones, sorted by country name, for the settings page.
     *
     * @return array<int, array{code: string, name: string, zones: array<int, array{id: string, label: string}>}>
     */
    public static function countries(): array
    {
        $byCountry = [];
        foreach (DateTimeZone::listIdentifiers() as $id) {
            $code = self::countryOf($id);
            if ($code !== null) {
                $byCountry[$code][] = ['id' => $id, 'label' => $id.' ('.self::offsetLabel($id).')'];
            }
        }

        $countries = [];
        foreach ($byCountry as $code => $zones) {
            $countries[] = ['code' => $code, 'name' => self::countryName($code), 'zones' => $zones];
        }
        usort($countries, fn ($a, $b) => strcasecmp($a['name'], $b['name']));

        return $countries;
    }

    public static function countryName(string $code): string
    {
        if (class_exists(\Locale::class)) {
            $name = \Locale::getDisplayRegion('-'.$code, 'en');
            if (is_string($name) && $name !== '' && $name !== $code) {
                return $name;
            }
        }

        return $code;
    }

    private static function fallback(): string
    {
        $app = (string) config('app.timezone', 'UTC');

        return self::isValid($app) ? $app : 'UTC';
    }

    /** @return array{country?: ?string, timezone?: ?string} */
    private static function stored(): array
    {
        try {
            // Before the migration has run, behave as if nothing was chosen.
            if (! Schema::hasTable('store_settings')) {
                return [];
            }

            return (array) (StoreSetting::find(self::KEY)?->value ?? []);
        } catch (Throwable $e) {
            report($e);

            return [];
        }
    }
}
