<?php

namespace App\Http\Controllers;

use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RajaOngkirController extends Controller
{
    public function __construct(
        protected RajaOngkirService $rajaOngkirService
    ) {}

    /**
     * Get list of provinces.
     */
    public function provinces(): JsonResponse
    {
        $provinces = $this->rajaOngkirService->getProvinces();

        return response()->json([
            'success' => true,
            'is_live' => $this->rajaOngkirService->isApiKeyConfigured(),
            'provinces' => $provinces,
        ]);
    }

    /**
     * Get list of cities by province ID.
     */
    public function cities(Request $request): JsonResponse
    {
        $provinceId = $request->query('province_id') ? (int) $request->query('province_id') : null;
        $provinceName = $request->query('province_name') ? trim((string) $request->query('province_name')) : null;
        $cities = $this->rajaOngkirService->getCities($provinceId, $provinceName);

        return response()->json([
            'success' => true,
            'is_live' => $this->rajaOngkirService->isApiKeyConfigured(),
            'cities' => $cities,
        ]);
    }

    /**
     * Get list of districts (kecamatan) by city ID.
     */
    public function districts(Request $request): JsonResponse
    {
        $cityId = $request->query('city_id') ? (int) $request->query('city_id') : null;
        $cityName = $request->query('city_name') ? trim((string) $request->query('city_name')) : null;
        $provinceName = $request->query('province_name') ? trim((string) $request->query('province_name')) : null;
        $districts = $cityId ? $this->rajaOngkirService->getDistricts($cityId, $cityName, $provinceName) : [];

        return response()->json([
            'success' => true,
            'is_live' => $this->rajaOngkirService->isApiKeyConfigured(),
            'districts' => $districts,
        ]);
    }

    /**
     * Get postal codes for a district or city.
     */
    public function postalCodes(Request $request): JsonResponse
    {
        $districtName = trim((string) $request->query('district_name', ''));
        $cityName = trim((string) $request->query('city_name', ''));
        $cityId = $request->query('city_id') ? (int) $request->query('city_id') : null;
        $search = $districtName !== '' ? $districtName : $cityName;

        $items = [];
        $uniqueZipCodes = [];
        $seenCombinations = [];

        $cleanedCityName = trim((string) preg_replace('/\b(kota|kabupaten|kab|administrasi|adm)\b[\s.]*/i', '', $cityName));
        $normCityName = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($cleanedCityName));
        $normDistrict = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($districtName));

        if ($search !== '') {
            $destinations = $this->rajaOngkirService->searchDestination($search, 50);

            foreach ($destinations as $dest) {
                $zip = trim($dest['zip_code'] ?? '');
                if ($zip === '') {
                    continue;
                }

                $subdistrict = trim($dest['subdistrict_name'] ?? '');
                $district = trim($dest['district_name'] ?? '');
                $city = trim($dest['city_name'] ?? '');

                // Filter by city if both are provided to avoid cross-city district collisions
                if ($normCityName !== '' && $city !== '') {
                    $normDestCity = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($city));
                    if ($normCityName !== $normDestCity && ! str_contains($normDestCity, $normCityName) && ! str_contains($normCityName, $normDestCity)) {
                        continue;
                    }
                }

                // If districtName is provided, ensure it matches the district name from destination
                if ($normDistrict !== '' && $district !== '') {
                    $normDestDist = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($district));
                    if ($normDistrict !== $normDestDist && ! str_contains($normDestDist, $normDistrict) && ! str_contains($normDistrict, $normDestDist)) {
                        continue;
                    }
                }

                // Deduplicate by postal_code so identical postal codes aren't repeated in picker grids
                if (! isset($seenCombinations[$zip])) {
                    $seenCombinations[$zip] = true;
                    if (! in_array($zip, $uniqueZipCodes)) {
                        $uniqueZipCodes[] = $zip;
                    }
                    $items[] = [
                        'postal_code' => $zip,
                        'subdistrict' => $subdistrict,
                        'district' => $district,
                        'city' => $city,
                        'label' => $subdistrict ? "{$zip} ({$subdistrict})" : $zip,
                    ];
                }
            }

            usort($items, function ($a, $b) {
                $numA = (int) $a['postal_code'];
                $numB = (int) $b['postal_code'];
                if ($numA !== $numB) {
                    return $numA <=> $numB;
                }

                return strcasecmp($a['subdistrict'], $b['subdistrict']);
            });
        }

        // Fallback 1: Resolve postal codes from complete local Indonesia postal code dataset (7,274+ districts)
        if (empty($items) && ($normDistrict !== '' || $normCityName !== '')) {
            $kodeposPath = storage_path('app/wilayah/kodepos_kecamatan.json');
            if (file_exists($kodeposPath)) {
                static $kodeposDataset = null;
                if ($kodeposDataset === null) {
                    $decoded = json_decode((string) file_get_contents($kodeposPath), true);
                    $kodeposDataset = is_array($decoded) ? $decoded : [];
                }

                $byCityDistrict = $kodeposDataset['by_city_district'] ?? [];
                $matchedCodes = [];

                if ($normCityName !== '' && $normDistrict !== '') {
                    $exactKey = $normCityName.'|'.$normDistrict;
                    if (! empty($byCityDistrict[$exactKey])) {
                        $matchedCodes = $byCityDistrict[$exactKey];
                    } else {
                        foreach ($byCityDistrict as $k => $codes) {
                            [$kCity, $kDist] = array_pad(explode('|', (string) $k, 2), 2, '');
                            $cityMatch = ($kCity === $normCityName)
                                || str_contains($kCity, $normCityName)
                                || str_contains($normCityName, $kCity);
                            $distMatch = ($kDist === $normDistrict)
                                || str_contains($kDist, $normDistrict)
                                || str_contains($normDistrict, $kDist);
                            if ($cityMatch && $distMatch) {
                                $matchedCodes = array_merge($matchedCodes, (array) $codes);
                            }
                        }
                    }
                } elseif ($normDistrict !== '') {
                    foreach ($byCityDistrict as $k => $codes) {
                        [, $kDist] = array_pad(explode('|', (string) $k, 2), 2, '');
                        if ($kDist === $normDistrict) {
                            $matchedCodes = array_merge($matchedCodes, (array) $codes);
                        }
                    }
                } elseif ($normCityName !== '') {
                    $matchedCodes = $kodeposDataset['by_city'][$normCityName] ?? [];
                }

                $matchedCodes = array_values(array_unique(array_map('strval', $matchedCodes)));
                sort($matchedCodes, SORT_NUMERIC);

                foreach ($matchedCodes as $zip) {
                    if (! isset($seenCombinations[$zip])) {
                        $seenCombinations[$zip] = true;
                        if (! in_array($zip, $uniqueZipCodes, true)) {
                            $uniqueZipCodes[] = $zip;
                        }
                        $items[] = [
                            'postal_code' => $zip,
                            'subdistrict' => '',
                            'district' => $districtName,
                            'city' => $cityName,
                            'label' => $zip,
                        ];
                    }
                }
            }
        }

        // Fallback 2: Resolve postal codes from local authoritative wilayah dataset
        if (empty($items) && $districtName !== '') {
            $dataset = $this->rajaOngkirService->getWilayahDataset();
            if (! empty($dataset['cities'])) {
                // Known subdistrict hints for multi-code districts
                $subdistrictHints = [
                    '68121' => 'Sumbersari / Kranjingan',
                    '68122' => 'Kebonsari',
                    '68124' => 'Tegalgede',
                    '68125' => 'Antirogo',
                    '68126' => 'Wirolegi / Karangrejo',
                ];

                foreach ($dataset['cities'] as $c) {
                    if ($normCityName !== '') {
                        $normCCity = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($c['city_name']));
                        if ($normCityName !== $normCCity && ! str_contains($normCCity, $normCityName) && ! str_contains($normCityName, $normCCity)) {
                            continue;
                        }
                    }
                    foreach ($c['districts'] as $d) {
                        $normDName = preg_replace('/[^a-zA-Z0-9]/', '', strtolower($d['district_name']));
                        if ($normDistrict === $normDName ||
                            ($normDistrict !== '' && str_contains($normDName, $normDistrict)) ||
                            ($normDName !== '' && str_contains($normDistrict, $normDName)) ||
                            strcasecmp($d['district_name'], $districtName) === 0 ||
                            stripos($d['district_name'], $districtName) !== false ||
                            stripos($districtName, $d['district_name']) !== false) {
                            foreach ($d['postal_codes'] as $zip) {
                                $subName = $subdistrictHints[$zip] ?? $d['district_name'];
                                if (! isset($seenCombinations[$zip])) {
                                    $seenCombinations[$zip] = true;
                                    if (! in_array($zip, $uniqueZipCodes, true)) {
                                        $uniqueZipCodes[] = $zip;
                                    }
                                    $items[] = [
                                        'postal_code' => $zip,
                                        'subdistrict' => $subName,
                                        'district' => $d['district_name'],
                                        'city' => $c['city_name'],
                                        'label' => "{$zip} ({$subName})",
                                    ];
                                }
                            }
                        }
                    }
                }
            }
        }

        // Fallback 2: If Komerce searchDestination is rate-limited/empty, resolve postal codes via OpenStreetMap Nominatim
        if (empty($items) && $districtName !== '' && ! app()->runningUnitTests()) {
            $nomQuery = trim($districtName.($cleanedCityName !== '' ? ', '.$cleanedCityName : '').', Indonesia');
            $nomCacheKey = 'nominatim_postal_'.md5(strtolower($nomQuery));
            $nomItems = \Illuminate\Support\Facades\Cache::get($nomCacheKey);

            if (! is_array($nomItems)) {
                $nomItems = [];
                try {
                    $nomResp = \Illuminate\Support\Facades\Http::withHeaders([
                        'User-Agent' => 'WebsiteBatik-App/1.0 (contact@websitebatik.test)',
                        'Accept-Language' => 'id',
                    ])->timeout(5)->get('https://nominatim.openstreetmap.org/search', [
                        'format' => 'json',
                        'q' => $nomQuery,
                        'countrycodes' => 'id',
                        'addressdetails' => 1,
                        'limit' => 15,
                    ]);

                    if ($nomResp->successful() && is_array($nomResp->json())) {
                        foreach ($nomResp->json() as $row) {
                            $addr = $row['address'] ?? [];
                            $zip = trim((string) ($addr['postcode'] ?? ''));
                            if (! preg_match('/^[0-9]{5}$/', $zip)) {
                                continue;
                            }
                            $sub = trim((string) ($addr['village'] ?? $addr['suburb'] ?? $addr['neighbourhood'] ?? $addr['quarter'] ?? ''));
                            $nomItems[] = [
                                'postal_code' => $zip,
                                'subdistrict' => $sub,
                                'district' => $districtName,
                                'city' => $cityName,
                                'label' => $sub ? "{$zip} ({$sub})" : $zip,
                            ];
                        }
                        if (! empty($nomItems)) {
                            \Illuminate\Support\Facades\Cache::put($nomCacheKey, $nomItems, 86400);
                        }
                    }
                } catch (\Throwable $e) {
                    // Non-blocking fallback
                }
            }

            foreach ($nomItems as $nItem) {
                $zip = $nItem['postal_code'];
                if (! isset($seenCombinations[$zip])) {
                    $seenCombinations[$zip] = true;
                    if (! in_array($zip, $uniqueZipCodes, true)) {
                        $uniqueZipCodes[] = $zip;
                    }
                    $items[] = $nItem;
                }
            }

            if (! empty($items)) {
                usort($items, function ($a, $b) {
                    $numA = (int) $a['postal_code'];
                    $numB = (int) $b['postal_code'];

                    return $numA !== $numB ? ($numA <=> $numB) : strcasecmp($a['subdistrict'], $b['subdistrict']);
                });
            }
        }

        // Fallback 2: Check city's default postal code across both live and fallback city datasets
        if (empty($items) && $cityId) {
            $cities = array_merge(
                $this->rajaOngkirService->getCities(),
                $this->rajaOngkirService->getFallbackCities()
            );
            foreach ($cities as $c) {
                if ((int) ($c['city_id'] ?? 0) === $cityId && ! empty($c['postal_code'])) {
                    $uniqueZipCodes[] = (string) $c['postal_code'];
                    $items[] = [
                        'postal_code' => (string) $c['postal_code'],
                        'subdistrict' => '',
                        'district' => $districtName,
                        'city' => $c['city_name'] ?? '',
                        'label' => (string) $c['postal_code'],
                    ];
                    break;
                }
            }
        }

        return response()->json([
            'success' => true,
            'is_live' => $this->rajaOngkirService->isApiKeyConfigured(),
            'postal_codes' => $uniqueZipCodes,
            'items' => $items,
            'default_postal_code' => $items[0]['postal_code'] ?? ($uniqueZipCodes[0] ?? null),
        ]);
    }

    /**
     * Search domestic destinations (subdistricts/cities).
     */
    public function destinations(Request $request): JsonResponse
    {
        $search = (string) $request->query('search', '');
        $results = $this->rajaOngkirService->searchDestination($search);

        return response()->json([
            'success' => true,
            'is_live' => $this->rajaOngkirService->isApiKeyConfigured(),
            'destinations' => $results,
        ]);
    }

    /**
     * Calculate shipping costs for destination city and package weight.
     */
    public function calculateCost(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'destination' => ['required'],
            'weight' => ['nullable', 'integer', 'min:1'],
            'courier' => ['nullable'],
            'city_name' => ['nullable', 'string'],
            'province_name' => ['nullable', 'string'],
            'province_id' => ['nullable'],
        ]);

        $destination = (int) $validated['destination'];
        $weight = isset($validated['weight']) ? (int) $validated['weight'] : 1000;
        $courier = $validated['courier'] ?? $this->rajaOngkirService->getSupportedCouriers();
        $cityName = $validated['city_name'] ?? null;
        $provinceName = $validated['province_name'] ?? null;
        $provinceId = ! empty($validated['province_id']) ? (int) $validated['province_id'] : null;

        $services = $this->rajaOngkirService->calculateCost(
            destinationCityId: $destination,
            weight: $weight,
            couriers: $courier,
            cityName: $cityName,
            provinceName: $provinceName,
            provinceId: $provinceId
        );

        return response()->json([
            'success' => true,
            'is_live' => $this->rajaOngkirService->isApiKeyConfigured(),
            'origin' => $this->rajaOngkirService->getOriginInfo(),
            'destination_id' => $destination,
            'weight' => $weight,
            'services' => $services,
        ]);
    }
}
