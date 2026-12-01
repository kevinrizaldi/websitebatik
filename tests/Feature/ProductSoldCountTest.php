<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductSoldCountTest extends TestCase
{
    use RefreshDatabase;

    public function test_homepage_card_shows_units_sold_next_to_the_price(): void
    {
        $product = $this->createProduct('Batik Terlaris', true);

        $this->sell($product, 'Selesai', 3);
        $this->sell($product, 'Diproses', 2);
        $this->sell($product, 'Belum Dibayar', 10);
        $this->sell($product, 'Dibatalkan', 7);

        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('5 terjual');
        $response->assertDontSee('15 terjual');

        // Harga dan jumlah terjual berada di baris yang sama, urut berdampingan.
        $this->assertMatchesRegularExpression(
            '/Rp 300\.000\s*<\/p>\s*<p[^>]*>\s*5 terjual\s*<\/p>/u',
            (string) $response->getContent()
        );
    }

    public function test_koleksi_card_carries_units_sold_beside_the_price(): void
    {
        $product = $this->createProduct('Batik Laris', false);

        $this->sell($product, 'Selesai', 4);
        $this->sell($product, 'Belum Dibayar', 6);

        $response = $this->get(route('koleksi.index'));

        $response->assertOk();
        $response->assertSee('terjualFormatted: &quot;4&quot;', false);
        $response->assertDontSee('terjualFormatted: &quot;10&quot;', false);

        $this->assertMatchesRegularExpression(
            '/x-text="item\.hargaFormatted"><\/p>\s*<p[^>]*x-text="item\.terjualFormatted/u',
            (string) $response->getContent()
        );
    }

    public function test_cards_show_zero_when_the_product_has_no_sales(): void
    {
        $this->createProduct('Batik Baru', true);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('0 terjual');

        $this->get(route('koleksi.index'))
            ->assertOk()
            ->assertSee('terjualFormatted: &quot;0&quot;', false);
    }

    public function test_a_paid_order_counts_even_before_it_is_fulfilled(): void
    {
        $product = $this->createProduct('Batik Sudah Dibayar', true);

        $this->sell($product, 'Menunggu Konfirmasi', 3, Order::PAYMENT_PAID);
        $this->sell($product, 'Menunggu Pembayaran', 4, Order::PAYMENT_PENDING);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('3 terjual')
            ->assertDontSee('7 terjual');
    }

    public function test_terjual_accessor_falls_back_to_a_query_without_eager_loading(): void
    {
        $soldProduct = $this->createProduct('Tanpa Aggregate', false);
        $this->sell($soldProduct, 'Selesai', 6);
        $this->sell($soldProduct, 'Dibatalkan', 5);

        $freshProduct = $this->createProduct('Belum Pernah Dijual', false);

        $this->assertSame(6, Product::find($soldProduct->id)->terjual);
        $this->assertSame(0, Product::find($freshProduct->id)->terjual);
    }

    private function createProduct(string $name, bool $isFeatured): Product
    {
        return Product::create([
            'nama' => $name,
            'kode_produk' => 'SKU-'.strtoupper(uniqid()),
            'kategori' => 'Batik',
            'harga' => 300000,
            'stok' => 10,
            'status' => 'Tersedia',
            'is_featured' => $isFeatured,
        ]);
    }

    private function sell(Product $product, string $status, int $quantity, string $paymentStatus = Order::PAYMENT_PENDING): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $order = Order::create([
            'user_id' => $customer->id,
            'code' => 'ORD-'.strtoupper(uniqid()),
            'customer_name' => $customer->name,
            'phone' => '081234567890',
            'address' => 'Jl. Batik No. 1',
            'total_price' => $product->harga * $quantity,
            'payment_method' => 'Transfer Bank',
            'status' => $status,
            'payment_status' => $paymentStatus,
        ]);

        $order->items()->create([
            'produk_id' => $product->id,
            'produk_name' => $product->nama,
            'price' => $product->harga,
            'quantity' => $quantity,
            'subtotal' => $product->harga * $quantity,
        ]);
    }
}
