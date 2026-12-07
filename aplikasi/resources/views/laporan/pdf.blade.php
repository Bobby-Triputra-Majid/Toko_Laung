<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Stok Toko Laung</title>
    <style>
        * { font-family: DejaVu Sans, sans-serif; }
        body { font-size: 9px; color: #1e293b; margin: 0; }
        h1 { font-size: 15px; color: #1B365D; margin: 0; }
        h2 { font-size: 11px; color: #1B365D; margin: 14px 0 6px; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; }
        .muted { color: #64748b; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #1B365D; color: #fff; text-align: left; padding: 4px 5px; font-size: 8.5px; }
        td { padding: 3px 5px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .r { text-align: right; }
        .plus { color: #15803D; font-weight: bold; }
        .minus { color: #DC2626; font-weight: bold; }
        .kop { border-bottom: 2px solid #1B365D; padding-bottom: 6px; margin-bottom: 6px; }
        .footer { position: fixed; bottom: -10px; left: 0; right: 0; font-size: 7.5px; color: #94a3b8; }
    </style>
</head>
<body>
    <div class="kop">
        <h1>TOKO LAUNG — Laporan Stok Gudang</h1>
        <div class="muted">
            Periode {{ tgl($dari, false) }} s.d. {{ tgl($sampai, false) }} •
            {{ $toko->count() > 1 ? 'Gabungan: ' : '' }}{{ $toko->pluck('nama_toko')->implode(' + ') }} •
            Dicetak {{ tgl(now()) }} oleh {{ auth()->user()->nama }}
        </div>
    </div>

    <h2>Rekap per Toko</h2>
    <table>
        <thead><tr><th>Toko</th><th class="r">Stok Masuk</th><th class="r">Stok Keluar</th><th class="r">Transfer Masuk</th><th class="r">Transfer Keluar</th><th class="r">Koreksi (net)</th><th>Rincian Keluar</th></tr></thead>
        <tbody>
        @foreach ($rekap as $r)
            <tr>
                <td><strong>{{ $r['toko']->nama_toko }}</strong></td>
                <td class="r plus">+{{ angka($r['masuk']) }}</td>
                <td class="r minus">-{{ angka($r['keluar']) }}</td>
                <td class="r">+{{ angka($r['transfer_masuk']) }}</td>
                <td class="r">-{{ angka($r['transfer_keluar']) }}</td>
                <td class="r">{{ $r['koreksi'] > 0 ? '+' : '' }}{{ $r['koreksi'] }}</td>
                <td>{{ $r['per_jenis_keluar']->map(fn ($v, $k) => "$k: $v")->implode(', ') ?: '-' }}</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h2>Peringkat Barang Paling Banyak Keluar</h2>
    <table>
        <thead><tr><th style="width:24px">#</th><th>Barang</th><th>Satuan</th><th class="r">Total Keluar</th><th class="r">Transaksi</th></tr></thead>
        <tbody>
        @forelse ($peringkat as $i => $p)
            <tr><td>{{ $i + 1 }}</td><td>{{ $p['barang']->nama_barang }}</td><td>{{ $p['barang']->labelSatuan() }}</td><td class="r"><strong>{{ angka($p['total']) }}</strong></td><td class="r">{{ $p['transaksi'] }}</td></tr>
        @empty
            <tr><td colspan="5" class="muted">Tidak ada barang keluar pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Rincian Mutasi Stok ({{ $mutasi->count() }} catatan)</h2>
    <table>
        <thead><tr><th>Waktu</th><th>Toko</th><th>Barang</th><th>Jenis</th><th class="r">Jumlah</th><th>Catatan</th><th>Pencatat</th></tr></thead>
        <tbody>
        @forelse ($mutasi as $m)
            <tr>
                <td>{{ $m->waktu_mutasi->format('d/m/Y H:i') }}</td>
                <td>{{ $m->toko->nama_toko }}</td>
                <td>{{ $m->barang->nama_barang }}</td>
                <td>{{ ucfirst($m->jenis_mutasi) }}{{ $m->jenis_keluar ? ' — ' . $m->jenis_keluar : '' }}</td>
                <td class="r {{ $m->jumlah < 0 ? 'minus' : 'plus' }}">{{ $m->jumlah > 0 ? '+' : '' }}{{ $m->jumlah }} {{ $m->barang->labelSatuan() }}</td>
                <td>{{ $m->catatan }}</td>
                <td>{{ $m->pengguna->nama }}</td>
            </tr>
        @empty
            <tr><td colspan="7" class="muted">Tidak ada mutasi pada periode ini.</td></tr>
        @endforelse
        </tbody>
    </table>

    <div class="footer">Sistem Informasi Manajemen Stok Gudang Toko Laung — dokumen dihasilkan otomatis.</div>
</body>
</html>
