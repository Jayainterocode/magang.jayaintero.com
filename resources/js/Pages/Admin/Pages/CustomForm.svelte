<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Form, Link } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import Field from '../../../Components/Admin/Field.svelte';
    import CustomHtmlField from '../../../Components/Admin/CustomHtmlField.svelte';

    let { page } = $props();

    const isEditing = $derived(page !== null);
</script>

<svelte:head>
    <title>{isEditing ? 'Ubah' : 'Tambah'} Halaman · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Halaman" title={isEditing ? `Ubah: ${page.title}` : 'Tambah halaman'} />

<Form
    action={isEditing ? `/admin/pages/custom/${page.id}` : '/admin/pages'}
    method={isEditing ? 'put' : 'post'}
    class="mt-8 max-w-3xl space-y-6 rounded-card border border-line bg-white p-6 sm:p-8"
>
    {#snippet children({ errors, processing })}
        <Field label="Judul" id="title" error={errors.title}>
            <input id="title" name="title" class="field-input" value={page?.title ?? ''} required maxlength="150" />
        </Field>

        <Field
            label="Alamat halaman"
            id="slug"
            error={errors.slug}
            hint="Huruf kecil, angka, dan tanda hubung. Kosongkan agar dibuat otomatis dari judul."
        >
            <div class="flex items-center gap-2">
                <span class="shrink-0 text-sm text-muted">/halaman/</span>
                <input id="slug" name="slug" class="field-input" value={page?.slug ?? ''} maxlength="100" placeholder="info-beasiswa" />
            </div>
        </Field>

        <Field label="Pengantar" id="intro" error={errors.intro} hint="Paragraf singkat di bawah judul. Juga dipakai sebagai deskripsi di Google.">
            <textarea id="intro" name="intro" rows="3" class="field-input" maxlength="500" value={page?.intro ?? ''}></textarea>
        </Field>

        <Field label="Isi" id="body" error={errors.body} hint="Mendukung Markdown: ## judul, - daftar, **tebal**, [tautan](https://…). Boleh kosong bila halaman hanya berisi HTML custom.">
            <textarea id="body" name="body" rows="14" class="field-input font-mono text-[13px]" value={page?.body ?? ''}></textarea>
        </Field>

        <CustomHtmlField value={page?.custom_html} error={errors.custom_html} />

        <div class="space-y-3">
            <label class="flex items-center gap-3 rounded-xl bg-surface px-4 py-3 text-sm font-semibold">
                <input type="checkbox" name="is_published" value="1" checked={page?.is_published ?? true} class="size-4 rounded border-line" />
                Terbitkan di website
            </label>
            <label class="flex items-center gap-3 rounded-xl bg-surface px-4 py-3 text-sm font-semibold">
                <input type="checkbox" name="show_in_menu" value="1" checked={page?.show_in_menu ?? false} class="size-4 rounded border-line" />
                Tampilkan di menu navigasi
            </label>
        </div>

        <div class="flex flex-wrap gap-3 border-t border-line pt-6">
            <button type="submit" class="btn-primary" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan halaman'}</button>
            <Link href="/admin/pages" class="btn border border-line text-ink hover:border-primary">Batal</Link>
        </div>
    {/snippet}
</Form>
