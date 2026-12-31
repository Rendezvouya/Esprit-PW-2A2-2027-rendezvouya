/**
 * Rendezvouya — Commande parapharmacie : étapes Panier / Livraison et paiement, champs selon le mode de paiement
 * Les erreurs de saisie viennent de validation.js (data-validate-type), puis de FrontController::checkoutOrder().
 * Sans JavaScript, les deux étapes restent visibles et le formulaire fonctionne.
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkout-form');
    if (!form) return; // panier vide

    const checkout = document.getElementById('panier');
    const panels = checkout.querySelectorAll('[data-step]');

    // ------------------------------------------------------------------
    // 1. ETAPES
    // ------------------------------------------------------------------
    const showStep = (step, moveFocus) => {
        const stepNum = Number(step);
        panels.forEach((panel) => { panel.hidden = panel.dataset.step !== step; });
        checkout.querySelectorAll('[data-step-mark]').forEach((mark) => {
            mark.toggleAttribute('data-done', Number(mark.dataset.stepMark) < stepNum);
            if (mark.dataset.stepMark === step) mark.setAttribute('aria-current', 'step');
            else mark.removeAttribute('aria-current');
        });
        if (moveFocus) {
            checkout.querySelector(`[data-step="${step}"] .co-title`)?.focus({ preventScroll: true });
            checkout.scrollIntoView({ block: 'start' });
        }
    };

    checkout.querySelectorAll('[data-go-step]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => showStep(button.dataset.goStep, true));
    });
    showStep(checkout.dataset.startStep, false);

    // ------------------------------------------------------------------
    // 2. MODE DE PAIEMENT : champs utiles et total
    // ------------------------------------------------------------------
    const sums = document.getElementById('co-sums');
    const formatTnd = (value) => value.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' TND';

    const updatePayment = () => {
        const method = form.elements.payment_method.value;
        form.querySelectorAll('[data-pay-for]').forEach((group) => {
            const isUsed = group.dataset.payFor.split(' ').includes(method);
            group.hidden = !isUsed;
            group.disabled = !isUsed; // un groupe désactivé n'est ni validé, ni envoyé
        });
        const fee = method === 'pickup' ? 0 : Number(sums.dataset.fee);
        document.getElementById('co-fee').textContent = fee > 0 ? formatTnd(fee) : 'Offerte';
        document.getElementById('co-total').textContent = formatTnd(Number(sums.dataset.subtotal) + fee);
    };
    form.querySelectorAll('input[name="payment_method"]').forEach((radio) => radio.addEventListener('change', updatePayment));
    updatePayment();

    // ------------------------------------------------------------------
    // 3. MISE EN FORME DE LA CARTE (4242 4242..., 12/28)
    // ------------------------------------------------------------------
    const formatWhileTyping = (input, format) => input.addEventListener('input', (event) => {
        // Ni en effaçant, ni au milieu du texte : le curseur sauterait
        if (event.inputType?.startsWith('delete') || input.selectionStart !== input.value.length) return;
        input.value = format(input.value.replace(/\D/g, ''));
    });
    if (!form.elements.card_number) return; // paiement Flouci : pas de carte sur ce site
    formatWhileTyping(form.elements.card_number, (digits) => digits.slice(0, 19).replace(/(.{4})(?=.)/g, '$1 '));
    formatWhileTyping(form.elements.card_expiry, (digits) => (digits.length > 2 ? `${digits.slice(0, 2)}/${digits.slice(2, 4)}` : digits));
});
