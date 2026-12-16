<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var MedicationModel|null       $medication */
/** @var MedicationCategoryModel[]  $categories */
$medication  = $medication  ?? null;
$categories  = $categories  ?? [];
$csrfToken   = (string) ($csrfToken ?? '');
$errors      = $errors      ?? [];
$old         = $old         ?? [];

// On n'affiche les erreurs que pour ce formulaire
$isOld  = ($old['form'] ?? '') === 'medication';
$formErrors = $isOld ? $errors : [];
$formOld    = $isOld ? $old    : [];

$isEdit  = $medication !== null;
$heading = $isEdit ? 'Modifier la fiche médicament' : 'Ajouter un médicament';
?>

<section class="page-header">
    <h1><?= $heading ?></h1>
</section>

<?php require __DIR__ . '/includes/flash.php'; ?>

<div class="card">
    <form method="POST" action="index.php?action=medication_save"
          class="admin-form-grid" data-validate="true" novalidate>

        <input type="hidden" name="csrf_token"    value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form"          value="medication">
        <?php if ($isEdit): ?>
            <input type="hidden" name="medication_id" value="<?= $medication->getId() ?>">
        <?php endif; ?>

        <?php
        // Le partial lit $e, $medication, $categories, $old, $errors, $formKey
        $formKey = 'medication';
        $errors  = $formErrors;
        $old     = $formOld;
        require __DIR__ . '/includes/medication_fields.php';
        ?>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Enregistrer les modifications' : 'Créer la fiche' ?>
            </button>
            <a href="index.php?action=medications" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>
