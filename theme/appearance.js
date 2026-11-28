(() => {
    const form = document.getElementById('spec-ui-appearance');
    if (!form) return;

    const colors = form.querySelectorAll('input[type="color"]');
    const palette = getComputedStyle(document.documentElement);
    const preset = document.getElementById('spec-palette-preset');
    const palettePreview = document.getElementById('spec-palette-preview');

    const showColorValue = input => {
        input.parentElement.querySelector('output').textContent = input.value.toUpperCase();
    };

    for (const input of colors) {
        if (input.dataset.specDefault) {
            const value = palette.getPropertyValue(input.dataset.specDefault).trim();
            if (/^#[0-9a-f]{6}$/i.test(value)) input.value = value;
        }

        input.addEventListener('input', () => showColorValue(input));
        showColorValue(input);
    }

    if (preset && palettePreview) {
        const status = palettePreview.querySelector('[role="status"]');
        let timer;
        let request;

        const cancelPreview = () => {
            window.clearTimeout(timer);
            request?.abort();
        };

        const previewColors = () => {
            cancelPreview();
            request = new AbortController();
            const { signal } = request;

            timer = window.setTimeout(async () => {
                const body = new FormData(form);
                body.set('intent', 'preview-colors');
                try {
                    const response = await fetch(form.action, {
                        method: 'POST', body, signal, headers: { Accept: 'application/json' },
                    });
                    if (!response.ok) throw new Error('Preview failed');
                    const tokens = await response.json();
                    if (signal.aborted) return;

                    for (const [name, value] of Object.entries(tokens)) {
                        palettePreview.style.setProperty(name, value);
                    }
                    status.textContent = '';
                } catch {
                    if (!signal.aborted) status.textContent = 'Color preview unavailable. Try adjusting a color again.';
                }
            }, 150);
        };

        preset.disabled = false;
        preset.addEventListener('change', () => {
            const selected = preset.selectedOptions[0].dataset.colors;
            if (!selected) return;

            const values = JSON.parse(selected);
            for (const input of colors) {
                input.value = values[input.name];
                showColorValue(input);
            }
            previewColors();
        });
        form.addEventListener('input', event => {
            if (event.target.type !== 'color') return;
            preset.value = '';
            previewColors();
        });
        form.addEventListener('submit', cancelPreview);
    }

    const logo = document.getElementById('spec-logo');
    const preview = document.getElementById('spec-logo-preview');
    if (!logo || !preview) return;

    let previewUrl;
    logo.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);

        const file = logo.files[0];
        previewUrl = file && logo.accept.split(',').includes(file.type) ? URL.createObjectURL(file) : null;
        if (previewUrl) {
            preview.style.setProperty('--spec-mark', `url("${previewUrl}")`);
        } else {
            preview.style.removeProperty('--spec-mark');
        }
    });
})();
