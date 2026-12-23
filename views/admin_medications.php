<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var MedicationModel[]          $medications */
/** @var MedicationCategoryModel[]  $categories  */
$medications    = $medications    ?? [];
$categories     = $categories     ?? [];
$filterQuery    = (string) ($filterQuery    ?? '');
$filterCategory = (int)   ($filterCategory ?? 0);
$csrfToken      = (string) ($csrfToken      ?? '');
$errors         = $errors         ?? [];
$old            = $old            ?? [];
$pageHeading    = (string) ($pageHeading    ?? 'Médicaments & classes thérapeutiques');

// ID du médicament à éditer (passé en GET ?edit=X)
$editId = (int) ($editId ?? 0);
// ID de la catégorie à éditer (passé en GET ?edit_category=X)
$editCategoryId = (int) ($editCategoryId ?? 0);

// Entité en cours d'édition (si ?edit=X)
$editMed = null;
if ($editId > 0) {
    foreach ($medications as $m) {
        if ($m->getId() === $editId) {
            $editMed = $m;
            break;
        }
    }
}
$editCat = null;
if ($editCategoryId > 0) {
    foreach ($categories as $c) {
        if ($c->getId() === $editCategoryId) {
            $editCat = $c;
            break;
        }
    }
}

// Erreurs par formulaire
$medErrors  = ($old['form'] ?? '') === 'admin_medication'   ? $errors : [];
$medOld     = ($old['form'] ?? '') === 'admin_medication'   ? $old    : [];
$catErrors  = ($old['form'] ?? '') === 'admin_medcat'       ? $errors : [];
$catOld     = ($old['form'] ?? '') === 'admin_medcat'       ? $old    : [];
?>

<h1><?= $e($pageHeading) ?></h1>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- Onglets -->
<div class="admin-tabs">
    <a href="index.php?action=admin_medications"
       class="admin-tab <?= $editCategoryId === 0 ? 'active' : '' ?>">Médicaments</a>
    <a href="index.php?action=admin_medications&edit_category=0#cats"
       class="admin-tab <?= $editCategoryId >= 0 && isset($_GET['edit_category']) ? '' : '' ?>">Classes thérapeutiques</a>
</div>

<!-- ===== SECTION MÉDICAMENTS ===== -->
<section class="admin-card mb-24">
    <div class="admin-card-header">
        <h2><?= $editId > 0 ? 'Modifier la fiche' : 'Ajouter un médicament' ?></h2>
    </div>

    <form method="POST"
          action="index.php?action=admin_medication_save<?= $editId > 0 ? '&edit=' . $editId : '' ?>"
          class="admin-form-grid" data-validate="true" novalidate>

        <input type="hidden" name="csrf_token"    value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form"          value="admin_medication">
        <?php if ($editId > 0): ?>
            <input type="hidden" name="medication_id" value="<?= $editId ?>">
        <?php endif; ?>

        <?php
        // Le partial lit $e, $medication, $categories, $old, $errors, $formKey
        $formKey    = 'admin_medication';
        $medication = $editMed;
        $errors     = $medErrors;
        $old        = $medOld;
        require __DIR__ . '/includes/medication_fields.php';
        ?>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editId > 0 ? 'Enregistrer les modifications' : 'Créer la fiche' ?>
            </button>
            <?php if ($editId > 0): ?>
                <a href="index.php?action=admin_medications" class="btn btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- Filtres liste médicaments -->
<form method="GET" action="index.php" class="filter-bar mb-16">
    <input type="hidden" name="action" value="admin_medications">
    <div class="search-row">
        <div class="form-group">
            <label for="adm_q">Rechercher</label>
            <input type="search" id="adm_q" name="q" value="<?= $e($filterQuery) ?>" placeholder="Nom ou molécule…">
        </div>
        <div class="form-group">
            <label for="adm_cat">Classe</label>
            <select id="adm_cat" name="category">
                <option value="0">Toutes</option>
                <?php foreach ($categories as $cat): ?>
                    <option value="<?= $cat->getId() ?>"
                            <?= $filterCategory === $cat->getId() ? 'selected' : '' ?>>
                        <?= $e($cat->getName()) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?php if ($filterQuery !== '' || $filterCategory > 0): ?>
            <a href="index.php?action=admin_medications" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<!-- Table médicaments -->
<div class="table-wrapper mb-32">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nom</th>
                <th>Molécule</th>
                <th>Dosage</th>
                <th>Forme</th>
                <th>Laboratoire</th>
                <th>Classe</th>
                <th>CNAM</th>
                <th>Ordo.</th>
                <th class="table-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($medications)): ?>
            <tr><td colspan="10" class="muted">Aucun médicament trouvé.</td></tr>
        <?php else: ?>
            <?php foreach ($medications as $med): ?>
                <tr>
                    <td data-label="#"><?= $med->getId() ?></td>
                    <td data-label="Nom"><strong><?= $e($med->getName()) ?></strong></td>
                    <td data-label="Molécule"><?= $e($med->getActiveIngredient()) ?></td>
                    <td data-label="Dosage" class="mono"><?= $e($med->getDosage()) ?></td>
                    <td data-label="Forme"><?= $e($med->getForm()) ?></td>
                    <td data-label="Laboratoire"><?= $e($med->getLaboratory()) ?></td>
                    <td data-label="Classe"><?= $e($med->getCategoryName()) ?></td>
                    <td data-label="CNAM"><?= $med->isCnamCovered() ? '✓' : '—' ?></td>
                    <td data-label="Ordo."><?= $med->needsPrescription() ? '✓' : '—' ?></td>
                    <td class="table-actions">
                        <a href="index.php?action=admin_medications&edit=<?= $med->getId() ?>"
                           class="btn btn-outline btn-sm">Modifier</a>
                        <form method="POST" action="index.php?action=admin_medication_delete"
                              style="display:inline"
                              data-confirm="Supprimer la fiche « <?= $e($med->getName()) ?> » ?" data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token"    value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="medication_id" value="<?= $med->getId() ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>

<!-- ===== SECTION CATÉGORIES ===== -->
<section class="admin-card" id="cats">
    <div class="admin-card-header">
        <h2><?= $editCategoryId > 0 ? 'Modifier la classe' : 'Ajouter une classe thérapeutique' ?></h2>
    </div>

    <form method="POST"
          action="index.php?action=admin_medcat_save"
          class="admin-form-grid" data-validate="true" novalidate>

        <input type="hidden" name="csrf_token"   value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form"         value="admin_medcat">
        <?php if ($editCategoryId > 0): ?>
            <input type="hidden" name="category_id" value="<?= $editCategoryId ?>">
        <?php endif; ?>

        <?php
        // Priorité : rejeté > entité > vide
        $catName = '';
        $catDesc = '';
        if (($catOld['form'] ?? '') === 'admin_medcat') {
            $catName = (string) ($catOld['cat_name']        ?? '');
            $catDesc = (string) ($catOld['cat_description'] ?? '');
        } elseif ($editCat !== null) {
            $catName = $editCat->getName();
            $catDesc = $editCat->getDescription();
        }
        ?>

        <div class="form-group">
            <label for="cat_name_input">Nom *</label>
            <input type="text" id="cat_name_input" name="cat_name"
                   value="<?= $e($catName) ?>"
                   required maxlength="100" data-validate-maxlen="100">
            <small class="field-error" aria-live="polite"><?= $e((string) ($catErrors['cat_name'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="cat_desc_input">Description</label>
            <input type="text" id="cat_desc_input" name="cat_description"
                   value="<?= $e($catDesc) ?>"
                   maxlength="255" data-validate-maxlen="255">
            <small class="field-error" aria-live="polite"><?= $e((string) ($catErrors['cat_description'] ?? '')) ?></small>
        </div>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editCategoryId > 0 ? 'Enregistrer' : 'Créer la classe' ?>
            </button>
            <?php if ($editCategoryId > 0): ?>
                <a href="index.php?action=admin_medications#cats" class="btn btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- Table des classes -->
<div class="table-wrapper mt-20">
    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Nom</th>
                <th>Description</th>
                <th>Médicaments</th>
                <th class="table-actions">Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php if (empty($categories)): ?>
            <tr><td colspan="5" class="muted">Aucune classe enregistrée.</td></tr>
        <?php else: ?>
            <?php foreach ($categories as $cat): ?>
                <tr>
                    <td data-label="#"><?= $cat->getId() ?></td>
                    <td data-label="Nom"><strong><?= $e($cat->getName()) ?></strong></td>
                    <td data-label="Description"><?= $e($cat->getDescription()) ?></td>
                    <td data-label="Médicaments" class="mono"><?= $cat->getMedicationCount() ?></td>
                    <td class="table-actions">
                        <a href="index.php?action=admin_medications&edit_category=<?= $cat->getId() ?>#cats"
                           class="btn btn-outline btn-sm">Modifier</a>

                        <form method="POST" action="index.php?action=admin_medcat_delete"
                              style="display:inline"
                              data-confirm="Supprimer la classe « <?= $e($cat->getName()) ?> » ? Impossible si elle contient des médicaments." data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token"   value="<?= $e($csrfToken) ?>">
                            <input type="hidden" name="category_id" value="<?= $cat->getId() ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php endif; ?>
        </tbody>
    </table>
</div>
