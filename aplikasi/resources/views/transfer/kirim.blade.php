@extends('layouts.app')
@section('judul', 'Kirim Transfer')

@section('konten')
<div class="p-4 space-y-3.5">
    @include('partials.judul', ['judul' => 'Buat Transfer ke Cabang (FR-17)', 'sub' => 'Stok Toko Utama langsung berkurang saat transfer dikirim'])

    @include('partials.form-transfer')

    <div class="bg-white rounded-2xl p-3.5 border border-slate-200 shadow-sm">
        <h3 class="text-xs font-bold text-slate-900 mb-2">Riwayat Pengiriman Terbaru</h3>
        <div class="space-y-2">
            @forelse ($riwayat as $tr)
                @include('partials.transfer-card', ['tr' => $tr])
            @empty
                <p class="text-xs text-slate-500">Belum ada pengiriman.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
