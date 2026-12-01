<section class="section pt-0" aria-label="Pesan lewat WhatsApp">
    <div class="container">
        <div class="cta-wa cta-wa--card">
            <div class="cta-copy">
                <h2>{{ setting('tenant.cta.title') }}</h2>
                <p>{{ setting('tenant.cta.text') }}</p>
            </div>
            <div class="cta-actions">
                <a class="btn btn-wa btn-lg" href="{{ wa_url('Halo '.setting('tenant.name').', saya ingin memesan layanan cetak.') }}" target="_blank" rel="noopener noreferrer"><i data-lucide="message-circle" class="i"></i> {{ setting('tenant.cta.button', 'Chat WhatsApp Sekarang') }}</a>
                <a class="btn btn-light-ghost btn-lg" href="{{ route('pricing') }}"><i data-lucide="receipt-text" class="i"></i> Lihat Daftar Harga</a>
            </div>
        </div>
    </div>
</section>
