<?php
/**
 * Liens « Précédent / Suivant » d'une liste. Utilisé en Front Office et Back Office.
 * Variables attendues : array $pager (total, page, pages), callable $pagerUrl (numéro de page => adresse),
 * et si besoin string $pagerNoun (« produits » par défaut)
 */
?>
<?php $noun = $pagerNoun ?? 'produits'; ?>
<?php if ($pager['pages'] > 1): ?>
    <nav class="card mt-16" aria-label="Pages de <?= $noun ?>" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:0.75rem;">
        <span class="muted"><?= $pager['total'] ?> <?= $noun ?>, page <strong><?= $pager['page'] ?></strong> sur <?= $pager['pages'] ?></span>
        <div style="display:flex;gap:0.5rem;flex-wrap:wrap;">
            <?php if ($pager['page'] > 1): ?>
                <a href="<?= htmlspecialchars($pagerUrl($pager['page'] - 1), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm">&larr; Précédent</a>
            <?php endif; ?>
            <?php if ($pager['page'] < $pager['pages']): ?>
                <a href="<?= htmlspecialchars($pagerUrl($pager['page'] + 1), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline btn-sm">Suivant &rarr;</a>
            <?php endif; ?>
        </div>
    </nav>
<?php endif; ?>
