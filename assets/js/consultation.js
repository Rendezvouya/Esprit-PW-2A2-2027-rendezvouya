/**
 * Rendezvouya — Récapitulatif de consultation : QR code de vérification et impression
 * Le QR contient seulement l'adresse de la page (protégée par la connexion), aucune donnée de santé.
 */
document.addEventListener('DOMContentLoaded', () => {
    document.getElementById('cs-print').addEventListener('click', () => window.print());

    const figure = document.getElementById('cs-qr');
    const svg = figure.querySelector('svg');
    const { size, d } = QrSvg.path(figure.dataset.url);
    svg.setAttribute('viewBox', `0 0 ${size} ${size}`);
    svg.firstElementChild.setAttribute('d', d);
    figure.hidden = false;
});
