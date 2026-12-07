@extends('layouts.app')
@section('judul', 'Log Aktivitas')

@section('konten')
<div class="p-4 space-y-3">
    @include('partials.judul', ['judul' => 'Log Aktivitas Sistem (FR-23, FR-25)', 'sub' => 'Catatan audit permanen siapa, kapan, dan apa'])

    <div class="flex gap-1.5 overflow-x-auto pb-1 mobile-scroll">
        @foreach ($daftarKategori as $id => $label)
            <a href="{{ route('log', ['kategori' => $id]) }}"
               class="px-2.5 py-1.5 rounded-xl text-[10px] font-bold whitespace-nowrap {{ $kat === $id ? 'bg-navy text-white' : 'bg-white border border-slate-200 text-slate-600' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="space-y-2">
        @forelse ($log as $lg)
            <div class="bg-white rounded-2xl p-3 border border-slate-200 shadow-sm">
                <div class="flex items-center justify-between gap-2">
                    <span class="text-xs font-bold text-slate-900">{{ $lg->aksi }}</span>
                    <span class="text-[9px] font-semibold px-2 py-0.5 rounded bg-slate-100 text-slate-600 flex-none">{{ $lg->pengguna->labelPeran() }}</span>
                </div>
                <p class="text-[11px] text-slate-600 mt-1 break-words">{{ $lg->keterangan }}</p>
                <div class="text-[10px] text-slate-400 mt-1.5 flex items-center justify-between gap-2">
                    <span>Pelaku: <strong class="text-slate-600">{{ $lg->pengguna->nama }}</strong></span>
                    <span>{{ tgl($lg->waktu) }}</span>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl p-5 border border-slate-200 text-center text-xs text-slate-500">Tidak ada log yang sesuai.</div>
        @endforelse
    </div>
    <div class="text-xs">{{ $log->onEachSide(1)->links() }}</div>
</div>
@endsection
