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
