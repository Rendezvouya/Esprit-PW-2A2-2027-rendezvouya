/**
 * Rendezvouya — Secrétaire IA : copilote (POST JSON + X-CSRF-Token) et fenêtre « Rappel IA »
 * Le texte reçu est toujours posé avec textContent : un nom ou un motif ne peut pas injecter de HTML.
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('sai-form');
    if (!form) return;

    const log = document.getElementById('sai-log');
    const input = form.elements.question;
    const buttons = [form.querySelector('[type=submit]'), ...document.querySelectorAll('[data-sai-prompt]')];

    const make = (tag, className, text = '') => {
        const node = document.createElement(tag);
        node.className = className;
        node.textContent = text;
        return node;
    };

    // ------------------------------------------------------------------
    // 1. RAPPEL IA
    // ------------------------------------------------------------------
    const dialog = document.getElementById('sai-reminder');
    const text = document.getElementById('sai-reminder-text');
    const status = document.getElementById('sai-reminder-status');
    const channels = Array.from(dialog.querySelectorAll('[name=sai_channel]'));
    let messages = {};

    const showChannel = () => {
        text.value = messages[channels.find((channel) => channel.checked).value];
        status.textContent = '';
    };

    const openReminder = (patient, data) => {
        messages = data;
        document.getElementById('sai-reminder-patient').textContent = patient;
        showChannel();
        dialog.showModal();
    };

    document.querySelectorAll('[data-sai-reminder]').forEach((button) => {
        button.addEventListener('click', () => openReminder(button.dataset.patient, JSON.parse(button.dataset.saiReminder)));
    });
    channels.forEach((channel) => channel.addEventListener('change', showChannel));
    text.addEventListener('input', () => { status.textContent = ''; });
    document.getElementById('sai-reminder-close').addEventListener('click', () => dialog.close());

    document.getElementById('sai-reminder-copy').addEventListener('click', async () => {
        let copied = true;
        try {
            await navigator.clipboard.writeText(text.value);
        } catch (error) {
            // Site ouvert en http:// sur le réseau local : le navigateur bloque navigator.clipboard
            text.select();
            copied = document.execCommand('copy');
        }
        status.textContent = copied ? 'Message copié.' : 'Copie impossible : sélectionnez le texte, puis Ctrl+C.';
    });

    // ------------------------------------------------------------------
    // 2. COPILOTE
    // ------------------------------------------------------------------
    const addMessage = (content, modifier = '') => {
        const message = make('div', `sai-msg ${modifier}`, content);
        log.append(message);
        return message;
    };

    const renderItem = (item) => {
        const row = make('li', `sai-item ${item.priority === 0 ? 'sai-item--urgent' : ''}`);
        const top = make('div', 'sai-item-top');
        const patient = make('strong', '');
        patient.append(make('bdi', '', item.patient));
        top.append(patient, make('span', '', item.when));

        const tags = make('div', 'sai-tags');
        tags.append(...item.tags.map((tag) => make('span', `sai-tag ${tag === 'Urgent' ? 'sai-tag--urgent' : ''}`, tag)));

        const reason = make('p', '', item.reason);
        reason.dir = 'auto';
        row.append(top, tags, reason);
        if (item.advice) row.append(make('p', 'sai-advice', item.advice));

        const button = make('button', 'btn btn-outline btn-sm', 'Rappel IA');
        button.type = 'button';
        button.setAttribute('aria-haspopup', 'dialog');
        button.setAttribute('aria-label', `Rappel IA pour ${item.patient}, ${item.reference}`);
        button.addEventListener('click', () => openReminder(item.patient, item.messages));
        row.append(button);
        return row;
    };

    const renderReply = (reply) => {
        const message = addMessage(reply.answer);
        if (reply.actions.length > 0) {
            const list = make('ol', 'sai-actions');
            list.append(...reply.actions.map((action) => make('li', '', action)));
            message.append(list);
        }
        if (reply.items.length > 0) {
            const list = make('ul', 'sai-list');
            list.append(...reply.items.map(renderItem));
            message.append(list);
        }
        if (reply.more > 0) message.append(make('p', 'sai-more', `Et ${reply.more} de plus : consultez la file des rendez-vous.`));
        if (reply.tip) message.append(make('p', 'sai-tip', `Conseil Gemini : ${reply.tip}`));
    };

    const ask = async (question) => {
        const mine = addMessage(question, 'sai-msg--user');
        const waiting = addMessage('Je consulte l\'agenda…');
        log.scrollTop = log.scrollHeight;
        buttons.forEach((button) => { button.disabled = true; });
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': form.elements.csrf_token.value },
                body: JSON.stringify({ question }),
            });
            const reply = await response.json();
            if (reply.success) {
                renderReply(reply);
            } else {
                addMessage(reply.error || reply.errors.join(' '), 'sai-msg--error');
            }
        } catch (error) {
            addMessage('Réponse impossible. Vérifiez votre connexion, puis réessayez.', 'sai-msg--error');
        }
        waiting.remove();
        buttons.forEach((button) => { button.disabled = false; });
        // La question en haut : une longue réponse se lit depuis le début
        log.scrollTop = mine.offsetTop - log.offsetTop - 8;
    };

    form.addEventListener('submit', (event) => {
        // validation.js passe avant et bloque une question trop courte
        if (event.defaultPrevented) return;
        event.preventDefault();
        if (buttons[0].disabled) return; // Entrée pendant l'attente d'une réponse
        const question = input.value.trim();
        form.reset(); // vide le champ sans le marquer comme invalide
        ask(question);
    });
    document.querySelectorAll('[data-sai-prompt]').forEach((button) => {
        button.addEventListener('click', () => ask(button.dataset.saiPrompt));
    });
});
