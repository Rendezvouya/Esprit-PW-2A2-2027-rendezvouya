<header class="admin-page-strip">
    <h1><?= htmlspecialchars((string) ($pageHeading ?? 'Administration Rendezvouya'), ENT_QUOTES, 'UTF-8') ?></h1>
    <button type="button" class="palette-trigger palette-trigger--full" data-open-palette aria-haspopup="dialog" aria-keyshortcuts="Control+K" title="Rechercher une page (Ctrl+K)" hidden>
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> <span>Rechercher</span> <kbd aria-hidden="true">Ctrl K</kbd>
    </button>
    <span class="mono"><?= date('d/m/Y H:i') ?></span>
</header>
