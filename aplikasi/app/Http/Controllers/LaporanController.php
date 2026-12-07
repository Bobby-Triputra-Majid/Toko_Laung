<?php

namespace App\Http\Controllers;

use App\Models\Toko;
use App\Services\LaporanService;
use App\Services\LogService;
use App\Support\Akses;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Writer;

/** FR-29 s.d. FR-33: laporan stok masuk & keluar, peringkat, PDF & Excel. */
class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan) {}

    public function index(Request $request)
    {
        return view('laporan.index', $this->data($request) + [
            'tab' => $request->query('tab') === 'peringkat' ? 'peringkat' : 'mutasi',
            'semuaToko' => Toko::orderBy('id_toko')->get(),
        ]);
    }

    public function pdf(Request $request)
    {
        $data = $this->data($request);
        LogService::catat('laporan', 'Unduh Laporan PDF', $this->keterangan($data));

        return Pdf::loadView('laporan.pdf', $data)->setPaper('a4', 'portrait')
            ->download($this->namaBerkas($data) . '.pdf');
    }

    public function excel(Request $request)
    {
        $data = $this->data($request);
        LogService::catat('laporan', 'Unduh Laporan Excel', $this->keterangan($data));

        $path = storage_path('app/' . uniqid('laporan_') . '.xlsx');
        $tebal = (new Style())->setFontBold();
        $writer = new Writer();
        $writer->openToFile($path);

        $writer->getCurrentSheet()->setName('Rekap');
        $writer->addRow(Row::fromValues(['Laporan Stok Gudang Toko Laung'], $tebal));
        $writer->addRow(Row::fromValues(['Periode', $data['dari']->format('d/m/Y') . ' s.d. ' . $data['sampai']->format('d/m/Y')]));
        $writer->addRow(Row::fromValues(['Toko', $data['toko']->pluck('nama_toko')->implode(' + ')]));
        $writer->addRow(Row::fromValues([]));
        $writer->addRow(Row::fromValues(['Toko', 'Stok Masuk', 'Stok Keluar', 'Transfer Masuk', 'Transfer Keluar', 'Koreksi (net)'], $tebal));
        foreach ($data['rekap'] as $r) {
            $writer->addRow(Row::fromValues([$r['toko']->nama_toko, $r['masuk'], $r['keluar'], $r['transfer_masuk'], $r['transfer_keluar'], $r['koreksi']]));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Mutasi');
        $writer->addRow(Row::fromValues(['Waktu', 'Toko', 'Barang', 'Satuan', 'Jenis', 'Jenis Keluar', 'Jumlah', 'Tgl Kedaluwarsa', 'Catatan', 'Pencatat'], $tebal));
        foreach ($data['mutasi'] as $m) {
            $writer->addRow(Row::fromValues([
                $m->waktu_mutasi->format('d/m/Y H:i'), $m->toko->nama_toko, $m->barang->nama_barang, $m->barang->labelSatuan(),
                ucfirst($m->jenis_mutasi), (string) $m->jenis_keluar, $m->jumlah, $m->tanggal_kedaluwarsa?->format('d/m/Y') ?? '', (string) $m->catatan, $m->pengguna->nama,
            ]));
        }

        $writer->addNewSheetAndMakeItCurrent()->setName('Peringkat Keluar');
        $writer->addRow(Row::fromValues(['Peringkat', 'Barang', 'Satuan', 'Total Keluar', 'Jumlah Transaksi'], $tebal));
        foreach ($data['peringkat'] as $i => $p) {
            $writer->addRow(Row::fromValues([$i + 1, $p['barang']->nama_barang, $p['barang']->labelSatuan(), $p['total'], $p['transaksi']]));
        }
        $writer->close();

        return response()->download($path, $this->namaBerkas($data) . '.xlsx')->deleteFileAfterSend();
    }

    // ---------------------------------------------------------------------

    private function data(Request $request): array
    {
        $filter = $request->validate([
            'dari' => ['nullable', 'date'],
            'sampai' => ['nullable', 'date', 'after_or_equal:dari'],
            'toko' => ['nullable', 'string'],
        ]);
        $dari = isset($filter['dari']) ? Carbon::parse($filter['dari']) : now()->subDays(6)->startOfDay();
        $sampai = isset($filter['sampai']) ? Carbon::parse($filter['sampai']) : now();
        $pilihToko = $filter['toko'] ?? Akses::filterOwner();
        $tokoIds = $pilihToko === 'all' || ! Toko::whereKey((int) $pilihToko)->exists()
            ? Toko::pluck('id_toko')->all()
            : [(int) $pilihToko];

        return $this->laporan->susun($dari, $sampai, $tokoIds) + ['pilihToko' => count($tokoIds) > 1 ? 'all' : (string) $tokoIds[0]];
    }

    private function keterangan(array $d): string
    {
        return 'Periode ' . $d['dari']->format('d/m/Y') . ' s.d. ' . $d['sampai']->format('d/m/Y') . ' — ' . $d['toko']->pluck('nama_toko')->implode(' + ');
    }

    private function namaBerkas(array $d): string
    {
        $toko = $d['toko']->count() > 1 ? 'Gabungan' : str_replace(' ', '', $d['toko']->first()->nama_toko);

        return "Laporan_Stok_{$toko}_{$d['dari']->format('Ymd')}-{$d['sampai']->format('Ymd')}";
    }
}
