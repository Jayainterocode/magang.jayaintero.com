<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Form, Link } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import Field from '../../../Components/Admin/Field.svelte';
    import CustomHtmlField from '../../../Components/Admin/CustomHtmlField.svelte';

    let { program, educationLevels, partners } = $props();

    const isEditing = $derived(program !== null);

    let hasDeadline = $state(program === null ? true : program.has_deadline);
</script>

<svelte:head>
    <title>{isEditing ? 'Ubah' : 'Tambah'} Program · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Program Magang" title={isEditing ? `Ubah: ${program.title}` : 'Tambah program'} />

<Form
    action={isEditing ? `/admin/programs/${program.id}` : '/admin/programs'}
    method={isEditing ? 'put' : 'post'}
    class="mt-8 max-w-3xl space-y-6 rounded-card border border-line bg-white p-6 sm:p-8"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-6 sm:grid-cols-2">
            <Field label="Judul program" id="title" error={errors.title}>
                <input id="title" name="title" class="field-input" value={program?.title ?? ''} required maxlength="150" />
            </Field>
            <Field label="Divisi" id="division" error={errors.division} hint="Contoh: Desain Interior, Drafter">
                <input id="division" name="division" class="field-input" value={program?.division ?? ''} required maxlength="100" />
            </Field>
        </div>

        <Field
            label="Diselenggarakan bersama (opsional)"
            id="partner_id"
            error={errors.partner_id}
            hint="Pilih mitra bila peserta program ini terdaftar atas nama mitra, misal CV Upper Digital Agency untuk RPL dan DKV. Kelola daftarnya di menu Mitra."
        >
            <select id="partner_id" name="partner_id" class="field-input">
                <option value="" selected={!program?.partner_id}>Hanya Jaya Intero</option>
                {#each partners as partner (partner.value)}
                    <option value={partner.value} selected={program?.partner_id === partner.value}>{partner.label}</option>
                {/each}
            </select>
        </Field>

        <fieldset>
            <legend class="field-label">Jenjang pendidikan</legend>
            <div class="flex flex-wrap gap-3">
                {#each educationLevels as level (level.value)}
                    <label class="flex items-center gap-2 rounded-xl border border-line px-4 py-2.5 text-sm font-semibold">
                        <input
                            type="checkbox"
                            name="education_levels[]"
                            value={level.value}
                            checked={program?.education_levels.includes(level.value) ?? false}
                            class="size-4 rounded border-line"
                        />
                        {level.label}
                    </label>
                {/each}
            </div>
            {#if errors.education_levels || errors['education_levels.0']}
                <p class="field-error">{errors.education_levels ?? errors['education_levels.0']}</p>
            {/if}
        </fieldset>

        <Field label="Ringkasan" id="summary" error={errors.summary} hint="Satu-dua kalimat untuk kartu program. Maks 300 karakter.">
            <textarea id="summary" name="summary" rows="2" class="field-input" required maxlength="300" value={program?.summary ?? ''}></textarea>
        </Field>

        <Field label="Deskripsi" id="description" error={errors.description} hint="Mendukung Markdown: ## judul, - daftar, **tebal**.">
            <textarea id="description" name="description" rows="8" class="field-input font-mono text-[13px]" required value={program?.description ?? ''}></textarea>
        </Field>

        <Field label="Kualifikasi" id="qualifications" error={errors.qualifications} hint="Tulis sebagai daftar, satu baris diawali tanda -">
            <textarea id="qualifications" name="qualifications" rows="5" class="field-input font-mono text-[13px]" required value={program?.qualifications ?? ''}></textarea>
        </Field>

        <CustomHtmlField
            value={program?.custom_html}
            error={errors.custom_html}
            hint="Tampil di halaman program, di bawah Kualifikasi. Untuk tim SEO: blok konten tambahan, tabel, FAQ, video, atau embed lain. Boleh berisi <iframe>, <style>, dan <script>."
        />

        <div class="grid gap-6 sm:grid-cols-2">
            <Field label="Durasi (bulan)" id="duration_months" error={errors.duration_months}>
                <input id="duration_months" name="duration_months" type="number" min="1" max="12" class="field-input" value={program?.duration_months ?? 3} required />
            </Field>
            <Field label="Kuota peserta" id="quota" error={errors.quota} hint="Kosongkan jika tidak dibatasi.">
                <input id="quota" name="quota" type="number" min="1" max="500" class="field-input" value={program?.quota ?? ''} />
            </Field>
            <Field label="Pendaftaran dibuka" id="opens_at" error={errors.opens_at} hint="Kosongkan agar langsung buka.">
                <input id="opens_at" name="opens_at" type="date" class="field-input" value={program?.opens_at ?? ''} />
            </Field>
            <fieldset class="sm:col-span-2">
                <legend class="field-label">Batas waktu pendaftaran</legend>
                <input type="hidden" name="has_deadline" value={hasDeadline ? '1' : '0'} />
                <div class="flex flex-wrap gap-3">
                    <label class="flex items-center gap-2 rounded-xl border border-line px-4 py-2.5 text-sm font-semibold">
                        <input type="radio" bind:group={hasDeadline} value={false} class="size-4 border-line" />
                        Tanpa batas waktu (buka terus)
                    </label>
                    <label class="flex items-center gap-2 rounded-xl border border-line px-4 py-2.5 text-sm font-semibold">
                        <input type="radio" bind:group={hasDeadline} value={true} class="size-4 border-line" />
                        Ada tanggal tutup
                    </label>
                </div>
                {#if hasDeadline}
                    <div class="mt-4 max-w-xs">
                        <Field label="Pendaftaran ditutup" id="closes_at" error={errors.closes_at}>
                            <input id="closes_at" name="closes_at" type="date" class="field-input" value={program?.closes_at ?? ''} required />
                        </Field>
                    </div>
                {:else}
                    <p class="mt-2 text-xs text-muted">
                        Pendaftaran tetap buka sampai program disembunyikan atau pendaftaran ditutup di Pengaturan.
                    </p>
                {/if}
            </fieldset>
        </div>

        <label class="flex items-center gap-3 rounded-xl bg-surface px-4 py-3 text-sm font-semibold">
            <input type="checkbox" name="is_published" value="1" checked={program?.is_published ?? false} class="size-4 rounded border-line" />
            Tampilkan di website
        </label>

        <div class="flex flex-wrap gap-3 border-t border-line pt-6">
            <button type="submit" class="btn-primary" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan program'}</button>
            <Link href="/admin/programs" class="btn border border-line text-ink hover:border-primary">Batal</Link>
        </div>
    {/snippet}
</Form>
