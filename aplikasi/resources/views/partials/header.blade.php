@php($u = auth()->user())
<header class="flex-none z-20 bg-navy text-white px-4 pt-3 pb-3 shadow-md" style="padding-top: max(.75rem, env(safe-area-inset-top))">
    <div class="flex items-center justify-between gap-2">
        <a href="{{ route('beranda') }}" class="min-w-0">
            <div class="flex items-center gap-1.5">
                <span class="text-xs font-extrabold tracking-tight">TOKO LAUNG</span>
                @if ($u->isOwner())
                    <span class="text-[10px] px-1.5 py-0.5 rounded bg-amber-500/20 text-amber-300 font-semibold">OWNER</span>
                @endif
            </div>
            <p class="text-[11px] text-slate-300 truncate">{{ $u->nama }}</p>
        </a>

        @if ($u->isOwner())
            <form method="POST" action="{{ route('filter-toko') }}" class="flex-none">
                @csrf
                <select name="toko" onchange="this.form.submit()" aria-label="Filter Toko"
                        class="bg-white/15 text-white !text-[11px] font-semibold rounded-xl px-2.5 py-1.5 border border-white/25 focus:outline-none">
                    <option value="all" class="text-slate-900" @selected(\App\Support\Akses::filterOwner() === 'all')>Semua Toko (2)</option>
                    @foreach (\App\Models\Toko::orderBy('id_toko')->get() as $t)
                        <option value="{{ $t->id_toko }}" class="text-slate-900" @selected(\App\Support\Akses::filterOwner() === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
                    @endforeach
                </select>
            </form>
        @else
            <div class="flex-none inline-flex items-center gap-1 bg-hijau text-white text-[11px] font-semibold px-2.5 py-1 rounded-full border border-emerald-400/40 shadow-sm">
                <svg class="w-3 h-3" viewBox="0 0 24 24" fill="currentColor"><path d="M12 2C8.13 2 5 5.13 5 9c0 5.25 7 13 7 13s7-7.75 7-13c0-3.87-3.13-7-7-7zm0 9.5a2.5 2.5 0 010-5 2.5 2.5 0 010 5z"/></svg>
                <span>Gudang {{ $u->toko->nama_toko }}</span>
            </div>
        @endif
    </div>
</header>
