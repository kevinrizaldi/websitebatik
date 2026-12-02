<?php

namespace Tests\Feature;

use App\Services\RajaOngkirService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use ReflectionMethod;
use Tests\TestCase;

class RajaOngkirFallbackRegressionTest extends TestCase
{
    public function test_komerce_429_fallback_uses_province_name_for_bali_instead_of_starter_id_15(): void
    {
        Cache::put('rajaongkir_provinces', [
            ['province_id' => '15', 'province' => 'Bali'],
            ['province_id' => '7', 'province' => 'Kalimantan Timur'],
            ['province_id' => '1', 'province' => 'Nusa Tenggara Barat (ntb)'],
        ], 3600);

        Http::fake([
            '*/destination/city/*' => Http::response(['meta' => ['code' => 429]], 429),
        ]);

        $response = $this->getJson(route('rajaongkir.cities', ['province_id' => 15]));

        $response->assertOk()->assertJson(['success' => true]);
        $cityNames = array_column($response->json('cities'), 'city_name');

        $this->assertContains('Denpasar', $cityNames);
        $this->assertContains('Badung', $cityNames);
        $this->assertNotContains('Balikpapan', $cityNames);
        $this->assertNotContains('Samarinda', $cityNames);
    }

    public function test_cities_endpoint_respects_explicit_province_name_even_when_cache_is_empty(): void
    {
        Cache::flush();

        Http::fake([
            '*/destination/city/*' => Http::response(['meta' => ['code' => 429]], 429),
        ]);

        $baliRes = $this->getJson(route('rajaongkir.cities', [
            'province_id' => 15,
            'province_name' => 'Bali',
        ]));

        $baliRes->assertOk();
        $baliCities = array_column($baliRes->json('cities'), 'city_name');
        $this->assertContains('Denpasar', $baliCities);
        $this->assertNotContains('Balikpapan', $baliCities);

        $kaltimRes = $this->getJson(route('rajaongkir.cities', [
            'province_id' => 7,
            'province_name' => 'Kalimantan Timur',
        ]));

        $kaltimRes->assertOk();
        $kaltimCities = array_column($kaltimRes->json('cities'), 'city_name');
        $this->assertContains('Balikpapan', $kaltimCities);
        $this->assertNotContains('Denpasar', $kaltimCities);
    }

    public function test_provinces_429_fallback_then_cities_by_returned_province_id_stays_consistent(): void
    {
        Cache::flush();

        Http::fake([
            '*/destination/province*' => Http::response(['meta' => ['code' => 429]], 429),
            '*/destination/city/*' => Http::response(['meta' => ['code' => 429]], 429),
        ]);

        $provRes = $this->getJson(route('rajaongkir.provinces'))->assertOk();
        $bali = collect($provRes->json('provinces'))->firstWhere('province', 'Bali');

        $this->assertNotNull($bali);

        $cityRes = $this->getJson(route('rajaongkir.cities', [
            'province_id' => $bali['province_id'],
        ]))->assertOk();

        $cityNames = array_column($cityRes->json('cities'), 'city_name');
        $this->assertContains('Denpasar', $cityNames);
        $this->assertNotContains('Balikpapan', $cityNames);
    }

    public function test_wilayah_fallback_distinguishes_papua_from_papua_barat_and_recovers_from_mismatched_province(): void
    {
        Cache::flush();

        Cache::put('wilayah_provinces_list', [
            ['id' => '51', 'name' => 'BALI'],
            ['id' => '64', 'name' => 'KALIMANTAN TIMUR'],
            ['id' => '91', 'name' => 'PAPUA BARAT'],
            ['id' => '94', 'name' => 'PAPUA'],
        ], 3600);

        Cache::put('wilayah_regencies_51', [
            ['id' => '5171', 'province_id' => '51', 'name' => 'KOTA DENPASAR'],
            ['id' => '5107', 'province_id' => '51', 'name' => 'KABUPATEN KARANG ASEM'],
        ], 3600);

        Cache::put('wilayah_regencies_64', [
            ['id' => '6471', 'province_id' => '64', 'name' => 'KOTA BALIKPAPAN'],
        ], 3600);

        Cache::put('wilayah_regencies_94', [
            ['id' => '9471', 'province_id' => '94', 'name' => 'KOTA JAYAPURA'],
        ], 3600);

        Http::fake([
            'https://emsifa.github.io/api-wilayah-indonesia/api/districts/6471.json' => Http::response([
                ['id' => '6471010', 'regency_id' => '6471', 'name' => 'BALIKPAPAN SELATAN'],
                ['id' => '6471011', 'regency_id' => '6471', 'name' => 'BALIKPAPAN KOTA'],
            ], 200),
            'https://emsifa.github.io/api-wilayah-indonesia/api/districts/9471.json' => Http::response([
                ['id' => '9471010', 'regency_id' => '9471', 'name' => 'ABEPURA'],
            ], 200),
        ]);

        $service = app(RajaOngkirService::class);
        $method = new ReflectionMethod($service, 'fetchDistrictsFromWilayahApi');
        $method->setAccessible(true);

        // Even if provinceName is wrong ("Bali"), Balikpapan resolves via local dataset province lookup ("Kalimantan Timur" -> 64)
        $balikpapanDistricts = $method->invoke($service, 6471, 'Kota Balikpapan', 'Bali');
        $this->assertSame(['Balikpapan Kota', 'Balikpapan Selatan'], array_column($balikpapanDistricts, 'district_name'));

        // "Papua" must match province 94 (PAPUA), not 91 (PAPUA BARAT) which appears earlier in the list
        $jayapuraDistricts = $method->invoke($service, 9471, 'Kota Jayapura', 'Papua');
        $this->assertSame(['Abepura'], array_column($jayapuraDistricts, 'district_name'));
    }
}
