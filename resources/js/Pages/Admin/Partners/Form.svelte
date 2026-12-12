<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Form, Link } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import Field from '../../../Components/Admin/Field.svelte';

    let { partner, types } = $props();

    const isEditing = $derived(partner !== null);
</script>

<svelte:head>
    <title>{isEditing ? 'Ubah' : 'Tambah'} Mitra · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Mitra" title={isEditing ? `Ubah: ${partner.name}` : 'Tambah mitra'} />

<!-- Files cannot be sent with a real PUT, so updates POST with a spoofed _method. -->
<Form
    action={isEditing ? `/admin/partners/${partner.id}` : '/admin/partners'}
    method="post"
    class="mt-8 max-w-2xl space-y-6 rounded-card border border-line bg-white p-6 sm:p-8"
>
    {#snippet children({ errors, processing, progress })}
        {#if isEditing}
            <input type="hidden" name="_method" value="put" />
        {/if}

        <div class="grid gap-6 sm:grid-cols-[2fr_1fr]">
            <Field label="Nama" id="name" error={errors.name} hint="Contoh: CV Upper Digital Agency, SMK Bina Grafika">
                <input id="name" name="name" class="field-input" value={partner?.name ?? ''} required maxlength="150" />
            </Field>
            <Field label="Jenis kerja sama" id="type" error={errors.type}>
                <select id="type" name="type" class="field-input" required>
                    {#each types as type (type.value)}
                        <option value={type.value} selected={(partner?.type ?? 'school') === type.value}>{type.label}</option>
                    {/each}
                </select>
            </Field>
        </div>
        <p class="-mt-3 text-xs text-muted">
            <span class="font-semibold text-ink">Kolaborasi</span> untuk lembaga yang ikut menyelenggarakan magang, misal CV Upper Digital Agency untuk RPL dan DKV. Kolaborator tampil paling atas dan bisa dipilih di form Program.
        </p>

        <Field label="Logo" id="logo" error={errors.logo} hint="PNG transparan atau JPG/WebP. Maks 2 MB. Kosongkan bila belum ada, inisial nama akan ditampilkan.">
            {#if partner?.logo_url}
                <div class="mb-3 flex items-center gap-4">
                    <img src={partner.logo_url} alt="" class="h-16 w-32 rounded-lg bg-surface object-contain p-2" />
                    <label class="flex items-center gap-2 text-sm text-ink">
                        <input type="checkbox" name="remove_logo" value="1" class="size-4 rounded border-line" />
                        Hapus logo ini
                    </label>
                </div>
            {/if}
            <input id="logo" name="logo" type="file" accept="image/jpeg,image/png,image/webp" class="field-input py-2.5" />
        </Field>

        {#if progress}
            <progress value={progress.percentage} max="100" class="w-full">{progress.percentage}%</progress>
        {/if}

        <Field label="Deskripsi" id="description" error={errors.description} hint="Opsional. Bentuk kerja samanya, misal jurusan yang dikirim. Mendukung **tebal** dan [tautan](https://…).">
            <textarea id="description" name="description" rows="4" class="field-input" maxlength="2000" value={partner?.description ?? ''}></textarea>
        </Field>

        <div class="grid gap-6 sm:grid-cols-[2fr_1fr]">
            <Field label="Website" id="website_url" error={errors.website_url} hint="Opsional, diawali https://">
                <input id="website_url" name="website_url" type="url" class="field-input" value={partner?.website_url ?? ''} maxlength="255" placeholder="https://" />
            </Field>
            <Field label="Urutan" id="sort_order" error={errors.sort_order} hint="Angka kecil tampil lebih dulu.">
                <input id="sort_order" name="sort_order" type="number" min="0" max="999" class="field-input" value={partner?.sort_order ?? 0} required />
            </Field>
        </div>

        <label class="flex items-center gap-3 rounded-xl bg-surface px-4 py-3 text-sm font-semibold">
            <input type="checkbox" name="is_published" value="1" checked={partner?.is_published ?? true} class="size-4 rounded border-line" />
            Tampilkan di website
        </label>

        <div class="flex flex-wrap gap-3 border-t border-line pt-6">
            <button type="submit" class="btn-primary" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan mitra'}</button>
            <Link href="/admin/partners" class="btn border border-line text-ink hover:border-primary">Batal</Link>
        </div>
    {/snippet}
</Form>
