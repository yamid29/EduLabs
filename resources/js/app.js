const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content ?? '';

async function readJsonResponse(response) {
    let data = {};

    try {
        data = await response.json();
    } catch {
        // Se conserva un mensaje local si el servidor no respondió JSON.
    }

    if (!response.ok) {
        const validationMessages = Object.values(data.errors ?? {}).flat();
        const error = new Error(validationMessages.length
            ? validationMessages.join(' ')
            : data.message ?? 'No fue posible completar la solicitud.');
        error.code = data.code ?? (response.status === 422 ? 'validation_error' : 'request_error');
        throw error;
    }

    return data;
}

async function postJson(url, payload) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': csrfToken,
        },
        body: JSON.stringify(payload),
    });

    return readJsonResponse(response);
}

const agentPresence = document.querySelector('#chat-agent-presence');

if (agentPresence) {
    let lastActivityAt = Date.now();

    function renderActiveConversations(conversations) {
        const container = document.querySelector('#agent-active-conversations');
        if (!container || !Array.isArray(conversations)) return;

        if (conversations.length === 0) {
            const empty = document.createElement('section');
            empty.className = 'rounded-xl border border-slate-200 bg-white p-8 text-center shadow-sm';
            const heading = document.createElement('h2');
            heading.className = 'font-semibold text-slate-900';
            heading.textContent = 'No hay conversaciones activas';
            const message = document.createElement('p');
            message.className = 'mt-2 text-sm text-slate-600';
            message.textContent = 'Las nuevas consultas aparecerán aquí.';
            empty.append(heading, message);
            container.replaceChildren(empty);

            return;
        }

        const list = document.createElement('div');
        list.className = 'space-y-3';

        for (const conversation of conversations) {
            const link = document.createElement('a');
            link.dataset.conversationId = String(conversation.id);
            link.href = conversation.url;
            link.className = 'block rounded-xl border border-slate-200 bg-white p-5 shadow-sm transition hover:border-indigo-300';
            const header = document.createElement('div');
            header.className = 'flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between';
            const subject = document.createElement('h2');
            subject.className = 'font-semibold text-slate-900';
            subject.textContent = conversation.subject;
            const time = document.createElement('time');
            time.className = 'text-xs text-slate-500';
            if (conversation.last_message_at) {
                time.dateTime = conversation.last_message_at;
                time.textContent = new Date(conversation.last_message_at).toLocaleString('es-CO', { timeZone: 'America/Bogota' });
            }
            header.append(subject, time);

            const details = document.createElement('p');
            details.className = 'mt-2 text-sm text-slate-600';
            const mode = conversation.handling_mode === 'agent'
                ? `Atención humana · ${conversation.agent_name ?? 'Agente'}`
                : 'Atención automática con Gemini';
            details.textContent = `${conversation.messages_count} mensajes · ${mode}`;
            link.append(header, details);
            list.append(link);
        }

        container.replaceChildren(list);
    }

    for (const eventName of ['click', 'keydown', 'pointerdown', 'touchstart', 'scroll']) {
        document.addEventListener(eventName, () => {
            lastActivityAt = Date.now();
        }, { passive: true });
    }

    const sendPresenceHeartbeat = async () => {
        if (Date.now() - lastActivityAt <= 120_000) {
            try {
                const response = await postJson(agentPresence.dataset.url, {});
                renderActiveConversations(response.conversations);
            } catch {
                // El siguiente latido volverá a sincronizar el listado.
            }
        }
    };

    sendPresenceHeartbeat();
    window.setInterval(sendPresenceHeartbeat, 20_000);
}

const createAssistant = document.querySelector('#ticket-assistant-create');

if (createAssistant) {
    let suggestions;
    const button = document.querySelector('#ticket-assistant-suggest');
    const panel = document.querySelector('#ticket-assistant-suggestions');
    const error = document.querySelector('#ticket-assistant-create-error');
    const status = document.querySelector('#ticket-assistant-create-status');
    const ticketForm = document.querySelector('#ticket-form');

    button.addEventListener('click', async () => {
        error.classList.add('hidden');
        panel.classList.add('hidden');

        const title = ticketForm.elements.namedItem('title')?.value ?? '';
        const description = ticketForm.elements.namedItem('description')?.value ?? '';

        if (!title.trim() || !description.trim()) {
            error.textContent = 'Completa el título y la descripción del ticket antes de pedir sugerencias.';
            error.classList.remove('hidden');
            status.textContent = 'Revisa los datos del formulario.';
            return;
        }

        status.textContent = 'Consultando Gemini…';
        button.disabled = true;

        try {
            const response = await postJson(createAssistant.dataset.endpoint, {
                title,
                description,
            });
            suggestions = response.result;
            document.querySelector('#ticket-assistant-category').textContent = suggestions.category;
            document.querySelector('#ticket-assistant-priority').textContent = suggestions.priority;
            document.querySelector('#ticket-assistant-title').textContent = suggestions.improved_title;
            document.querySelector('#ticket-assistant-description').textContent = suggestions.improved_description;
            panel.classList.remove('hidden');
            status.textContent = `Respuesta generada por ${response.provider} (${response.model}).`;
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
            status.textContent = exception.code === 'validation_error'
                ? 'Gemini no se consultó porque faltan datos válidos.'
                : 'Gemini no pudo completar la solicitud.';
        } finally {
            button.disabled = false;
        }
    });

    document.querySelector('#ticket-assistant-apply').addEventListener('click', () => {
        if (!suggestions) return;
        document.querySelector('#title').value = suggestions.improved_title;
        document.querySelector('#category').value = suggestions.category;
        document.querySelector('#priority').value = suggestions.priority;
        document.querySelector('#description').value = suggestions.improved_description;
        panel.classList.add('hidden');
    });

    document.querySelector('#ticket-assistant-ignore').addEventListener('click', () => panel.classList.add('hidden'));
}

const detailAssistant = document.querySelector('#ticket-assistant-detail');

if (detailAssistant) {
    const analysis = document.querySelector('#ticket-assistant-analysis');
    const error = document.querySelector('#ticket-assistant-detail-error');
    const answer = document.querySelector('#ticket-assistant-answer');
    const status = document.querySelector('#ticket-assistant-detail-status');

    fetch(detailAssistant.dataset.analysisUrl, { headers: { Accept: 'application/json' } })
        .then(readJsonResponse)
        .then((response) => {
            const result = response.result;
            const sentiment = document.createElement('p');
            const sentimentLabel = document.createElement('strong');
            sentimentLabel.textContent = 'Sentimiento estimado: ';
            sentiment.append(sentimentLabel, document.createTextNode(result.sentiment));
            const explanation = document.createElement('p');
            explanation.className = 'mt-1';
            explanation.textContent = `Tono recomendado: ${result.tone}`;
            const solution = document.createElement('p');
            solution.className = 'mt-3';
            const label = document.createElement('strong');
            label.textContent = 'Posible solución: ';
            solution.append(label, document.createTextNode(result.solution));
            analysis.replaceChildren(sentiment, explanation, solution);
            status.textContent = `Respuesta generada por ${response.provider} (${response.model}).`;
        })
        .catch((exception) => {
            error.textContent = exception.message;
            error.classList.remove('hidden');
            status.textContent = 'No se recibió una respuesta de Gemini.';
        });

    document.querySelector('#ticket-assistant-question-form').addEventListener('submit', async (event) => {
        event.preventDefault();
        error.classList.add('hidden');
        answer.classList.add('hidden');
        const button = document.querySelector('#ticket-assistant-ask');
        button.disabled = true;

        try {
            const response = await postJson(detailAssistant.dataset.questionUrl, {
                question: document.querySelector('#ticket-assistant-question').value,
            });
            answer.textContent = response.result.answer;
            answer.classList.remove('hidden');
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
        } finally {
            button.disabled = false;
        }
    });
}

function lastMessageId(list) {
    const messages = list.querySelectorAll('[data-message-id]');
    return messages.length ? Number(messages[messages.length - 1].dataset.messageId) : 0;
}

function appendChatMessage(list, message, ownType) {
    if (list.querySelector(`[data-message-id="${message.id}"]`)) return;

    const article = document.createElement('article');
    article.dataset.messageId = message.id;
    article.className = `max-w-[85%] rounded-xl px-4 py-3 text-sm ${message.sender_type === ownType ? 'ml-auto bg-indigo-600 text-white' : 'bg-slate-100 text-slate-800'}`;
    const sender = document.createElement('p');
    sender.className = `mb-1 text-xs font-semibold ${message.sender_type === ownType ? 'text-indigo-100' : 'text-slate-500'}`;
    sender.textContent = message.sender_name ?? 'Soporte';
    const body = document.createElement('p');
    body.className = 'whitespace-pre-wrap';
    body.textContent = message.body;
    const time = document.createElement('time');
    time.className = 'mt-2 block text-right text-[11px] opacity-70';
    time.dateTime = message.created_at;
    time.textContent = new Date(message.created_at).toLocaleTimeString('es-CO', { timeZone: 'America/Bogota', hour: '2-digit', minute: '2-digit' });
    article.append(sender, body, time);
    list.append(article);
    list.scrollTop = list.scrollHeight;
}

const userChat = document.querySelector('#chat-conversation');

if (userChat) {
    const list = document.querySelector('#chat-message-list');
    const form = document.querySelector('#chat-message-form');
    const input = document.querySelector('#chat-message');
    const error = document.querySelector('#chat-error');
    const status = document.querySelector('#chat-handling-status');
    let polling = false;
    let conversationClosed = userChat.dataset.status === 'closed';
    let pollingTimer;

    function updateUserChatStatus(mode, agentName) {
        status.textContent = mode === 'agent'
            ? `Atención humana · ${agentName ?? 'Agente'}`
            : 'Atención automática con Gemini';
    }

    function showConversationClosed() {
        conversationClosed = true;
        status.textContent = 'Conversación finalizada';
        document.querySelector('#chat-closed-notice')?.classList.remove('hidden');
        form?.remove();
        if (pollingTimer) window.clearInterval(pollingTimer);
    }

    async function refreshUserMessages() {
        if (polling || conversationClosed) return;
        polling = true;
        try {
            const url = new URL(userChat.dataset.pollUrl, window.location.origin);
            url.searchParams.set('after_id', lastMessageId(list));
            const response = await readJsonResponse(await fetch(url, { headers: { Accept: 'application/json' } }));
            response.messages.forEach((message) => appendChatMessage(list, message, 'user'));
            if (response.status === 'closed') {
                showConversationClosed();
            } else {
                updateUserChatStatus(response.handling_mode, response.agent_name);
            }
        } catch {
            // El siguiente ciclo vuelve a intentar la consulta periódica.
        } finally {
            polling = false;
        }
    }

    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (!input.value.trim()) return;
        error.classList.add('hidden');
        const button = document.querySelector('#chat-send-button');
        button.disabled = true;

        try {
            const response = await postJson(userChat.dataset.sendUrl, { message: input.value });
            response.messages.forEach((message) => appendChatMessage(list, message, 'user'));
            updateUserChatStatus(response.handling_mode);
            input.value = '';
            if (response.ai_error) {
                error.textContent = `Tu mensaje quedó guardado, pero la atención automática no está disponible: ${response.ai_error}`;
                error.classList.remove('hidden');
            }
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
        } finally {
            button.disabled = false;
            input.focus();
        }
    });

    list.scrollTop = list.scrollHeight;
    if (conversationClosed) {
        showConversationClosed();
    } else {
        pollingTimer = window.setInterval(refreshUserMessages, 3000);
    }
}

const agentChat = document.querySelector('#agent-chat-conversation');

if (agentChat) {
    const list = document.querySelector('#agent-chat-message-list');
    const error = document.querySelector('#agent-chat-error');
    const status = document.querySelector('#agent-chat-status');
    let polling = false;
    let conversationClosed = agentChat.dataset.status === 'closed';
    let pollingTimer;

    function showAgentConversationClosed() {
        conversationClosed = true;
        status.textContent = 'Conversación finalizada. El historial se conserva.';
        document.querySelector('#agent-chat-message-form')?.remove();
        document.querySelector('#agent-chat-close')?.remove();
        document.querySelector('#agent-take-over')?.remove();
        if (pollingTimer) window.clearInterval(pollingTimer);
    }

    async function refreshAgentMessages() {
        if (polling || conversationClosed) return;
        polling = true;
        try {
            const url = new URL(agentChat.dataset.pollUrl, window.location.origin);
            url.searchParams.set('after_id', lastMessageId(list));
            const response = await readJsonResponse(await fetch(url, { headers: { Accept: 'application/json' } }));
            response.messages.forEach((message) => appendChatMessage(list, message, 'agent'));
            if (response.status === 'closed') {
                showAgentConversationClosed();
            } else if (response.handling_mode === 'agent') {
                status.textContent = `Atención humana · ${response.agent_name}`;
                document.querySelector('#agent-take-over')?.remove();
            }
        } catch {
            // El siguiente ciclo vuelve a intentar la consulta periódica.
        } finally {
            polling = false;
        }
    }

    document.querySelector('#agent-take-over')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        error.classList.add('hidden');
        try {
            const response = await postJson(button.dataset.url, {});
            status.textContent = `Atención humana · ${response.agent_name}`;
            button.remove();
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
            button.disabled = false;
        }
    });

    document.querySelector('#agent-chat-close')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        if (!window.confirm('¿Deseas cerrar esta conversación? El historial se conservará.')) return;
        button.disabled = true;
        error.classList.add('hidden');

        try {
            await postJson(button.dataset.url, {});
            showAgentConversationClosed();
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
            button.disabled = false;
        }
    });

    document.querySelector('#agent-chat-message-form')?.addEventListener('submit', async (event) => {
        event.preventDefault();
        const input = document.querySelector('#agent-chat-message');
        if (!input.value.trim()) return;
        error.classList.add('hidden');
        const button = event.currentTarget.querySelector('[type="submit"]');
        button.disabled = true;
        try {
            const response = await postJson(agentChat.dataset.sendUrl, { message: input.value });
            appendChatMessage(list, response.message, 'agent');
            input.value = '';
            status.textContent = 'Atención humana';
            document.querySelector('#agent-take-over')?.remove();
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
        } finally {
            button.disabled = false;
        }
    });

    document.querySelector('#agent-chat-suggest')?.addEventListener('click', async (event) => {
        const button = event.currentTarget;
        button.disabled = true;
        error.classList.add('hidden');
        try {
            const response = await postJson(agentChat.dataset.suggestionUrl, {});
            document.querySelector('#agent-chat-message').value = response.suggestion;
            document.querySelector('#agent-chat-suggestion-note').classList.remove('hidden');
        } catch (exception) {
            error.textContent = exception.message;
            error.classList.remove('hidden');
        } finally {
            button.disabled = false;
        }
    });

    list.scrollTop = list.scrollHeight;
    if (conversationClosed) {
        showAgentConversationClosed();
    } else {
        pollingTimer = window.setInterval(refreshAgentMessages, 3000);
    }
}
