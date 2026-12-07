{{-- Judul halaman. Param: $judul, $sub (opsional), $kembali (url opsional) --}}
<div class="flex items-center gap-2">
    @isset($kembali)
        <a href="{{ $kembali }}" class="w-8 h-8 flex-none rounded-xl bg-white border border-slate-200 flex items-center justify-center text-slate-700 font-bold" aria-label="Kembali">&larr;</a>
    @endisset
    <div class="min-w-0">
        <h2 class="text-sm font-bold text-slate-900">{{ $judul }}</h2>
        @isset($sub)
            <p class="text-[10px] text-slate-500">{{ $sub }}</p>
        @endisset
    </div>
</div>
