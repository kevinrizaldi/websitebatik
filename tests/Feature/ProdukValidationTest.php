<?php

namespace Tests\Feature;

use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProdukValidationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create([
            'role' => 'admin',
        ]);
    }

    public function test_can_create_product_with_valid_price_and_stock_limits(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Tulis Premium',
            'kode_produk' => 'BTK-001',
            'kategori' => 'Kain Batik',
            'harga' => 1000000,
            'harga_coret' => 1200000,
            'stok' => 1000,
            'status' => 'Tersedia',
        ]);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseHas('products', [
            'kode_produk' => 'BTK-001',
            'harga' => 1000000,
            'stok' => 1000,
        ]);
    }

    public function test_can_create_product_with_zero_price_and_stock(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Sampel Gratis',
            'kode_produk' => 'BTK-002',
            'kategori' => 'Kain Batik',
            'harga' => 0,
            'harga_coret' => 100000,
            'stok' => 0,
            'status' => 'Habis',
        ]);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseHas('products', [
            'kode_produk' => 'BTK-002',
            'harga' => 0,
            'stok' => 0,
        ]);
    }

    public function test_product_status_becomes_low_stock_at_ten_and_available_at_eleven(): void
    {
        $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Batas Menipis',
            'kode_produk' => 'BTK-LOW-010',
            'kategori' => 'Kain Batik',
            'harga' => 200000,
            'harga_coret' => 250000,
            'stok' => 10,
        ])->assertRedirect(route('produk.index'));

        $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Batas Aman',
            'kode_produk' => 'BTK-LOW-011',
            'kategori' => 'Kain Batik',
            'harga' => 200000,
            'harga_coret' => 250000,
            'stok' => 11,
        ])->assertRedirect(route('produk.index'));

        $this->assertDatabaseHas('products', ['kode_produk' => 'BTK-LOW-010', 'status' => 'Stok Menipis']);
        $this->assertDatabaseHas('products', ['kode_produk' => 'BTK-LOW-011', 'status' => 'Tersedia']);
    }

    public function test_product_status_updates_when_stock_crosses_the_low_stock_threshold(): void
    {
        $product = Product::create([
            'nama' => 'Batik Ubah Stok',
            'kode_produk' => 'BTK-LOW-EDIT',
            'kategori' => 'Kain Batik',
            'harga' => 200000,
            'harga_coret' => 250000,
            'stok' => 11,
            'status' => 'Tersedia',
        ]);
        $productDetails = [
            'nama' => $product->nama,
            'kode_produk' => $product->kode_produk,
            'kategori' => $product->kategori,
            'harga' => $product->harga,
            'harga_coret' => $product->harga_coret,
        ];

        $this->actingAs($this->admin)
            ->put(route('produk.update', $product), $productDetails + ['stok' => 10])
            ->assertRedirect(route('produk.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'Stok Menipis']);

        $this->put(route('produk.update', $product), $productDetails + ['stok' => 11])
            ->assertRedirect(route('produk.index'));

        $this->assertDatabaseHas('products', ['id' => $product->id, 'status' => 'Tersedia']);
    }

    public function test_create_fails_when_price_exceeds_one_hundred_million(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Mahal',
            'kode_produk' => 'BTK-003',
            'kategori' => 'Kain Batik',
            'harga' => 100000001,
            'stok' => 10,
            'status' => 'Tersedia',
        ]);

        $response->assertSessionHasErrors(['harga']);
    }

    public function test_create_fails_when_price_is_negative(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Minus',
            'kode_produk' => 'BTK-004',
            'kategori' => 'Kain Batik',
            'harga' => -5000,
            'stok' => 10,
            'status' => 'Tersedia',
        ]);

        $response->assertSessionHasErrors(['harga']);
    }

    public function test_create_rejects_crossed_out_price_not_higher_than_sale_price(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Harga Coret Tidak Valid',
            'kode_produk' => 'BTK-PRICE-CROSS-INVALID',
            'kategori' => 'Kain Batik',
            'harga' => 100000,
            'harga_coret' => 90000,
            'stok' => 10,
        ]);

        $response->assertSessionHasErrors(['harga_coret']);
    }

    public function test_create_allows_empty_crossed_out_price(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Tanpa Harga Coret',
            'kode_produk' => 'BTK-PRICE-CROSS-OPTIONAL',
            'kategori' => 'Kain Batik',
            'harga' => 100000,
            'harga_coret' => '',
            'stok' => 10,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', [
            'kode_produk' => 'BTK-PRICE-CROSS-OPTIONAL',
            'harga_coret' => null,
        ]);
    }

    public function test_update_allows_empty_crossed_out_price(): void
    {
        $product = Product::create([
            'nama' => 'Batik Edit Tanpa Harga Coret',
            'kode_produk' => 'BTK-PRICE-CROSS-EDIT',
            'kategori' => 'Kain Batik',
            'harga' => 100000,
            'harga_coret' => 150000,
            'stok' => 10,
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($this->admin)->put(route('produk.update', $product), [
            'nama' => $product->nama,
            'kode_produk' => $product->kode_produk,
            'kategori' => $product->kategori,
            'harga' => $product->harga,
            'harga_coret' => '',
            'stok' => $product->stok,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'harga_coret' => null,
        ]);
    }

    public function test_create_fails_when_stock_exceeds_one_hundred_thousand(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Stok Melimpah',
            'kode_produk' => 'BTK-005',
            'kategori' => 'Kain Batik',
            'harga' => 50000,
            'stok' => 100001,
            'status' => 'Tersedia',
        ]);

        $response->assertSessionHasErrors(['stok']);
    }

    public function test_create_fails_when_stock_is_negative(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Batik Stok Minus',
            'kode_produk' => 'BTK-006',
            'kategori' => 'Kain Batik',
            'harga' => 50000,
            'stok' => -1,
            'status' => 'Tersedia',
        ]);

        $response->assertSessionHasErrors(['stok']);
    }

    public function test_update_fails_when_price_or_stock_out_of_bounds(): void
    {
        $produk = Product::create([
            'nama' => 'Batik Awal',
            'kode_produk' => 'BTK-007',
            'kategori' => 'Kain Batik',
            'harga' => 200000,
            'stok' => 50,
            'status' => 'Tersedia',
        ]);

        // Price > 100jt
        $response = $this->actingAs($this->admin)->put(route('produk.update', $produk), [
            'nama' => 'Batik Awal',
            'kode_produk' => 'BTK-007',
            'kategori' => 'Kain Batik',
            'harga' => 100000001,
            'stok' => 50,
            'status' => 'Tersedia',
        ]);
        $response->assertSessionHasErrors(['harga']);

        // Price < 0
        $response = $this->actingAs($this->admin)->put(route('produk.update', $produk), [
            'nama' => 'Batik Awal',
            'kode_produk' => 'BTK-007',
            'kategori' => 'Kain Batik',
            'harga' => -100,
            'stok' => 50,
            'status' => 'Tersedia',
        ]);
        $response->assertSessionHasErrors(['harga']);

        // Stock > 100k
        $response = $this->actingAs($this->admin)->put(route('produk.update', $produk), [
            'nama' => 'Batik Awal',
            'kode_produk' => 'BTK-007',
            'kategori' => 'Kain Batik',
            'harga' => 200000,
            'stok' => 100001,
            'status' => 'Tersedia',
        ]);
        $response->assertSessionHasErrors(['stok']);

        // Stock < 0
        $response = $this->actingAs($this->admin)->put(route('produk.update', $produk), [
            'nama' => 'Batik Awal',
            'kode_produk' => 'BTK-007',
            'kategori' => 'Kain Batik',
            'harga' => 200000,
            'stok' => -10,
            'status' => 'Tersedia',
        ]);
        $response->assertSessionHasErrors(['stok']);
    }

    public function test_can_update_product_within_valid_limits(): void
    {
        $produk = Product::create([
            'nama' => 'Batik Valid',
            'kode_produk' => 'BTK-008',
            'kategori' => 'Kain Batik',
            'harga' => 200000,
            'stok' => 50,
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($this->admin)->put(route('produk.update', $produk), [
            'nama' => 'Batik Valid Diperbarui',
            'kode_produk' => 'BTK-008',
            'kategori' => 'Kain Batik',
            'harga' => 1000000,
            'harga_coret' => 1200000,
            'stok' => 1000,
            'status' => 'Tersedia',
        ]);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseHas('products', [
            'id' => $produk->id,
            'harga' => 1000000,
            'stok' => 1000,
        ]);
    }

    public function test_can_create_and_update_product_with_size_stock(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Kemeja Batik Modern',
            'kode_produk' => 'KMT-001',
            'kategori' => 'Baju Batik',
            'harga' => 350000,
            'harga_coret' => 400000,
            'stok_ukuran' => [
                'S' => 2,
                'M' => 5,
                'L' => 0,
                'XL' => 3,
                'XXL' => 0,
            ],
        ]);

        $response->assertRedirect(route('produk.index'));
        $produk = Product::where('kode_produk', 'KMT-001')->first();
        $this->assertNotNull($produk);
        $this->assertSame(10, $produk->stok);
        $this->assertSame('Stok Menipis', $produk->status);
        $this->assertSame(5, $produk->getStokForUkuran('M'));
        $this->assertSame(0, $produk->getStokForUkuran('L'));
        $this->assertTrue($produk->isUkuranAvailable('M'));
        $this->assertFalse($produk->isUkuranAvailable('L'));

        // Update with modified sizes
        $updateResp = $this->actingAs($this->admin)->put(route('produk.update', $produk), [
            'nama' => 'Kemeja Batik Modern V2',
            'kode_produk' => 'KMT-001',
            'kategori' => 'Baju Batik',
            'harga' => 375000,
            'harga_coret' => 425000,
            'stok_ukuran' => [
                'S' => 0,
                'M' => 4,
                'L' => 6,
                'XL' => 0,
                'XXL' => 0,
            ],
        ]);

        $updateResp->assertRedirect(route('produk.index'));
        $produk->refresh();
        $this->assertSame(10, $produk->stok);
        $this->assertSame(0, $produk->getStokForUkuran('S'));
        $this->assertSame(6, $produk->getStokForUkuran('L'));
    }

    public function test_cannot_add_to_cart_out_of_stock_size(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $produk = Product::create([
            'nama' => 'Kemeja Eksklusif Sutra',
            'kode_produk' => 'SUTRA-001',
            'kategori' => 'Baju Batik',
            'harga' => 450000,
            'stok' => 4,
            'stok_ukuran' => [
                'S' => 0,
                'M' => 4,
                'L' => 0,
            ],
            'status' => 'Stok Menipis',
        ]);

        // Attempt adding size S (stock 0)
        $response = $this->actingAs($customer)->postJson(route('keranjang.store'), [
            'produk_id' => $produk->id,
            'qty' => 1,
            'ukuran' => 'S',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);

        // Add size M (stock 4)
        $responseOk = $this->actingAs($customer)->postJson(route('keranjang.store'), [
            'produk_id' => $produk->id,
            'qty' => 2,
            'ukuran' => 'M',
        ]);

        $responseOk->assertOk()
            ->assertJson(['success' => true]);
    }

    public function test_checkout_deducts_size_specific_stock_accurately(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);
        $produk = Product::create([
            'nama' => 'Kemeja Katun Klasik',
            'kode_produk' => 'KLASIK-001',
            'kategori' => 'Baju Batik',
            'harga' => 250000,
            'stok' => 7,
            'stok_ukuran' => [
                'S' => 2,
                'M' => 5,
            ],
            'status' => 'Stok Menipis',
        ]);

        $cartItem = CartItem::create([
            'user_id' => $customer->id,
            'session_id' => 'test-checkout-size',
            'produk_id' => $produk->id,
            'ukuran' => 'M',
            'qty' => 2,
            'selected' => true,
        ]);

        $response = $this->actingAs($customer)->postJson(route('checkout.store'), [
            'customer_name' => 'Aditya Pratama',
            'phone' => '081298765432',
            'address' => 'Jl. Slamet Riyadi No. 50, Solo',
        ]);

        $response->assertOk()->assertJson(['success' => true]);

        $produk->refresh();
        $this->assertSame(5, $produk->stok);
        $this->assertSame(3, $produk->getStokForUkuran('M'));
        $this->assertSame(2, $produk->getStokForUkuran('S'));
    }

    public function test_product_index_searches_by_product_keywords(): void
    {
        $matchedProduct = Product::create([
            'nama' => 'Batik Motif Parang',
            'kode_produk' => 'SKU-CARI-PARANG',
            'kategori' => 'Kain Batik',
            'harga' => 250000,
            'stok' => 24,
            'status' => 'Tersedia',
            'material' => 'Katun',
        ]);
        Product::create([
            'nama' => 'Batik Motif Kawung',
            'kode_produk' => 'SKU-CARI-KAWUNG',
            'kategori' => 'Kain Batik',
            'harga' => 250000,
            'stok' => 24,
            'status' => 'Tersedia',
        ]);

        $response = $this->actingAs($this->admin)
            ->get(route('produk.index', ['search' => 'SKU-CARI-PARANG']));

        $response->assertOk()
            ->assertSee($matchedProduct->nama)
            ->assertSee($matchedProduct->kode_produk)
            ->assertDontSee('Batik Motif Kawung');
    }

    public function test_low_stock_notification_filters_products_with_stock_from_one_to_ten(): void
    {
        foreach ([
            ['Batik Stok Rendah', 'SKU-LOW-001', 1],
            ['Batik Stok Batas', 'SKU-LOW-010', 10],
            ['Batik Habis', 'SKU-LOW-000', 0],
            ['Batik Aman', 'SKU-LOW-011', 11],
        ] as [$name, $sku, $stock]) {
            Product::create([
                'nama' => $name,
                'kode_produk' => $sku,
                'kategori' => 'Kain Batik',
                'harga' => 250000,
                'stok' => $stock,
                'status' => Product::statusForStock($stock),
            ]);
        }

        $response = $this->actingAs($this->admin)
            ->get(route('produk.index', ['stok_menipis' => 1]));

        $response->assertOk()
            ->assertSee('aria-label="Lihat 2 produk dengan stok menipis"', false)
            ->assertSee('Batik Stok Rendah')
            ->assertSee('Batik Stok Batas')
            ->assertDontSee('Batik Habis')
            ->assertDontSee('Batik Aman')
            ->assertSee('Reset')
            ->assertDontSee('Tampilkan semua produk');
    }

    public function test_out_of_stock_notification_filters_products_with_zero_stock(): void
    {
        foreach ([
            ['Batik Habis', 'SKU-OUT-000', 0],
            ['Batik Tersedia', 'SKU-OUT-011', 11],
        ] as [$name, $sku, $stock]) {
            Product::create([
                'nama' => $name,
                'kode_produk' => $sku,
                'kategori' => 'Kain Batik',
                'harga' => 250000,
                'stok' => $stock,
                'status' => Product::statusForStock($stock),
            ]);
        }

        $response = $this->actingAs($this->admin)
            ->get(route('produk.index', ['stok_habis' => 1]));

        $response->assertOk()
            ->assertSee('aria-label="Lihat 1 produk dengan stok habis"', false)
            ->assertSee('Batik Habis')
            ->assertDontSee('Batik Tersedia')
            ->assertSee('Reset')
            ->assertDontSee('Tampilkan semua produk');
    }

    public function test_can_store_and_update_product_with_size_guide(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Kemeja Batik Keraton',
            'kode_produk' => 'BJU-GUIDE-001',
            'kategori' => 'Baju Batik',
            'harga' => 350000,
            'harga_coret' => 400000,
            'stok' => 25,
            'ukuran' => 'S, M, L, XL, XXL',
            'panduan_ukuran' => "S: LD 104 cm, PB 72 cm\nM: LD 108 cm, PB 74 cm",
            'stok_ukuran' => [
                'S' => 5,
                'M' => 5,
                'L' => 5,
                'XL' => 5,
                'XXL' => 5,
            ],
            'status' => 'Tersedia',
        ]);

        $response->assertRedirect(route('produk.index'));
        $this->assertDatabaseHas('products', [
            'kode_produk' => 'BJU-GUIDE-001',
            'panduan_ukuran' => "S: LD 104 cm, PB 72 cm\nM: LD 108 cm, PB 74 cm",
        ]);

        $product = Product::where('kode_produk', 'BJU-GUIDE-001')->firstOrFail();

        $updateResponse = $this->actingAs($this->admin)->put(route('produk.update', $product), [
            'nama' => 'Kemeja Batik Keraton Edisi Revisi',
            'kode_produk' => 'BJU-GUIDE-001',
            'kategori' => 'Baju Batik',
            'harga' => 375000,
            'harga_coret' => 425000,
            'stok' => 20,
            'ukuran' => 'S, M, L, XL, XXL',
            'panduan_ukuran' => 'Panduan Baru: LD toleransi 1-2 cm',
            'stok_ukuran' => [
                'S' => 4,
                'M' => 4,
                'L' => 4,
                'XL' => 4,
                'XXL' => 4,
            ],
            'status' => 'Tersedia',
        ]);

        $updateResponse->assertRedirect(route('produk.index'));
        $this->assertDatabaseHas('products', [
            'kode_produk' => 'BJU-GUIDE-001',
            'panduan_ukuran' => 'Panduan Baru: LD toleransi 1-2 cm',
        ]);
    }

    public function test_can_create_and_update_product_with_custom_dynamic_sizes(): void
    {
        $response = $this->actingAs($this->admin)->post(route('produk.store'), [
            'nama' => 'Outer Batik Etnik Multi Ukuran',
            'kode_produk' => 'BJU-CUSTOM-SIZES',
            'kategori' => 'Baju Batik',
            'harga' => 450000,
            'harga_coret' => 500000,
            'stok_ukuran' => [
                'XS' => 3,
                'S' => 6,
                '3XL' => 2,
                'All Size' => 5,
            ],
            'status' => 'Tersedia',
        ]);

        $response->assertRedirect(route('produk.index'));

        $product = Product::where('kode_produk', 'BJU-CUSTOM-SIZES')->firstOrFail();
        $this->assertEquals(16, $product->stok);
        $this->assertEquals('XS, S, 3XL, All Size', $product->ukuran);

        $stockArray = $product->getStokUkuranArray();
        $this->assertEquals(3, $stockArray['XS']);
        $this->assertEquals(6, $stockArray['S']);
        $this->assertEquals(2, $stockArray['3XL']);
        $this->assertEquals(5, $stockArray['All Size']);
    }
}
