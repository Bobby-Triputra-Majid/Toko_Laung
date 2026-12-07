<?php

namespace Tests\Feature;

use App\Models\Barang;
use App\Models\LogAktivitas;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\StokToko;
use App\Models\Toko;
use App\Models\Transfer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pengujian alur utama sesuai SRS Toko Laung (FR-01 s.d. FR-33).
 */
class AlurTokoLaungTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private function user(string $username): Pengguna
    {
        return Pengguna::where('username', $username)->firstOrFail();
    }

    private function barang(string $nama): Barang
    {
        return Barang::where('nama_barang', $nama)->firstOrFail();
    }

    private function stok(string $nama, string $jenisToko): int
    {
        $toko = Toko::where('jenis_toko', $jenisToko)->first();

        return StokToko::where('id_toko', $toko->id_toko)->where('id_barang', $this->barang($nama)->id_barang)->value('jumlah');
    }

    // ---------------- FR-01, FR-04, FR-05, NFR-01 ----------------

    public function test_halaman_wajib_login_dan_login_tercatat(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/stok')->assertRedirect('/login');

        $this->post('/login', ['username' => 'arifin', 'password' => 'salah'])->assertSessionHasErrors('username');
        $this->post('/login', ['username' => 'arifin', 'password' => 'tokolaung123'])->assertRedirect();
        $this->assertAuthenticatedAs($this->user('arifin'));
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'Login Sistem', 'id_pengguna' => $this->user('arifin')->id_pengguna]);

        $this->post('/logout')->assertRedirect('/login');
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'Logout Sistem']);
        $this->assertGuest();
    }

    public function test_password_disimpan_sebagai_hash_dan_akun_nonaktif_ditolak(): void
    {
        $this->assertStringStartsWith('$2y$', $this->user('owner')->password_hash);
        $this->post('/login', ['username' => 'sari', 'password' => 'tokolaung123'])->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_ubah_password_sendiri(): void
    {
        $this->actingAs($this->user('budi'))->put('/profil/password', [
            'password_lama' => 'tokolaung123', 'password_baru' => 'rahasia99', 'password_baru_confirmation' => 'rahasia99',
        ])->assertSessionHasNoErrors();
        $this->post('/logout');
        $this->post('/login', ['username' => 'budi', 'password' => 'rahasia99'])->assertRedirect();
        $this->assertAuthenticatedAs($this->user('budi'));
    }

    public function test_karyawan_tidak_bisa_akses_halaman_owner_dan_toko_lain(): void
    {
        $budi = $this->user('budi');
        foreach (['/dashboard', '/barang', '/pengguna', '/log', '/laporan'] as $url) {
            $this->actingAs($budi)->get($url)->assertForbidden();
        }
        // Karyawan cabang tidak bisa mencatat di toko utama walau memalsukan parameter toko:
        // sistem selalu memakai toko penugasannya sendiri.
        $beras = $this->barang('Beras Ramos 25kg');
        $this->actingAs($budi)->post("/stok-keluar/{$beras->id_barang}", ['toko' => Toko::utama()->id_toko, 'jenis_keluar' => 'Ke etalase', 'jumlah' => 1]);
        $this->assertSame(20, $this->stok('Beras Ramos 25kg', 'utama'));
        $this->assertSame(5, $this->stok('Beras Ramos 25kg', 'cabang'));
        // Riwayat toko utama tidak terlihat oleh karyawan cabang
        $this->actingAs($budi)->get('/stok?tab=riwayat')->assertDontSee('Kiriman supplier PT Pangan Jaya');
    }

    // ---------------- FR-11 s.d. FR-16 ----------------

    public function test_stok_masuk_menambah_stok_dan_mencatat_mutasi(): void
    {
        $gula = $this->barang('Gula Pasir Gulaku 1kg');
        $this->actingAs($this->user('arifin'))
            ->post("/stok-masuk/{$gula->id_barang}", ['jumlah' => 7, 'tanggal_kedaluwarsa' => now()->addMonths(6)->toDateString(), 'catatan' => 'PT Sumber Makmur'])
            ->assertSessionHasNoErrors();

        $this->assertSame(27, $this->stok('Gula Pasir Gulaku 1kg', 'utama'));
        $this->assertDatabaseHas('mutasi_stok', ['id_barang' => $gula->id_barang, 'jenis_mutasi' => 'masuk', 'jumlah' => 7, 'catatan' => 'PT Sumber Makmur']);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'Catat Stok Masuk']);
    }

    public function test_karyawan_cabang_tidak_bisa_stok_masuk_supplier(): void
    {
        $gula = $this->barang('Gula Pasir Gulaku 1kg');
        $this->actingAs($this->user('budi'))->get("/stok-masuk/{$gula->id_barang}")->assertForbidden();
        $this->actingAs($this->user('budi'))->post("/stok-masuk/{$gula->id_barang}", ['jumlah' => 5])->assertSessionHasErrors('jumlah');
    }

    public function test_stok_keluar_validasi_catatan_wajib_dan_tidak_melebihi_stok(): void
    {
        $susu = $this->barang('Susu Kental Manis Frisian Flag');
        $arifin = $this->user('arifin');

        // FR-13
        $this->actingAs($arifin)->post("/stok-keluar/{$susu->id_barang}", ['jenis_keluar' => 'Rusak', 'jumlah' => 1])->assertSessionHasErrors('catatan');
        // FR-14
        $this->actingAs($arifin)->post("/stok-keluar/{$susu->id_barang}", ['jenis_keluar' => 'Ke etalase', 'jumlah' => 999])->assertSessionHasErrors('jumlah');
        $this->assertSame(9, $this->stok('Susu Kental Manis Frisian Flag', 'utama'));

        $this->actingAs($arifin)->post("/stok-keluar/{$susu->id_barang}", ['jenis_keluar' => 'Kedaluwarsa', 'jumlah' => 2, 'catatan' => 'Dijual lebih murah'])->assertSessionHasNoErrors();
        $this->assertSame(7, $this->stok('Susu Kental Manis Frisian Flag', 'utama'));
        $this->assertDatabaseHas('mutasi_stok', ['id_barang' => $susu->id_barang, 'jenis_keluar' => 'Kedaluwarsa', 'jumlah' => -2]);
    }

    public function test_scan_barcode_ganda_mengembalikan_beberapa_pilihan(): void
    {
        $this->actingAs($this->user('arifin'))->getJson('/scan/cari?kode=899886620057')
            ->assertOk()->assertJsonCount(2, 'hasil');
        $this->actingAs($this->user('arifin'))->getJson('/scan/cari?kode=899100110001')
            ->assertOk()->assertJsonCount(1, 'hasil')->assertJsonPath('hasil.0.nama', 'Beras Ramos 25kg');
        $this->actingAs($this->user('arifin'))->getJson('/scan/cari?kode=000')->assertJsonCount(0, 'hasil');
    }

    // ---------------- FR-17 s.d. FR-20 ----------------

    public function test_alur_transfer_dengan_selisih(): void
    {
        $tepung = $this->barang('Tepung Terigu Segitiga Biru 25kg');
        $this->actingAs($this->user('arifin'))->post('/transfer', ['barang' => [$tepung->id_barang], 'jumlah' => [4]])->assertSessionHasNoErrors();
        $this->assertSame(12, $this->stok('Tepung Terigu Segitiga Biru 25kg', 'utama'));
        $this->assertSame(7, $this->stok('Tepung Terigu Segitiga Biru 25kg', 'cabang'));

        $tr = Transfer::where('status', 'Dikirim')->latest('id_transfer')->first();
        $detail = $tr->details()->first();

        // Karyawan utama tidak boleh mengonfirmasi
        $this->actingAs($this->user('arifin'))->post("/transfer/{$tr->id_transfer}/terima", ['diterima' => [$detail->id_detail => 4]])->assertSessionHasErrors();

        $this->actingAs($this->user('budi'))->post("/transfer/{$tr->id_transfer}/terima", ['diterima' => [$detail->id_detail => 3], 'catatan_selisih' => '1 karung sobek'])
            ->assertSessionHasNoErrors();

        $tr->refresh();
        $this->assertSame('Diterima dengan selisih', $tr->status);
        $this->assertSame('1 karung sobek', $tr->catatan_selisih);
        $this->assertSame(10, $this->stok('Tepung Terigu Segitiga Biru 25kg', 'cabang'));

        // Tidak bisa dikonfirmasi dua kali
        $this->actingAs($this->user('budi'))->post("/transfer/{$tr->id_transfer}/terima", ['diterima' => [$detail->id_detail => 3]])->assertSessionHasErrors();

        // FR-20: owner melihat daftar transfer
        $this->actingAs($this->user('owner'))->get('/transfer?status=Diterima+dengan+selisih')->assertOk()->assertSee($tr->kode_transfer);
    }

    public function test_owner_konfirmasi_selisih_menghilangkan_peringatan_dashboard(): void
    {
        $owner = $this->user('owner');
        $tr = Transfer::where('status', 'Diterima dengan selisih')->firstOrFail();

        $this->actingAs($owner)->get('/dashboard')->assertSee('1 Transfer Diterima dengan Selisih');
        $this->actingAs($owner)->get('/transfer?status=Diterima+dengan+selisih')->assertSee('Kembalikan ke Utama')->assertSee('Keluarkan');

        // Karyawan tidak boleh mengonfirmasi
        $this->actingAs($this->user('arifin'))->post("/transfer/{$tr->id_transfer}/konfirmasi-selisih", ['tindakan' => 'keluarkan'])->assertForbidden();
        // Tindakan wajib dipilih
        $this->actingAs($owner)->post("/transfer/{$tr->id_transfer}/konfirmasi-selisih")->assertSessionHasErrors('tindakan');

        $stokUtamaSebelum = \App\Models\StokToko::where('id_toko', $tr->id_toko_asal)->sum('jumlah');
        $this->actingAs($owner)->post("/transfer/{$tr->id_transfer}/konfirmasi-selisih", ['tindakan' => 'keluarkan'])->assertSessionHas('sukses');
        // Dikeluarkan: stok Toko Utama tidak berubah
        $this->assertEquals($stokUtamaSebelum, \App\Models\StokToko::where('id_toko', $tr->id_toko_asal)->sum('jumlah'));
        $tr->refresh();
        $this->assertSame($owner->id_pengguna, $tr->id_pengonfirmasi_selisih);
        $this->assertNotNull($tr->selisih_dikonfirmasi_pada);
        $this->assertSame('keluarkan', $tr->tindakan_selisih);
        $this->assertSame('Diterima dengan selisih', $tr->status); // status tetap sesuai SRS

        // Tidak bisa dikonfirmasi dua kali
        $this->actingAs($owner)->post("/transfer/{$tr->id_transfer}/konfirmasi-selisih", ['tindakan' => 'kembalikan'])->assertSessionHas('error');
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'Konfirmasi Selisih Transfer']);

        $this->actingAs($owner)->get('/dashboard')->assertDontSee('Transfer Diterima dengan Selisih');
        $this->actingAs($owner)->get('/transfer?status=Diterima+dengan+selisih')->assertSee('Selisih dikonfirmasi oleh');
    }

    public function test_owner_kembalikan_selisih_menambah_stok_toko_utama(): void
    {
        $nama = 'Tepung Terigu Segitiga Biru 25kg';
        $tepung = $this->barang($nama);
        $this->actingAs($this->user('arifin'))->post('/transfer', ['barang' => [$tepung->id_barang], 'jumlah' => [4]])->assertSessionHasNoErrors();
        $tr = Transfer::where('status', 'Dikirim')->latest('id_transfer')->first();
        $detail = $tr->details()->first();
        $this->actingAs($this->user('budi'))->post("/transfer/{$tr->id_transfer}/terima", ['diterima' => [$detail->id_detail => 3]])->assertSessionHasNoErrors();
        $this->assertSame(12, $this->stok($nama, 'utama'));

        $this->actingAs($this->user('owner'))->post("/transfer/{$tr->id_transfer}/konfirmasi-selisih", ['tindakan' => 'kembalikan'])->assertSessionHas('sukses');

        $this->assertSame(13, $this->stok($nama, 'utama')); // kekurangan 1 kembali ke utama
        $this->assertSame(10, $this->stok($nama, 'cabang'));
        $tr->refresh();
        $this->assertSame('kembalikan', $tr->tindakan_selisih);
        $this->assertDatabaseHas('mutasi_stok', ['id_transfer' => $tr->id_transfer, 'id_toko' => $tr->id_toko_asal, 'jumlah' => 1, 'jenis_mutasi' => 'transfer']);
        $this->actingAs($this->user('owner'))->get('/transfer?status=Diterima+dengan+selisih')->assertSee('dikembalikan ke');
    }

    public function test_owner_simpan_harga_barang(): void
    {
        $owner = $this->user('owner');
        $kat = \App\Models\Kategori::first();
        $this->actingAs($owner)->post('/barang', [
            'nama_barang' => 'Rokok Uji 20', 'id_kategori' => $kat->id_kategori, 'kode_barcode' => '', 'satuan' => 'pack', 'isi_per_satuan' => 20,
            'harga_beli' => 40000, 'harga_jual' => 42000, 'harga_jual_eceran' => 4000,
            'stok_minimum' => 1, 'tersedia_di' => [Toko::utama()->id_toko],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('barang', ['nama_barang' => 'Rokok Uji 20', 'harga_beli' => 40000, 'harga_jual' => 42000, 'harga_jual_eceran' => 4000]);
        $this->actingAs($owner)->get('/barang')->assertSee('Rp40.000')->assertSee('Rp4.000');

        // Harga boleh kosong
        $this->actingAs($owner)->post('/barang', [
            'nama_barang' => 'Barang Tanpa Harga', 'id_kategori' => $kat->id_kategori, 'kode_barcode' => '', 'satuan' => 'pcs', 'isi_per_satuan' => 1,
            'stok_minimum' => 0, 'tersedia_di' => [Toko::utama()->id_toko],
        ])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('barang', ['nama_barang' => 'Barang Tanpa Harga', 'harga_beli' => null]);
    }

    public function test_transfer_ditolak_jika_stok_utama_kurang_dan_barang_baru_aktif_di_cabang(): void
    {
        $karung = $this->barang('Gula Pasir Karung 50 Kg');
        $this->actingAs($this->user('owner'))->post('/transfer', ['barang' => [$karung->id_barang], 'jumlah' => [100]])->assertSessionHasErrors('items');

        $this->actingAs($this->user('owner'))->post('/transfer', ['barang' => [$karung->id_barang], 'jumlah' => [2]])->assertSessionHasNoErrors();
        $tr = Transfer::latest('id_transfer')->first();
        $this->actingAs($this->user('budi'))->post("/transfer/{$tr->id_transfer}/terima", ['diterima' => [$tr->details()->first()->id_detail => 2]]);
        $this->assertSame('Diterima', $tr->refresh()->status);
        $this->assertSame(2, $this->stok('Gula Pasir Karung 50 Kg', 'cabang'));
    }

    // ---------------- FR-23, FR-24, NFR-03 ----------------

    public function test_koreksi_stok_owner_tanpa_menghapus_riwayat(): void
    {
        $gula = $this->barang('Gula Pasir Gulaku 1kg');
        $jumlahMutasi = MutasiStok::count();

        $this->actingAs($this->user('owner'))->post("/stok/{$gula->id_barang}/koreksi", ['id_toko' => Toko::utama()->id_toko, 'selisih' => -3, 'alasan' => 'Salah hitung fisik'])
            ->assertSessionHasNoErrors();
        $this->assertSame(17, $this->stok('Gula Pasir Gulaku 1kg', 'utama'));
        $this->assertSame($jumlahMutasi + 1, MutasiStok::count());

        // Tidak boleh membuat stok negatif
        $this->actingAs($this->user('owner'))->post("/stok/{$gula->id_barang}/koreksi", ['id_toko' => Toko::utama()->id_toko, 'selisih' => -999, 'alasan' => 'Uji negatif'])
            ->assertSessionHasErrors('selisih');
        // Karyawan tidak boleh koreksi
        $this->actingAs($this->user('arifin'))->post("/stok/{$gula->id_barang}/koreksi", ['id_toko' => 1, 'selisih' => 1, 'alasan' => 'coba coba'])->assertForbidden();
    }

    // ---------------- FR-02, FR-03, FR-06, FR-07, FR-10, FR-28 ----------------

    public function test_owner_kelola_akun_karyawan(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->post('/pengguna', ['nama' => 'Dewi', 'username' => 'dewi', 'id_toko' => Toko::cabang()->id_toko, 'password' => 'awal123'])->assertSessionHasNoErrors();
        $dewi = $this->user('dewi');
        $this->assertSame(Toko::cabang()->id_toko, $dewi->id_toko);

        $this->actingAs($owner)->post("/pengguna/{$dewi->id_pengguna}/reset-password", ['password' => 'baru456'])->assertSessionHasNoErrors();
        $this->actingAs($owner)->post("/pengguna/{$dewi->id_pengguna}/aktif");
        $this->assertFalse($dewi->refresh()->aktif);
        $this->assertDatabaseHas('log_aktivitas', ['aksi' => 'Reset Password Karyawan']);
    }

    public function test_owner_kelola_barang_kategori_prioritas_dan_kode_internal(): void
    {
        $owner = $this->user('owner');
        $this->actingAs($owner)->post('/kategori', ['nama_kategori' => 'Minuman Ringan'])->assertSessionHasNoErrors();
        $kat = \App\Models\Kategori::where('nama_kategori', 'Minuman Ringan')->first();

        $this->actingAs($owner)->post('/barang', [
            'nama_barang' => 'Teh Botol Sosro', 'id_kategori' => $kat->id_kategori, 'kode_barcode' => '',
            'satuan' => 'dus', 'isi_per_satuan' => 24, 'stok_minimum' => 3, 'tersedia_di' => [Toko::utama()->id_toko],
        ])->assertSessionHasNoErrors();
        $teh = $this->barang('Teh Botol Sosro');
        $this->assertTrue($teh->tersediaDi(Toko::utama()->id_toko));
        $this->assertFalse($teh->tersediaDi(Toko::cabang()->id_toko));

        $this->actingAs($owner)->post("/barang/{$teh->id_barang}/kode-internal")->assertRedirect()->assertSessionHas('buka_qr', $teh->id_barang);
        $this->assertSame('TL' . str_pad($teh->id_barang, 8, '0', STR_PAD_LEFT), $teh->refresh()->kode_barcode);

        $this->actingAs($owner)->post("/barang/{$teh->id_barang}/prioritas");
        $this->assertTrue($teh->refresh()->prioritas_keluar);

        // Kategori yang dipakai tidak bisa dihapus; barang tanpa riwayat bisa dihapus permanen
        $this->actingAs($owner)->delete("/kategori/{$kat->id_kategori}");
        $this->assertDatabaseHas('kategori', ['id_kategori' => $kat->id_kategori]);
        $this->actingAs($owner)->delete("/barang/{$teh->id_barang}");
        $this->assertDatabaseMissing('barang', ['id_barang' => $teh->id_barang]);

        // Barang dengan riwayat tidak bisa dihapus
        $beras = $this->barang('Beras Ramos 25kg');
        $this->actingAs($owner)->delete("/barang/{$beras->id_barang}");
        $this->assertDatabaseHas('barang', ['id_barang' => $beras->id_barang]);
    }

    // ---------------- FR-21, FR-22, FR-25 s.d. FR-33 : halaman tampil ----------------

    public function test_semua_halaman_tampil_untuk_setiap_peran(): void
    {
        $owner = $this->user('owner');
        $beras = $this->barang('Beras Ramos 25kg');
        foreach ([
            '/dashboard', '/menu', '/barang', '/stok', '/stok?tab=riwayat&jenis=keluar', '/pengguna', '/log', '/log?kategori=akun',
            '/laporan', '/laporan?tab=peringkat', '/transfer', '/transfer?buat=1', '/profil', '/scan', '/scan?toko=2',
            "/stok-masuk/{$beras->id_barang}", "/stok-keluar/{$beras->id_barang}?toko=2", "/barang/{$beras->id_barang}/label",
        ] as $url) {
            $this->actingAs($owner)->get($url)->assertOk();
        }
        $this->actingAs($owner)->post('/filter-toko', ['toko' => '2']);
        $this->actingAs($owner)->get('/dashboard')->assertOk()->assertSee('Toko Cabang');

        foreach (['arifin', 'budi'] as $k) {
            foreach (['/', '/scan', '/scan?mode=keluar', '/transfer', '/stok', '/stok?tab=riwayat', '/profil', "/stok-keluar/{$beras->id_barang}"] as $url) {
                $this->actingAs($this->user($k))->get($url)->assertOk();
            }
        }
        // Peringatan stok menipis tampil (Beras cabang 6 <= min 10)
        $this->actingAs($owner)->post('/filter-toko', ['toko' => 'all']);
        $this->actingAs($owner)->get('/dashboard')->assertSee('Peringatan Stok Menipis')->assertSee('Beras Ramos 25kg');
        // Karyawan cabang melihat transfer yang perlu dikonfirmasi
        $this->actingAs($this->user('budi'))->get('/')->assertSee('Pengiriman Transfer Tiba');
    }

    public function test_laporan_pdf_dan_excel_dapat_diunduh(): void
    {
        $owner = $this->user('owner');
        $q = '?dari=' . now()->subDays(10)->toDateString() . '&sampai=' . now()->toDateString() . '&toko=all';

        $pdf = $this->actingAs($owner)->get('/laporan/pdf' . $q);
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');

        $xls = $this->actingAs($owner)->get('/laporan/excel' . $q);
        $xls->assertOk();
        $this->assertStringContainsString('.xlsx', $xls->headers->get('content-disposition'));
        $this->assertSame(2, LogAktivitas::where('kategori', 'laporan')->count());
    }

    public function test_fifo_menyarankan_barang_mendekati_kedaluwarsa(): void
    {
        $prioritas = app(\App\Services\FifoService::class)->daftarPrioritas(Toko::utama()->id_toko);
        $nama = $prioritas->map(fn ($r) => $r['barang']->nama_barang);
        // Susu (exp ~15 hari) harus berada di urutan teratas
        $this->assertSame('Susu Kental Manis Frisian Flag', $nama->first());
        $this->assertTrue($prioritas->first()['mendekati_exp']);
    }
}
