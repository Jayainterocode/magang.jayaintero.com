<script module>
    export { default as layout } from '../../Layouts/PublicLayout.svelte';
</script>

<script>
    import { Link } from '@inertiajs/svelte';
    import PageHero from '../../Components/Public/PageHero.svelte';
    import CustomHtml from '../../Components/Public/CustomHtml.svelte';
    import PartnerList from '../../Components/Public/PartnerList.svelte';

    let { page, partners } = $props();
</script>

<svelte:head>
    <title>{page.title} · Magang Jaya Intero</title>
</svelte:head>

<PageHero label="#TentangMagang" title={page.title} intro={page.intro} />

<section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 md:py-16">
    <div class="rich-text">{@html page.body_html}</div>
    <CustomHtml html={page.custom_html} class="mt-10" />
    <Link href="/program" class="btn-primary mt-12">Lihat program magang</Link>
</section>

{#if partners.length > 0}
    <section class="bg-surface">
        <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 md:py-16">
            <h2 class="text-2xl font-extrabold text-primary uppercase sm:text-3xl">Kolaborasi & mitra</h2>
            <div class="mt-8">
                <PartnerList {partners} />
            </div>
        </div>
    </section>
{/if}
