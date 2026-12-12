<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Form } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import Field from '../../../Components/Admin/Field.svelte';
    import CustomHtmlField from '../../../Components/Admin/CustomHtmlField.svelte';

    let { settings, seoLinks } = $props();

    let hasCopiedSitemap = $state(false);

    async function copySitemapLink() {
        await navigator.clipboard.writeText(seoLinks.sitemap);
        hasCopiedSitemap = true;
        setTimeout(() => (hasCopiedSitemap = false), 2000);
    }
</script>

<svelte:head>
    <title>Pengaturan · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Situs" title="Pengaturan" description="Kontak di footer website, status pendaftaran, dan link untuk Google." />

<section class="mt-8 max-w-2xl rounded-card border border-line bg-white p-6 sm:p-8" aria-labelledby="seo-links-title">
    <p id="seo-links-title" class="label-tag text-primary">Sitemap untuk Google</p>
    <p class="mt-2 text-sm text-muted">
        Daftar semua halaman website yang bisa diindeks. Diperbarui otomatis setiap ada program, artikel, atau halaman baru.
    </p>
    <p class="mt-3 rounded-lg bg-surface px-3 py-2 font-mono text-sm break-all text-ink">{seoLinks.sitemap}</p>
    <div class="mt-4 flex flex-wrap gap-3">
        <a href={seoLinks.sitemap} target="_blank" rel="noopener" class="btn-primary py-2.5">Buka sitemap</a>
        <button type="button" class="btn border border-line py-2.5 text-ink hover:border-primary" onclick={copySitemapLink}>
            {hasCopiedSitemap ? 'Link tersalin' : 'Salin link sitemap'}
        </button>
        <a href={seoLinks.robots} target="_blank" rel="noopener" class="btn border border-line py-2.5 text-ink hover:border-primary">Buka robots.txt</a>
    </div>
    <p class="mt-4 text-xs text-muted">
        Agar diindeks: buka
        <a href="https://search.google.com/search-console" target="_blank" rel="noopener" class="font-semibold text-primary hover:underline">Google Search Console</a>,
        pilih properti situs ini, masuk menu <span class="font-semibold text-ink">Sitemaps</span>, lalu tempel link di atas dan klik Kirim.
    </p>
</section>

<Form action="/admin/settings" method="put" class="mt-6 max-w-2xl space-y-6 rounded-card border border-line bg-white p-6 sm:p-8">
    {#snippet children({ errors, processing, recentlySuccessful })}
        <fieldset class="space-y-5">
            <legend class="label-tag text-primary">Kontak</legend>
            <Field label="Instagram" id="contact_instagram" error={errors.contact_instagram} hint="Tanpa @, contoh: jayaintero.id">
                <input id="contact_instagram" name="contact_instagram" class="field-input" value={settings.contact_instagram ?? ''} maxlength="100" />
            </Field>
            <Field label="Nomor WhatsApp" id="contact_whatsapp" error={errors.contact_whatsapp} hint="Contoh: 0821 6863 9543">
                <input id="contact_whatsapp" name="contact_whatsapp" type="tel" class="field-input" value={settings.contact_whatsapp ?? ''} maxlength="30" />
            </Field>
            <Field label="YouTube" id="contact_youtube" error={errors.contact_youtube}>
                <input id="contact_youtube" name="contact_youtube" class="field-input" value={settings.contact_youtube ?? ''} maxlength="100" />
            </Field>
            <Field label="Alamat" id="contact_address" error={errors.contact_address}>
                <textarea id="contact_address" name="contact_address" rows="2" class="field-input" maxlength="255" value={settings.contact_address ?? ''}></textarea>
            </Field>
        </fieldset>

        <fieldset class="space-y-3 border-t border-line pt-6">
            <legend class="label-tag text-primary">Pendaftaran</legend>
            <label class="flex items-start gap-3 rounded-xl bg-surface px-4 py-3 text-sm">
                <input type="checkbox" name="registration_open" value="1" checked={settings.registration_open} class="mt-0.5 size-4 rounded border-line" />
                <span>
                    <span class="font-semibold text-ink">Pendaftaran dibuka</span>
                    <span class="block text-muted">Matikan untuk menutup semua lamaran sekaligus, apa pun periode programnya.</span>
                </span>
            </label>
            <div class="pt-3">
                <CustomHtmlField
                    name="application_custom_html"
                    value={settings.application_custom_html}
                    error={errors.application_custom_html}
                    hint="Tampil di halaman Daftar Magang, di atas form lamaran. Misal video panduan mendaftar atau Google Maps lokasi. Boleh berisi <iframe>, <style>, dan <script>."
                />
            </div>
        </fieldset>

        <div class="flex items-center gap-4 border-t border-line pt-6">
            <button type="submit" class="btn-primary" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan pengaturan'}</button>
            {#if recentlySuccessful}<span class="text-sm font-semibold text-primary">Tersimpan.</span>{/if}
        </div>
    {/snippet}
</Form>
