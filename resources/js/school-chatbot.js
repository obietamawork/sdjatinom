document.querySelectorAll('[data-school-chatbot]').forEach((widget) => {
    const toggle = widget.querySelector('[data-chatbot-toggle]');
    const close = widget.querySelector('[data-chatbot-close]');
    const panel = widget.querySelector('[data-chatbot-panel]');
    const form = widget.querySelector('[data-chatbot-form]');
    const input = widget.querySelector('[data-chatbot-input]');
    const messages = widget.querySelector('[data-chatbot-messages]');
    const endpoint = widget.dataset.endpoint;

    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content
        || form.querySelector('input[name="_token"]')?.value;

    const appendMessage = (text, type, sources = []) => {
        const message = document.createElement('div');
        message.className = `school-chatbot__message school-chatbot__message--${type}`;
        message.textContent = text;

        if (sources.length > 0) {
            const list = document.createElement('ul');
            list.className = 'school-chatbot__sources';

            sources.forEach((source) => {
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

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();

        const question = input.value.trim();
        if (question.length < 3) {
            return;
        }

        appendMessage(question, 'user');
        input.value = '';
        form.querySelector('button[type="submit"]').disabled = true;
        appendMessage('Sedang mencari sumber resmi...', 'bot');

        try {
            const response = await fetch(endpoint, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                },
                body: JSON.stringify({ question }),
            });

            const data = await response.json();
            messages.lastElementChild?.remove();
            appendMessage(data.answer || 'Jawaban belum tersedia.', 'bot', data.sources || []);
        } catch {
            messages.lastElementChild?.remove();
            appendMessage('Layanan chatbot sementara tidak tersedia. Silakan gunakan menu website atau halaman kontak.', 'bot');
        } finally {
            form.querySelector('button[type="submit"]').disabled = false;
        }
    });
});
