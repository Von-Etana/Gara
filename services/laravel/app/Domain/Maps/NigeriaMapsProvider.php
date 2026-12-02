<?php

namespace App\Domain\Maps;

use App\Contracts\MapsProvider;
use App\Http\Controllers\Operations;
use Illuminate\Support\Facades\Http;

class NigeriaMapsProvider implements MapsProvider
{
    public function autocomplete(string $query, ?string $city = null): array
    {
        $q = trim($query);
        if ($q !== '' && config('services.maps.provider') === 'google' && config('services.maps.google_key')) {
            try {
                $res = Http::timeout(4)->get('https://maps.googleapis.com/maps/api/place/autocomplete/json', [
                    'input' => $city ? "{$q}, {$city}, Nigeria" : "{$q}, Nigeria",
                    'components' => 'country:ng',
                    'key' => config('services.maps.google_key'),
                ]);
                if ($res->ok() && ! empty($res->json('predictions'))) {
                    return collect($res->json('predictions'))->take(6)->map(fn ($p) => [
                        'place_id' => $p['place_id'],
                        'label' => $p['description'],
                        'city' => $p['structured_formatting']['secondary_text'] ?? 'Nigeria',
                        'lat' => null,
                        'lon' => null,
                    ])->values()->all();
                }
            } catch (\Throwable) {
                // Fall back to curated Nigerian directory
            }
        }

        $lower = strtolower($q);
        $cityFilter = $city ? strtolower(trim($city)) : null;

        return collect(Operations::PLACES)
            ->map(function ($coords, $name) {
                $parts = explode(',', $name);
                $cityName = trim($parts[1] ?? 'Lagos');

                return [
                    'place_id' => 'ng-'.md5($name),
                    'label' => $name,
                    'city' => $cityName,
                    'lat' => $coords[0],
                    'lon' => $coords[1],
                ];
            })
            ->filter(function ($item) use ($lower, $cityFilter) {
                if ($cityFilter && ! str_contains(strtolower($item['city']), $cityFilter) && ! str_contains(strtolower($item['label']), $cityFilter)) {
                    return false;
                }

                return $lower === '' || str_contains(strtolower($item['label']), $lower) || str_contains(strtolower($item['city']), $lower);
            })
            ->take(8)
            ->values()
            ->all();
    }

    public function geocode(string $address): array
    {
        $clean = trim($address);
        if (isset(Operations::PLACES[$clean])) {
            [$lat, $lon] = Operations::PLACES[$clean];

            return ['address' => $clean, 'lat' => $lat, 'lon' => $lon, 'provider' => 'curated'];
        }

        if (config('services.maps.provider') === 'google' && config('services.maps.google_key')) {
            try {
                $res = Http::timeout(4)->get('https://maps.googleapis.com/maps/api/geocode/json', [
                    'address' => "{$clean}, Nigeria",
                    'key' => config('services.maps.google_key'),
                ]);
                $loc = $res->json('results.0.geometry.location');
                if ($res->ok() && isset($loc['lat'], $loc['lng'])) {
                    return [
                        'address' => $res->json('results.0.formatted_address', $clean),
                        'lat' => (float) $loc['lat'],
                        'lon' => (float) $loc['lng'],
                        'provider' => 'google',
                    ];
                }
            } catch (\Throwable) {
                // Fall back to deterministic Nigerian resolver
            }
        }

        $lower = strtolower($clean);
        foreach (Operations::PLACES as $name => $coords) {
            $city = strtolower(trim(explode(',', $name)[1] ?? $name));
            $area = strtolower(trim(explode(',', $name)[0]));
            if (str_contains($lower, $area) || str_contains($lower, $city)) {
                $h = crc32($lower);

                return [
                    'address' => $clean,
                    'lat' => round($coords[0] + (($h % 100) - 50) * 0.0008, 6),
                    'lon' => round($coords[1] + ((($h >> 8) % 100) - 50) * 0.0008, 6),
                    'provider' => 'local',
                ];
            }
        }

        $h = crc32($lower);

        return [
            'address' => $clean,
            'lat' => round(6.45 + (($h % 120) - 60) * 0.001, 6),
            'lon' => round(3.42 + ((($h >> 8) % 120) - 60) * 0.001, 6),
            'provider' => 'local',
        ];
    }

    public function reverseGeocode(float $lat, float $lon): array
    {
        $nearestName = 'Lagos';
        $best = INF;
        foreach (Operations::PLACES as $name => [$pLat, $pLon]) {
            $d = hypot(($lat - $pLat) * 111, ($lon - $pLon) * 110);
            if ($d < $best) {
                $best = $d;
                $nearestName = $name;
            }
        }

        $address = $best <= 3.5
            ? $nearestName
            : sprintf('Pin near %s (%.4f, %.4f)', $nearestName, $lat, $lon);

        return [
            'address' => $address,
            'nearest_hub' => $nearestName,
            'distance_to_hub_km' => round($best, 2),
            'lat' => $lat,
            'lon' => $lon,
        ];
    }

    public function route(array $stops): array
    {
        $totalKm = 0.0;
        for ($i = 0; $i < count($stops) - 1; $i++) {
            $a = $stops[$i];
            $b = $stops[$i + 1];
            $totalKm += $this->haversineKm((float) $a['lat'], (float) $a['lon'], (float) $b['lat'], (float) $b['lon']) * 1.32;
        }
        $km = max(1.0, round($totalKm, 1));
        $minEta = (int) ceil($km * 2.4) + 8;
        $maxEta = (int) ceil($km * 3.1) + 14;

        return [
            'distance_km' => $km,
            'duration_min' => $minEta,
            'traffic_eta' => "{$minEta}–{$maxEta} min",
            'stops' => $stops,
            'provider' => config('services.maps.provider', 'local'),
        ];
    }

    public function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earth = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        return 2 * $earth * asin(min(1.0, sqrt($a)));
    }
}
