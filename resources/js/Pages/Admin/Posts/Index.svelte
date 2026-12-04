<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Link, page } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import StatusBadge from '../../../Components/Admin/StatusBadge.svelte';
    import DeleteButton from '../../../Components/Admin/DeleteButton.svelte';
    import Pagination from '../../../Components/Pagination.svelte';

    let { posts, statusFilter } = $props();

    const canManageContent = $derived(page.props.auth.canManageContent);

    const filters = [
        { label: 'Semua', value: null },
        { label: 'Menunggu review', value: 'in_review' },
        { label: 'Perlu revisi', value: 'needs_revision' },
        { label: 'Draf', value: 'draft' },
        { label: 'Terbit', value: 'published' },
    ];

    const statusTones = { published: 'success', in_review: 'accent', needs_revision: 'accent', draft: 'muted' };
</script>

<svelte:head>
    <title>Artikel · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader
    label="Konten"
    title={canManageContent ? 'Artikel' : 'Artikel saya'}
    description={canManageContent ? 'Berita, pengumuman, dan cerita kegiatan magang.' : 'Tulis cerita magangmu, lalu kirim ke admin untuk direview.'}
>
    {#snippet actions()}
        <Link href="/admin/posts/create" class="btn-primary py-2.5">Tulis artikel</Link>
    {/snippet}
</PageHeader>

{#if canManageContent}
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Filter status artikel">
        {#each filters as filter (filter.label)}
            <Link
                href={filter.value ? `/admin/posts?status=${filter.value}` : '/admin/posts'}
                class="rounded-full border px-3 py-1.5 text-xs font-bold {statusFilter === filter.value
                    ? 'border-primary bg-primary text-white'
                    : 'border-line bg-white text-ink hover:border-primary'}"
            >
                {filter.label}
            </Link>
        {/each}
    </nav>
{/if}

{#if posts.data.length === 0}
    <div class="mt-8 rounded-card border border-dashed border-line bg-white p-10 text-center">
        <p class="font-bold text-primary">Belum ada artikel</p>
    </div>
{:else}
    <div class="mt-8 overflow-x-auto rounded-card border border-line bg-white">
        <table class="w-full min-w-[640px] text-left text-sm">
            <thead class="border-b border-line bg-surface">
                <tr class="label-tag text-muted">
                    <th class="px-5 py-3">Judul</th>
                    <th class="px-5 py-3">Kategori</th>
                    <th class="px-5 py-3">Status</th>
                    <th class="px-5 py-3"><span class="sr-only">Aksi</span></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-line">
                {#each posts.data as post (post.id)}
                    <tr>
                        <td class="px-5 py-4">
                            <p class="font-bold text-ink">{post.title}</p>
                            {#if post.author}<p class="text-xs text-muted">oleh {post.author}</p>{/if}
                        </td>
                        <td class="px-5 py-4 text-muted">{post.category}</td>
                        <td class="px-5 py-4">
                            <StatusBadge tone={statusTones[post.status]}>
                                {post.status_label}{#if post.is_published}&nbsp;{post.published_at}{/if}
                            </StatusBadge>
                        </td>
                        <td class="px-5 py-4 text-right whitespace-nowrap">
                            {#if canManageContent || !post.is_published}
                                <Link href="/admin/posts/{post.id}/edit" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary hover:bg-surface">
                                    {canManageContent && post.status === 'in_review' ? 'Review' : 'Ubah'}
                                </Link>
                                <DeleteButton href="/admin/posts/{post.id}" confirmMessage="Hapus artikel “{post.title}”?" />
                            {:else}
                                <a href="/artikel/{post.slug}" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary hover:bg-surface">Lihat</a>
                            {/if}
                        </td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>

    <Pagination paginator={posts} />
{/if}
