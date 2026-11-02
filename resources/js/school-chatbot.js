document.querySelectorAll('[data-school-chatbot]').forEach((widget) => {
    const toggle = widget.querySelector('[data-chatbot-toggle]');
    const close = widget.querySelector('[data-chatbot-close]');
    const panel = widget.querySelector('[data-chatbot-panel]');
    const form = widget.querySelector('[data-chatbot-form]');
    const input = widget.querySelector('[data-chatbot-input]');
    const inputLabel = widget.querySelector('[data-chatbot-input-label]');
    const fileField = widget.querySelector('[data-chatbot-file-field]');
    const fileInput = widget.querySelector('[data-chatbot-file]');
    const fileLabel = widget.querySelector('[data-chatbot-file-label]');
    const messages = widget.querySelector('[data-chatbot-messages]');
    const actions = widget.querySelector('[data-chatbot-actions]');
    const redirect = widget.querySelector('[data-chatbot-redirect]');
    const modeLabel = widget.querySelector('[data-chatbot-mode-label]');
    const toolButtons = [...widget.querySelectorAll('[data-chatbot-tool]')];
    const submit = form?.querySelector('button[type="submit"]');
    const submitLabel = submit?.querySelector('span');
    const informationTool = 'school_information';
    let activeTool = informationTool;
    let activeInputType = 'text';
    let activeInputName = null;
    let busy = false;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || form?.querySelector('input[name="_token"]')?.value;

    const toolConfig = (tool) => {
        const button = toolButtons.find((item) => item.dataset.chatbotTool === tool);

        if (!button) {
            return null;
        }

        return {
            tool,
            button,
            endpoint: button.dataset.endpoint,
            startAction: button.dataset.startAction,
            label: button.dataset.label || button.textContent.trim(),
            placeholder: button.dataset.placeholder || 'Tulis jawaban...',
        };
    };

    const appendMessage = (text, type, sources = []) => {
        const message = document.createElement('div');
        message.className = `school-chatbot__message school-chatbot__message--${type}`;
        message.textContent = text;

        if (sources.length > 0) {
            const list = document.createElement('ul');
            list.className = 'school-chatbot__sources';

            sources.forEach((source) => {
                if (typeof source?.url !== 'string' || typeof source?.title !== 'string') {
                    return;
                }

                const item = document.createElement('li');
                const link = document.createElement('a');
                link.href = source.url;
                link.textContent = source.title;
                item.appendChild(link);
                list.appendChild(item);
            });

            message.appendChild(list);
        }

        messages.appendChild(message);
        messages.scrollTop = messages.scrollHeight;

        return message;
    };

    const renderActions = (items = []) => {
        actions.replaceChildren();

        items.forEach((item) => {
            if (typeof item?.action !== 'string' || typeof item?.label !== 'string') {
                return;
            }

            const button = document.createElement('button');
            button.type = 'button';
            button.dataset.chatbotAction = item.action;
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

    const renderInput = (type = 'text', name = null, accept = null) => {
        activeInputType = type === 'file' ? 'file' : 'text';
        activeInputName = typeof name === 'string' ? name : null;
        const fileMode = activeInputType === 'file';

        input.hidden = fileMode;
        input.required = !fileMode;
        fileField.hidden = !fileMode;
        fileInput.required = fileMode;
        fileInput.value = '';
        fileInput.accept = fileMode && typeof accept === 'string' ? accept : '';
        fileLabel.textContent = fileMode
            ? (activeInputName === 'family_card' ? 'Kartu Keluarga' : 'Akta Kelahiran')
            : 'Dokumen PPDB';
        submitLabel.textContent = fileMode ? 'Unggah' : 'Kirim';
    };

    const setBusy = (state) => {
        busy = state;
        widget.toggleAttribute('aria-busy', state);
        submit.disabled = state;
        input.disabled = state;
        fileInput.disabled = state;
        toolButtons.forEach((button) => { button.disabled = state; });
        actions.querySelectorAll('button').forEach((button) => { button.disabled = state; });
    };

    const activateTool = (tool) => {
        const config = toolConfig(tool);
        if (!config) {
            return null;
        }

        activeTool = tool;
        toolButtons.forEach((button) => {
            const active = button.dataset.chatbotTool === tool;
            button.classList.toggle('is-active', active);
            button.setAttribute('aria-pressed', active ? 'true' : 'false');
        });
        modeLabel.textContent = config.label;
        input.placeholder = config.placeholder;
        input.minLength = tool === informationTool ? 3 : 1;
        input.maxLength = tool === informationTool ? 1000 : 500;
        inputLabel.textContent = tool === informationTool ? 'Pertanyaan informasi sekolah' : `Jawaban untuk ${config.label}`;
        renderActions();
        renderRedirect();
        renderInput();

        return config;
    };

    const validationMessage = (data) => data.message
        || Object.values(data.errors || {})[0]?.[0]
        || 'Permintaan tidak dapat diproses.';

    const request = async (payload, userText = null) => {
        const config = toolConfig(activeTool);
        if (!config?.endpoint || busy) {
            return;
        }
        let nextWorkflow = null;

        if (userText) {
            appendMessage(userText, 'user');
        }

        setBusy(true);
        const pending = appendMessage(
            activeTool === informationTool ? 'Sedang mencari sumber resmi...' : 'Sedang memproses melalui server...',
            'bot',
        );

        try {
            const isFormData = payload instanceof FormData;
            const headers = {
                'Accept': 'application/json',
                'X-CSRF-TOKEN': csrfToken,
            };
            if (!isFormData) {
                headers['Content-Type'] = 'application/json';
            }

            const response = await fetch(config.endpoint, {
                method: 'POST',
                headers,
                body: isFormData ? payload : JSON.stringify(payload),
            });
            if (response.status === 429) {
                throw new Error('Terlalu banyak pesan dalam waktu singkat. Tunggu sekitar satu menit, lalu coba lagi.');
            }

            const data = await response.json();
            pending.remove();

            if (!response.ok) {
                throw new Error(validationMessage(data));
            }

            appendMessage(data.answer || 'Jawaban belum tersedia.', 'bot', data.sources || []);
            renderActions(data.suggested_actions || []);
            renderRedirect(data.redirect_url, data.redirect_label);
            renderInput(data.input_type, data.input_name, data.input_accept);

            if (typeof data.workflow?.tool === 'string' && typeof data.workflow?.action === 'string') {
                const workflow = activateTool(data.workflow.tool);
                if (workflow) {
                    nextWorkflow = data.workflow;
                }
            }
        } catch (error) {
            pending.remove();
            appendMessage(error.message || 'Layanan chatbot sementara tidak tersedia.', 'bot');
        } finally {
            setBusy(false);
            input.focus();
        }

        if (nextWorkflow) {
            await request({ action: nextWorkflow.action });
        }
    };

    const startTool = async (tool, label) => {
        const config = activateTool(tool);
        if (!config) {
            return;
        }

        if (tool === informationTool) {
            appendMessage('Silakan tulis pertanyaan tentang informasi sekolah.', 'bot');
            input.focus();
            return;
        }

        if (config.startAction) {
            await request({ action: config.startAction }, label);
        }
    };

    const setOpen = (open) => {
        panel.hidden = !open;
        widget.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        if (open) {
            input.focus();
        }
    };

    toggle?.addEventListener('click', () => setOpen(panel.hidden));
    close?.addEventListener('click', () => setOpen(false));

    toolButtons.forEach((button) => {
        button.setAttribute('aria-pressed', 'false');
        button.addEventListener('click', () => {
            if (!button.disabled) {
                startTool(button.dataset.chatbotTool, button.dataset.label || button.textContent.trim());
            }
        });
    });

    actions?.addEventListener('click', (event) => {
        const button = event.target.closest('[data-chatbot-action]');
        if (!button || button.disabled) {
            return;
        }

        request({ action: button.dataset.chatbotAction }, button.textContent.trim());
    });

    form?.addEventListener('submit', (event) => {
        event.preventDefault();

        if (activeInputType === 'file') {
            const document = fileInput.files?.[0];
            if (!document || !activeInputName) {
                fileInput.reportValidity();
                return;
            }

            const payload = new FormData();
            payload.append('document', document);
            payload.append('document_type', activeInputName);
            request(payload, `Unggah ${fileLabel.textContent}`);
            return;
        }

        const message = input.value.trim();

        if (message.length < input.minLength) {
            input.reportValidity();
            return;
        }

        input.value = '';
        request(activeTool === informationTool ? { question: message } : { message }, message);
    });

    activateTool(informationTool);
});
