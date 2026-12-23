/**
 * Rendezvouya — Interactions du Front Office
 * 1. Recherche à onglets de l'accueil
 * 2. Filtrage instantané d'une liste (médicaments)
 * 3. Favori en un clic, sans recharger la page
 * 4. Apparition des sections au défilement (GSAP)
 */
document.addEventListener('DOMContentLoaded', () => {
    // ------------------------------------------------------------------
    // 1. ONGLETS DE RECHERCHE
    // Sans JavaScript, les quatre formulaires restent visibles l'un sous l'autre.
    // ------------------------------------------------------------------
    const tabs = Array.from(document.querySelectorAll('.search-tab'));
    const indicator = document.querySelector('.search-indicator');

    const selectTab = (activeTab) => {
        tabs.forEach((tab) => {
            const isActive = tab === activeTab;
            tab.setAttribute('aria-selected', String(isActive));
            tab.tabIndex = isActive ? 0 : -1;
            document.getElementById(tab.getAttribute('aria-controls')).hidden = !isActive;
        });
        // Le trait mesure 100px : on le déplace et on l'étire à la largeur de l'onglet
        indicator.style.transform = `translateX(${activeTab.offsetLeft}px) scaleX(${activeTab.offsetWidth / 100})`;
    };

    if (tabs.length > 0 && indicator) {
        tabs.forEach((tab, index) => {
            tab.addEventListener('click', () => selectTab(tab));
            tab.addEventListener('keydown', (event) => {
                const step = { ArrowRight: 1, ArrowLeft: -1 }[event.key];
                if (!step) return;
                const next = tabs[(index + step + tabs.length) % tabs.length];
                selectTab(next);
                next.focus();
            });
        });
        selectTab(tabs[0]);
        // Les polices web changent la largeur des onglets une fois chargées
        document.fonts.ready.then(() => selectTab(tabs.find((tab) => tab.tabIndex === 0)));
    }

    // ------------------------------------------------------------------
    // 2. FILTRE INSTANTANE
    // <input data-live-filter="#liste"> masque les éléments [data-search] qui ne correspondent pas.
    // ------------------------------------------------------------------
    const normalize = (text) => text.toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '');

    document.querySelectorAll('[data-live-filter]').forEach((input) => {
        const items = document.querySelectorAll(`${input.dataset.liveFilter} [data-search]`);
        const counter = document.querySelector('[data-live-count]');

        input.addEventListener('input', () => {
            const query = normalize(input.value.trim());
            let visible = 0;
            items.forEach((item) => {
                const matches = normalize(item.dataset.search).includes(query);
                item.hidden = !matches;
                if (matches) visible += 1;
            });
            if (counter) counter.textContent = String(visible);
        });
    });

    // ------------------------------------------------------------------
    // 3. FAVORIS
    // Le formulaire marche aussi sans JavaScript (simple POST).
    // ------------------------------------------------------------------
    document.querySelectorAll('form.js-favorite').forEach((form) => {
        form.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = form.querySelector('.favorite-btn');
            button.disabled = true;
            try {
                const response = await fetch(form.action, { method: 'POST', body: new FormData(form) });
                if (!response.ok) throw new Error('Réponse ' + response.status);
                const isFavorite = button.getAttribute('aria-pressed') !== 'true';
                button.setAttribute('aria-pressed', String(isFavorite));
                button.querySelector('i').className = (isFavorite ? 'fa-solid' : 'fa-regular') + ' fa-heart';
            } catch (error) {
                form.submit();
            }
            button.disabled = false;
        });
    });

    // ------------------------------------------------------------------
    // 4. APPARITION AU DEFILEMENT
    // Si GSAP n'est pas chargé ou si l'utilisateur réduit les animations, tout reste visible.
    // ------------------------------------------------------------------
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (window.gsap && window.ScrollTrigger && !reduceMotion) {
        gsap.registerPlugin(ScrollTrigger);
        document.querySelectorAll('[data-reveal]').forEach((section) => {
            gsap.from(section, {
                y: 24,
                opacity: 0,
                duration: 0.6,
                ease: 'power2.out',
                scrollTrigger: { trigger: section, start: 'top 88%', once: true },
            });
        });
    }

    // Case qui filtre tout de suite (la CSP interdit onchange="" dans le HTML)
    document.querySelectorAll('[data-autosubmit]').forEach((input) => {
        input.addEventListener('change', () => input.form.submit());
    });

    // Ferme le menu « Mon espace » quand on clique ailleurs
    const navMenu = document.querySelector('.nav-menu');
    if (navMenu) {
        document.addEventListener('click', (event) => {
            if (!navMenu.contains(event.target)) navMenu.open = false;
        });
    }
});
