<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProfileController extends Controller
{
    /**
     * Update the authenticated user's profile details.
     */
    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'regex:/^[a-zA-Z0-9\s]+$/'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique('pengguna', 'email')->ignore($user->id_pengguna, 'id_pengguna'),
            ],
            'phone' => ['nullable', 'string', 'regex:/^(\+62|62|08)[0-9]{8,13}$/'],
            'jenis_kelamin' => ['nullable', 'string', 'in:Laki-laki,Perempuan'],
            'tanggal_lahir' => ['nullable', 'string', 'max:50'],
        ], [
            'name.regex' => 'Nama tidak boleh menggunakan simbol.',
            'phone.regex' => 'Nomor telepon harus diawali 08 atau +62 (10-15 digit).',
        ]);

        $user->fill([
            'nama' => $validated['name'],
            'email' => $validated['email'],
            'no_telepon' => $validated['phone'] ?? null,
            'jenis_kelamin' => $validated['jenis_kelamin'] ?? null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
        ]);
        $user->save();

        $activeOrdersCount = $user->orders()->whereIn('status', [
            'Menunggu Pembayaran', 'Belum Dibayar', 'Menunggu Verifikasi', 'Menunggu Konfirmasi',
            'Menunggu Diproses', 'Diproses', 'Sudah Dibayar', 'Dikirim', 'sedang dikirim', 'sedang diproses',
        ])->count();

        $formatted = [
            'id' => $user->id,
            'name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'jenis_kelamin' => $user->jenis_kelamin,
            'tanggal_lahir' => $user->tanggal_lahir,
            'avatar' => $user->avatar,
            'role' => $user->role ?? 'user',
            'active_orders_count' => $activeOrdersCount,
            'pesanan_aktif' => $activeOrdersCount,
        ];

        return response()->json([
            'message' => 'Profil berhasil diperbarui.',
            'data' => ['user' => $formatted],
            'user' => $formatted,
        ]);
    }

    /**
     * List the authenticated user's saved addresses.
     */
    public function addresses(Request $request): JsonResponse
    {
        $addresses = $request->user()
            ->addresses()
            ->orderByDesc('is_utama')
            ->latest()
            ->get()
            ->map(fn (Address $addr): array => $this->formatAddress($addr))
            ->values();

        return response()->json([
            'data' => $addresses,
        ]);
    }

    /**
     * Create a new address for the authenticated user.
     */
    public function storeAddress(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'recipient_name' => ['required', 'string', 'max:255'],
            'phone' => ['required', 'string', 'regex:/^(\+62|62|08)[0-9]{8,13}$/'],
            // Plan canonical uses street; Flutter sends full_address.
            'full_address' => ['required_without:street', 'nullable', 'string', 'max:1000'],
            'street' => ['nullable', 'string', 'max:1000'],
            'detail_lainnya' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'district' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'district_id' => ['nullable', 'integer'],
            'province' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'province_id' => ['nullable', 'integer'],
            'city_id' => ['nullable', 'integer'],
            'is_primary' => ['nullable', 'boolean'],
        ]);

        $validated['full_address'] = $validated['full_address'] ?? $validated['street'] ?? null;
        unset($validated['street']);

        $user = $request->user();
        $isPrimary = $request->has('is_primary')
            ? $request->boolean('is_primary')
            : ($user->addresses()->count() === 0);

        if ($isPrimary) {
            $user->addresses()->update(['is_utama' => false]);
        }

        $address = $user->addresses()->create([
            'label_alamat' => $validated['label'] ?: 'Rumah',
            'penerima' => $validated['recipient_name'],
            'no_telepon' => $validated['phone'],
            'alamat_lengkap' => $validated['full_address'],
            'detail_lainnya' => $validated['detail_lainnya'] ?? null,
            'kota' => $validated['city'] ?: 'Indonesia',
            'kecamatan' => $validated['kecamatan'] ?? $validated['district'] ?? null,
            'district_id' => $validated['district_id'] ?? null,
            'provinsi' => $validated['province'] ?: 'Indonesia',
            'kode_pos' => $validated['postal_code'] ?: '',
            'province_id' => $validated['province_id'] ?? null,
            'city_id' => $validated['city_id'] ?? null,
            'is_utama' => $isPrimary,
        ]);

        return response()->json([
            'message' => 'Alamat berhasil ditambahkan.',
            'data' => $this->formatAddress($address),
        ], 201);
    }

    /**
     * Update an existing address owned by the authenticated user.
     */
    public function updateAddress(Request $request, Address $address): JsonResponse
    {
        if ((int) $address->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Tidak diizinkan.'], 403);
        }

        $validated = $request->validate([
            'label' => ['sometimes', 'string', 'max:100'],
            'recipient_name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['sometimes', 'string', 'regex:/^(\+62|62|08)[0-9]{8,13}$/'],
            'full_address' => ['sometimes', 'string', 'max:1000'],
            'street' => ['sometimes', 'string', 'max:1000'],
            'detail_lainnya' => ['sometimes', 'nullable', 'string', 'max:255'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'district' => ['sometimes', 'nullable', 'string', 'max:100'],
            'kecamatan' => ['sometimes', 'nullable', 'string', 'max:100'],
            'district_id' => ['sometimes', 'nullable', 'integer'],
            'province' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:10'],
            'province_id' => ['sometimes', 'nullable', 'integer'],
            'city_id' => ['sometimes', 'nullable', 'integer'],
            'is_primary' => ['sometimes', 'boolean'],
        ]);

        if (array_key_exists('street', $validated)) {
            $validated['full_address'] = $validated['full_address'] ?? $validated['street'];
            unset($validated['street']);
        }

        if ($request->has('is_primary')) {
            $isPrimary = $request->boolean('is_primary');
            if ($isPrimary) {
                $request->user()->addresses()->where('id_alamat', '!=', $address->id_alamat)->update([
                    'is_utama' => false,
                ]);
            }
            $validated['is_utama'] = $isPrimary;
        }

        $payload = [];
        $columnMap = [
            'label' => 'label_alamat',
            'recipient_name' => 'penerima',
            'phone' => 'no_telepon',
            'full_address' => 'alamat_lengkap',
            'detail_lainnya' => 'detail_lainnya',
            'city' => 'kota',
            'district' => 'kecamatan',
            'kecamatan' => 'kecamatan',
            'district_id' => 'district_id',
            'province' => 'provinsi',
            'postal_code' => 'kode_pos',
            'province_id' => 'province_id',
            'city_id' => 'city_id',
            'is_utama' => 'is_utama',
        ];
        foreach ($columnMap as $inputKey => $column) {
            if (array_key_exists($inputKey, $validated)) {
                $payload[$column] = $validated[$inputKey];
            }
        }

        $address->fill($payload);
        $address->save();

        return response()->json([
            'message' => 'Alamat berhasil diperbarui.',
            'data' => $this->formatAddress($address),
        ]);
    }

    /**
     * Delete an address owned by the authenticated user.
     */
    public function destroyAddress(Request $request, Address $address): JsonResponse
    {
        if ((int) $address->user_id !== (int) $request->user()->id) {
            return response()->json(['message' => 'Tidak diizinkan.'], 403);
        }

        $wasPrimary = (bool) ($address->is_primary ?? $address->is_utama);
        $address->delete();

        if ($wasPrimary) {
            $next = $request->user()->addresses()->latest()->first();
            if ($next) {
                $next->is_primary = true;
                $next->save();
            }
        }

        return response()->json([
            'message' => 'Alamat berhasil dihapus.',
        ]);
    }

    private function formatAddress(Address $addr): array
    {
        return [
            'id' => $addr->id,
            'label' => $addr->label ?: $addr->label_alamat ?: 'Rumah',
            'recipient_name' => $addr->recipient_name ?: $addr->penerima,
            'phone' => $addr->phone ?: $addr->no_telepon,
            'full_address' => $addr->full_address ?: $addr->alamat_lengkap,
            'detail_lainnya' => $addr->detail_lainnya ?? '',
            'city' => $addr->city ?: $addr->kota,
            'city_id' => $addr->city_id,
            'district' => $addr->district ?: $addr->kecamatan,
            'district_id' => $addr->district_id,
            'kecamatan' => $addr->kecamatan ?: $addr->district,
            'province' => $addr->province ?: $addr->provinsi,
            'province_id' => $addr->province_id,
            'postal_code' => $addr->postal_code ?: $addr->kode_pos,
            'latitude' => $addr->latitude !== null ? (float) $addr->latitude : null,
            'longitude' => $addr->longitude !== null ? (float) $addr->longitude : null,
            'is_primary' => (bool) ($addr->is_primary ?? $addr->is_utama),
        ];
    }
}
