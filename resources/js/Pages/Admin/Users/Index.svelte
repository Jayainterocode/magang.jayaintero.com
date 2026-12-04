<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Link, page } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import DeleteButton from '../../../Components/Admin/DeleteButton.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { users } = $props();

    const currentUserId = $derived(page.props.auth.user.id);
</script>

<svelte:head>
    <title>Pengguna · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Akses" title="Pengguna" description="Akun admin, editor, dan peserta magang yang menulis artikel.">
    {#snippet actions()}
        <Link href="/admin/users/create" class="btn-primary py-2.5">Tambah akun</Link>
    {/snippet}
</PageHeader>

<div class="mt-8 overflow-x-auto rounded-card border border-line bg-white">
    <table class="w-full min-w-[720px] text-left text-sm">
        <thead class="border-b border-line bg-surface">
            <tr class="label-tag text-muted">
                <th class="px-5 py-3">Nama</th>
                <th class="px-5 py-3">Peran</th>
                <th class="px-5 py-3">Program</th>
                <th class="px-5 py-3">Selesai magang</th>
                <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
            </tr>
        </thead>
        <tbody class="divide-y divide-line">
            {#each users.data as user (user.id)}
                <tr>
                    <td class="px-5 py-4">
                        <p class="font-bold text-ink">{user.name}</p>
                        <p class="text-xs text-muted">{user.email}</p>
                    </td>
                    <td class="px-5 py-4 text-muted">{user.role_label}</td>
                    <td class="px-5 py-4 text-muted">{user.program ?? '—'}</td>
                    <td class="px-5 py-4 text-muted">{user.internship_ends_on ?? '—'}</td>
                    <td class="px-5 py-4 text-right whitespace-nowrap">
                        <Link href="/admin/users/{user.id}/edit" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary hover:bg-surface">Ubah</Link>
                        {#if user.id !== currentUserId}
                            <DeleteButton href="/admin/users/{user.id}" confirmMessage="Hapus akun “{user.name}”? Artikel yang sudah terbit tetap tayang." />
                        {/if}
                    </td>
                </tr>
            {/each}
        </tbody>
    </table>
</div>

<Pagination paginator={users} />
