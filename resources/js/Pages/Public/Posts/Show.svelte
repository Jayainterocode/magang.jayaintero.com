<script module>
    export { default as layout } from '../../../Layouts/PublicLayout.svelte';
</script>

<script>
    import { Link } from '@inertiajs/svelte';
    import CustomHtml from '../../../Components/Public/CustomHtml.svelte';

    let { post } = $props();
</script>

<svelte:head>
    <title>{post.title} · Magang Jaya Intero</title>
</svelte:head>

<article class="mx-auto max-w-3xl px-4 py-12 sm:px-6 md:py-16">
    <Link href="/artikel" class="text-sm font-semibold text-primary hover:underline">← Semua artikel</Link>
    <p class="label-tag mt-8 text-primary">{post.category} · <span class="text-muted">{post.published_at}</span></p>
    <h1 class="mt-3 text-3xl leading-tight font-black text-primary sm:text-4xl">{post.title}</h1>
    <p class="mt-4 text-lg leading-relaxed text-muted">{post.excerpt}</p>
    {#if post.author}
        <p class="mt-4 text-sm text-muted">
            Ditulis oleh <span class="font-bold text-ink">{post.author.name}</span> · {post.author.role_label}
        </p>
    {/if}

    {#if post.cover_image_url}
        <img src={post.cover_image_url} alt={post.cover_image_alt ?? ''} width="1200" height="675" class="mt-8 aspect-[16/9] w-full rounded-card object-cover" fetchpriority="high" />
    {/if}

    <div class="rich-text mt-10">{@html post.body_html}</div>
    <CustomHtml html={post.custom_html} class="mt-10" />
</article>
