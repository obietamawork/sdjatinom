document.querySelectorAll('[data-content-assistant]').forEach((panel) => {
    const source = document.getElementById(panel.dataset.target);
    const buttons = panel.querySelectorAll('[data-assistant-submit]');
    const status = panel.querySelector('[data-assistant-status]');
    const result = panel.querySelector('[data-assistant-result]');
    const original = panel.querySelector('[data-assistant-original]');
    const suggestion = panel.querySelector('[data-assistant-suggestion]');
    const applyButton = panel.querySelector('[data-assistant-apply]');
    const warnings = panel.querySelector('[data-assistant-warnings]');
    const endpoint = panel.dataset.endpoint;
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

    let currentApplyTargetId = null;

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

    if (!source || buttons.length === 0 || !endpoint) {
        return;
    }

    buttons.forEach((button) => {
        button.addEventListener('click', async () => {
            const text = source.value.trim();
            if (text.length < 10) {
                status.textContent = 'Isi konten minimal 10 karakter sebelum meminta saran.';
                return;
            }

            currentApplyTargetId = button.dataset.applyTarget || null;
            applyButton.hidden = !currentApplyTargetId;

            buttons.forEach((b) => { b.disabled = true; });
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
                        action: button.dataset.assistantAction,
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
                buttons.forEach((b) => { b.disabled = false; });
            }
        });
    });

    applyButton?.addEventListener('click', () => {
        if (!currentApplyTargetId) {
            return;
        }

        const applyTarget = document.getElementById(currentApplyTargetId);
        if (!applyTarget) {
            return;
        }

        applyTarget.value = suggestion.value;
        applyTarget.dispatchEvent(new Event('input', { bubbles: true }));
        status.textContent = 'Saran diterapkan. Tinjau kembali sebelum menyimpan.';
    });
});
