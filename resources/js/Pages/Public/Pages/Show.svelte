<script module>
    export { default as layout } from '../../../Layouts/PublicLayout.svelte';
</script>

<script>
    import PageHero from '../../../Components/Public/PageHero.svelte';
    import CustomHtml from '../../../Components/Public/CustomHtml.svelte';

    let { page } = $props();
</script>

<svelte:head>
    <title>{page.title} · Magang Jaya Intero</title>
</svelte:head>

<PageHero label="#MagangJayaIntero" title={page.title} intro={page.intro} />

<section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 md:py-16">
    {#if page.body_html}
        <div class="rich-text">{@html page.body_html}</div>
    {/if}
    <CustomHtml html={page.custom_html} class={page.body_html ? 'mt-10' : ''} />
</section>
