<div>
    <label class="block text-[11px] font-bold text-slate-700 mb-1">Nama Lengkap *</label>
    <input name="nama" type="text" required maxlength="100" value="{{ $nilai['nama'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
</div>
<div>
    <label class="block text-[11px] font-bold text-slate-700 mb-1">Username *</label>
    <input name="username" type="text" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_\-]+" autocapitalize="none" value="{{ $nilai['username'] }}" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs">
</div>
<div>
    <label class="block text-[11px] font-bold text-slate-700 mb-1">Toko Penugasan (FR-04)</label>
    <select name="id_toko" class="w-full px-3 py-2 rounded-xl border border-slate-300 text-xs font-semibold">
        @foreach ($toko as $t)
            <option value="{{ $t->id_toko }}" @selected((string) $nilai['id_toko'] === (string) $t->id_toko)>{{ $t->nama_toko }}</option>
        @endforeach
    </select>
</div>
