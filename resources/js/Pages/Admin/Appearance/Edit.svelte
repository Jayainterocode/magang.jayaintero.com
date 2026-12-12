<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Form, Link } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import Field from '../../../Components/Admin/Field.svelte';
    import LinkListEditor from '../../../Components/Admin/LinkListEditor.svelte';

    let { layout, affiliates } = $props();
</script>

<svelte:head>
    <title>Navbar & Footer · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Tampilan" title="Navbar & footer" description="Atur menu di bagian atas dan isi bagian bawah semua halaman website.">
    {#snippet actions()}
        <a href="/" target="_blank" rel="noopener" class="btn border border-line py-2.5 text-ink hover:border-primary">Lihat website</a>
    {/snippet}
</PageHeader>

<Form action="/admin/appearance" method="put" class="mt-8 max-w-3xl space-y-8">
    {#snippet children({ errors, processing, recentlySuccessful })}
        <section class="space-y-5 rounded-card border border-line bg-white p-6 sm:p-8">
            <div>
                <h2 class="label-tag text-primary">Navbar</h2>
                <p class="mt-1 text-sm text-muted">
                    Menu di bagian atas, urut dari kiri. Link diawali <code class="font-mono">/</code> untuk halaman di website ini, atau
                    <code class="font-mono">https://</code> untuk situs lain (terbuka di tab baru). Halaman buatan sendiri yang dicentang "Tampilkan di menu" ditambahkan otomatis di ujung kanan.
                </p>
            </div>
            <LinkListEditor name="nav_items" links={layout.nav_items} {errors} max={10} />

            <div class="grid gap-5 border-t border-line pt-5 sm:grid-cols-2">
                <Field label="Teks tombol utama" id="nav_cta_label" error={errors.nav_cta_label} hint="Tombol biru di kanan navbar. Kosongkan keduanya untuk menyembunyikan.">
                    <input id="nav_cta_label" name="nav_cta_label" class="field-input" value={layout.nav_cta_label ?? ''} maxlength="40" />
                </Field>
                <Field label="Link tombol utama" id="nav_cta_url" error={errors.nav_cta_url}>
                    <input id="nav_cta_url" name="nav_cta_url" class="field-input font-mono text-[13px]" value={layout.nav_cta_url ?? ''} maxlength="255" />
                </Field>
            </div>
        </section>

        <section class="space-y-5 rounded-card border border-line bg-white p-6 sm:p-8">
            <h2 class="label-tag text-primary">Footer</h2>

            <Field label="Deskripsi singkat" id="footer_tagline" error={errors.footer_tagline} hint="Tampil di bawah logo Jaya Intero.">
                <textarea id="footer_tagline" name="footer_tagline" rows="3" class="field-input" maxlength="300" value={layout.footer_tagline ?? ''}></textarea>
            </Field>

            <div>
                <p class="field-label">Link footer</p>
                <LinkListEditor name="footer_links" links={layout.footer_links} {errors} max={12} labelPlaceholder="Teks link" />
            </div>

            <div class="grid gap-5 border-t border-line pt-5 sm:grid-cols-2">
                <Field label="Judul afiliasi" id="footer_affiliation_title" error={errors.footer_affiliation_title} hint="Judul di atas logo kolaborator.">
                    <input id="footer_affiliation_title" name="footer_affiliation_title" class="field-input" value={layout.footer_affiliation_title ?? ''} maxlength="60" />
                </Field>
                <Field label="Teks hak cipta" id="footer_copyright" error={errors.footer_copyright} hint="Tahun ditambahkan otomatis di depan.">
                    <input id="footer_copyright" name="footer_copyright" class="field-input" value={layout.footer_copyright ?? ''} maxlength="150" />
                </Field>
            </div>

            <div class="rounded-xl bg-surface p-4 text-sm">
                <p class="font-semibold text-ink">Logo afiliasi di footer</p>
                {#if affiliates.length > 0}
                    <p class="mt-1 text-muted">Diambil dari mitra berjenis <span class="font-semibold text-ink">Kolaborasi</span>:</p>
                    <ul class="mt-3 flex flex-wrap gap-3">
                        {#each affiliates as affiliate (affiliate.id)}
                            <li class="flex items-center gap-3 rounded-lg border border-line bg-white px-3 py-2">
                                <img src={affiliate.logo_url ?? '/images/logo-placeholder.svg'} alt="" class="h-8 w-20 object-contain" />
                                <span class="font-semibold text-ink">{affiliate.name}</span>
                                {#if !affiliate.logo_url}<span class="text-xs text-muted">(logo placeholder)</span>{/if}
                            </li>
                        {/each}
                    </ul>
                {:else}
                    <p class="mt-1 text-muted">Belum ada mitra berjenis Kolaborasi.</p>
                {/if}
                <Link href="/admin/partners" class="mt-3 inline-block font-semibold text-primary hover:underline">Ganti logo di menu Mitra →</Link>
            </div>
        </section>

        <div class="flex items-center gap-4">
            <button type="submit" class="btn-primary" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan navbar & footer'}</button>
            {#if recentlySuccessful}<span class="text-sm font-semibold text-primary">Tersimpan.</span>{/if}
        </div>
    {/snippet}
</Form>
