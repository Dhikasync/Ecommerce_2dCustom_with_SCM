<?php

namespace Tests\Feature;

use App\Models\Auth\User;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Design;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Produk\Category;
use App\Models\Produk\Product;
use App\Models\Produk\Variant;
use App\Models\Template;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * S-CDSN-03 langkah 4/5: hapus draft desain (FR-CDSN-02 #9/#10, CMP-09).
 * - Hanya pemilik yang boleh menghapus.
 * - Hanya status yang masih bisa dilanjutkan (`draft` / `perlu_revisi`) yang
 *   boleh dihapus.
 * - Desain yang sudah terhubung ke item pesanan ditolak 422.
 * - Berkas preview dan gambar elemen ikut dibuang lewat hook model Design.
 */
class HapusDraftTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeaders(['Accept' => 'application/json']);
        Storage::fake('public');
    }

    private function user(): User
    {
        return User::factory()->create(['role' => 'user']);
    }

    private function produkCustom(array $ganti = []): Product
    {
        return Product::create(array_merge([
            'category_id' => Category::firstOrCreate(['nama' => 'Tas'])->id,
            'nama' => 'Tas Rotan Custom',
            'deskripsi' => 'Tas anyaman rotan',
            'tipe' => 'custom',
            'harga_dasar' => 150000,
            'is_aktif' => true,
            'sla_hari' => 7,
        ], $ganti));
    }

    private function template(Product $produk, array $ganti = []): Template
    {
        return Template::create(array_merge([
            'product_id' => $produk->id,
            'nama' => 'Template Tas',
            'file' => 'template/tas.png',
            'lebar_kanvas' => 800,
            'tinggi_kanvas' => 600,
            'area_x' => 50,
            'area_y' => 40,
            'area_lebar' => 300,
            'area_tinggi' => 200,
            'is_aktif' => true,
        ], $ganti));
    }

    private function varian(Product $produk, array $ganti = []): Variant
    {
        return Variant::create(array_merge([
            'product_id' => $produk->id,
            'sku' => 'TAS-'.$produk->id,
            'ukuran' => 'M',
            'warna' => 'Hitam',
            'ketebalan' => '12 oz',
            'harga' => 150000,
            'berat' => 500,
            'moq' => 1,
        ], $ganti));
    }

    private function desain(User $user, Template $template, array $ganti = []): Design
    {
        return Design::create(array_merge([
            'user_id' => $user->id,
            'template_id' => $template->id,
            'data_desain' => ['elemen' => []],
            'status' => 'draft',
            'versi' => 1,
        ], $ganti));
    }

    private function pesananDenganDesain(Design $desain): Order
    {
        $pesanan = Order::create([
            'user_id' => $desain->user_id,
            'nomor_pesanan' => 'INV-'.strtoupper((string) Str::ulid()),
            'status' => 'menunggu_validasi',
            'subtotal_barang' => 150000,
            'ongkir' => 0,
            'diskon_voucher' => 0,
            'total' => 150000,
            'nama_penerima' => 'Andhi',
            'no_hp' => '+628123456789',
            'alamat_pengiriman' => 'Jl. Sumur Bandung No. 1',
        ]);

        OrderItem::create([
            'order_id' => $pesanan->id,
            'design_id' => $desain->id,
            'nama_produk' => 'Tas Rotan Custom',
            'quantity' => 1,
            'harga_satuan' => 150000,
            'sla_hari' => 7,
        ]);

        return $pesanan;
    }

    public function test_pemilik_menghapus_draft_beserta_berkasnya(): void
    {
        $user = $this->user();
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($user, $template);

        $preview = 'desain/preview/'.$desain->id.'/hasil.png';
        $gambar = 'desain/gambar/'.$desain->id.'/foto.png';
        Storage::disk('public')->put($preview, 'isi');
        Storage::disk('public')->put($gambar, 'isi');
        $desain->update(['preview_gambar' => $preview]);

        $this->actingAs($user)
            ->deleteJson(route('desain.destroy', $desain->id))
            ->assertOk()
            ->assertJson(['message' => 'Draft desain berhasil dihapus']);

        $this->assertDatabaseMissing('designs', ['id' => $desain->id]);
        Storage::disk('public')->assertMissing($preview);
        Storage::disk('public')->assertMissing($gambar);
    }

    public function test_desain_perlu_revisi_tanpa_pesanan_boleh_dihapus(): void
    {
        $user = $this->user();
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($user, $template, ['status' => 'perlu_revisi']);

        $this->actingAs($user)
            ->deleteJson(route('desain.destroy', $desain->id))
            ->assertOk()
            ->assertJson(['message' => 'Draft desain berhasil dihapus']);

        $this->assertDatabaseMissing('designs', ['id' => $desain->id]);
    }

    public function test_tamu_dan_user_lain_tidak_bisa_menghapus_draft(): void
    {
        $pemilik = $this->user();
        $lain = $this->user();
        $template = $this->template($this->produkCustom());
        $desain = $this->desain($pemilik, $template);

        $this->deleteJson(route('desain.destroy', $desain->id))
            ->assertUnauthorized();

        $this->actingAs($lain)
            ->deleteJson(route('desain.destroy', $desain->id))
            ->assertNotFound();

        $this->assertDatabaseHas('designs', ['id' => $desain->id]);
    }

    public function test_desain_yang_tidak_bisa_diubah_tidak_boleh_dihapus(): void
    {
        $user = $this->user();
        $template = $this->template($this->produkCustom());

        foreach (['menunggu_validasi', 'disetujui', 'kedaluwarsa'] as $status) {
            $desain = $this->desain($user, $template, ['status' => $status]);

            $this->actingAs($user)
                ->deleteJson(route('desain.destroy', $desain->id))
                ->assertStatus(422)
                ->assertJson(['message' => 'Desain ini tidak dapat dihapus']);

            $this->assertDatabaseHas('designs', ['id' => $desain->id]);
        }
    }

    public function test_desain_yang_sudah_terhubung_pesanan_tidak_bisa_dihapus(): void
    {
        $user = $this->user();
        $template = $this->template($this->produkCustom());

        foreach (['draft', 'perlu_revisi'] as $status) {
            $desain = $this->desain($user, $template, ['status' => $status]);
            $pesanan = $this->pesananDenganDesain($desain);

            $this->actingAs($user)
                ->deleteJson(route('desain.destroy', $desain->id))
                ->assertStatus(422)
                ->assertJson(['message' => 'Desain yang sudah terhubung ke pesanan tidak dapat dihapus']);

            $this->assertDatabaseHas('designs', ['id' => $desain->id]);
            $this->assertDatabaseHas('order_items', [
                'order_id' => $pesanan->id,
                'design_id' => $desain->id,
            ]);
        }
    }

    public function test_draft_di_keranjang_boleh_dihapus_dan_item_keranjang_ikut_terhapus(): void
    {
        $user = $this->user();
        $produk = $this->produkCustom();
        $template = $this->template($produk);
        $varian = $this->varian($produk);
        $desain = $this->desain($user, $template, ['variant_id' => $varian->id]);

        $keranjang = Cart::create(['user_id' => $user->id]);
        $item = CartItem::create([
            'cart_id' => $keranjang->id,
            'variant_id' => $varian->id,
            'design_id' => $desain->id,
            'quantity' => 1,
            'harga_satuan' => 150000,
        ]);

        $this->actingAs($user)
            ->deleteJson(route('desain.destroy', $desain->id))
            ->assertOk()
            ->assertJson(['message' => 'Draft desain berhasil dihapus']);

        $this->assertDatabaseMissing('designs', ['id' => $desain->id]);
        $this->assertDatabaseMissing('cart_items', ['id' => $item->id]);
    }
}
