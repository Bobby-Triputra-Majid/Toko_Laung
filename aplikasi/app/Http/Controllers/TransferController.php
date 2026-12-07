<?php

namespace App\Http\Controllers;

use App\Models\Barang;
use App\Models\Toko;
use App\Models\Transfer;
use App\Services\LogService;
use App\Services\StokService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** FR-17 s.d. FR-20: transfer barang dari toko utama ke toko cabang. */
class TransferController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $relasi = ['details.barang', 'pengirim', 'penerima', 'tokoAsal', 'tokoTujuan', 'pengonfirmasiSelisih'];
        $bisaKirim = $user->isOwner() || $user->isKaryawanUtama();

        $data = ['bisaKirim' => $bisaKirim];

        if ($bisaKirim && ($request->query('buat') || ! $user->isOwner())) {
            $utama = Toko::utama();
            $data['tokoAsal'] = $utama;
            $data['tokoTujuan'] = Toko::cabang();
            $data['barangKirim'] = Barang::aktif()->tersediaDi($utama->id_toko)->with('stokToko')->orderBy('nama_barang')->get();
        }

        if ($user->isOwner()) {
            // FR-20: owner melihat seluruh transfer dan statusnya
            $status = $request->query('status', 'all');
            $data['status'] = $status;
            $data['mode'] = $request->query('buat') ? 'buat' : 'daftar';
            $data['transfer'] = Transfer::with($relasi)
                ->when($status !== 'all', fn ($q) => $q->where('status', $status))
                ->orderByDesc('waktu_kirim')->paginate(15)->withQueryString();
            $data['jumlahStatus'] = Transfer::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

            return view('transfer.owner', $data);
        }

        if ($user->isKaryawanUtama()) {
            $data['riwayat'] = Transfer::with($relasi)->where('id_toko_asal', $user->id_toko)->orderByDesc('waktu_kirim')->limit(10)->get();

            return view('transfer.kirim', $data);
        }

        // Karyawan toko cabang: konfirmasi penerimaan (FR-18)
        return view('transfer.terima', [
            'masuk' => Transfer::with($relasi)->where('id_toko_tujuan', $user->id_toko)->where('status', Transfer::DIKIRIM)->orderBy('waktu_kirim')->get(),
            'riwayat' => Transfer::with($relasi)->where('id_toko_tujuan', $user->id_toko)->where('status', '!=', Transfer::DIKIRIM)->orderByDesc('waktu_terima')->limit(10)->get(),
        ]);
    }

    public function store(Request $request, StokService $stok)
    {
        $data = $request->validate([
            'barang' => ['required', 'array', 'min:1', 'max:50'],
            'barang.*' => ['required', 'integer', 'exists:barang,id_barang'],
            'jumlah' => ['required', 'array'],
            'jumlah.*' => ['required', 'integer', 'min:1', 'max:100000'],
        ]);
        if (count($data['barang']) !== count($data['jumlah'])) {
            throw ValidationException::withMessages(['barang' => 'Data barang dan jumlah tidak lengkap.']);
        }

        // Gabungkan baris dengan barang yang sama
        $items = [];
        foreach ($data['barang'] as $i => $id) {
            $items[(int) $id] = ($items[(int) $id] ?? 0) + (int) $data['jumlah'][$i];
        }

        $transfer = $stok->buatTransfer($request->user(), $items);

        return redirect()->route('transfer')->with('sukses', "Transfer {$transfer->kode_transfer} berhasil dikirim ke cabang!");
    }

    /** Owner mengonfirmasi selisih: kekurangan dikembalikan ke Toko Utama atau dikeluarkan. */
    public function konfirmasiSelisih(Request $request, Transfer $transfer, StokService $stok)
    {
        abort_unless($request->user()->isOwner(), 403);
        $data = $request->validate([
            'tindakan' => ['required', 'in:' . implode(',', Transfer::TINDAKAN_SELISIH)],
        ], ['tindakan.required' => 'Pilih tindakan: kembalikan ke Toko Utama atau keluarkan.']);

        try {
            $hasil = $stok->konfirmasiSelisih($request->user(), $transfer, $data['tindakan']);
        } catch (ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        return back()->with('sukses', $hasil->tindakan_selisih === 'kembalikan'
            ? "Selisih {$hasil->kode_transfer} dikonfirmasi & stok Toko Utama dikembalikan."
            : "Selisih {$hasil->kode_transfer} dikonfirmasi & barang dikeluarkan.");
    }

    public function terima(Request $request, Transfer $transfer, StokService $stok)
    {
        $data = $request->validate([
            'diterima' => ['required', 'array'],
            'diterima.*' => ['required', 'integer', 'min:0', 'max:100000'],
            'catatan_selisih' => ['nullable', 'string', 'max:255'],
        ]);

        $hasil = $stok->terimaTransfer($request->user(), $transfer, array_map('intval', $data['diterima']), $data['catatan_selisih'] ?? null);

        return redirect()->route('transfer')->with(
            $hasil->status === Transfer::SELISIH ? 'peringatan' : 'sukses',
            $hasil->status === Transfer::SELISIH
                ? 'Diterima dengan selisih! Notifikasi dikirim ke Owner (FR-19).'
                : 'Transfer berhasil diterima & stok cabang bertambah!'
        );
    }
}
