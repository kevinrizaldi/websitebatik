<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use App\Services\RajaOngkirService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ShippingController extends Controller
{
    public function __construct(
        protected RajaOngkirService $rajaOngkirService
    ) {}

    /**
     * Calculate shipping costs from the store origin to the customer's
     * address, using the RajaOngkir service (with offline fallback).
     */
    public function costs(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'address_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'city' => ['nullable', 'string'],
            'city_name' => ['nullable', 'string'],
            'province' => ['nullable', 'string'],
            'province_name' => ['nullable', 'string'],
            'province_id' => ['nullable', 'integer'],
            'destination' => ['nullable'],
            'weight' => ['nullable', 'integer', 'min:1'],
            'couriers' => ['nullable', 'string'],
        ]);

        $user = $request->user('sanctum') ?? $request->user();

        $destinationCityId = null;
        $cityName = null;
        $provinceName = null;
        $provinceId = null;

        if (! empty($validated['address_id'])) {
            $addressQuery = Address::query();
            if ($user) {
                $addressQuery->where('pengguna_id', $user->id);
            }
            $address = $addressQuery->find($validated['address_id']);

            if ($address) {
                $destinationCityId = $address->city_id;
                $cityName = (string) ($address->city ?? $address->kota ?? '');
                $provinceName = (string) ($address->province ?? $address->provinsi ?? '');
                $provinceId = $address->province_id;
                if (! $destinationCityId && $cityName !== '') {
                    $destinationCityId = $this->resolveCityId($cityName);
                }
                if (! $destinationCityId && ! empty($address->full_address)) {
                    $destinationCityId = $this->resolveCityId((string) $address->full_address);
                }
            }
        }

        // Direct request params override or fallback
        if (! empty($validated['city_id'])) {
            $destinationCityId = (int) $validated['city_id'];
        } elseif (! empty($validated['destination'])) {
            $destinationCityId = (int) $validated['destination'];
        }

        if (! empty($validated['city_name'])) {
            $cityName = (string) $validated['city_name'];
        } elseif (! empty($validated['city'])) {
            $cityName = (string) $validated['city'];
        }

        if (! empty($validated['province_name'])) {
            $provinceName = (string) $validated['province_name'];
        } elseif (! empty($validated['province'])) {
            $provinceName = (string) $validated['province'];
        }

        if (! empty($validated['province_id'])) {
            $provinceId = (int) $validated['province_id'];
        }

        if (! $destinationCityId && $cityName) {
            $destinationCityId = $this->resolveCityId($cityName);
        }

        $weight = max(1000, (int) ($validated['weight'] ?? 1000));
        $destinationCityId ??= (int) config('rajaongkir.origin_city_id', 444);
        $couriers = isset($validated['couriers'])
            ? explode(',', $validated['couriers'])
            : ['jne', 'pos', 'tiki'];

        $services = $this->rajaOngkirService->calculateCost(
            destinationCityId: $destinationCityId,
            weight: $weight,
            couriers: $couriers,
            cityName: $cityName,
            provinceName: $provinceName,
            provinceId: $provinceId,
        );

        return response()->json([
            'success' => true,
            'is_live' => $this->rajaOngkirService->isApiKeyConfigured(),
            'origin' => $this->rajaOngkirService->getOriginInfo(),
            'destination_city_id' => $destinationCityId,
            'weight' => $weight,
            'services' => $services,
        ]);
    }

    /**
     * Resolve a free-text city name to a Komerce/RajaOngkir city id by
     * matching against the cached cities list.
     */
    private function resolveCityId(string $cityName): ?int
    {
        $cityName = trim($cityName);
        if ($cityName === '' || mb_strtolower($cityName) === 'indonesia') {
            return null;
        }

        $needle = mb_strtolower($cityName);
        foreach ($this->rajaOngkirService->getCities() as $city) {
            $name = mb_strtolower((string) ($city['city_name'] ?? ''));
            if ($name === '') {
                continue;
            }
            if ($name === $needle || str_contains($needle, $name) || str_contains($name, $needle)) {
                return (int) ($city['city_id'] ?? 0) ?: null;
            }
        }

        return null;
    }
}
