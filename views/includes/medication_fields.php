<?php
/**
 * Champs communs au formulaire médecin (medication_form.php) et Back Office (admin_medications.php).
 * Variables attendues :
 *   $e           — closure d'échappement
 *   $medication  — MedicationModel|null (édition) ou null (création)
 *   $categories  — MedicationCategoryModel[]
 *   $old         — tableau des valeurs rejetées après POST invalide
 *   $errors      — tableau des erreurs par champ
 *   $formKey     — 'medication' ou 'admin_medication' (pour le filtre form)
 */
$formKey    = $formKey    ?? 'medication';
$medication = $medication ?? null;
$categories = $categories ?? [];
$old        = $old        ?? [];
$errors     = $errors     ?? [];

// Priorité : valeur rejetée > valeur de l'entité > vide
$val = static function (string $field, string $default = '') use ($old, $medication, $formKey): string {
    if (($old['form'] ?? '') === $formKey) {
        return (string) ($old[$field] ?? $default);
    }
    if ($medication !== null) {
        $getter = 'get' . str_replace('_', '', ucwords($field, '_'));
        if (method_exists($medication, $getter)) {
            return (string) $medication->$getter();
        }
    }
    return $default;
};

// Pour les booléens (checkbox)
$checked = static function (string $field, bool $default = false) use ($old, $medication, $formKey): bool {
    if (($old['form'] ?? '') === $formKey) {
        return isset($old[$field]);
    }
    if ($medication !== null) {
        $getter = 'is' . ucfirst(str_replace('_', '', ucwords($field, '_')));
        if (method_exists($medication, $getter)) {
            return (bool) $medication->$getter();
        }
        // needsPrescription => needsPrescription()
        $getter2 = lcfirst(str_replace('_', '', ucwords($field, '_')));
        if (method_exists($medication, $getter2)) {
            return (bool) $medication->$getter2();
        }
    }
    return $default;
};

$err = static fn (string $field): string => (string) ($errors[$field] ?? '');
?>

<div class="form-group">
    <label for="<?= $formKey ?>_name">Nom du médicament *</label>
    <input type="text" id="<?= $formKey ?>_name" name="name" data-validate-type="label"
           value="<?= $e($val('name')) ?>"
           required maxlength="150"
           data-validate-maxlen="150">
    <small class="field-error" aria-live="polite"><?= $e($err('name')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $formKey ?>_mol">Molécule active *</label>
    <input type="text" id="<?= $formKey ?>_mol" name="active_ingredient"
           value="<?= $e($val('active_ingredient')) ?>"
           required maxlength="150"
           data-validate-maxlen="150">
    <small class="field-error" aria-live="polite"><?= $e($err('active_ingredient')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $formKey ?>_dos">Dosage *</label>
    <input type="text" id="<?= $formKey ?>_dos" name="dosage"
           value="<?= $e($val('dosage')) ?>"
           placeholder="ex : 500 mg, 10 mg/ml…"
           required maxlength="60"
           data-validate-maxlen="60">
    <small class="field-error" aria-live="polite"><?= $e($err('dosage')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $formKey ?>_form">Forme galénique *</label>
    <?php
    $formNameVal = ($old['form'] ?? '') === $formKey
        ? (string) ($old['form_name'] ?? '')
        : ($medication !== null ? $medication->getForm() : '');
    ?>
    <input type="text" id="<?= $formKey ?>_form" name="form_name"
           value="<?= $e($formNameVal) ?>"
           placeholder="ex : Comprimé, Sirop, Pommade…"
           required maxlength="60"
           data-validate-maxlen="60">
    <small class="field-error" aria-live="polite"><?= $e($err('form')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $formKey ?>_lab">Laboratoire *</label>
    <input type="text" id="<?= $formKey ?>_lab" name="laboratory"
           value="<?= $e($val('laboratory')) ?>"
           required maxlength="100"
           data-validate-maxlen="100">
    <small class="field-error" aria-live="polite"><?= $e($err('laboratory')) ?></small>
</div>

<div class="form-group">
    <label for="<?= $formKey ?>_cat">Classe thérapeutique *</label>
    <select id="<?= $formKey ?>_cat" name="category_id" required>
        <option value="">— Choisir une classe —</option>
        <?php
        // Valeur sélectionnée : rejetée > entité > 0
        $selCat = 0;
        if (($old['form'] ?? '') === $formKey) {
            $selCat = (int) ($old['category_id'] ?? 0);
        } elseif ($medication !== null) {
            $selCat = $medication->getCategoryId();
        }
        foreach ($categories as $cat):
        ?>
            <option value="<?= $cat->getId() ?>" <?= $selCat === $cat->getId() ? 'selected' : '' ?>>
                <?= $e($cat->getName()) ?>
            </option>
        <?php endforeach; ?>
    </select>
    <small class="field-error" aria-live="polite"><?= $e($err('category_id')) ?></small>
</div>

<div class="form-group check-row">
    <label>
        <input type="checkbox" name="cnam_covered" value="1"
               <?= $checked('cnam_covered') ? 'checked' : '' ?>>
        Pris en charge par la CNAM
    </label>
    <small class="field-error" aria-live="polite"><?= $e($err('cnam_covered')) ?></small>
</div>

<div class="form-group check-row">
    <label>
        <input type="checkbox" name="needs_prescription" value="1"
               <?= $checked('needs_prescription', true) ? 'checked' : '' ?>>
        Délivrance sur ordonnance
    </label>
    <small class="field-error" aria-live="polite"><?= $e($err('needs_prescription')) ?></small>
</div>

<div class="form-group span-all">
    <label for="<?= $formKey ?>_ind">Indications *</label>
    <textarea id="<?= $formKey ?>_ind" name="indications"
              rows="4" maxlength="3000" required data-validate-minlen="5" data-validate-maxlen="3000"><?= $e($val('indications')) ?></textarea>
    <small class="field-error" aria-live="polite"><?= $e($err('indications')) ?></small>
</div>

<div class="form-group span-all">
    <label for="<?= $formKey ?>_cont">Contre-indications *</label>
    <textarea id="<?= $formKey ?>_cont" name="contraindications"
              rows="4" maxlength="3000" required data-validate-minlen="5" data-validate-maxlen="3000"><?= $e($val('contraindications')) ?></textarea>
    <small class="field-error" aria-live="polite"><?= $e($err('contraindications')) ?></small>
</div>

<div class="form-group span-all">
    <label for="<?= $formKey ?>_side">Effets indésirables *</label>
    <textarea id="<?= $formKey ?>_side" name="side_effects"
              rows="4" maxlength="3000" required data-validate-minlen="5" data-validate-maxlen="3000"><?= $e($val('side_effects')) ?></textarea>
    <small class="field-error" aria-live="polite"><?= $e($err('side_effects')) ?></small>
</div>
