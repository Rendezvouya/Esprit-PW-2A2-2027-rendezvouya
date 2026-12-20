/**
 * Rendezvouya — Comparateur de médecins (3 au maximum)
 * La sélection reste dans l'onglet (sessionStorage) : on peut comparer des médecins de pages différentes.
 */
document.addEventListener('DOMContentLoaded', () => {
    const bar = document.getElementById('compare-bar');
    const dialog = document.getElementById('compare-dialog');
    if (!bar || !dialog) return;

    const MAX = 3;
    const STORAGE_KEY = 'rdv_compare';
    const list = document.getElementById('compare-list');
    const status = document.getElementById('compare-status');
    const openButton = document.getElementById('compare-open');
    const buttons = Array.from(document.querySelectorAll('.js-compare'));
    let doctors = [];

    const el = (tag, className, text) => {
        const node = document.createElement(tag);
        if (className) node.className = className;
        if (text !== undefined) node.textContent = text;
        return node;
    };

    // Lignes du tableau : [libellé, contenu de la cellule pour un médecin]
    const ROWS = [
        ['Tarif CNOM', (doc) => el('strong', 'mono', `${doc.fee} (${doc.feeCode})`)],
        ['CNAM', (doc) => el('span', '', doc.cnam)],
        ['Téléconsultation', (doc) => el('span', `badge ${doc.tele ? 'badge-success' : ''}`, doc.tele ? 'Oui' : 'Non')],
        ['Note vérifiée', (doc) => (doc.rating
            ? el('span', 'rating', `★ ${doc.rating} (${doc.ratingCount})`)
            : el('span', 'muted', 'Pas encore d\'avis'))],
        ['Gouvernorat', (doc) => el('span', '', doc.governorate)],
        ['Rendez-vous', (doc) => {
            const link = el('a', 'btn btn-primary btn-sm', 'Prendre RDV');
            link.href = `index.php?action=doctor_profile&id=${Number(doc.id)}#reserver`;
            link.setAttribute('aria-label', `Prendre RDV avec ${doc.name}`);
            return link;
        }],
    ];

    const render = () => {
        const full = doctors.length >= MAX;
        buttons.forEach((button) => {
            const isSelected = doctors.some((doc) => doc.id === JSON.parse(button.dataset.doctor).id);
            button.setAttribute('aria-pressed', String(isSelected));
            button.querySelector('span').textContent = isSelected ? 'Sélectionné' : 'Comparer';
            button.disabled = full && !isSelected;
        });

        list.replaceChildren(...doctors.map((doc) => {
            const chip = el('li', 'drug-chip', doc.name);
            const remove = el('button', '', '×');
            remove.type = 'button';
            remove.setAttribute('aria-label', `Retirer ${doc.name}`);
            remove.addEventListener('click', () => {
                toggle(doc);
                if (!bar.hidden) openButton.focus();
            });
            chip.append(remove);
            return chip;
        }));

        bar.hidden = doctors.length === 0;
        openButton.textContent = `Comparer (${doctors.length})`;
        openButton.disabled = doctors.length < 2;
        status.textContent = doctors.length < 2 ? 'Ajoutez un autre médecin' : (full ? 'Maximum atteint' : '');

        try {
            sessionStorage.setItem(STORAGE_KEY, JSON.stringify(doctors));
        } catch (error) { /* stockage bloqué : la comparaison marche sur cette page */ }
    };

    const toggle = (doctor) => {
        if (doctors.some((doc) => doc.id === doctor.id)) {
            doctors = doctors.filter((doc) => doc.id !== doctor.id);
        } else if (doctors.length < MAX) {
            doctors.push(doctor);
        }
        render();
    };

    const openDialog = () => {
        const headRow = el('tr');
        const corner = el('th', '', 'Critère');
        corner.scope = 'col';
        headRow.append(corner, ...doctors.map((doc) => {
            const cell = el('th', '', doc.name);
            cell.scope = 'col';
            cell.append(el('small', '', doc.specialty));
            return cell;
        }));
        document.getElementById('compare-names').replaceChildren(headRow);

        document.getElementById('compare-rows').replaceChildren(...ROWS.map(([label, buildCell]) => {
            const row = el('tr');
            const head = el('th', '', label);
            head.scope = 'row';
            row.append(head, ...doctors.map((doc) => {
                const cell = el('td');
                cell.append(buildCell(doc));
                return cell;
            }));
            return row;
        }));
        dialog.showModal(); // <dialog> gère Échap, le focus et le fond inactif
    };

    buttons.forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => toggle(JSON.parse(button.dataset.doctor)));
    });
    openButton.addEventListener('click', openDialog);
    document.getElementById('compare-clear').addEventListener('click', () => {
        doctors = [];
        render();
    });
    document.getElementById('compare-close').addEventListener('click', () => dialog.close());
    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) dialog.close(); // clic sur le fond
    });

    try {
        const stored = JSON.parse(sessionStorage.getItem(STORAGE_KEY) || '[]');
        if (Array.isArray(stored)) doctors = stored.filter((doc) => doc && doc.id && doc.name).slice(0, MAX);
    } catch (error) { /* rien à restaurer */ }
    render();
});
