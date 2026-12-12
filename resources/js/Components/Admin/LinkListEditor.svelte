<script>
    /**
     * Editable list of links submitted as name[0][label], name[0][url], …
     *
     * @type {{ name: string, links: Array<{ label: string, url: string }>, errors: Record<string, string>, max: number, labelPlaceholder?: string }}
     */
    let { name, links, errors, max, labelPlaceholder = 'Teks menu' } = $props();

    // A plain counter keys the rows: crypto.randomUUID() only exists on HTTPS,
    // so it breaks the editor on http:// sites such as the local Herd domain.
    let nextKey = 0;

    // The initial links seed the editable rows once; later prop changes are not merged in.
    let rows = $state(links.map((link) => ({ ...link, key: nextKey++ })));

    function add() {
        rows.push({ label: '', url: '/', key: nextKey++ });
    }

    /** @param {number} index */
    function remove(index) {
        rows.splice(index, 1);
    }

    /** @param {number} index @param {number} offset */
    function move(index, offset) {
        const target = index + offset;
        [rows[index], rows[target]] = [rows[target], rows[index]];
    }
</script>

<div class="space-y-3">
    {#each rows as row, index (row.key)}
        <div class="rounded-xl border border-line p-3">
            <div class="grid gap-3 sm:grid-cols-[1fr_1.4fr_auto] sm:items-start">
                <div>
                    <label for="{name}-{index}-label" class="sr-only">Teks link {index + 1}</label>
                    <input id="{name}-{index}-label" name="{name}[{index}][label]" bind:value={row.label} class="field-input" placeholder={labelPlaceholder} maxlength="60" required />
                    {#if errors[`${name}.${index}.label`]}<p class="field-error">{errors[`${name}.${index}.label`]}</p>{/if}
                </div>
                <div>
                    <label for="{name}-{index}-url" class="sr-only">Link {index + 1}</label>
                    <input id="{name}-{index}-url" name="{name}[{index}][url]" bind:value={row.url} class="field-input font-mono text-[13px]" placeholder="/program atau https://…" maxlength="255" required />
                    {#if errors[`${name}.${index}.url`]}<p class="field-error">{errors[`${name}.${index}.url`]}</p>{/if}
                </div>
                <div class="flex gap-1">
                    <button type="button" class="rounded-lg px-2 py-2 text-sm font-semibold text-ink hover:bg-surface disabled:opacity-30" disabled={index === 0} onclick={() => move(index, -1)} aria-label="Naikkan">↑</button>
                    <button type="button" class="rounded-lg px-2 py-2 text-sm font-semibold text-ink hover:bg-surface disabled:opacity-30" disabled={index === rows.length - 1} onclick={() => move(index, 1)} aria-label="Turunkan">↓</button>
                    <button type="button" class="rounded-lg px-2 py-2 text-sm font-semibold text-red-600 hover:bg-red-50" onclick={() => remove(index)}>Hapus</button>
                </div>
            </div>
        </div>
    {/each}

    {#if rows.length === 0}
        <p class="rounded-xl border border-dashed border-line p-4 text-center text-sm text-muted">Belum ada link.</p>
    {/if}

    {#if errors[name]}<p class="field-error">{errors[name]}</p>{/if}

    <button type="button" class="btn border border-line py-2 text-sm text-ink hover:border-primary disabled:opacity-40" disabled={rows.length >= max} onclick={add}>
        + Tambah link
    </button>
</div>
