/**
 * Rendezvouya — Vérificateur d'interactions médicamenteuses & simulateur CNAM
 * La matrice clinique reste côté serveur (MedicationController) : ce script envoie la
 * sélection à index.php?action=api_drug_interactions et affiche la réponse.
 */
document.addEventListener('DOMContentLoaded', () => {
    const panel = document.getElementById('drug-checker');
    if (!panel) return;

    const STORAGE_KEY = 'rdv_drug_checker';
    const max = Number(panel.dataset.max);
    const select = document.getElementById('dc_select');
    const chips = document.getElementById('dc_chips');
    const alcohol = document.getElementById('dc_alcohol');
    const results = document.getElementById('dc_results');
    const prices = document.getElementById('dc_prices');
    const cardButtons = document.querySelectorAll('.js-check-drug');
    const optionFor = (id) => select.querySelector(`option[value="${Number(id)}"]`);

    let selected = []; // [{ id: '21', price: '4.5' }]
    let lastRequest = 0;

    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };
    const nameOf = (id) => optionFor(id).textContent;
    const formatTnd = (value) => value.toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 }) + ' TND';

    // La sélection survit au filtrage de la liste (rechargement), dans cet onglet seulement
    const save = () => {
        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(selected));
        } catch (error) { /* stockage bloqué : le vérificateur marche sans */ }
    };
    const restore = () => {
        try {
            const stored = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '[]');
            return stored.filter((item) => optionFor(item.id)).slice(0, max);
        } catch (error) {
            return [];
        }
    };

    const showMessage = (text) => results.replaceChildren(el('p', 'muted', text));

    const checkInteractions = async () => {
        lastRequest += 1;
        const request = lastRequest;
        if (selected.length + (alcohol.checked ? 1 : 0) < 2) {
            showMessage(selected.length === 0 ? 'Aucun médicament sélectionné.' : 'Ajoutez un deuxième médicament pour lancer la vérification.');
            return;
        }
        const params = new URLSearchParams({ action: 'api_drug_interactions' });
        selected.forEach((item) => params.append('ids[]', item.id));
        if (alcohol.checked) params.set('alcohol', '1');

        // Ne jamais laisser l'ancien résultat affiché à côté d'une nouvelle sélection
        showMessage('Vérification en cours…');
        try {
            const response = await fetch('index.php?' + params);
            const data = await response.json();
            if (request !== lastRequest) return; // la sélection a changé entre-temps
            if (!data.success) {
                showMessage(data.errors[0]);
                return;
            }
            results.replaceChildren(...data.pairs.map((pair) => {
                const card = el('article', `drug-result drug-result--${pair.level}`);
                const head = el('div', 'badge-row');
                head.append(el('span', `badge ${pair.badge}`, pair.label), el('strong', '', pair.names));
                card.append(head);
                if (pair.title !== pair.label) card.append(el('p', 'drug-result-title', pair.title));
                card.append(el('p', 'muted', pair.advice));
                return card;
            }));
        } catch (error) {
            if (request === lastRequest) showMessage('Vérification impossible pour le moment. Demandez conseil à votre pharmacien.');
        }
    };

    const updateTotals = () => {
        const rate = Number(panel.querySelector('input[name="dc_regime"]:checked').dataset.rate) / 100;
        let total = 0;
        let refund = 0;
        selected.forEach((item) => {
            const price = Math.max(0, Number(item.price) || 0);
            total += price;
            // Un médicament non pris en charge reste entièrement à la charge du patient
            if (optionFor(item.id).dataset.cnam === '1') refund += price * rate;
        });
        document.getElementById('dc_total').textContent = formatTnd(total);
        document.getElementById('dc_refund').textContent = formatTnd(refund);
        document.getElementById('dc_rest').textContent = formatTnd(total - refund);
    };

    const renderPrices = () => {
        if (selected.length === 0) {
            prices.replaceChildren(el('p', 'muted', 'Ajoutez un médicament pour estimer votre reste à charge.'));
            return;
        }
        prices.replaceChildren(...selected.map((item) => {
            const covered = optionFor(item.id).dataset.cnam === '1';
            const row = el('label', 'drug-price');
            const name = el('span', '', nameOf(item.id));
            name.append(' ', el('span', `badge ${covered ? 'badge-success' : ''}`, covered ? 'CNAM' : 'Non remboursé'));
            const input = el('input');
            Object.assign(input, { type: 'number', min: '0', step: '0.001', value: item.price, placeholder: 'Prix en TND' });
            input.addEventListener('input', () => {
                item.price = input.value;
                save();
                updateTotals();
            });
            row.append(name, input);
            return row;
        }));
    };

    const render = () => {
        chips.replaceChildren(...selected.map((item) => {
            const chip = el('li', 'drug-chip', nameOf(item.id));
            const remove = el('button', '', '×');
            remove.type = 'button';
            remove.setAttribute('aria-label', `Retirer ${nameOf(item.id)}`);
            remove.addEventListener('click', () => {
                toggle(item.id);
                select.focus(); // le bouton disparaît : le focus clavier ne doit pas se perdre
            });
            chip.append(remove);
            return chip;
        }));

        const full = selected.length >= max;
        select.disabled = full;
        cardButtons.forEach((button) => {
            const isSelected = selected.some((item) => item.id === button.dataset.id);
            button.setAttribute('aria-pressed', String(isSelected));
            button.textContent = isSelected ? '✓ Sélectionné' : '+ Vérifier interaction';
            button.disabled = full && !isSelected;
        });
        renderPrices();
        updateTotals();
        checkInteractions();
        save();
    };

    const toggle = (id) => {
        if (selected.some((item) => item.id === id)) {
            selected = selected.filter((item) => item.id !== id);
        } else if (selected.length < max && optionFor(id)) {
            selected.push({ id, price: '' });
        }
        render();
    };

    select.addEventListener('change', () => {
        const id = select.value;
        select.value = '';
        if (id && !selected.some((item) => item.id === id)) toggle(id);
    });
    cardButtons.forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => toggle(button.dataset.id));
    });
    alcohol.addEventListener('change', checkInteractions);
    panel.querySelectorAll('input[name="dc_regime"]').forEach((radio) => radio.addEventListener('change', updateTotals));
    document.getElementById('dc_clear').addEventListener('click', () => {
        selected = [];
        alcohol.checked = false;
        render();
    });

    panel.hidden = false;
    selected = restore();
    render();
});
