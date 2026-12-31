/**
 * Rendezvouya — Passeport médical : carte ICE et QR code mis à jour pendant la saisie
 */
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('passport-form');
    const card = document.getElementById('ice-card');
    if (!form || !card) return;

    const EMPTY = 'Non renseigné';
    const qr = document.getElementById('ice-qr');
    const phoneLink = document.getElementById('ice-phone');
    const status = document.getElementById('ice-status');

    const valueOf = (name) => (form.elements[name] ? form.elements[name].value.trim().replace(/\s+/g, ' ') : '');

    // Sans accents latins, le texte s'affiche correctement sur tous les lecteurs de QR code
    const plain = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/œ/g, 'oe').replace(/Œ/g, 'OE');

    const render = () => {
        const phone = valueOf('emergency_contact_phone').replace(/\D/g, '');
        const phoneIsValid = /^[2-9][0-9]{7}$/.test(phone);

        card.querySelectorAll('[data-ice]').forEach((node) => {
            node.textContent = valueOf(node.dataset.ice) || EMPTY;
        });

        phoneLink.textContent = phoneIsValid ? phone.replace(/(\d{2})(\d{3})(\d{3})/, '$1 $2 $3') : '-- --- ---';
        if (phoneIsValid) {
            phoneLink.href = 'tel:+216' + phone;
        } else {
            phoneLink.removeAttribute('href');
        }

        const summary = [
            'CARTE ICE - URGENCE MEDICALE',
            'Nom : ' + card.dataset.patient,
            'Groupe sanguin : ' + valueOf('blood_group'),
            'Allergies : ' + (valueOf('allergies') || EMPTY),
            'Maladies : ' + (valueOf('chronic_conditions') || EMPTY),
            'Traitements : ' + (valueOf('current_medications') || EMPTY),
            'Contact : ' + (valueOf('emergency_contact_name') || EMPTY) + (phoneIsValid ? ' +216' + phone : ''),
        ].join('\n');
        try {
            const { size, d } = QrSvg.path(plain(summary));
            qr.setAttribute('viewBox', `0 0 ${size} ${size}`);
            qr.firstElementChild.setAttribute('d', d);
        } catch (error) {
            // Texte trop long : pas de QR plutôt qu'un QR périmé (la validation bloque déjà l'envoi)
            qr.firstElementChild.setAttribute('d', '');
        }
    };

    form.addEventListener('input', () => {
        render();
        status.textContent = 'Modifications non enregistrées.';
    });
    document.getElementById('ice-print').addEventListener('click', () => window.print());
    render();
});
