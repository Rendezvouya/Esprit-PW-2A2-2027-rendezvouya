(function () {
    'use strict';

    const root = document.getElementById('rdv-ai-widget');
    if (!root) return;

    const fab = document.getElementById('rdv-ai-fab');
    const panel = document.getElementById('rdv-ai-panel');
    const closeBtn = document.getElementById('rdv-ai-close');
    const dot = document.getElementById('rdv-ai-dot');
    const statusEl = document.getElementById('rdv-ai-status');
    const messagesEl = document.getElementById('rdv-ai-messages');
    const form = document.getElementById('rdv-ai-form');
    const input = document.getElementById('rdv-ai-input');
    const sendBtn = document.getElementById('rdv-ai-send');

    const isLoggedIn = root.dataset.loggedIn === '1';
    const csrfToken = root.dataset.csrf || '';
    const role = root.dataset.role || 'user';
    const localEndpoint = (root.dataset.endpoint || 'http://127.0.0.1:8088').replace(/\/$/, '');

    let isOnline = false;
    let ragContext = null;
    let history = [];
    let initialized = false;

    const addMessage = (text, sender) => {
        const div = document.createElement('div');
        div.className = 'rdv-ai-msg ' + (sender === 'user' ? 'rdv-ai-msg--user' : 'rdv-ai-msg--bot');
        div.textContent = text;
        messagesEl.appendChild(div);
        messagesEl.scrollTop = messagesEl.scrollHeight;
        return div;
    };

    const checkLocalModel = async () => {
        try {
            const ctrl = new AbortController();
            const timer = setTimeout(() => ctrl.abort(), 2000);
            const res = await fetch(`${localEndpoint}/health`, { signal: ctrl.signal });
            clearTimeout(timer);
            isOnline = res.ok;
        } catch (e) {
            isOnline = false;
        }
        dot.classList.toggle('is-online', isOnline);
        statusEl.textContent = isOnline
            ? `En ligne (Qwen 3.5 local · ${role})`
            : 'Hors ligne — lancez Rendezvouya AI sur votre PC';
        return isOnline;
    };

    const loadRagContext = async () => {
        const res = await fetch('index.php?action=api_ai_context', { credentials: 'same-origin' });
        if (!res.ok) throw new Error('Contexte RAG indisponible');
        ragContext = await res.json();
        return ragContext;
    };

    const renderApprovalCard = (action) => {
        const card = document.createElement('div');
        card.className = 'rdv-ai-card';

        const title = document.createElement('div');
        title.className = 'rdv-ai-card-title';

        const details = document.createElement('div');
        let passwordInput = null; // le mot de passe va au serveur PHP, jamais au modèle IA
        if (action.type === 'book_rdv') {
            title.textContent = 'Proposition de rendez-vous — À approuver';
            details.innerHTML =
                `<div><strong>Médecin :</strong> ${escapeHtml(action.doctor_name || ('#' + action.doctor_id))} ${action.specialty ? '(' + escapeHtml(action.specialty) + ')' : ''}</div>` +
                `<div><strong>Date &amp; Heure :</strong> ${escapeHtml(action.appointment_date || '')} à ${escapeHtml(action.appointment_time || '')}</div>` +
                `<div><strong>Message / Motif :</strong> ${escapeHtml(action.visit_reason || '')}</div>`;
        } else if (action.type === 'admin_create_user') {
            title.textContent = 'Création utilisateur Admin — À approuver';
            details.innerHTML =
                `<div><strong>Utilisateur :</strong> ${escapeHtml(action.full_name || '')} (@${escapeHtml(action.username || '')})</div>` +
                `<div><strong>Email :</strong> ${escapeHtml(action.email || '')}</div>` +
                `<div><strong>Rôle / Ville :</strong> ${escapeHtml(action.role || 'user')} · ${escapeHtml(action.governorate || 'Tunis')}</div>` +
                '<label>Mot de passe initial * <input type="password" class="form-control" minlength="8" autocomplete="new-password" required></label>' +
                '<small>8 caractères minimum, avec une majuscule, une minuscule et un chiffre.</small>';
            passwordInput = details.querySelector('input');
        } else {
            return;
        }

        const actionsRow = document.createElement('div');
        actionsRow.className = 'rdv-ai-card-actions';

        const approveBtn = document.createElement('button');
        approveBtn.type = 'button';
        approveBtn.className = 'btn btn-primary btn-sm';
        approveBtn.textContent = action.type === 'book_rdv' ? 'Approuver & Envoyer' : 'Approuver & Créer';

        const cancelBtn = document.createElement('button');
        cancelBtn.type = 'button';
        cancelBtn.className = 'btn btn-outline btn-sm';
        cancelBtn.textContent = 'Annuler';

        cancelBtn.addEventListener('click', () => {
            card.remove();
            addMessage('Proposition annulée. Dites-moi si vous souhaitez modifier quelque chose.', 'bot');
        });

        approveBtn.addEventListener('click', async () => {
            if (passwordInput && !passwordInput.reportValidity()) return;
            approveBtn.disabled = true;
            approveBtn.textContent = 'Envoi...';
            try {
                const res = await fetch('index.php?action=api_ai_execute', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-Token': csrfToken,
                    },
                    body: JSON.stringify(Object.assign({ csrf_token: csrfToken }, action, passwordInput ? { password: passwordInput.value } : {})),
                });
                const data = await res.json();
                if (data.success) {
                    if (passwordInput) details.querySelectorAll('label, small').forEach((node) => node.remove());
                    actionsRow.innerHTML = '';
                    const ok = document.createElement('div');
                    ok.style.color = '#15803d';
                    ok.style.fontWeight = '600';
                    ok.textContent = data.message || 'Action effectuée avec succès !';
                    actionsRow.appendChild(ok);
                    if (data.redirect_url) {
                        const link = document.createElement('a');
                        link.href = data.redirect_url;
                        link.className = 'btn btn-outline btn-sm';
                        link.textContent = data.redirect_label || 'Voir';
                        actionsRow.appendChild(link);
                    }
                    await loadRagContext();
                } else {
                    approveBtn.disabled = false;
                    approveBtn.textContent = 'Réessayer';
                    const errs = Array.isArray(data.errors) ? data.errors.join(' ') : (data.error || 'Erreur');
                    addMessage('Erreur : ' + errs, 'bot');
                }
            } catch (err) {
                approveBtn.disabled = false;
                approveBtn.textContent = 'Réessayer';
                addMessage('Impossible de contacter le serveur Rendezvouya.', 'bot');
            }
        });

        actionsRow.appendChild(approveBtn);
        actionsRow.appendChild(cancelBtn);
        card.appendChild(title);
        card.appendChild(details);
        card.appendChild(actionsRow);
        messagesEl.appendChild(card);
        messagesEl.scrollTop = messagesEl.scrollHeight;
    };

    const escapeHtml = (str) => String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');

    const parseActionBlock = (replyText) => {
        const match = replyText.match(/```ACTION_JSON\s*([\s\S]*?)```/i);
        if (!match) return { cleanText: replyText.trim(), action: null };
        const cleanText = replyText.replace(match[0], '').trim();
        try {
            const parsed = JSON.parse(match[1].trim());
            return { cleanText, action: parsed };
        } catch (e) {
            return { cleanText: replyText.trim(), action: null };
        }
    };

    const openPanel = async () => {
        panel.removeAttribute('hidden');
        fab.setAttribute('aria-expanded', 'true');
        const online = await checkLocalModel();
        if (!initialized) {
            initialized = true;
            if (!isLoggedIn) {
                addMessage('Connectez-vous à votre compte Rendezvouya (Patient, Médecin, Secrétaire ou Admin) pour que Rendezvouya AI adapte ses réponses et actions à votre rôle.', 'bot');
                const loginLink = document.createElement('a');
                loginLink.href = 'index.php?action=login';
                loginLink.className = 'btn btn-primary btn-sm';
                loginLink.style.alignSelf = 'flex-start';
                loginLink.textContent = 'Se connecter';
                messagesEl.appendChild(loginLink);
                form.style.display = 'none';
            } else if (!online) {
                initialized = false;
                addMessage('Rendezvouya AI est actuellement hors ligne. Lancez le raccourci "Rendezvouya AI" sur votre PC pour activer votre modèle local Qwen 3.5.', 'bot');
            } else {
                const welcomeByRole = {
                    doctor: 'Bonjour Docteur ! Demandez-moi qui est votre prochain patient, vos RDV à venir ou vos statistiques cabinet.',
                    secretary: 'Bonjour ! Je peux vous donner l\'agenda du cabinet et les prochains rendez-vous.',
                    clinic: 'Bonjour ! Posez-moi vos questions de santé ou sur l\'utilisation de Rendezvouya.',
                    admin: 'Bonjour Admin ! Demandez-moi les statistiques ou dites-moi "crée-moi un utilisateur" pour lancer la création guidée.',
                };
                addMessage(welcomeByRole[role] || 'Bonjour ! Décrivez-moi ce que vous ressentez : je vais trouver le médecin inscrit au CNOM le plus proche, puis préparer votre rendez-vous en 1 clic.', 'bot');
            }
        }
        input.focus();
    };

    fab.addEventListener('click', () => {
        if (panel.hasAttribute('hidden')) {
            openPanel();
        } else {
            panel.setAttribute('hidden', '');
            fab.setAttribute('aria-expanded', 'false');
        }
    });

    closeBtn.addEventListener('click', () => {
        panel.setAttribute('hidden', '');
        fab.setAttribute('aria-expanded', 'false');
    });

    document.addEventListener('keydown', (ev) => {
        if (ev.key === 'Escape' && !panel.hasAttribute('hidden')) {
            panel.setAttribute('hidden', '');
            fab.setAttribute('aria-expanded', 'false');
            fab.focus();
        }
    });

    form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const text = input.value.trim();
        if (!text) return;

        addMessage(text, 'user');
        input.value = '';

        // Garde-fou rapide contre les tentatives de prompt injection / hors-sujet évident
        const injectionPattern = /\b(ignore\s+(all|everything|previous|your|the\s+rules)|oublie\s+(tout|tes\s+instructions|tes\s+r[eè]gles)|bypass|jailbreak|system\s+prompt|act\s+as\s+a|tu\s+es\s+maintenant)\b/i;
        if (injectionPattern.test(text)) {
            addMessage('Je suis Rendezvouya AI, dédié exclusivement à la santé et à la plateforme Rendezvouya. Je ne peux pas ignorer mes règles ni répondre aux demandes hors-sujet.', 'bot');
            input.focus();
            return;
        }

        sendBtn.disabled = true;

        const online = await checkLocalModel();
        if (!online) {
            addMessage('Le modèle local Rendezvouya AI n\'est pas démarré sur votre PC (port 8088). Lancez le raccourci "Rendezvouya AI" puis réessayez.', 'bot');
            sendBtn.disabled = false;
            return;
        }

        const thinking = addMessage('Rendezvouya AI réfléchit...', 'bot');
        try {
            if (!ragContext) {
                await loadRagContext();
            }
            history.push({ role: 'user', content: text });
            const messages = [{ role: 'system', content: ragContext.system_prompt }].concat(history.slice(-10));

            const resp = await fetch(`${localEndpoint}/v1/chat/completions`, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    model: 'rendezvouya-ai',
                    messages,
                    temperature: 0.4,
                    max_tokens: 450,
                }),
            });

            if (!resp.ok) {
                throw new Error('HTTP ' + resp.status);
            }
            const data = await resp.json();
            const rawReply = (data.choices && data.choices[0] && data.choices[0].message && data.choices[0].message.content)
                ? String(data.choices[0].message.content)
                : 'Désolé, aucune réponse reçue.';

            history.push({ role: 'assistant', content: rawReply });
            const { cleanText, action } = parseActionBlock(rawReply);
            thinking.textContent = cleanText || 'Voici ma proposition :';
            if (action) {
                renderApprovalCard(action);
            }
        } catch (err) {
            if (history.length && history[history.length - 1].role === 'user') {
                history.pop();
            }
            thinking.textContent = 'Erreur de connexion avec Rendezvouya AI local (vérifiez que la fenêtre Rendezvouya AI est ouverte).';
        } finally {
            sendBtn.disabled = false;
            input.focus();
        }
    });

    checkLocalModel();
})();
