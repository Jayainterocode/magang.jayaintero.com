<script>
    /**
     * Admin-written HTML embeds (YouTube, Google Maps, forms, widgets).
     * Setting innerHTML never runs <script> tags, so each one is recreated to let
     * embed loaders such as Instagram or Tally work.
     *
     * @type {{ html: ?string, class?: string }}
     */
    let { html, class: className = '' } = $props();

    /** @type {HTMLDivElement | undefined} */
    let container = $state();

    $effect(() => {
        if (!container) {
            return;
        }

        container.innerHTML = html ?? '';

        for (const original of container.querySelectorAll('script')) {
            const script = document.createElement('script');

            for (const { name, value } of original.attributes) {
                script.setAttribute(name, value);
            }

            script.textContent = original.textContent;
            original.replaceWith(script);
        }
    });
</script>

{#if html}
    <div bind:this={container} class="custom-html [&_iframe]:max-w-full {className}"></div>
{/if}
