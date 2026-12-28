<?php

namespace App\Services;

use App\Models\Profile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

class PlaceService
{
    /**
     * @return array<string, array<string, mixed>>
     */
    public function countries(): array
    {
        return config('places.countries');
    }

    /**
     * Members in a place, rounded down to the nearest ten, or null while the group is small enough to identify someone.
     */
    public function publicMemberCount(string $country, ?string $city = null): ?int
    {
        $count = Cache::remember("place_members_{$country}_{$city}", 3600, fn (): int => $this->countMembers($country, $city));

        return $count >= config('places.minimum_members') ? intdiv($count, 10) * 10 : null;
    }

    /**
     * City pages only say something of their own once members live there, so search engines are kept away until then.
     */
    public function isCityIndexable(string $country, string $city): bool
    {
        return $this->publicMemberCount($country, $city) !== null;
    }

    /**
     * Every spelling members use for a country or city we know, such as "UK" for "United Kingdom".
     *
     * @return array<int, string>
     */
    public function spellings(string $name): array
    {
        $name = mb_strtolower(trim($name));

        foreach ($this->countries() as $place) {
            if (in_array($name, $place['aliases'], true)) {
                return $place['aliases'];
            }

            foreach ($place['cities'] as $slug => $city) {
                $spellings = [mb_strtolower($city), ...($place['city_aliases'][$slug] ?? [])];

                if (in_array($name, $spellings, true)) {
                    return $spellings;
                }
            }
        }

        return [];
    }

    private function countMembers(string $country, ?string $city): int
    {
        $place = config("places.countries.{$country}");

        return Profile::query()
            ->whereIn(DB::raw('LOWER(TRIM(country))'), $place['aliases'])
            ->when($city, fn ($query) => $query->whereIn(
                DB::raw('LOWER(TRIM(city))'),
                [mb_strtolower($place['cities'][$city]), ...($place['city_aliases'][$city] ?? [])],
            ))
            ->whereHas('user', fn ($query) => $query
                ->where('role', 'seeker')
                ->where('is_active', true)
                ->where(fn ($status) => $status->whereNull('marital_status')->orWhere('marital_status', '!=', 'married')))
            ->count();
    }
}
