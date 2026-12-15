    <div class="crud-modal" id="crud-detail-modal" hidden>
        <div class="crud-modal-backdrop" data-close-detail></div>
        <div class="crud-detail-panel" role="dialog" aria-modal="true" aria-labelledby="crud-detail-title">
            <header class="crud-detail-bar">
                <div class="crud-detail-heading">
                    <span class="crud-preview-eyebrow"><i data-lucide="eye" class="i"></i> Detail {{ $singular }}</span>
                    <h2 id="crud-detail-title" data-detail-title>Detail</h2>
                    <p class="crud-detail-slug" data-detail-slug></p>
                    <div class="crud-detail-badges">
                        <span class="badge-s ok" data-detail-status>Aktif</span>
                        <span class="crud-inline" data-detail-category hidden><i data-lucide="tag" class="i"></i><span data-detail-category-text></span></span>
                        <span class="crud-inline" data-detail-featured hidden><i data-lucide="star" class="i"></i> Terlaris</span>
                    </div>
                </div>
                <button type="button" class="crud-modal-close" data-close-detail aria-label="Tutup detail">
                    <i data-lucide="x" class="i"></i>
                </button>
            </header>

            <div class="crud-detail-body">
                <div class="crud-detail-media">
                    <img data-detail-img src="" alt="">
                    <span class="crud-detail-media-empty" data-detail-img-empty hidden><i data-lucide="image-off" class="i"></i> Belum ada gambar</span>
                </div>

                <div class="crud-detail-main">
                    <section class="crud-detail-section" data-detail-section="ringkasan">
                        <p class="crud-detail-short" data-detail-short></p>
                        <p class="crud-detail-desc" data-detail-description></p>
                    </section>

                    <section class="crud-detail-section">
                        <h3><i data-lucide="info" class="i"></i> Informasi</h3>
                        <dl class="crud-detail-meta">
                            <div><dt>Kategori</dt><dd data-detail-field="category">—</dd></div>
                            <div><dt>Slug</dt><dd data-detail-field="slug">—</dd></div>
                            <div><dt>Harga mulai dari</dt><dd data-detail-field="price">—</dd></div>
                            <div><dt>Estimasi selesai</dt><dd data-detail-field="eta">—</dd></div>
                            <div><dt>Berat per satuan</dt><dd data-detail-field="weight">—</dd></div>
                            <div><dt>Urutan tampil</dt><dd data-detail-field="sort">—</dd></div>
                            <div><dt>Tautan pemesanan</dt><dd data-detail-field="link">—</dd></div>
                            <div><dt>Dibuat</dt><dd data-detail-field="created_at">—</dd></div>
                            <div><dt>Terakhir diubah</dt><dd data-detail-field="updated_at">—</dd></div>
                        </dl>
                    </section>

                    <section class="crud-detail-section" data-detail-section="specs" hidden>
                        <h3><i data-lucide="list-checks" class="i"></i> Spesifikasi</h3>
                        <div class="crud-table-wrap"><table class="crud-detail-table"><tbody data-detail-specs></tbody></table></div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="options" hidden>
                        <h3><i data-lucide="layers" class="i"></i> Pilihan pesanan</h3>
                        <div class="crud-detail-groups" data-detail-options></div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="pricing" hidden>
                        <h3><i data-lucide="badge-dollar-sign" class="i"></i> Daftar harga</h3>
                        <div class="crud-table-wrap">
                            <table class="crud-detail-table">
                                <thead><tr><th>Spesifikasi</th><th>Satuan</th><th>Harga</th><th>Catatan</th></tr></thead>
                                <tbody data-detail-pricing></tbody>
                            </table>
                        </div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="faqs" hidden>
                        <h3><i data-lucide="message-circle-question" class="i"></i> Pertanyaan umum</h3>
                        <div class="crud-detail-faqs" data-detail-faqs></div>
                    </section>

                    <section class="crud-detail-section" data-detail-section="related" hidden>
                        <h3><i data-lucide="link" class="i"></i> Layanan terkait</h3>
                        <div class="crud-detail-chips" data-detail-related></div>
                    </section>

                    <p class="crud-detail-note" data-detail-public-note hidden>Layanan ini nonaktif, jadi halaman publiknya tidak tersedia untuk pengunjung. Tautan di bawah membuka pratinjau khusus admin.</p>
                </div>
            </div>

            <footer class="crud-detail-foot">
                <a class="btn btn-outline-brand" data-detail-public href="#" target="_blank" rel="noopener"><i data-lucide="external-link" class="i"></i><span data-detail-public-label>Lihat halaman publik</span></a>
                <span class="crud-detail-foot-spacer"></span>
                <button type="button" class="btn btn-ghost" data-close-detail>Tutup</button>
                <a class="btn btn-brand" data-detail-edit href="#"><i data-lucide="pencil" class="i"></i><span>Ubah {{ $singular }}</span></a>
            </footer>
        </div>
    </div>
