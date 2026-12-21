/*
 * Czat z obiektem (skrzynka /wiadomosci i /manage/hotels/{id}/chat).
 * T90: dymki w stylu Nestly (zawijanie długich słów, godzina zamiast „Jan → Anna · data”),
 * separatory dni, licznik znaków, Enter = wyślij (Shift+Enter = nowa linia),
 * pole rośnie razem z treścią, szybkie odpowiedzi.
 */
(function () {
    const chatRoot = document.getElementById('hotel-chat');
    if (!chatRoot) {
        return;
    }

    const messagesEl = document.getElementById('chat-messages');
    const loadingEl = document.getElementById('chat-loading');
    const formEl = document.getElementById('chat-form');
    const errorEl = document.getElementById('chat-error');
    const submitBtn = document.getElementById('chat-submit');
    const textarea = formEl?.content;
    const counterEl = document.getElementById('chat-counter');
    const pollUrl = chatRoot.dataset.pollUrl;
    const storeUrl = chatRoot.dataset.storeUrl;
    const pollInterval = parseInt(chatRoot.dataset.pollInterval || '60000', 10);
    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    const maxLength = parseInt(textarea?.getAttribute('maxlength') || '2000', 10);

    let lastMessageId = 0;
    let lastDay = null;
    let isPolling = false;

    const months = ['stycznia', 'lutego', 'marca', 'kwietnia', 'maja', 'czerwca', 'lipca', 'sierpnia', 'września', 'października', 'listopada', 'grudnia'];

    function showError(message) {
        if (!errorEl) return;
        errorEl.textContent = message;
        errorEl.classList.remove('d-none');
        errorEl.hidden = false;
    }

    function clearError() {
        if (!errorEl) return;
        errorEl.classList.add('d-none');
        errorEl.hidden = true;
        errorEl.textContent = '';
    }

    // „21.12.2026 20:47” → { day: '2026-12-21', time: '20:47', label: 'Dziś' | '21 grudnia 2026' }
    function parseDate(value) {
        const match = /^(\d{2})\.(\d{2})\.(\d{4})\s+(\d{2}:\d{2})/.exec(value || '');
        if (!match) {
            return { day: value || '', time: value || '', label: value || '' };
        }
        const [, d, m, y, time] = match;
        const day = `${y}-${m}-${d}`;
        const today = new Date();
        const iso = (date) => date.toISOString().slice(0, 10);
        const yesterday = new Date(today.getTime() - 86400000);
        let label = `${parseInt(d, 10)} ${months[parseInt(m, 10) - 1]} ${y}`;
        if (day === iso(today)) label = 'Dziś';
        else if (day === iso(yesterday)) label = 'Wczoraj';
        return { day, time, label };
    }

    function emptyNote() {
        const note = document.createElement('div');
        note.className = 'chat-empty';
        note.innerHTML = '<strong>Brak wiadomości</strong><span>Napisz pierwszą wiadomość – gospodarz zwykle odpowiada w ciągu kilku godzin.</span>';
        return note;
    }

    function isNearBottom() {
        return messagesEl.scrollHeight - messagesEl.scrollTop - messagesEl.clientHeight < 120;
    }

    function renderMessages(messages, replace) {
        if (!messagesEl) return;

        const stickToBottom = replace || isNearBottom();

        if (replace) {
            messagesEl.innerHTML = '';
            lastDay = null;
        }
        loadingEl?.remove();

        if (messages.length === 0 && !messagesEl.querySelector('.bubble')) {
            if (!messagesEl.querySelector('.chat-empty')) messagesEl.appendChild(emptyNote());
            return;
        }
        messagesEl.querySelector('.chat-empty')?.remove();

        messages.forEach(function (message) {
            if ((message.id <= lastMessageId && !replace) || document.getElementById('chat-message-' + message.id)) {
                return;
            }

            const date = parseDate(message.created_at);
            if (date.day !== lastDay) {
                const separator = document.createElement('div');
                separator.className = 'chat-day';
                separator.textContent = date.label;
                messagesEl.appendChild(separator);
                lastDay = date.day;
            }

            const bubble = document.createElement('div');
            bubble.id = 'chat-message-' + message.id;
            bubble.className = 'bubble' + (message.is_mine ? ' me' : '');

            if (!message.is_mine && message.sender_name) {
                const author = document.createElement('span');
                author.className = 'bubble-author';
                author.textContent = message.sender_name;
                bubble.appendChild(author);
            }

            const body = document.createElement('p');
            body.textContent = message.content;
            bubble.appendChild(body);

            const meta = document.createElement('small');
            meta.textContent = date.time;
            meta.title = message.created_at;
            bubble.appendChild(meta);

            messagesEl.appendChild(bubble);

            if (message.id > lastMessageId) {
                lastMessageId = message.id;
            }
        });

        if (stickToBottom) {
            messagesEl.scrollTop = messagesEl.scrollHeight;
        }
    }

    async function fetchMessages(replace) {
        if (isPolling) return;
        isPolling = true;

        try {
            const url = new URL(pollUrl, window.location.origin);
            if (!replace && lastMessageId > 0) {
                url.searchParams.set('after_id', String(lastMessageId));
            }

            const response = await fetch(url.toString(), {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin',
            });

            if (!response.ok) {
                throw new Error('Nie udało się pobrać wiadomości. Odśwież stronę.');
            }

            const data = await response.json();
            renderMessages(data.messages || [], replace);
            clearError();
        } catch (error) {
            showError(error.message || 'Błąd pobierania wiadomości.');
        } finally {
            isPolling = false;
        }
    }

    function updateComposer() {
        if (!textarea) return;
        textarea.style.height = 'auto';
        textarea.style.height = Math.min(textarea.scrollHeight, 140) + 'px';

        const length = textarea.value.length;
        if (counterEl) {
            counterEl.textContent = `${length} / ${maxLength}`;
            counterEl.classList.toggle('near-limit', length > maxLength * 0.9);
        }
        if (submitBtn) {
            submitBtn.disabled = textarea.value.trim() === '' || length > maxLength;
        }
    }

    async function sendMessage(event) {
        event.preventDefault();
        clearError();

        const receiverId = formEl.receiver_id.value;
        const content = textarea.value.trim();

        if (!content) {
            showError('Wpisz treść wiadomości.');
            return;
        }
        if (content.length > maxLength) {
            showError(`Wiadomość może mieć najwyżej ${maxLength} znaków (teraz ${content.length}).`);
            return;
        }

        submitBtn.disabled = true;

        try {
            const response = await fetch(storeUrl, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                credentials: 'same-origin',
                body: JSON.stringify({ receiver_id: parseInt(receiverId, 10), content: content }),
            });

            if (!response.ok) {
                const payload = await response.json().catch(() => ({}));
                const firstError = payload.errors ? Object.values(payload.errors).flat()[0] : null;
                await fetchMessages(false);
                throw new Error(firstError || 'Nie udało się wysłać wiadomości.');
            }

            const data = await response.json();
            if (data.message) {
                renderMessages([data.message], false);
                messagesEl.scrollTop = messagesEl.scrollHeight;
            }

            textarea.value = '';
            clearError();
        } catch (error) {
            showError(error.message || 'Błąd wysyłania wiadomości.');
        } finally {
            updateComposer();
            textarea.focus();
        }
    }

    formEl.addEventListener('submit', sendMessage);

    textarea?.addEventListener('input', updateComposer);
    textarea?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
            event.preventDefault();
            if (!submitBtn.disabled) formEl.requestSubmit();
        }
    });

    document.querySelectorAll('[data-quick-reply]').forEach((button) => {
        button.addEventListener('click', () => {
            textarea.value = button.dataset.quickReply;
            updateComposer();
            textarea.focus();
        });
    });

    updateComposer();
    fetchMessages(true);
    setInterval(() => fetchMessages(false), pollInterval);
})();
