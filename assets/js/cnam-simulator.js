/**
 * Rendezvouya — Simulateur de remboursement CNAM
 * Le barème vient du serveur (FrontController::CNAM_GRID, lu dans data-grid). Rien n'est envoyé ni enregistré.
 */
const CnamSimulator = (() => {
    // Le dinar tunisien compte 1000 millimes : trois décimales
    const round = (value) => Math.round(value * 1000) / 1000;

    /**
     * @param {object} grid  Barème : doctors, acts, medications (taux en %)
     * @param {object} input { doctor, pathway, fee, acts: [{ key, price }], medClass, medPrice }
     * @returns {{ lines: Array, cost: number, cnam: number, rest: number, percent: number, advance: number }}
     */
    const compute = (grid, input) => {
        const doctor = grid.doctors[input.doctor];
        const isApci = input.pathway === 'apci';
        const lines = [];
        const add = (label, cost, cnam) => {
            if (cost > 0) lines.push({ label, cost: round(cost), cnam: round(cnam), rest: round(cost - round(cnam)) });
        };

        if (input.pathway === 'publique') {
            // Structure publique : le patient règle un ticket fixe, la CNAM paie la structure
            add('Consultation', doctor.public_fee, doctor.public_fee - doctor.public_ticket);
        } else {
            // La CNAM rembourse sur le tarif conventionnel : un dépassement reste à la charge du patient
            const base = Math.min(input.fee, doctor.max_base);
            add('Consultation', input.fee, base * (isApci ? 100 : grid.consultation) / 100);
            input.acts.forEach(({ key, price }) => {
                add(grid.acts[key].label, price, price * (isApci ? 100 : grid.acts[key].rate) / 100);
            });
            const medRate = grid.medications[input.medClass].rate;
            add('Médicaments', input.medPrice, input.medPrice * (isApci && medRate > 0 ? 100 : medRate) / 100);
        }

        const sum = (field) => round(lines.reduce((total, line) => total + line[field], 0));
        const cost = sum('cost');
        const cnam = sum('cnam');
        const rest = sum('rest');
        return {
            lines, cost, cnam, rest,
            percent: cost > 0 ? Math.round((cnam / cost) * 100) : 0,
            // Remboursement libre : le patient paie tout, puis la CNAM le rembourse
            advance: input.pathway === 'libre' ? cost : rest,
        };
    };

    return { compute };
})();

if (typeof document !== 'undefined') {
    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('cnam-form');
        if (!form) return;

        const grid = JSON.parse(form.dataset.grid);
        const byId = (id) => document.getElementById(id);
        const fee = byId('cnam_fee');
        const privateOnly = byId('cnam-private');
        const formatNumber = (value) => value.toLocaleString('fr-FR', { minimumFractionDigits: 3, maximumFractionDigits: 3 });
        const formatTnd = (value) => formatNumber(value) + ' TND';

        // Saisie vide, négative ou trop grande : ramenée entre 0 et le maximum du champ
        const amount = (input) => Math.min(Math.max(Number(input.value) || 0, 0), Number(input.max));

        const cell = (tag, text, className = '') => {
            const node = document.createElement(tag);
            node.textContent = text;
            node.className = className;
            if (tag === 'th') node.scope = 'row';
            return node;
        };

        const render = () => {
            const pathway = form.elements.pathway.value;
            const isPublic = pathway === 'publique';
            const doctor = grid.doctors[form.elements.doctor.value];
            const checkedActs = Array.from(form.querySelectorAll('[data-act]')).filter((row) => {
                const isChecked = row.querySelector('[type=checkbox]').checked;
                row.querySelector('[type=number]').disabled = !isChecked;
                return isChecked;
            });

            privateOnly.disabled = isPublic;
            byId('cnam-public-note').hidden = !isPublic;
            byId('cnam-fee-hint').textContent = `Code ${doctor.code}, grille CNOM ${doctor.range}. Base de remboursement : ${doctor.max_base} TND au maximum.`;
            document.querySelectorAll('[data-pathway]').forEach((block) => { block.hidden = block.dataset.pathway !== pathway; });

            const result = CnamSimulator.compute(grid, {
                doctor: form.elements.doctor.value,
                pathway,
                fee: amount(fee),
                acts: checkedActs.map((row) => ({ key: row.dataset.act, price: amount(row.querySelector('[type=number]')) })),
                medClass: form.elements.med_class.value,
                medPrice: amount(form.elements.med_price),
            });

            byId('cnam-part').textContent = formatTnd(result.cnam);
            byId('cnam-rest').textContent = formatTnd(result.rest);
            byId('cnam-rest-part').textContent = formatTnd(result.rest);
            byId('cnam-total').textContent = formatTnd(result.cost);
            byId('cnam-advance').textContent = formatTnd(result.advance);
            byId('cnam-percent').textContent = `${result.percent} %`;
            byId('cnam-rest-percent').textContent = `${result.cost > 0 ? 100 - result.percent : 0} %`;
            byId('cnam-bar').setAttribute('aria-label', `Part CNAM ${result.percent} %, reste à charge ${result.cost > 0 ? 100 - result.percent : 0} %`);
            byId('cnam-bar-part').style.flexGrow = String(result.cnam);
            byId('cnam-bar-rest').style.flexGrow = String(result.rest);

            byId('cnam-lines').replaceChildren(...result.lines.map((line) => {
                const row = document.createElement('tr');
                row.append(
                    cell('th', line.label),
                    cell('td', formatNumber(line.cost), 'mono'),
                    cell('td', formatNumber(line.cnam), 'mono'),
                    cell('td', formatNumber(line.rest), 'mono'),
                );
                return row;
            }));
        };

        form.addEventListener('submit', (event) => event.preventDefault());
        form.addEventListener('input', (event) => {
            // Changer de médecin remet le tarif de sa grille
            if (event.target.name === 'doctor') fee.value = grid.doctors[event.target.value].fee;
            render();
        });
        form.hidden = false;
        byId('cnam-result').hidden = false;
        render();
    });
}

// Permet le test avec Node (tests/cnam_test.js)
if (typeof module !== 'undefined') module.exports = CnamSimulator;
