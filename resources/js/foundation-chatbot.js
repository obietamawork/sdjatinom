document.querySelectorAll('[data-foundation-chatbot]').forEach((widget) => {
    const endpoint = widget.dataset.endpoint;
    const messages = widget.querySelector('[data-foundation-messages]');
    const actions = widget.querySelector('[data-foundation-actions]');
    const redirect = widget.querySelector('[data-foundation-redirect]');
    const form = widget.querySelector('[data-foundation-form]');
    const input = widget.querySelector('[data-foundation-input]');
    const submit = form?.querySelector('button[type="submit"]');
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || form?.querySelector('input[name="_token"]')?.value;

    const appendMessage = (text, role) => {
        const message = document.createElement('div');
        message.className = `foundation-chatbot__message foundation-chatbot__message--${role}`;
        message.textContent = text;
        messages.appendChild(message);
        messages.scrollTop = messages.scrollHeight;
    };

    const renderActions = (items = []) => {
        actions.replaceChildren();

        items.forEach((item) => {
            if (typeof item?.action !== 'string' || typeof item?.label !== 'string') {
                return;
            }

            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.foundationAction = item.action;
            button.textContent = item.label;
            actions.appendChild(button);
        });
    };

    const renderRedirect = (url, label) => {
        redirect.replaceChildren();
        redirect.hidden = true;

        if (typeof url !== 'string' || typeof label !== 'string' || url.length === 0) {
            return;
        }

        const link = document.createElement('a');
        link.className = 'btn-public-primary';
        link.href = url;
        link.textContent = label;
        redirect.appendChild(link);
        redirect.hidden = false;
    };

    const request = async (payload, userLabel) => {
        appendMessage(userLabel, 'user');
        widget.setAttribute('aria-busy', 'true');
        submit.disabled = true;
        actions.querySelectorAll('button').forEach((button) => { button.disabled = true; });
        appendMessage('Sedang menyiapkan jawaban...', 'assistant');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify(payload),
            });
            const data = await response.json();
            messages.lastElementChild?.remove();

            if (!response.ok) {
                const validationMessage = data.message || Object.values(data.errors || {})[0]?.[0];
                throw new Error(validationMessage || 'Permintaan tidak dapat diproses.');
            }

            appendMessage(data.answer || 'Jawaban belum tersedia.', 'assistant');
            renderActions(data.suggested_actions || []);
            renderRedirect(data.redirect_url, data.redirect_label);
        } catch (error) {
            messages.lastElementChild?.remove();
            appendMessage(error.message || 'Asisten sementara tidak tersedia. Gunakan formulir standar.', 'assistant');
        } finally {
            widget.removeAttribute('aria-busy');
            submit.disabled = false;
            actions.querySelectorAll('button').forEach((button) => { button.disabled = false; });
        }
    };

    actions?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-foundation-action]');
        if (!button || button.disabled) {
            return;
        }

        request({ action: button.dataset.foundationAction }, button.textContent.trim());
    });

    form?.addEventListener('submit', (event) => {
        event.preventDefault();
        const message = input.value.trim();
        if (message.length < 3) {
            input.reportValidity();
            return;
        }

        input.value = '';
        request({ message }, message);
    });
});
