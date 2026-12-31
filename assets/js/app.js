/**
 * Rendezvouya — Interactions du Front Office
 * 1. Recherche à onglets de l'accueil
 * 2. Filtrage instantané d'une liste (médicaments)
 * 3. Favori en un clic, sans recharger la page
 * 4. Apparition des sections au défilement (GSAP)
 * 5. Palette de navigation rapide (Ctrl+K)
 */
document.addEventListener('DOMContentLoaded', () => {
    // ------------------------------------------------------------------
    // 1. ONGLETS DE RECHERCHE
    // Sans JavaScript, les quatre formulaires restent visibles l'un sous l'autre.
    // ------------------------------------------------------------------
    const tabs = Array.from(document.querySelectorAll('.search-tab'));
    const indicator = document.querySelector('.search-indicator');

    const selectTab = (activeTab) => {
        if (!activeTab) return;
        tabs.forEach((tab) => {
            const isActive = tab === activeTab;
            tab.setAttribute('aria-selected', String(isActive));
            tab.tabIndex = isActive ? 0 : -1;
            const panel = document.getElementById(tab.getAttribute('aria-controls') || '');
            if (panel) panel.hidden = !isActive;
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
        // Les polices web et le redimensionnement changent la largeur des onglets
        const syncActiveTab = () => selectTab(tabs.find((tab) => tab.tabIndex === 0) || tabs[0]);
        document.fonts.ready.then(syncActiveTab);
        window.addEventListener('resize', syncActiveTab);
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
                if (response.redirected && response.url.includes('action=login')) {
                    window.location.href = response.url;
                    return;
                }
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

    // ------------------------------------------------------------------
    // 5. PALETTE DE NAVIGATION (Ctrl+K)
    // <dialog> natif : le navigateur gère Échap, le fond et le retour du focus.
    // Le focus reste dans le champ ; aria-activedescendant annonce la page choisie.
    // ------------------------------------------------------------------
    const palette = document.getElementById('command-palette');
    if (palette) {
        const input = palette.querySelector('#palette-input');
        const empty = palette.querySelector('.palette-empty');
        const links = Array.from(palette.querySelectorAll('[role="option"]'));
        let matches = links;

        const activate = (link) => {
            links.forEach((item) => item.setAttribute('aria-selected', String(item === link)));
            if (link) {
                input.setAttribute('aria-activedescendant', link.id);
                link.scrollIntoView({ block: 'nearest' });
            } else {
                input.removeAttribute('aria-activedescendant');
            }
        };

        const filter = () => {
            const words = normalize(input.value).split(/\s+/).filter(Boolean);
            matches = links.filter((link) => words.every((word) => normalize(link.dataset.words).includes(word)));
            links.forEach((link) => { link.parentElement.hidden = !matches.includes(link); });
            empty.textContent = matches.length === 0 ? 'Aucune page ne correspond. Essayez « médecin » ou « garde ».' : '';
            activate(matches[0]);
        };

        const openPalette = () => {
            input.value = '';
            filter();
            palette.showModal();
        };

        document.addEventListener('keydown', (event) => {
            if (!(event.ctrlKey || event.metaKey) || event.altKey || event.shiftKey || event.key.toLowerCase() !== 'k') return;
            event.preventDefault(); // Ctrl+K ouvre sinon la recherche du navigateur
            if (palette.open) {
                palette.close();
            } else {
                openPalette();
            }
        });

        document.querySelectorAll('[data-open-palette]').forEach((button) => {
            button.hidden = false;
            button.addEventListener('click', openPalette);
        });

        input.addEventListener('input', filter);
        input.addEventListener('keydown', (event) => {
            const current = matches.findIndex((link) => link.getAttribute('aria-selected') === 'true');
            const step = { ArrowDown: 1, ArrowUp: -1 }[event.key];
            if (step && matches.length > 0) {
                event.preventDefault();
                activate(matches[(current + step + matches.length) % matches.length]);
            } else if (event.key === 'Enter' && !event.isComposing) {
                event.preventDefault();
                matches[current]?.click();
            }
        });

        palette.addEventListener('mousemove', (event) => {
            const link = event.target.closest('[role="option"]');
            if (link && link.getAttribute('aria-selected') !== 'true') activate(link);
        });
        palette.addEventListener('click', (event) => {
            // Clic sur le fond, sur « Échap » ou sur une page : on ferme (utile au retour arrière)
            if (event.target === palette || event.target.closest('a, .palette-close')) palette.close();
        });
    }
});


// ─── 3D TRIAGE SNAPSHOT ATTACHMENT ON DOCTOR BOOKING FORM ───
document.addEventListener('DOMContentLoaded', () => {
    const preview = document.getElementById('triage-snapshot-preview');
    const imgEl = document.getElementById('triage-snapshot-img');
    const zonesEl = document.getElementById('triage-snapshot-zones');
    const inputSnap = document.getElementById('dp_triage_snapshot');
    const inputZones = document.getElementById('dp_triage_zones');
    const removeBtn = document.getElementById('triage-snapshot-remove');
    if (!preview || !imgEl || !inputSnap) return;

    try {
        const raw = sessionStorage.getItem('rendezvouya_triage_snapshot');
        if (!raw) return;
        const parsed = JSON.parse(raw);
        if (!parsed || typeof parsed.dataUrl !== 'string' || !parsed.dataUrl.startsWith('data:image/png;base64,')) {
            return;
        }
        imgEl.src = parsed.dataUrl;
        inputSnap.value = parsed.dataUrl;
        const zonesText = Array.isArray(parsed.zones) && parsed.zones.length
            ? parsed.zones.join(', ')
            : 'Zones sélectionnées dans le Studio 3D';
        if (zonesEl) zonesEl.textContent = zonesText;
        if (inputZones) inputZones.value = zonesText;
        preview.classList.remove('is-hidden');

        if (removeBtn) {
            removeBtn.addEventListener('click', () => {
                inputSnap.value = '';
                if (inputZones) inputZones.value = '';
                preview.classList.add('is-hidden');
                sessionStorage.removeItem('rendezvouya_triage_snapshot');
            });
        }

        const form = preview.closest('form');
        if (form) {
            form.addEventListener('submit', (event) => {
                if (!event.defaultPrevented) {
                    sessionStorage.removeItem('rendezvouya_triage_snapshot');
                }
            });
        }
    } catch (_e) {
        // Ignore malformed storage
    }
});
