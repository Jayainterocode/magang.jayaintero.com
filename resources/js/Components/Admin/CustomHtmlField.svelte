<script>
    import Field from './Field.svelte';

    /** @type {{ value: ?string, error?: string, hint?: string, name?: string }} */
    let { value, error = '', hint = '', name = 'custom_html' } = $props();
</script>

<Field
    label="HTML custom (opsional)"
    id={name}
    {error}
    hint={hint || 'Untuk embed YouTube, Google Maps, Google Form, atau widget lain. Boleh berisi <iframe>, <style>, dan <script>. Ditampilkan apa adanya, jadi tempel hanya kode dari sumber tepercaya.'}
>
    <textarea
        id={name}
        {name}
        rows="8"
        spellcheck="false"
        class="field-input font-mono text-[13px]"
        placeholder={'<iframe src="https://www.youtube.com/embed/…" width="560" height="315" allowfullscreen></iframe>'}
        maxlength="100000"
        value={value ?? ''}
    ></textarea>
</Field>
