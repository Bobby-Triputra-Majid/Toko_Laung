@extends('layouts.app')
@section('judul', 'Transfer Antar Toko')

@section('konten')
<div class="p-4 space-y-3">
    <div class="flex items-center justify-between gap-2">
        @include('partials.judul', ['judul' => 'Daftar Transfer Antar Toko (FR-20)', 'sub' => 'Pantau pengiriman dari Toko Utama ke Cabang'])
        @if ($mode === 'daftar')
            <a href="{{ route('transfer', ['buat' => 1]) }}" class="flex-none px-3 py-2 rounded-xl bg-navy text-white text-[11px] font-bold shadow-sm">+ Transfer</a>
        @else
            <a href="{{ route('transfer') }}" class="flex-none px-3 py-2 rounded-xl bg-white border border-slate-300 text-[11px] font-bold text-slate-700">Daftar</a>
        @endif
    </div>

    @if ($mode === 'buat')
        @include('partials.form-transfer')
    @endif

    <div class="flex gap-1.5 overflow-x-auto pb-1 mobile-scroll">
        @foreach (['all' => 'Semua', 'Dikirim' => 'Dikirim', 'Diterima' => 'Diterima', 'Diterima dengan selisih' => 'Diterima dengan selisih'] as $st => $label)
            <a href="{{ route('transfer', ['status' => $st]) }}"
               class="px-2.5 py-1.5 rounded-xl text-[10px] font-bold whitespace-nowrap {{ $status === $st ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600' }}">
                {{ $label }}
            </a>
        @endforeach
    </div>

    <div class="space-y-2.5">
        @forelse ($transfer as $tr)
            @include('partials.transfer-card', ['tr' => $tr, 'ownerView' => true])
        @empty
            <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center text-xs text-slate-500">Tidak ada transfer dengan status ini.</div>
        @endforelse
    </div>
    <div class="text-xs">{{ $transfer->links() }}</div>
</div>
@endsection
