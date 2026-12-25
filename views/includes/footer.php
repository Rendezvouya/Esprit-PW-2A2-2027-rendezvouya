<footer class="fo-footer">
    <div class="container footer-inner">
        <div>
            <strong>Rendezvouya</strong>, projet Technologies Web 2A, ESPRIT 2026-2027.
            <span class="badge badge-danger mono" title="Urgence vitale en Tunisie">
                <i class="fa-solid fa-truck-medical" aria-hidden="true"></i> SAMU 190
            </span>
            <span class="muted">Protection civile <span class="mono">198</span> ·</span>
            <a href="index.php?action=cnam_simulator">
                <i class="fa-solid fa-calculator" aria-hidden="true"></i> Simulateur CNAM
            </a>
            <span class="muted">·</span>
            <a href="index.php?action=accessibility">
                <i class="fa-solid fa-universal-access" aria-hidden="true"></i> Accessibilité &amp; Soins Inclusifs
            </a>
            <span class="muted">·</span>
            <a href="index.php?action=legal">
                <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Conformité CNOM &amp; INPDP · Mentions légales
            </a>
        </div>
        <a href="#top" id="backToTopBtn" class="btn btn-outline btn-sm">
            <i class="fa-solid fa-arrow-up" aria-hidden="true"></i> Haut de page
        </a>
    </div>
</footer>

<!-- Floating Accessibility FAB & Slide-up Drawer (ODD 3 & ODD 10) -->
<button type="button"
        id="a11y-fab"
        class="a11y-fab"
        aria-label="Ouvrir le menu Accessibilité et Soins Inclusifs"
        aria-controls="a11y-drawer"
        aria-expanded="false">
    <i class="fa-solid fa-universal-access" aria-hidden="true"></i>
    <span>Accessibilité</span>
</button>

<aside id="a11y-drawer" class="a11y-drawer" role="dialog" aria-labelledby="a11y-drawer-title" aria-hidden="true">
    <div class="a11y-drawer-header">
        <h2 id="a11y-drawer-title" class="a11y-drawer-title">
            <i class="fa-solid fa-universal-access" aria-hidden="true"></i>
            Accessibilité &amp; Confort
        </h2>
        <button type="button" id="a11y-drawer-close" class="a11y-drawer-close" aria-label="Fermer le menu Accessibilité">
            <i class="fa-solid fa-xmark" aria-hidden="true"></i>
        </button>
    </div>

    <div class="a11y-control-group">
        <div class="a11y-size-row">
            <span class="a11y-toggle-label">Taille du texte</span>
            <div class="a11y-size-btns" role="group" aria-label="Taille du texte">
                <button type="button" class="a11y-size-btn is-active" data-a11y-size="normal" aria-pressed="true">A</button>
                <button type="button" class="a11y-size-btn" data-a11y-size="lg" aria-pressed="false">A+</button>
                <button type="button" class="a11y-size-btn" data-a11y-size="xl" aria-pressed="false">A++</button>
            </div>
        </div>

        <label class="a11y-toggle-row">
            <span class="a11y-toggle-label">
                Contraste élevé (WCAG AAA)
                <small>Bordures nettes et lisibilité renforcée</small>
            </span>
            <span class="a11y-switch">
                <input type="checkbox" data-a11y-toggle="highContrast">
                <span class="a11y-switch-slider" aria-hidden="true"></span>
            </span>
        </label>

        <label class="a11y-toggle-row">
            <span class="a11y-toggle-label">
                Lecture Dyslexie
                <small>Espacement élargi, sans italique</small>
            </span>
            <span class="a11y-switch">
                <input type="checkbox" data-a11y-toggle="dyslexia">
                <span class="a11y-switch-slider" aria-hidden="true"></span>
            </span>
        </label>

        <label class="a11y-toggle-row">
            <span class="a11y-toggle-label">
                Réduire les animations
                <small>Désactive transitions et mouvements</small>
            </span>
            <span class="a11y-switch">
                <input type="checkbox" data-a11y-toggle="reducedMotion">
                <span class="a11y-switch-slider" aria-hidden="true"></span>
            </span>
        </label>

        <label class="a11y-toggle-row">
            <span class="a11y-toggle-label">
                Alertes visuelles (Sourd / Malentendant)
                <small>Bordure lumineuse sur les notifications</small>
            </span>
            <span class="a11y-switch">
                <input type="checkbox" data-a11y-toggle="deafVisual">
                <span class="a11y-switch-slider" aria-hidden="true"></span>
            </span>
        </label>
    </div>

    <div class="a11y-drawer-actions">
        <button type="button" id="a11y-read-page" class="a11y-action-btn">
            <i class="fa-solid fa-volume-high" aria-hidden="true"></i> Lire la page à haute voix
        </button>
        <a href="index.php?action=accessibility" class="a11y-action-btn a11y-action-btn--primary">
            <i class="fa-solid fa-closed-captioning" aria-hidden="true"></i> Mode Consultation Inclusive
        </a>
        <button type="button" id="a11y-reset-btn" class="a11y-action-btn a11y-action-btn--reset">
            Réinitialiser les préférences
        </button>
    </div>
</aside>
