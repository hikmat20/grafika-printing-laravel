<div class="crud-modal crud-preview-modal" id="crud-preview-modal" hidden>
    <div class="crud-modal-backdrop" data-close-preview></div>
    <div class="crud-preview-panel" role="dialog" aria-modal="true" aria-labelledby="crud-preview-title">
        <header class="crud-preview-bar">
            <div class="crud-preview-heading">
                <span class="crud-preview-eyebrow"><i data-lucide="eye" class="i"></i> Pratinjau</span>
                <h2 id="crud-preview-title">Pratinjau {{ $singular }}</h2>
            </div>

            <div class="crud-devices" role="group" aria-label="Pilih ukuran layar pratinjau">
                <button type="button" class="is-active" data-device="desktop" aria-pressed="true">
                    <i data-lucide="monitor" class="i"></i><span>Desktop</span>
                </button>
                <button type="button" data-device="tablet" aria-pressed="false">
                    <i data-lucide="tablet" class="i"></i><span>Tablet</span>
                </button>
                <button type="button" data-device="mobile" aria-pressed="false">
                    <i data-lucide="smartphone" class="i"></i><span>Mobile</span>
                </button>
            </div>

            <button type="button" class="crud-modal-close" data-close-preview aria-label="Tutup pratinjau">
                <i data-lucide="x" class="i"></i>
            </button>
        </header>

        <div class="crud-preview-stage">
            <div class="crud-device" data-device-frame data-device="desktop">
                <div class="crud-device-top">
                    <span class="crud-device-dots"><i></i><i></i><i></i></span>
                    <span class="crud-preview-url" data-preview-url>{{ request()->getHost() }}</span>
                    <span class="crud-device-size" data-device-size>Desktop</span>
                </div>
                <div class="crud-preview-scroll">
                    <iframe class="crud-preview-frame" id="crud-preview-frame" title="Pratinjau halaman situs" loading="lazy"></iframe>
                    <div class="crud-preview-loading" data-preview-loading hidden>
                        <span class="crud-spinner" aria-hidden="true"></span>
                        <p>Memuat halaman asli situs…</p>
                    </div>
                    <div class="crud-preview-offline" data-preview-offline hidden>
                        <i data-lucide="wifi-off" class="i"></i>
                        <h3>Pratinjau belum tersedia</h3>
                        <p>Halaman publik untuk data ini belum bisa dimuat. Simpan data lalu coba lagi.</p>
                    </div>
                </div>
            </div>
        </div>

        <footer class="crud-preview-foot">
            <span><i data-lucide="info" class="i"></i>
                @if($record->exists)
                    Ini halaman asli situs Anda. Perubahan yang belum disimpan ditampilkan langsung bila memungkinkan.
                @else
                    Ini halaman asli situs sebagai contoh. Data baru akan tampil seperti ini setelah disimpan.
                @endif
            </span>
            <div class="crud-preview-foot-actions">
                <button type="button" class="btn btn-outline-brand" data-reload-preview>
                    <i data-lucide="refresh-cw" class="i"></i><span>Muat ulang</span>
                </button>
                <button type="button" class="btn btn-brand" data-close-preview>Kembali ke formulir</button>
            </div>
        </footer>
    </div>
</div>
