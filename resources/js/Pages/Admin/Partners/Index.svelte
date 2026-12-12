<script module>
    export { default as layout } from '../../../Layouts/AdminLayout.svelte';
</script>

<script>
    import { Link } from '@inertiajs/svelte';
    import PageHeader from '../../../Components/Admin/PageHeader.svelte';
    import DeleteButton from '../../../Components/Admin/DeleteButton.svelte';

    let { partners } = $props();
</script>

<svelte:head>
    <title>Mitra · Admin Magang Jaya Intero</title>
</svelte:head>

<PageHeader label="Konten" title="Kolaborasi & mitra" description="Tampil di beranda, halaman Tentang, dan halaman /mitra. Kolaborator bisa dipilih sebagai penyelenggara program.">
    {#snippet actions()}
        <a href="/mitra" target="_blank" rel="noopener" class="btn border border-line py-2.5 text-ink hover:border-primary">Lihat di website</a>
        <Link href="/admin/partners/create" class="btn-primary py-2.5">Tambah mitra</Link>
    {/snippet}
</PageHeader>

{#if partners.length === 0}
    <div class="mt-8 rounded-card border border-dashed border-line bg-white p-10 text-center">
        <p class="font-bold text-primary">Belum ada mitra</p>
    </div>
{:else}
    <ul class="mt-8 divide-y divide-line rounded-card border border-line bg-white">
        {#each partners as partner (partner.id)}
            <li class="flex flex-wrap items-center gap-4 px-5 py-4">
                <div class="flex size-14 shrink-0 items-center justify-center overflow-hidden rounded-lg bg-surface">
                    {#if partner.logo_url}
                        <img src={partner.logo_url} alt="" class="size-full object-contain p-1" />
                    {:else}
                        <span class="text-xs font-bold text-muted">Logo</span>
                    {/if}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="font-bold text-ink">{partner.name}</p>
                    <p class="mt-1 flex flex-wrap gap-2 text-xs text-muted">
                        <span class="rounded-full bg-primary/10 px-2 py-0.5 font-semibold text-primary">{partner.type_label}</span>
                        <span class="rounded-full px-2 py-0.5 font-semibold {partner.is_published ? 'bg-accent/30 text-primary-dark' : 'bg-surface text-muted'}">
                            {partner.is_published ? 'Tampil' : 'Disembunyikan'}
                        </span>
                        <span>Urutan {partner.sort_order}</span>
                        {#if partner.programs_count > 0}<span>· {partner.programs_count} program</span>{/if}
                    </p>
                </div>
                <div class="flex items-center gap-1">
                    <Link href="/admin/partners/{partner.id}/edit" class="rounded-lg px-3 py-1.5 text-sm font-semibold text-primary hover:bg-surface">Ubah</Link>
                    <DeleteButton
                        href="/admin/partners/{partner.id}"
                        confirmMessage={partner.programs_count > 0
                            ? `Hapus ${partner.name}? ${partner.programs_count} program yang memakai mitra ini akan kembali tanpa mitra penyelenggara.`
                            : `Hapus ${partner.name}?`}
                    />
                </div>
            </li>
        {/each}
    </ul>
{/if}
