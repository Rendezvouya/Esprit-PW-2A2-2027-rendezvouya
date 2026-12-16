<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var QuestionModel|null $question */
$question   = $question ?? null;
$csrfToken  = (string) ($csrfToken ?? '');
$errors     = $errors ?? [];
$old        = $old ?? [];
$flashSuccess = (string) ($flashSuccess ?? '');

$isEdit = $question !== null;
$title  = $isEdit ? 'Modifier la question' : 'Poser une question médicale';

// Valeur pré-remplie : POST échoué > données existantes > vide
$val = static function (string $field, ?string $default = '') use ($old, $question): string {
    if (array_key_exists($field, $old)) return (string) $old[$field];
    if ($question !== null) {
        return match ($field) {
            'specialty'       => $question->getSpecialty(),
            'title'           => $question->getTitle(),
            'body'            => $question->getBody(),
            'medical_context' => $question->getMedicalContext(),
            default           => '',
        };
    }
    return (string) $default;
};

$isAnonymous = array_key_exists('is_anonymous', $old)
    ? (bool) $old['is_anonymous']
    : ($question !== null ? (bool) $question->getIsAnonymous() : false);

// Liste des spécialités (miroir de FrontController::getMedSpecialtyCatalog)
$specialties = [
    'Médecine Générale','Cardiologie','Dermatologie','Pédiatrie','Ophtalmologie',
    'ORL','Gynécologie','Orthopédie','Gastro-entérologie','Endocrinologie',
    'Psychiatrie','Neurologie','Psychothérapie',
];
?>

<div class="page-header">
    <h1><?= $e($title) ?></h1>
    <p>
        <a href="index.php?action=questions">← Retour aux questions</a>
    </p>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<div class="card" style="max-width:720px;margin:0 auto">
    <form method="POST" action="index.php?action=question_save" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <?php if ($isEdit): ?>
            <input type="hidden" name="question_id" value="<?= $question->getId() ?>">
        <?php endif; ?>

        <!-- Spécialité -->
        <div class="form-group">
            <label for="specialty">Spécialité médicale *</label>
            <select id="specialty" name="specialty" required>
                <option value="">— Choisissez une spécialité —</option>
                <?php foreach ($specialties as $sp): ?>
                    <option value="<?= $e($sp) ?>"<?= $val('specialty') === $sp ? ' selected' : '' ?>>
                        <?= $e($sp) ?>
                    </option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e($errors['specialty'] ?? '') ?></small>
        </div>

        <!-- Titre -->
        <div class="form-group">
            <label for="q-title">Titre de la question *</label>
            <input type="text" id="q-title" name="title"
                value="<?= $e($val('title')) ?>"
                required data-validate-minlen="5" data-validate-maxlen="180"
                placeholder="Ex. : Douleur thoracique après effort">
            <small class="field-error" aria-live="polite"><?= $e($errors['title'] ?? '') ?></small>
        </div>

        <!-- Corps de la question -->
        <div class="form-group">
            <label for="q-body">Description détaillée *</label>
            <textarea id="q-body" name="body" rows="6"
                required data-validate-minlen="20"
                placeholder="Décrivez vos symptômes, leur durée, leur intensité…"><?= $e($val('body')) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e($errors['body'] ?? '') ?></small>
        </div>

        <!-- Contexte médical (optionnel) -->
        <div class="form-group">
            <label for="q-context">Contexte médical <span class="muted">(optionnel)</span></label>
            <textarea id="q-context" name="medical_context" rows="3"
                data-validate-maxlen="500"
                placeholder="Traitements en cours, antécédents, allergies…"><?= $e($val('medical_context')) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e($errors['medical_context'] ?? '') ?></small>
        </div>

        <!-- Anonymat -->
        <div class="toggle-row">
            <label class="toggle">
                <input type="checkbox" name="is_anonymous" value="1"<?= $isAnonymous ? ' checked' : '' ?>>
                <span class="toggle-track"></span>
                <span class="toggle-label">Poster de façon anonyme</span>
            </label>
            <p class="muted" style="margin:0;font-size:.85rem">
                Votre nom sera remplacé par « Patient anonyme » pour les autres visiteurs.
            </p>
        </div>

        <div class="action-row" style="margin-top:1.5rem">
            <button type="submit" class="btn btn-primary">
                <?= $isEdit ? 'Enregistrer les modifications' : 'Soumettre la question' ?>
            </button>
            <a href="index.php?action=questions" class="btn btn-outline">Annuler</a>
        </div>
    </form>
</div>
