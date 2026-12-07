<?php

namespace App\Services;

use App\Models\Barang;
use App\Models\DetailTransfer;
use App\Models\MutasiStok;
use App\Models\Pengguna;
use App\Models\StokToko;
use App\Models\Toko;
use App\Models\Transfer;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Seluruh perubahan saldo stok melewati service ini agar stok_toko dan mutasi_stok
 * selalu konsisten (satu transaksi DB) dan log aktivitas selalu tercatat.
 */
class StokService
{
    public function __construct(private FifoService $fifo) {}

    /** FR-11: stok masuk dari supplier (hanya gudang toko utama). */
    public function masuk(Pengguna $u, Barang $barang, Toko $toko, int $jumlah, ?string $exp, ?string $catatan): MutasiStok
    {
        if (! $toko->isUtama()) {
            $this->gagal('jumlah', 'Stok masuk dari supplier hanya dicatat di gudang Toko Utama. Toko Cabang menerima barang melalui transfer.');
        }
        $this->pastikanAkses($u, $toko);
        $this->pastikanPositif($jumlah);

        return DB::transaction(function () use ($u, $barang, $toko, $jumlah, $exp, $catatan) {
            $stok = $this->kunciStok($barang, $toko);
            $stok->increment('jumlah', $jumlah);

            $m = $this->rekam($u, $barang, $toko, 'masuk', $jumlah, [
                'tanggal_kedaluwarsa' => $exp ?: null,
                'catatan' => $catatan ?: 'Penerimaan barang dari supplier',
            ]);

            LogService::catat('stok', 'Catat Stok Masuk', "Menambah {$jumlah} {$barang->labelSatuan()} {$barang->nama_barang} di {$toko->nama_toko}", $u);

            return $m;
        });
    }

    /** FR-12, FR-13, FR-14: stok keluar dengan jenis, catatan wajib, dan validasi saldo. */
    public function keluar(Pengguna $u, Barang $barang, Toko $toko, string $jenis, int $jumlah, ?string $catatan): MutasiStok
    {
        $this->pastikanAkses($u, $toko);
        $this->pastikanPositif($jumlah);
        if (! in_array($jenis, MutasiStok::JENIS_KELUAR, true)) {
            $this->gagal('jenis_keluar', 'Jenis stok keluar tidak valid.');
        }
        if (in_array($jenis, MutasiStok::JENIS_WAJIB_CATATAN, true) && blank($catatan)) {
            $this->gagal('catatan', "Catatan wajib diisi untuk stok keluar jenis \"{$jenis}\" (misalnya diretur, disumbangkan, atau dijual lebih murah).");
        }

        return DB::transaction(function () use ($u, $barang, $toko, $jenis, $jumlah, $catatan) {
            $stok = $this->kunciStok($barang, $toko);
            if ($jumlah > $stok->jumlah) {
                $this->gagal('jumlah', "Stok tidak mencukupi. Sisa stok {$barang->nama_barang} di {$toko->nama_toko} hanya {$stok->jumlah} {$barang->labelSatuan()}.");
            }
            $exp = $this->fifo->expLotTerpakai($toko->id_toko, $barang->id_barang, $jumlah);
            $stok->decrement('jumlah', $jumlah);

            $m = $this->rekam($u, $barang, $toko, 'keluar', -$jumlah, [
                'jenis_keluar' => $jenis,
                'tanggal_kedaluwarsa' => $exp,
                'catatan' => $catatan ?: $jenis,
            ]);

            LogService::catat('stok', "Catat Stok Keluar ({$jenis})", "Mengurangi {$jumlah} {$barang->labelSatuan()} {$barang->nama_barang} di {$toko->nama_toko}", $u);

            return $m;
        });
    }

    /** FR-24: koreksi beralasan oleh owner, tanpa menghapus catatan lama. */
    public function koreksi(Pengguna $u, Barang $barang, Toko $toko, int $selisih, string $alasan, ?string $exp = null): MutasiStok
    {
        if (! $u->isOwner()) {
            $this->gagal('selisih', 'Hanya Owner yang dapat melakukan koreksi stok.');
        }
        if ($selisih === 0) {
            $this->gagal('selisih', 'Nilai koreksi tidak boleh 0.');
        }
        if (blank($alasan)) {
            $this->gagal('alasan', 'Alasan koreksi wajib diisi.');
        }

        return DB::transaction(function () use ($u, $barang, $toko, $selisih, $alasan, $exp) {
            $stok = $this->kunciStok($barang, $toko);
            if ($stok->jumlah + $selisih < 0) {
                $this->gagal('selisih', "Hasil koreksi membuat stok negatif. Stok saat ini {$stok->jumlah} {$barang->labelSatuan()}.");
            }
            $stok->increment('jumlah', $selisih);

            $m = $this->rekam($u, $barang, $toko, 'koreksi', $selisih, [
                'tanggal_kedaluwarsa' => $selisih > 0 ? $exp : null,
                'catatan' => 'Koreksi Owner: ' . $alasan,
            ]);

            $tanda = $selisih > 0 ? '+' . $selisih : (string) $selisih;
            LogService::catat('master', 'Koreksi Stok', "Koreksi {$tanda} {$barang->labelSatuan()} {$barang->nama_barang} di {$toko->nama_toko}. Alasan: {$alasan}", $u);

            return $m;
        });
    }

    /**
     * FR-17: buat transfer dari toko utama ke toko cabang. Stok toko utama langsung berkurang.
     *
     * @param  array<int,int>  $items  id_barang => jumlah
     */
    public function buatTransfer(Pengguna $u, array $items): Transfer
    {
        if (! ($u->isOwner() || $u->isKaryawanUtama())) {
            $this->gagal('items', 'Hanya Owner atau karyawan Toko Utama yang dapat membuat transfer.');
        }
        $items = array_filter($items, fn ($q) => $q > 0);
        if (! $items) {
            $this->gagal('items', 'Pilih minimal satu barang dengan jumlah lebih dari 0.');
        }

        $asal = Toko::utama();
        $tujuan = Toko::cabang();

        return DB::transaction(function () use ($u, $items, $asal, $tujuan) {
            $barangs = Barang::aktif()->whereIn('id_barang', array_keys($items))->get()->keyBy('id_barang');
            $stoks = [];
            foreach ($items as $id => $qty) {
                $b = $barangs[$id] ?? $this->gagal('items', 'Barang tidak ditemukan atau nonaktif.');
                $stoks[$id] = $this->kunciStok($b, $asal);
                if ($qty > $stoks[$id]->jumlah) {
                    $this->gagal('items', "Stok {$b->nama_barang} di Toko Utama tidak cukup (sisa {$stoks[$id]->jumlah} {$b->labelSatuan()}).");
                }
            }

            $tanggal = now()->format('Ymd');
            $urut = Transfer::where('kode_transfer', 'like', "TRF-{$tanggal}-%")->lockForUpdate()->count() + 1;
            $transfer = Transfer::create([
                'kode_transfer' => sprintf('TRF-%s-%02d', $tanggal, $urut),
                'id_toko_asal' => $asal->id_toko,
                'id_toko_tujuan' => $tujuan->id_toko,
                'id_pengirim' => $u->id_pengguna,
                'status' => Transfer::DIKIRIM,
                'waktu_kirim' => now(),
            ]);

            foreach ($items as $id => $qty) {
                $b = $barangs[$id];
                DetailTransfer::create(['id_transfer' => $transfer->id_transfer, 'id_barang' => $id, 'jumlah_dikirim' => $qty]);
                $exp = $this->fifo->expLotTerpakai($asal->id_toko, $id, $qty);
                $stoks[$id]->decrement('jumlah', $qty);
                $this->rekam($u, $b, $asal, 'transfer', -$qty, [
                    'id_transfer' => $transfer->id_transfer,
                    'tanggal_kedaluwarsa' => $exp,
                    'catatan' => "Kirim transfer {$transfer->kode_transfer} ke {$tujuan->nama_toko}",
                ]);
            }

            LogService::catat('transfer', 'Buat Transfer Barang', "Mengirim {$transfer->kode_transfer} ke {$tujuan->nama_toko} (" . count($items) . ' item)', $u);

            return $transfer;
        });
    }

    /**
     * FR-18, FR-19: konfirmasi penerimaan oleh karyawan toko cabang.
     *
     * @param  array<int,int>  $diterima  id_detail => jumlah diterima
     */
    public function terimaTransfer(Pengguna $u, Transfer $transfer, array $diterima, ?string $catatan): Transfer
    {
        if (! $u->isKaryawanCabang() || (int) $u->id_toko !== (int) $transfer->id_toko_tujuan) {
            $this->gagal('diterima', 'Hanya karyawan toko tujuan yang dapat mengonfirmasi penerimaan transfer.');
        }

        return DB::transaction(function () use ($u, $transfer, $diterima, $catatan) {
            $transfer = Transfer::whereKey($transfer->id_transfer)->lockForUpdate()->firstOrFail();
            if ($transfer->status !== Transfer::DIKIRIM) {
                $this->gagal('diterima', "Transfer {$transfer->kode_transfer} sudah dikonfirmasi sebelumnya.");
            }
            $tujuan = $transfer->tokoTujuan;
            $adaSelisih = false;
            $ringkasSelisih = [];

            foreach ($transfer->details()->with('barang')->get() as $d) {
                $qty = max(0, (int) ($diterima[$d->id_detail] ?? $d->jumlah_dikirim));
                $d->update(['jumlah_diterima' => $qty]);
                if ($qty !== $d->jumlah_dikirim) {
                    $adaSelisih = true;
                    $ringkasSelisih[] = "{$d->barang->nama_barang} {$qty}/{$d->jumlah_dikirim}";
                }
                if ($qty === 0) {
                    continue;
                }
                $stok = $this->kunciStok($d->barang, $tujuan, buatJikaBelumAda: true);
                $stok->increment('jumlah', $qty);
                $expKirim = MutasiStok::where('id_transfer', $transfer->id_transfer)
                    ->where('id_barang', $d->id_barang)->where('jumlah', '<', 0)->value('tanggal_kedaluwarsa');
                $this->rekam($u, $d->barang, $tujuan, 'transfer', $qty, [
                    'id_transfer' => $transfer->id_transfer,
                    'tanggal_kedaluwarsa' => $expKirim,
                    'catatan' => "Terima {$transfer->kode_transfer}" . ($qty !== $d->jumlah_dikirim ? " (selisih {$qty}/{$d->jumlah_dikirim})" : ''),
                ]);
            }

            $transfer->update([
                'id_penerima' => $u->id_pengguna,
                'waktu_terima' => now(),
                'status' => $adaSelisih ? Transfer::SELISIH : Transfer::DITERIMA,
                'catatan_selisih' => $adaSelisih ? (trim((string) $catatan) ?: 'Jumlah diterima berbeda: ' . implode(', ', $ringkasSelisih)) : null,
            ]);

            LogService::catat('transfer', "Konfirmasi Transfer ({$transfer->status})",
                "Konfirmasi {$transfer->kode_transfer} oleh {$u->nama}" . ($adaSelisih ? ' — selisih: ' . implode(', ', $ringkasSelisih) : ''), $u);

            return $transfer;
        });
    }

    /**
     * Owner mengonfirmasi transfer berselisih dan memilih tindakan untuk kekurangan barang:
     *  - kembalikan: jumlah yang kurang (dikirim - diterima) ditambahkan kembali ke stok Toko Utama
     *  - keluarkan : kekurangan dianggap hilang/rusak; stok tidak berubah (sudah keluar saat dikirim)
     */
    public function konfirmasiSelisih(Pengguna $u, Transfer $transfer, string $tindakan): Transfer
    {
        if (! $u->isOwner()) {
            $this->gagal('tindakan', 'Hanya Owner yang dapat mengonfirmasi selisih transfer.');
        }
        if (! in_array($tindakan, Transfer::TINDAKAN_SELISIH, true)) {
            $this->gagal('tindakan', 'Pilih tindakan: kembalikan ke Toko Utama atau keluarkan.');
        }

        return DB::transaction(function () use ($u, $transfer, $tindakan) {
            $transfer = Transfer::whereKey($transfer->id_transfer)->lockForUpdate()->firstOrFail();
            if ($transfer->status !== Transfer::SELISIH) {
                $this->gagal('tindakan', "Transfer {$transfer->kode_transfer} tidak memiliki selisih.");
            }
            if ($transfer->selisih_dikonfirmasi_pada) {
                $this->gagal('tindakan', "Selisih {$transfer->kode_transfer} sudah dikonfirmasi sebelumnya.");
            }

            $asal = $transfer->tokoAsal;
            $ringkas = [];
            foreach ($transfer->details()->with('barang')->get() as $d) {
                $kurang = $d->jumlah_dikirim - (int) $d->jumlah_diterima;
                if ($kurang <= 0) {
                    continue;
                }
                $ringkas[] = "{$kurang} {$d->barang->labelSatuan()} {$d->barang->nama_barang}";
                if ($tindakan !== 'kembalikan') {
                    continue;
                }
                $stok = $this->kunciStok($d->barang, $asal, buatJikaBelumAda: true);
                $stok->increment('jumlah', $kurang);
                $expKirim = MutasiStok::where('id_transfer', $transfer->id_transfer)->where('id_toko', $asal->id_toko)
                    ->where('id_barang', $d->id_barang)->where('jumlah', '<', 0)->value('tanggal_kedaluwarsa');
                $this->rekam($u, $d->barang, $asal, 'transfer', $kurang, [
                    'id_transfer' => $transfer->id_transfer,
                    'tanggal_kedaluwarsa' => $expKirim,
                    'catatan' => "Pengembalian selisih {$transfer->kode_transfer} ke {$asal->nama_toko}",
                ]);
            }

            if ($tindakan === 'kembalikan' && ! $ringkas) {
                $this->gagal('tindakan', "Tidak ada kekurangan barang pada {$transfer->kode_transfer} yang dapat dikembalikan.");
            }

            $transfer->update([
                'id_pengonfirmasi_selisih' => $u->id_pengguna,
                'selisih_dikonfirmasi_pada' => now(),
                'tindakan_selisih' => $tindakan,
            ]);

            $daftar = $ringkas ? ' (' . implode(', ', $ringkas) . ')' : '';
            LogService::catat('transfer', 'Konfirmasi Selisih Transfer', $tindakan === 'kembalikan'
                ? "Owner mengonfirmasi selisih {$transfer->kode_transfer}: dikembalikan ke {$asal->nama_toko}{$daftar}"
                : "Owner mengonfirmasi selisih {$transfer->kode_transfer}: dikeluarkan{$daftar}", $u);

            return $transfer;
        });
    }

    // ---------------------------------------------------------------------

    private function kunciStok(Barang $barang, Toko $toko, bool $buatJikaBelumAda = false): StokToko
    {
        $stok = StokToko::where('id_toko', $toko->id_toko)->where('id_barang', $barang->id_barang)->lockForUpdate()->first();
        if (! $stok && $buatJikaBelumAda) {
            $stok = StokToko::create(['id_toko' => $toko->id_toko, 'id_barang' => $barang->id_barang, 'jumlah' => 0]);
        }
        if (! $stok) {
            $this->gagal('id_barang', "{$barang->nama_barang} tidak terdaftar di {$toko->nama_toko}. Hubungi Owner untuk mengaktifkannya.");
        }

        return $stok;
    }

    private function rekam(Pengguna $u, Barang $barang, Toko $toko, string $jenis, int $jumlah, array $extra = []): MutasiStok
    {
        return MutasiStok::create(array_merge([
            'id_toko' => $toko->id_toko,
            'id_barang' => $barang->id_barang,
            'id_pengguna' => $u->id_pengguna,
            'jenis_mutasi' => $jenis,
            'jumlah' => $jumlah,
            'waktu_mutasi' => now(),
        ], $extra));
    }

    private function pastikanAkses(Pengguna $u, Toko $toko): void
    {
        if (! $u->isOwner() && (int) $u->id_toko !== (int) $toko->id_toko) {
            $this->gagal('id_toko', 'Anda tidak memiliki akses ke toko ini.');
        }
    }

    private function pastikanPositif(int $jumlah): void
    {
        if ($jumlah <= 0) {
            $this->gagal('jumlah', 'Jumlah harus lebih dari 0.');
        }
    }

    private function gagal(string $field, string $pesan): never
    {
        throw ValidationException::withMessages([$field => $pesan]);
    }
}
