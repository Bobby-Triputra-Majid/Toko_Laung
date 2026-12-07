<?php

namespace Database\Seeders;

use App\Models\Barang;
use App\Models\Kategori;
use App\Models\LogAktivitas;
use App\Models\Pengguna;
use App\Models\StokToko;
use App\Models\Toko;
use App\Models\Transfer;
use App\Services\StokService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Data awal yang meniru isi prototipe UI/UX Toko Laung.
 * Akun owner dibuat oleh tim pengembang (SRS 2.4). Password default lihat README.
 */
class DatabaseSeeder extends Seeder
{
    public function run(StokService $stok): void
    {
        $pass = Hash::make(env('SEED_PASSWORD', 'tokolaung123'));

        $utama = Toko::create(['nama_toko' => 'Toko Utama', 'jenis_toko' => 'utama', 'alamat' => 'Jl. Sutomo No. 45, Medan']);
        $cabang = Toko::create(['nama_toko' => 'Toko Cabang', 'jenis_toko' => 'cabang', 'alamat' => 'Jl. Aksara No. 112, Medan']);

        $owner = Pengguna::create(['nama' => 'Sutan Laung', 'username' => 'owner', 'password_hash' => $pass, 'peran' => 'owner', 'id_toko' => null]);
        $arifin = Pengguna::create(['nama' => 'Arifin Siregar', 'username' => 'arifin', 'password_hash' => $pass, 'peran' => 'karyawan', 'id_toko' => $utama->id_toko]);
        $budi = Pengguna::create(['nama' => 'Budi Santoso', 'username' => 'budi', 'password_hash' => $pass, 'peran' => 'karyawan', 'id_toko' => $cabang->id_toko]);
        Pengguna::create(['nama' => 'Sari Rahmawati', 'username' => 'sari', 'password_hash' => $pass, 'peran' => 'karyawan', 'id_toko' => $cabang->id_toko, 'aktif' => false]);

        $kat = collect(['Sembako', 'Makanan Instan', 'Minuman & Susu', 'Bahan Kue'])
            ->mapWithKeys(fn ($n) => [$n => Kategori::create(['nama_kategori' => $n])->id_kategori]);

        // [nama, barcode, kategori, satuan, isi, min, prioritas, toko, stok awal utama, stok awal cabang, exp (hari dari sekarang)]
        $daftar = [
            ['Beras Ramos 25kg', '899100110001', 'Sembako', 'karung', 1, 10, true, [1, 2], 14, 6, null],
            ['Minyak Goreng Bimoli 2L', '899200220002', 'Sembako', 'dus', 6, 8, true, [1, 2], 26, 2, 17],
            ['Gula Pasir Gulaku 1kg', '899300330003', 'Sembako', 'pack', 10, 12, false, [1, 2], 42, 5, null],
            ['Indomie Goreng Special (Dus)', '899886620057', 'Makanan Instan', 'dus', 40, 15, false, [1, 2], 57, 20, 112],
            ['Indomie Goreng Special (Pack)', '899886620057', 'Makanan Instan', 'pack', 5, 10, false, [1, 2], 14, 8, 112],
            ['Susu Kental Manis Frisian Flag', '899400440005', 'Minuman & Susu', 'lusin', 12, 10, true, [1, 2], 11, 12, 5],
            ['Tepung Terigu Segitiga Biru 25kg', null, 'Bahan Kue', 'karung', 1, 6, false, [1, 2], 16, 7, 150],
            ['Gula Pasir Karung 50 Kg', '899500550008', 'Sembako', 'karung', 1, 5, false, [1], 8, 0, null],
        ];

        $barang = [];
        $this->pada(-10, '08:00', function () use ($daftar, $kat, &$barang, $owner, $stok, $utama, $cabang) {
            foreach ($daftar as [$nama, $kode, $k, $sat, $isi, $min, $prio, $tokoList, $sU, $sC, $exp]) {
                $b = Barang::create([
                    'nama_barang' => $nama, 'kode_barcode' => $kode, 'id_kategori' => $kat[$k], 'satuan' => $sat,
                    'isi_per_satuan' => $isi, 'stok_minimum' => $min, 'prioritas_keluar' => $prio,
                ]);
                foreach ($tokoList as $idT) {
                    StokToko::create(['id_toko' => $idT, 'id_barang' => $b->id_barang, 'jumlah' => 0]);
                }
                $tglExp = $exp ? now()->addDays($exp + 10)->toDateString() : null;
                $stok->koreksi($owner, $b, $utama, $sU, 'Saldo awal migrasi dari catatan manual', $tglExp);
                if (in_array(2, $tokoList) && $sC > 0) {
                    $stok->koreksi($owner, $b, $cabang, $sC, 'Saldo awal migrasi dari catatan manual', $tglExp);
                }
                $barang[$nama] = $b;
            }
        });

        // Riwayat transaksi beberapa hari terakhir
        $this->pada(-9, '11:20', function () use ($stok, $arifin, $budi, $barang) {
            $t = $stok->buatTransfer($arifin, [$barang['Gula Pasir Gulaku 1kg']->id_barang => 10]);
            Carbon::setTestNow(now()->addHours(2));
            $stok->terimaTransfer($budi, $t, [$t->details()->first()->id_detail => 10], null);
        });
        $this->pada(-8, '11:30', fn () => $stok->keluar($arifin, $barang['Susu Kental Manis Frisian Flag'], Toko::utama(), 'Rusak', 2, 'Kaleng penyok tertindih palet'));
        $this->pada(-8, '14:15', function () use ($stok, $arifin, $budi, $barang) {
            $t = $stok->buatTransfer($arifin, [$barang['Minyak Goreng Bimoli 2L']->id_barang => 8]);
            Carbon::setTestNow(now()->addMinutes(110));
            $stok->terimaTransfer($budi, $t, [$t->details()->first()->id_detail => 7], '1 dus penyok/bocor saat bongkar muat');
        });
        $this->pada(-8, '17:10', fn () => $stok->keluar($budi, $barang['Minyak Goreng Bimoli 2L'], Toko::cabang(), 'Ke etalase', 4, 'Isi rak depan cabang'));
        $this->pada(-4, '09:15', fn () => $stok->keluar($budi, $barang['Indomie Goreng Special (Dus)'], Toko::cabang(), 'Ke etalase', 6, null));
        $this->pada(-3, '10:40', fn () => $stok->keluar($arifin, $barang['Gula Pasir Gulaku 1kg'], Toko::utama(), 'Penjualan grosir dari gudang', 12, 'Pembelian grosir Warung Bu Ani'));
        $this->pada(-2, '16:00', fn () => $stok->keluar($arifin, $barang['Beras Ramos 25kg'], Toko::utama(), 'Penjualan grosir dari gudang', 4, null));

        // Hari ini
        $this->pada(0, '07:45', fn () => $this->log($arifin, 'akun', 'Login Sistem', 'Masuk ke aplikasi sebagai Karyawan Toko Utama dari HP Android'));
        $this->pada(0, '07:55', fn () => $stok->keluar($arifin, $barang['Indomie Goreng Special (Dus)'], Toko::utama(), 'Penjualan grosir dari gudang', 12, 'Pembelian grosir Toko Berkah'));
        $this->pada(0, '08:10', fn () => $stok->masuk($arifin, $barang['Beras Ramos 25kg'], Toko::utama(), 15, null, 'Kiriman supplier PT Pangan Jaya'));
        $this->pada(0, '08:30', fn () => $stok->buatTransfer($arifin, [
            $barang['Beras Ramos 25kg']->id_barang => 5,
            $barang['Indomie Goreng Special (Dus)']->id_barang => 10,
        ]));

        Carbon::setTestNow();
        $this->command?->info('Data awal Toko Laung siap. Transfer menunggu konfirmasi: ' . Transfer::where('status', 'Dikirim')->count());
    }

    private function pada(int $hari, string $jam, callable $aksi): void
    {
        [$h, $m] = explode(':', $jam);
        Carbon::setTestNow(Carbon::now()->addDays($hari)->setTime((int) $h, (int) $m));
        $aksi();
        Carbon::setTestNow();
    }

    private function log(Pengguna $u, string $kat, string $aksi, string $ket): void
    {
        LogAktivitas::create(['id_pengguna' => $u->id_pengguna, 'kategori' => $kat, 'aksi' => $aksi, 'keterangan' => $ket, 'waktu' => now()]);
    }
}
