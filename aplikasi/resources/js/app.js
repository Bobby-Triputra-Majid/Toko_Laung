import { Html5Qrcode, Html5QrcodeSupportedFormats } from 'html5-qrcode';
import QRCode from 'qrcode';
import { BarcodeDetector as BarcodeDetectorZXing, prepareZXingModule } from 'barcode-detector/ponyfill';
import zxingWasmUrl from 'zxing-wasm/reader/zxing_reader.wasm?url';

/* =========================================================================
 * Pembaca barcode ZXing-C++ (WebAssembly), file .wasm disajikan lokal (tanpa CDN).
 * Jauh lebih kuat dari pembaca bawaan html5-qrcode untuk barcode garis (EAN-13)
 * yang miring, buram, atau beresolusi rendah. Dipasang sebagai BarcodeDetector
 * bila browser tidak punya bawaan (mis. Chrome di Windows), sehingga html5-qrcode
 * otomatis memakainya untuk kamera langsung.
 * ========================================================================= */
prepareZXingModule({
    overrides: {
        locateFile: (path, prefix) => (path.endsWith('.wasm') ? zxingWasmUrl : prefix + path),
    },
});
if (!('BarcodeDetector' in window)) {
    window.BarcodeDetector = BarcodeDetectorZXing;
}
const FORMAT_DETEKTOR = ['ean_13', 'ean_8', 'upc_a', 'upc_e', 'code_128', 'code_39', 'qr_code'];

/* =========================================================================
 * Toast notifikasi (pengganti alert browser)
 * ========================================================================= */
const WARNA_TOAST = {
    sukses: 'bg-[#15803D] border-emerald-700',
    peringatan: 'bg-[#D97706] border-amber-700',
    error: 'bg-[#DC2626] border-red-700',
    info: 'bg-[#1B365D] border-slate-800',
};

export function toast(pesan, jenis = 'sukses') {
    const wadah = document.getElementById('toast-container');
    if (!wadah) return;
    // Jangan tampilkan pesan yang sama dua kali selama masih terlihat di layar
    if ([...wadah.children].some((t) => t.dataset.pesan === pesan)) return;
    const el = document.createElement('div');
    el.dataset.pesan = pesan;
    el.className = `${WARNA_TOAST[jenis] || WARNA_TOAST.info} text-white px-3.5 py-2.5 rounded-xl shadow-lg border text-xs font-medium flex items-start gap-2 animate-pop pointer-events-auto`;
    el.setAttribute('role', 'status');
    const span = document.createElement('span');
    span.className = 'leading-snug';
    span.textContent = pesan;
    el.innerHTML = '<svg class="w-4 h-4 flex-none mt-px" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>';
    el.appendChild(span);
    wadah.appendChild(el);
    setTimeout(() => {
        el.style.transition = 'opacity .25s ease';
        el.style.opacity = '0';
        setTimeout(() => el.remove(), 260);
    }, jenis === 'error' ? 5000 : 3200);
}
window.toast = toast;

/* =========================================================================
 * Modal berbasis <dialog>
 *  - [data-buka="id-dialog"] membuka dialog
 *  - [data-isi='{"field":"nilai"}'] mengisi input name=field di dalam dialog
 *  - [data-aksi="/url"] mengganti action form di dalam dialog
 *  - [data-tutup] menutup dialog terdekat
 * ========================================================================= */
function bukaDialog(id, pemicu) {
    const dlg = document.getElementById(id);
    if (!dlg) return;
    if (pemicu) {
        const form = dlg.querySelector('form');
        if (form && pemicu.dataset.aksi) {
            form.action = pemicu.dataset.aksi;
            // simpan action agar modal bisa dibuka ulang setelah validasi gagal
            let simpan = form.querySelector('input[name="_aksi"]');
            if (!simpan) {
                simpan = Object.assign(document.createElement('input'), { type: 'hidden', name: '_aksi' });
                form.appendChild(simpan);
            }
            simpan.value = pemicu.dataset.aksi;
        }
        if (pemicu.dataset.isi) {
            const data = JSON.parse(pemicu.dataset.isi);
            Object.entries(data).forEach(([k, v]) => {
                dlg.querySelectorAll(`[data-teks="${k}"]`).forEach((el) => (el.textContent = v ?? ''));
                const fields = dlg.querySelectorAll(`[name="${k}"], [name="${k}[]"]`);
                fields.forEach((f) => {
                    if (f.type === 'checkbox') f.checked = Array.isArray(v) ? v.map(String).includes(f.value) : Boolean(v);
                    else if (f.type === 'radio') f.checked = String(v) === f.value;
                    else f.value = v ?? '';
                    f.dispatchEvent(new Event('change', { bubbles: true }));
                });
            });
        }
    }
    dlg.showModal();
}
window.bukaDialog = bukaDialog;

document.addEventListener('click', (e) => {
    const buka = e.target.closest('[data-buka]');
    if (buka) {
        e.preventDefault();
        bukaDialog(buka.dataset.buka, buka);
        return;
    }
    if (e.target.closest('[data-tutup]')) {
        e.preventDefault();
        e.target.closest('dialog')?.close();
        return;
    }
    // klik backdrop menutup dialog
    if (e.target.tagName === 'DIALOG') e.target.close();

    // Tombol +/- jumlah
    const qty = e.target.closest('[data-qty-target]');
    if (qty) {
        const input = document.getElementById(qty.dataset.qtyTarget);
        if (input) {
            const min = Number(input.min || 0);
            input.value = Math.max(min, (parseInt(input.value, 10) || 0) + Number(qty.dataset.qtyDelta));
            input.dispatchEvent(new Event('input', { bubbles: true }));
        }
    }
});

// Konfirmasi tindakan penting tanpa alert browser: form[data-konfirmasi] membuka dialog konfirmasi
document.addEventListener('submit', (e) => {
    const form = e.target;
    if (form.dataset.konfirmasi && !form.dataset.terkonfirmasi) {
        e.preventDefault();
        const dlg = document.getElementById('dialog-konfirmasi');
        dlg.querySelector('[data-teks="pesan"]').textContent = form.dataset.konfirmasi;
        const ok = dlg.querySelector('[data-ok]');
        ok.onclick = () => {
            form.dataset.terkonfirmasi = '1';
            dlg.close();
            form.requestSubmit();
        };
        dlg.showModal();
        return;
    }
    // Cegah submit ganda
    form.querySelectorAll('button[type="submit"]').forEach((b) => {
        setTimeout(() => (b.disabled = true), 0);
    });
});

/* =========================================================================
 * Filter daftar di sisi klien: input[data-saring="#selector-daftar"]
 * Setiap item memiliki data-kata="nama barcode"
 * ========================================================================= */
document.addEventListener('input', (e) => {
    const sel = e.target.dataset?.saring;
    if (!sel) return;
    const kata = e.target.value.trim().toLowerCase();
    document.querySelectorAll(`${sel} [data-kata]`).forEach((el) => {
        el.classList.toggle('hidden', kata !== '' && !el.dataset.kata.toLowerCase().includes(kata));
    });
});

/* =========================================================================
 * Pemindai barcode kamera HP (FR-11, FR-12, FR-15) — html5-qrcode
 * ========================================================================= */
const FORMAT = [
    Html5QrcodeSupportedFormats.EAN_13, Html5QrcodeSupportedFormats.EAN_8,
    Html5QrcodeSupportedFormats.UPC_A, Html5QrcodeSupportedFormats.UPC_E,
    Html5QrcodeSupportedFormats.CODE_128, Html5QrcodeSupportedFormats.CODE_39,
    Html5QrcodeSupportedFormats.QR_CODE,
];

export class Pemindai {
    constructor(elementId, onKode, { jeda = 1500 } = {}) {
        this.elementId = elementId;
        this.onKode = onKode;
        this.jeda = jeda;
        this.terakhir = { kode: null, waktu: 0 };
        this.aktif = false;
        this.qr = null;
    }

    async mulai() {
        if (this.aktif) return true;
        if (!window.isSecureContext) {
            toast('Kamera butuh koneksi aman (HTTPS) atau localhost. Gunakan input manual.', 'error');
            return false;
        }
        try {
            this.qr ??= new Html5Qrcode(this.elementId, {
                formatsToSupport: FORMAT,
                verbose: false,
                // Pakai pembaca barcode bawaan browser bila ada (Chrome Android) — jauh lebih cepat & akurat
                experimentalFeatures: { useBarCodeDetectorIfSupported: true },
            });
            const konfigurasi = {
                fps: 15,
                // Area pindai lebar & pendek: cocok untuk barcode garis (EAN-13) maupun QR
                qrbox: (w, h) => ({ width: Math.floor(w * 0.92), height: Math.floor(Math.max(120, h * 0.6)) }),
                // Minta resolusi tinggi: barcode garis tipis tidak terbaca di 640x480
                videoConstraints: {
                    facingMode: 'environment',
                    width: { ideal: 1920 },
                    height: { ideal: 1080 },
                },
            };
            await this.qr.start({ facingMode: 'environment' }, konfigurasi, (kode) => this.#terima(kode), () => {});
            this.aktif = true;
            // Cadangan: beberapa webcam tetap mulai di 640x480, paksa naikkan resolusinya
            try {
                await this.qr.applyVideoConstraints({ width: { ideal: 1920 }, height: { ideal: 1080 } });
            } catch (_) { /* kamera tidak mendukung, tetap pakai resolusi bawaan */ }
            return true;
        } catch (err) {
            console.warn('[Pemindai]', err);
            toast('Kamera tidak dapat dibuka. Izinkan akses kamera di browser atau gunakan input manual.', 'error');
            return false;
        }
    }

    async berhenti() {
        if (!this.aktif) return;
        try { await this.qr.stop(); } catch (_) { /* abaikan */ }
        this.aktif = false;
    }

    /** Cadangan: baca barcode dari foto/gambar (resolusi foto jauh lebih tinggi dari video webcam). */
    async pindaiFile(file) {
        if (!file) return;
        try {
            const gambar = await createImageBitmap(file);
            const hasil = await new BarcodeDetectorZXing({ formats: FORMAT_DETEKTOR }).detect(gambar);
            gambar.close?.();
            // Utamakan barcode produk (EAN/UPC) bila dalam satu foto ada QR & barcode sekaligus
            const pilih = hasil.find((h) => h.format !== 'qr_code') ?? hasil[0];
            if (!pilih) throw new Error('kosong');
            this.terakhir = { kode: null, waktu: 0 };
            this.#terima(pilih.rawValue);
        } catch (err) {
            console.warn('[Pemindai] foto', err);
            toast('Barcode tidak terbaca dari foto. Pastikan barcode terlihat jelas, lurus, dan tidak buram.', 'error');
        }
    }

    #terima(kode) {
        const now = Date.now();
        // Barcode yang sama selama masih terlihat di kamera dianggap SATU kali scan.
        // Waktu "terakhir terlihat" terus diperbarui, sehingga baru dihitung lagi
        // setelah kemasan dijauhkan dari kamera selama >= jeda.
        if (kode === this.terakhir.kode && now - this.terakhir.waktu < this.jeda) {
            this.terakhir.waktu = now;
            return;
        }
        this.terakhir = { kode, waktu: now };
        if (navigator.vibrate) navigator.vibrate(60);
        this.onKode(kode.trim());
    }
}
window.Pemindai = Pemindai;

/* =========================================================================
 * Label QR internal (FR-10): <canvas data-qr="KODE">
 * ========================================================================= */
export function gambarQR(canvas, kode, ukuran = 120) {
    if (canvas && kode) QRCode.toCanvas(canvas, kode, { width: ukuran, margin: 1 });
}
window.gambarQR = gambarQR;

document.querySelectorAll('canvas[data-qr]').forEach((c) => gambarQR(c, c.dataset.qr, Number(c.dataset.ukuran || 120)));

/* Buka modal otomatis setelah redirect (mis. saat validasi gagal) */
document.addEventListener('DOMContentLoaded', () => {
    const auto = document.body.dataset.bukaModal;
    if (!auto) return;
    const aksi = document.body.dataset.bukaAksi;
    const aman = aksi && (aksi.startsWith(window.location.origin + '/') || aksi.startsWith('/'));
    bukaDialog(auto, aman ? { dataset: { aksi } } : null);
});
