<script>
    /**
     * Collaborators first, then schools, universities and companies.
     * "compact" shows logo tiles only; "full" adds descriptions and website links.
     *
     * @type {{ partners: Array<{ id: number, name: string, type: string, type_label: string, description_html: ?string, logo_url: ?string, website_url: ?string }>, variant?: 'compact' | 'full' }}
     */
    let { partners, variant = 'full' } = $props();

    const collaborators = $derived(partners.filter((partner) => partner.type === 'collaborator'));
    const otherPartners = $derived(partners.filter((partner) => partner.type !== 'collaborator'));

    /** @param {string} name */
    function initials(name) {
        return name
            .replace(/^(CV|PT|SMK|SMA|SMKN|SMAN)\s+/i, '')
            .split(/\s+/)
            .slice(0, 2)
            .map((word) => word[0])
            .join('')
            .toUpperCase();
    }
</script>

{#snippet logo(partner)}
    {#if partner.logo_url}
        <img src={partner.logo_url} alt="Logo {partner.name}" width="160" height="80" class="h-16 w-full object-contain" loading="lazy" decoding="async" />
    {:else}
        <span class="flex size-16 items-center justify-center rounded-full bg-primary/10 text-lg font-black text-primary" aria-hidden="true">{initials(partner.name)}</span>
    {/if}
{/snippet}

{#snippet group(title, items)}
    {#if items.length > 0}
        <div>
            <h3 class="label-tag text-muted">{title}</h3>
            {#if variant === 'compact'}
                <ul class="mt-4 grid grid-cols-2 gap-4 sm:grid-cols-3 lg:grid-cols-4">
                    {#each items as partner (partner.id)}
                        <li class="flex flex-col items-center gap-3 rounded-card border border-line bg-white p-5 text-center">
                            {@render logo(partner)}
                            <p class="text-sm font-bold text-ink">{partner.name}</p>
                        </li>
                    {/each}
                </ul>
            {:else}
                <ul class="mt-4 grid gap-5 md:grid-cols-2">
                    {#each items as partner (partner.id)}
                        <li class="flex gap-5 rounded-card border border-line bg-white p-6">
                            <div class="flex w-24 shrink-0 items-start justify-center">{@render logo(partner)}</div>
                            <div class="min-w-0">
                                <p class="label-tag text-primary">{partner.type_label}</p>
                                <p class="mt-1 text-lg font-extrabold text-ink">{partner.name}</p>
                                {#if partner.description_html}
                                    <div class="rich-text mt-2 text-sm">{@html partner.description_html}</div>
                                {/if}
                                {#if partner.website_url}
                                    <a href={partner.website_url} target="_blank" rel="noopener" class="mt-3 inline-block text-sm font-bold text-primary hover:underline">Kunjungi website →</a>
                                {/if}
                            </div>
                        </li>
                    {/each}
                </ul>
            {/if}
        </div>
    {/if}
{/snippet}

<div class="space-y-10">
    {@render group('Berkolaborasi dengan', collaborators)}
    {@render group('Mitra pendidikan & industri', otherPartners)}
</div>
