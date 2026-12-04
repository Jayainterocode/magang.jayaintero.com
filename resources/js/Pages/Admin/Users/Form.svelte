<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Form, Link } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import Field from '../../../Components/Admin/Field.svelte';

    let { user, roles, programs } = $props();

    const isEditing = $derived(user !== null);

    let role = $state(user?.role ?? 'intern');
</script>

<svelte:head>
    <title>{isEditing ? 'Ubah' : 'Tambah'} Akun · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Pengguna" title={isEditing ? `Ubah: ${user.name}` : 'Tambah akun'} />

<Form
    action={isEditing ? `/admin/users/${user.id}` : '/admin/users'}
    method={isEditing ? 'put' : 'post'}
    class="mt-8 max-w-3xl space-y-6 rounded-card border border-line bg-white p-6 sm:p-8"
>
    {#snippet children({ errors, processing })}
        <div class="grid gap-6 sm:grid-cols-2">
            <Field label="Nama" id="name" error={errors.name}>
                <input id="name" name="name" class="field-input" value={user?.name ?? ''} required maxlength="100" />
            </Field>
            <Field label="Email" id="email" error={errors.email} hint="Dipakai untuk login.">
                <input id="email" name="email" type="email" class="field-input" value={user?.email ?? ''} required />
            </Field>
            <Field label="Peran" id="role" error={errors.role}>
                <select id="role" name="role" class="field-input" bind:value={role}>
                    {#each roles as option (option.value)}
                        <option value={option.value}>{option.label}</option>
                    {/each}
                </select>
            </Field>
            <Field
                label="Kata sandi"
                id="password"
                error={errors.password}
                hint={isEditing ? 'Kosongkan jika tidak diganti.' : 'Minimal 8 karakter. Berikan ke pemilik akun secara langsung.'}
            >
                <input id="password" name="password" type="password" class="field-input" autocomplete="new-password" required={!isEditing} />
            </Field>
        </div>

        {#if role === 'intern'}
            <div class="grid gap-6 rounded-xl bg-surface p-4 sm:grid-cols-2">
                <Field label="Program magang" id="program_id" error={errors.program_id}>
                    <select id="program_id" name="program_id" class="field-input" required>
                        <option value="">Pilih program</option>
                        {#each programs as program (program.id)}
                            <option value={program.id} selected={user?.program_id === program.id}>{program.title}</option>
                        {/each}
                    </select>
                </Field>
                <Field label="Tanggal selesai magang" id="internship_ends_on" error={errors.internship_ends_on} hint="Dipakai untuk mengingatkan artikel yang belum ditulis.">
                    <input id="internship_ends_on" name="internship_ends_on" type="date" class="field-input" value={user?.internship_ends_on ?? ''} />
                </Field>
            </div>
        {/if}

        <div class="flex flex-wrap gap-3 border-t border-line pt-6">
            <button type="submit" class="btn-primary" disabled={processing}>{processing ? 'Menyimpan…' : 'Simpan akun'}</button>
            <Link href="/admin/users" class="btn border border-line text-ink hover:border-primary">Batal</Link>
        </div>
    {/snippet}
</Form>
