document.querySelectorAll('[data-content-assistant]').forEach((panel) => {
    const target = document.getElementById(panel.dataset.target);
    const action = panel.querySelector('[data-assistant-action]');
    const submit = panel.querySelector('[data-assistant-submit]');
    const status = panel.querySelector('[data-assistant-status]');
    const result = panel.querySelector('[data-assistant-result]');
    const original = panel.querySelector('[data-assistant-original]');
    const suggestion = panel.querySelector('[data-assistant-suggestion]');
    const warnings = panel.querySelector('[data-assistant-warnings]');
    const endpoint = panel.dataset.endpoint;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    const showWarnings = (items) => {
        warnings.replaceChildren();

        if (!Array.isArray(items) || items.length === 0) {
            warnings.hidden = true;
            return;
        }

        const title = document.createElement('strong');
        title.textContent = 'Catatan:';
        const list = document.createElement('ul');
        items.forEach((item) => {
            const li = document.createElement('li');
            li.textContent = String(item);
            list.appendChild(li);
        });
        warnings.append(title, list);
        warnings.hidden = false;
    };

    if (!target || !submit || !endpoint) {
        return;
    }

    submit.addEventListener('click', async () => {
        const text = target.value.trim();
        if (text.length < 10) {
            status.textContent = 'Isi konten minimal 10 karakter sebelum meminta saran.';
            return;
        }

        submit.disabled = true;
        status.textContent = 'Membuat saran...';
        result.hidden = true;
        warnings.hidden = true;

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({
                    action: action.value,
                    text,
                }),
            });

            const data = await response.json();
            status.textContent = data.message || 'Saran selesai diproses.';
            showWarnings(data.warnings);

            if (!response.ok || data.success === false || !data.suggested_text) {
                result.hidden = true;
                return;
            }

            original.textContent = data.original_text || text;
            suggestion.value = data.suggested_text;
            result.hidden = false;

        } catch {
            status.textContent = 'Asisten konten sementara tidak tersedia.';
        } finally {
            submit.disabled = false;
        }
    });
});
