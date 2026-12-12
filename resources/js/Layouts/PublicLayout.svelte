<script>
    import { Link, page } from '@inertiajs/svelte';
    import BrandMark from '../Components/BrandMark.svelte';

    let { children } = $props();

    let isMenuOpen = $state(false);

    const contact = $derived(page.props.contact);
    const layout = $derived(page.props.layout);

    // Menu from the admin "Navbar & Footer" screen, then CMS pages marked "Tampilkan di menu".
    const navigation = $derived([
        ...(layout?.nav_items ?? []),
        ...(page.props.menuPages ?? []).map((menuPage) => ({ label: menuPage.title, url: menuPage.href })),
    ]);

    const hasCta = $derived(Boolean(layout?.nav_cta_label && layout?.nav_cta_url));

    /** @param {string} url */
    function isExternal(url) {
        return /^https?:\/\//i.test(url);
    }

    /** @param {string} url */
    function isActive(url) {
        if (isExternal(url)) {
            return false;
        }

        const path = page.url.split('?')[0];

        return url === '/' ? path === '/' : path === url || path.startsWith(`${url}/`);
    }
</script>

{#snippet smartLink(url, className, label, onclick = undefined)}
    {#if isExternal(url)}
        <a href={url} class={className} target="_blank" rel="noopener" {onclick}>{label}</a>
    {:else}
        <Link href={url} class={className} aria-current={isActive(url) ? 'page' : undefined} {onclick}>{label}</Link>
    {/if}
{/snippet}

<div class="flex min-h-screen flex-col">
    <header class="sticky top-0 z-40 border-b border-line/70 bg-white/95 backdrop-blur">
        <div class="mx-auto flex h-16 max-w-6xl items-center justify-between px-4 sm:px-6">
            <Link href="/" aria-label="Beranda Magang Jaya Intero">
                <BrandMark />
            </Link>

            <nav class="hidden items-center gap-6 lg:flex xl:gap-8" aria-label="Navigasi utama">
                {#each navigation as item, index (`${index}-${item.url}`)}
                    {@render smartLink(item.url, `text-sm font-semibold whitespace-nowrap transition hover:text-primary ${isActive(item.url) ? 'text-primary' : 'text-ink'}`, item.label)}
                {/each}
                {#if hasCta}
                    {@render smartLink(layout.nav_cta_url, 'btn-primary py-2.5 whitespace-nowrap', layout.nav_cta_label)}
                {/if}
            </nav>

            <button
                type="button"
                class="inline-flex size-10 items-center justify-center rounded-lg text-primary lg:hidden"
                aria-expanded={isMenuOpen}
                aria-controls="mobile-menu"
                aria-label={isMenuOpen ? 'Tutup menu' : 'Buka menu'}
                onclick={() => (isMenuOpen = !isMenuOpen)}
            >
                <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    {#if isMenuOpen}
                        <path stroke-linecap="round" d="M6 6l12 12M18 6L6 18" />
                    {:else}
                        <path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16" />
                    {/if}
                </svg>
            </button>
        </div>

        {#if isMenuOpen}
            <nav id="mobile-menu" class="border-t border-line bg-white px-4 pb-4 lg:hidden" aria-label="Navigasi seluler">
                {#each navigation as item, index (`${index}-${item.url}`)}
                    {@render smartLink(item.url, `block py-3 text-base font-semibold ${isActive(item.url) ? 'text-primary' : 'text-ink'}`, item.label, () => (isMenuOpen = false))}
                {/each}
                {#if hasCta}
                    {@render smartLink(layout.nav_cta_url, 'btn-primary mt-2 w-full', layout.nav_cta_label, () => (isMenuOpen = false))}
                {/if}
            </nav>
        {/if}
    </header>

    <main class="flex-1">
        {@render children()}
    </main>

    <footer id="kontak" class="bg-primary text-white">
        <div class="mx-auto grid max-w-6xl gap-10 px-4 py-12 sm:px-6 md:grid-cols-[1.3fr_1fr_1.2fr]">
            <div>
                <BrandMark variant="lockup" />
                {#if layout?.footer_tagline}
                    <p class="mt-4 max-w-sm text-sm leading-relaxed text-white/80">{layout.footer_tagline}</p>
                {/if}

                {#if (layout?.affiliates ?? []).length > 0}
                    <div class="mt-8">
                        <p class="label-tag text-white/60">{layout.footer_affiliation_title || 'Berafiliasi dengan'}</p>
                        <ul class="mt-3 space-y-3">
                            {#each layout.affiliates as affiliate (affiliate.id)}
                                <li>
                                    <svelte:element
                                        this={affiliate.website_url ? 'a' : 'div'}
                                        href={affiliate.website_url ?? undefined}
                                        target={affiliate.website_url ? '_blank' : undefined}
                                        rel={affiliate.website_url ? 'noopener' : undefined}
                                        class="group inline-flex items-center gap-4"
                                    >
                                        <span class="flex h-16 w-32 shrink-0 items-center justify-center rounded-xl bg-white px-3 py-2 shadow-sm transition group-hover:-translate-y-0.5">
                                            <img
                                                src={affiliate.logo_url ?? '/images/logo-placeholder.svg'}
                                                alt="Logo {affiliate.name}"
                                                width="128"
                                                height="64"
                                                class="max-h-full max-w-full object-contain"
                                                loading="lazy"
                                                decoding="async"
                                            />
                                        </span>
                                        <span class="text-sm leading-snug font-extrabold text-white group-hover:underline">{affiliate.name}</span>
                                    </svelte:element>
                                </li>
                            {/each}
                        </ul>
                    </div>
                {/if}
            </div>

            {#if (layout?.footer_links ?? []).length > 0}
                <nav aria-label="Link footer">
                    <p class="label-tag text-white/60">Jelajahi</p>
                    <ul class="mt-4 space-y-2.5 text-sm">
                        {#each layout.footer_links as link, index (`${index}-${link.url}`)}
                            <li>{@render smartLink(link.url, 'font-semibold text-white/90 underline-offset-2 hover:text-white hover:underline', link.label)}</li>
                        {/each}
                    </ul>
                </nav>
            {/if}

            <ul class="grid gap-4 text-sm">
                <li class="flex items-start gap-3">
                    <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="5" /><circle cx="12" cy="12" r="4" /><circle cx="17.5" cy="6.5" r="0.8" fill="currentColor" /></svg>
                    <span><span class="label-tag block text-white/60">Instagram</span>{contact.instagram}</span>
                </li>
                <li class="flex items-start gap-3">
                    <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M4 20l1.3-3.9A8 8 0 1 1 8 19z" stroke-linejoin="round" /></svg>
                    <span>
                        <span class="label-tag block text-white/60">WhatsApp</span>
                        <a href={contact.whatsapp_link} class="underline-offset-2 hover:underline" target="_blank" rel="noopener">{contact.whatsapp}</a>
                    </span>
                </li>
                <li class="flex items-start gap-3">
                    <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><rect x="2.5" y="5" width="19" height="14" rx="4" /><path d="M10 9.5v5l4.5-2.5z" fill="currentColor" /></svg>
                    <span><span class="label-tag block text-white/60">YouTube</span>{contact.youtube}</span>
                </li>
                <li class="flex items-start gap-3">
                    <svg class="mt-0.5 size-5 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z" /><circle cx="12" cy="9.5" r="2.5" /></svg>
                    <span><span class="label-tag block text-white/60">Alamat</span>{contact.address}</span>
                </li>
            </ul>
        </div>

        <div class="border-t border-white/15">
            <p class="mx-auto max-w-6xl px-4 py-5 text-xs text-white/60 sm:px-6">
                © {new Date().getFullYear()} {layout?.footer_copyright || 'Jaya Intero. Semua hak dilindungi.'}
            </p>
        </div>
    </footer>
</div>
