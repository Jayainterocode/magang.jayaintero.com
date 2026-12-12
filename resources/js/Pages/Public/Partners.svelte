<script module>
    export { default as layout } from '../../Layouts/PublicLayout.svelte';
</script>

<script>
    import { Link } from '@inertiajs/svelte';
    import PageHero from '../../Components/Public/PageHero.svelte';
    import PartnerList from '../../Components/Public/PartnerList.svelte';

    let { partners } = $props();
</script>

<svelte:head>
    <title>Kolaborasi & Mitra · Magang Jaya Intero</title>
</svelte:head>

<PageHero label="#KolaborasiMitra" title="Kolaborasi & mitra" intro="Lembaga, sekolah, dan kampus yang bekerja sama dengan program magang Jaya Intero." />

<section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 md:py-16">
    {#if partners.length === 0}
        <p class="rounded-card border border-dashed border-line p-10 text-center text-muted">Belum ada mitra yang ditampilkan.</p>
    {:else}
        <PartnerList {partners} />
    {/if}

    <div class="mt-12 rounded-card bg-surface p-6 sm:p-8">
        <p class="font-bold text-primary">Sekolah atau kampus Anda ingin bermitra?</p>
        <p class="mt-1 text-sm text-muted">Hubungi kami lewat WhatsApp di bagian bawah halaman, atau lihat program yang sedang dibuka.</p>
        <Link href="/program" class="btn-primary mt-4">Lihat program magang</Link>
    </div>
</section>
