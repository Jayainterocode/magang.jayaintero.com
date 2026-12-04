<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Link } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import DeleteButton from '../../../Components/Admin/DeleteButton.svelte';

    let { pages, customPages } = $props();
</script>

<svelte:head>
    <title>Halaman · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Konten" title="Halaman" description="Halaman tetap website dan halaman yang Anda buat sendiri.">
    {#snippet actions()}
        <Link href="/admin/pages/create" class="btn-primary py-2.5">Tambah halaman</Link>
    {/snippet}
</PageHeader>

<h2 class="mt-8 label-tag text-primary">Halaman tetap</h2>

<ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
    {#each pages as page (page.key)}
        <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
            <div>
                <p class="label-tag text-primary">{page.label}</p>
                <p class="mt-1 font-bold text-ink">{page.title}</p>
                <p class="text-xs text-muted">{page.updated_at ? `Diubah ${page.updated_at}` : 'Belum pernah diubah'}</p>
            </div>
            <Link href="/admin/pages/{page.key}/edit" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary hover:bg-surface">Ubah</Link>
        </li>
    {/each}
</ul>

<h2 class="mt-10 label-tag text-primary">Halaman buatan sendiri</h2>
{#if customPages.length === 0}
    <p class="mt-3 rounded-card border border-dashed border-line p-8 text-center text-sm text-muted">
        Belum ada. Klik <span class="font-semibold text-ink">Tambah halaman</span> untuk membuat halaman baru, misal info beasiswa atau video profil.
    </p>
{:else}
    <ul class="mt-3 divide-y divide-line rounded-card border border-line bg-white">
        {#each customPages as page (page.id)}
            <li class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                <div class="min-w-0">
                    <p class="font-bold text-ink">{page.title}</p>
                    <a href={page.url} target="_blank" rel="noopener" class="text-xs break-all text-primary hover:underline">{page.url}</a>
                    <p class="mt-1 flex flex-wrap gap-2 text-xs text-muted">
                        <span class="rounded-full px-2 py-0.5 font-semibold {page.is_published ? 'bg-primary/10 text-primary' : 'bg-surface text-muted'}">
                            {page.is_published ? 'Terbit' : 'Draf'}
                        </span>
                        {#if page.show_in_menu}<span class="rounded-full bg-accent/30 px-2 py-0.5 font-semibold text-primary-dark">Di menu</span>{/if}
                        <span>{page.updated_at ? `Diubah ${page.updated_at}` : ''}</span>
                    </p>
                </div>
                <div class="flex items-center gap-1">
                    <Link href="/admin/pages/custom/{page.id}/edit" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary hover:bg-surface">Ubah</Link>
                    <DeleteButton href="/admin/pages/custom/{page.id}" confirmMessage="Hapus halaman “{page.title}”? Tindakan ini tidak bisa dibatalkan." />
                </div>
            </li>
        {/each}
    </ul>
{/if}
