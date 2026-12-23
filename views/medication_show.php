<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var MedicationModel $medication */
$medication  = $medication  ?? null;
$currentRole = (string) ($currentRole  ?? '');
$csrfToken   = (string) ($csrfToken    ?? '');
$basePath = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/index.php'))), '/');
$safeBasePath = $e($basePath);

if ($medication === null) {
    return; // index.php redirige déjà si introuvable
}
?>
<link rel="stylesheet" href="<?= $safeBasePath ?>/assets/css/body-map.css?v=6">

<section class="page-header med-hero-header">
    <div class="med-hero-info">
        <h1><?= $e($medication->getName()) ?> <span class="mono muted"><?= $e($medication->getDosage()) ?></span></h1>
        <p class="med-hero-category"><?= $e($medication->getCategoryName()) ?> · <?= $e($medication->getForm()) ?></p>
        <div class="med-hero-badges">
            <?php if ($medication->isCnamCovered()): ?>
                <span class="med-cnam-pill med-cnam-pill--covered">
                    <i class="fa-solid fa-shield-heart" aria-hidden="true"></i>
                    Pris en charge CNAM
                </span>
            <?php else: ?>
                <span class="med-cnam-pill">
                    Non remboursé CNAM
                </span>
            <?php endif; ?>

            <?php if ($medication->needsPrescription()): ?>
                <span class="badge badge-warning">Sur ordonnance</span>
            <?php else: ?>
                <span class="badge badge-info">Sans ordonnance</span>
            <?php endif; ?>
        </div>
    </div>

    <div class="med-capsule-showcase" aria-hidden="true" title="Aperçu 3D galénique">
        <span class="capsule-3d capsule-3d--lg"></span>
        <span class="med-capsule-caption"><?= $e($medication->getDosage()) ?></span>
    </div>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<div class="grid-2">
    <!-- Fiche technique -->
    <section class="card" aria-labelledby="detail-heading">
        <h2 id="detail-heading">Fiche technique</h2>
        <dl class="detail-list">
            <dt>Molécule active</dt>
            <dd><?= $e($medication->getActiveIngredient()) ?></dd>

            <dt>Dosage</dt>
            <dd class="mono"><?= $e($medication->getDosage()) ?></dd>

            <dt>Forme galénique</dt>
            <dd><?= $e($medication->getForm()) ?></dd>

            <dt>Laboratoire</dt>
            <dd><?= $e($medication->getLaboratory()) ?></dd>

            <dt>Classe thérapeutique</dt>
            <dd><?= $e($medication->getCategoryName()) ?></dd>

            <dt>Couverture CNAM</dt>
            <dd>
                <?php if ($medication->isCnamCovered()): ?>
                    <span class="badge badge-success">Oui, pris en charge</span>
                <?php else: ?>
                    <span class="badge">Non</span>
                <?php endif; ?>
            </dd>

            <dt>Délivrance</dt>
            <dd>
                <?php if ($medication->needsPrescription()): ?>
                    <span class="badge badge-warning">Sur ordonnance</span>
                <?php else: ?>
                    <span class="badge badge-info">Sans ordonnance</span>
                <?php endif; ?>
            </dd>
        </dl>
    </section>

    <!-- Informations cliniques -->
    <div>
        <section class="card mb-16" aria-labelledby="indications-heading">
            <h2 id="indications-heading">Indications</h2>
            <div class="prose"><?= nl2br($e($medication->getIndications())) ?></div>
        </section>

        <section class="card mb-16" aria-labelledby="contraind-heading">
            <h2 id="contraind-heading">Contre-indications</h2>
            <div class="prose"><?= nl2br($e($medication->getContraindications())) ?></div>
        </section>

        <section class="card" aria-labelledby="side-heading">
            <h2 id="side-heading">Effets indésirables</h2>
            <div class="prose"><?= nl2br($e($medication->getSideEffects())) ?></div>
        </section>
    </div>
</div>

<!-- Avertissement réglementaire -->
<aside class="card mt-24" role="note" aria-label="Avertissement">
    <p class="muted">
        Cette fiche est fournie à titre informatif et ne remplace pas la notice officielle du médicament,
        ni l'avis d'un médecin ou d'un pharmacien. Consultez toujours un professionnel de santé avant
        de commencer, modifier ou arrêter un traitement.
    </p>
</aside>

<div class="action-row mt-16">
    <a href="index.php?action=medications" class="btn btn-outline">Retour au répertoire</a>

    <?php if ($currentRole === 'doctor' && (int)($currentUserId ?? 0) === $medication->getCreatedBy()): ?>
        <a href="index.php?action=medication_form&id=<?= $medication->getId() ?>" class="btn btn-primary btn-sm">Modifier cette fiche</a>

        <form method="POST" action="index.php?action=medication_delete"
              style="display:inline"
              data-confirm="Supprimer la fiche « <?= $e($medication->getName()) ?> » ?" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token"    value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="medication_id" value="<?= $medication->getId() ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
        </form>
    <?php endif; ?>
</div>
