<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Support\StoreTimezone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Settings → Store time zone (administrators only): the country and time zone the admin pages use for dates. */
class StoreTimezoneController extends Controller
{
    public function edit(): Response
    {
        $current = StoreTimezone::current();

        return Inertia::render('settings/store-timezone', [
            'current' => [
                'timezone' => $current,
                'country' => StoreTimezone::country() ?? StoreTimezone::countryOf($current),
                'label' => StoreTimezone::describe($current),
                'chosen' => StoreTimezone::isChosen(),
            ],
            'countries' => StoreTimezone::countries(),
            'utc' => ['id' => 'UTC', 'label' => 'UTC (no country, no summer time)'],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'country' => ['nullable', 'string', 'regex:/^[A-Z]{2}$/'],
            'timezone' => ['required', 'string', 'max:64', Rule::in(\DateTimeZone::listIdentifiers())],
        ], [
            'timezone.required' => 'Choose a time zone.',
            'timezone.in' => 'Choose a time zone from the list.',
            'country.regex' => 'Choose a country from the list.',
        ]);

        // The zone must belong to the chosen country (UTC belongs to none), so the page can never show a mismatch.
        $country = $data['country'] ?? null;
        if ($country !== StoreTimezone::countryOf($data['timezone'])) {
            return back()->withErrors(['timezone' => 'That time zone is not in the chosen country. Choose the country first, then one of its time zones.'])->withInput();
        }

        StoreTimezone::save($country, $data['timezone']);
        Log::info('store_settings.timezone_updated', ['admin' => $request->user()->id, 'timezone' => $data['timezone']]);

        return back()->with('success', 'Store time zone saved: '.StoreTimezone::describe($data['timezone']).'.');
    }
}
