<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var QuestionModel[]       $questions */
/** @var QuestionAnswerModel[] $answers   */
/** @var UserModel[]           $doctors   */
$questions    = $questions ?? [];
$answers      = $answers ?? [];
$doctors      = $doctors ?? [];
$specialties  = $specialties ?? [];
$filterStatus = (string) ($filterStatus ?? '');
$filterQuery  = (string) ($filterQuery ?? '');
$editId       = (int) ($editId ?? 0);
$editAnswerId = (int) ($editAnswerId ?? 0);
$csrfToken    = (string) ($csrfToken ?? '');
$errors       = $errors ?? [];
$old          = $old ?? [];
$pageHeading  = (string) ($pageHeading ?? 'Questions & réponses médicales');

// Question en cours d'édition
$editQuestion = null;
if ($editId > 0) {
    foreach ($questions as $q) {
        if ($q->getId() === $editId) {
            $editQuestion = $q;
            break;
        }
    }
}

// Réponse en cours d'édition
$editAnswer = null;
if ($editAnswerId > 0) {
    foreach ($answers as $ans) {
        if ($ans->getId() === $editAnswerId) {
            $editAnswer = $ans;
            break;
        }
    }
}

// Compteurs KPI
$statusCounts = ['pending' => 0, 'published' => 0, 'answered' => 0, 'closed' => 0];
foreach ($questions as $q) {
    if (isset($statusCounts[$q->getStatus()])) {
        $statusCounts[$q->getStatus()]++;
    }
}

// Isolation des erreurs et valeurs rejetées par formulaire
$qOld    = ($old['form'] ?? '') === 'admin_question' ? $old    : [];
$qErrors = ($old['form'] ?? '') === 'admin_question' ? $errors : [];
$aOld    = ($old['form'] ?? '') === 'admin_answer'   ? $old    : [];
$aErrors = ($old['form'] ?? '') === 'admin_answer'   ? $errors : [];

// Valeurs pré-remplies du formulaire question
$qSpec   = (string) ($qOld['specialty']       ?? ($editQuestion ? $editQuestion->getSpecialty()      : ''));
$qTitle  = (string) ($qOld['title']           ?? ($editQuestion ? $editQuestion->getTitle()          : ''));
$qBody   = (string) ($qOld['body']            ?? ($editQuestion ? $editQuestion->getBody()           : ''));
$qCtx    = (string) ($qOld['medical_context'] ?? ($editQuestion ? $editQuestion->getMedicalContext() : ''));
$qStatus = (string) ($qOld['status']          ?? ($editQuestion ? $editQuestion->getStatus()         : 'published'));
$qAnon   = $qOld !== [] ? !empty($qOld['is_anonymous']) : ($editQuestion ? $editQuestion->isAnonymous() : false);

// Valeurs pré-remplies du formulaire réponse
$aQuestionId = (int)    ($aOld['question_id']   ?? ($editAnswer ? $editAnswer->getQuestionId() : 0));
$aDoctorId   = (int)    ($aOld['doctor_id']     ?? ($editAnswer ? $editAnswer->getDoctorId()   : 0));
$aStatus     = (string) ($aOld['answer_status'] ?? ($editAnswer ? $editAnswer->getStatus()     : 'published'));
$aBody       = (string) ($aOld['answer_body']   ?? ($editAnswer ? $editAnswer->getBody()       : ''));

$statusBadgeClass = static fn (string $status): string => match ($status) {
    'pending'   => 'badge-warning',
    'published' => 'badge-info',
    'answered'  => 'badge-success',
    default     => '',
};
?>

<h1><?= $e($pageHeading) ?></h1>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- KPIs -->
<section class="kpi-grid mb-20">
    <div class="kpi-card">
        <span class="kpi-label">En attente</span>
        <strong class="kpi-value"><?= $statusCounts['pending'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Publiées</span>
        <strong class="kpi-value"><?= $statusCounts['published'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Répondues</span>
        <strong class="kpi-value"><?= $statusCounts['answered'] ?></strong>
    </div>
    <div class="kpi-card">
        <span class="kpi-label">Réponses totales</span>
        <strong class="kpi-value"><?= count($answers) ?></strong>
    </div>
</section>

<!-- Onglets de filtre statut -->
<div class="admin-tabs mb-16">
    <a href="index.php?action=admin_questions" class="admin-tab <?= $filterStatus === '' ? 'active' : '' ?>">Toutes</a>
    <?php foreach (QuestionController::STATUSES as $stKey => $stLabel): ?>
        <a href="index.php?action=admin_questions&status=<?= $e($stKey) ?>"
           class="admin-tab <?= $filterStatus === $stKey ? 'active' : '' ?>">
            <?= $e($stLabel) ?>
        </a>
    <?php endforeach; ?>
    <a href="index.php?action=admin_questions#answers" class="admin-tab">Réponses (<?= count($answers) ?>)</a>
</div>

<!-- Recherche questions -->
<form method="GET" action="index.php" class="filter-bar mb-20">
    <input type="hidden" name="action" value="admin_questions">
    <?php if ($filterStatus !== ''): ?>
        <input type="hidden" name="status" value="<?= $e($filterStatus) ?>">
    <?php endif; ?>
    <div class="search-row">
        <div class="form-group">
            <label for="aq_q">Rechercher dans les questions</label>
            <input type="search" id="aq_q" name="q" value="<?= $e($filterQuery) ?>" placeholder="Titre ou contenu…">
        </div>
        <button type="submit" class="btn btn-primary btn-sm">Filtrer</button>
        <?php if ($filterQuery !== '' || $filterStatus !== ''): ?>
            <a href="index.php?action=admin_questions" class="btn btn-outline btn-sm">Réinitialiser</a>
        <?php endif; ?>
    </div>
</form>

<!-- ===== TABLE DES QUESTIONS ===== -->
<section class="admin-card mb-24">
    <div class="admin-card-header">
        <h2>Questions médicales (<?= count($questions) ?>)</h2>
    </div>

    <?php if (empty($questions)): ?>
        <p class="muted">Aucune question trouvée pour ce filtre.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Auteur</th>
                        <th>Spécialité</th>
                        <th>Titre</th>
                        <th>Rép.</th>
                        <th>Statut</th>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($questions as $q): ?>
                        <tr>
                            <td data-label="#"><?= $q->getId() ?></td>
                            <td data-label="Auteur">
                                <?= $e($q->getAuthorName()) ?>
                                <?php if ($q->isAnonymous()): ?>
                                    <span class="badge">Anonyme</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Spécialité"><?= $e($q->getSpecialty()) ?></td>
                            <td data-label="Titre">
                                <a href="index.php?action=question_show&id=<?= $q->getId() ?>">
                                    <strong><?= $e($q->getTitle()) ?></strong>
                                </a>
                            </td>
                            <td data-label="Rép." class="mono"><?= $q->getAnswerCount() ?></td>
                            <td data-label="Statut">
                                <span class="badge <?= $statusBadgeClass($q->getStatus()) ?>">
                                    <?= $e(QuestionController::STATUSES[$q->getStatus()] ?? $q->getStatus()) ?>
                                </span>
                            </td>
                            <td class="table-actions">
                                <?php if ($q->getStatus() !== 'published' && $q->getStatus() !== 'answered'): ?>
                                    <form method="POST" action="index.php?action=admin_question_status" style="display:inline" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
                                        <input type="hidden" name="status" value="published">
                                        <button type="submit" class="btn btn-outline btn-sm">Publier</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($q->getStatus() !== 'closed'): ?>
                                    <form method="POST" action="index.php?action=admin_question_status" style="display:inline" data-validate="true" novalidate>
                                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                        <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
                                        <input type="hidden" name="status" value="closed">
                                        <button type="submit" class="btn btn-outline btn-sm">Clôturer</button>
                                    </form>
                                <?php endif; ?>
                                <a href="index.php?action=admin_questions&edit=<?= $q->getId() ?>#question-form"
                                   class="btn btn-outline btn-sm">Modifier</a>
                                <form method="POST" action="index.php?action=admin_question_delete" style="display:inline"
                                      data-confirm="Supprimer la question #<?= $q->getId() ?> et toutes ses réponses ?" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- ===== FORMULAIRE QUESTION (CRÉATION / ÉDITION) ===== -->
<section class="admin-card mb-32" id="question-form">
    <div class="admin-card-header">
        <h2><?= $editQuestion !== null ? 'Modifier la question #' . $editQuestion->getId() : 'Créer une question médicale' ?></h2>
    </div>

    <form method="POST" action="index.php?action=admin_question_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="admin_question">
        <?php if ($editQuestion !== null): ?>
            <input type="hidden" name="question_id" value="<?= $editQuestion->getId() ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="aq_spec">Spécialité *</label>
            <select id="aq_spec" name="specialty" required>
                <option value="">— Choisir une spécialité —</option>
                <?php foreach ($specialties as $spec): ?>
                    <option value="<?= $e($spec) ?>" <?= $qSpec === $spec ? 'selected' : '' ?>><?= $e($spec) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($qErrors['specialty'] ?? '')) ?></small>
        </div>

        <div class="form-group">
            <label for="aq_status">Statut *</label>
            <select id="aq_status" name="status" required>
                <?php foreach (QuestionController::STATUSES as $stKey => $stLabel): ?>
                    <option value="<?= $e($stKey) ?>" <?= $qStatus === $stKey ? 'selected' : '' ?>><?= $e($stLabel) ?></option>
                <?php endforeach; ?>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($qErrors['status'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="aq_title">Titre * <span class="muted">(5 à 180 caractères)</span></label>
            <input type="text" id="aq_title" name="title" data-validate-type="text" value="<?= $e($qTitle) ?>"
                   required data-validate-minlen="5" data-validate-maxlen="180" maxlength="180">
            <small class="field-error" aria-live="polite"><?= $e((string) ($qErrors['title'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="aq_body">Contenu de la question * <span class="muted">(minimum 20 caractères)</span></label>
            <textarea id="aq_body" name="body" rows="4" required data-validate-minlen="20"><?= $e($qBody) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e((string) ($qErrors['body'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="aq_ctx">Contexte médical (optionnel)</label>
            <input type="text" id="aq_ctx" name="medical_context" value="<?= $e($qCtx) ?>"
                   placeholder="Âge, traitements, antécédents…" data-validate-maxlen="500" maxlength="500">
            <small class="field-error" aria-live="polite"><?= $e((string) ($qErrors['medical_context'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label class="toggle">
                <input type="checkbox" name="is_anonymous" value="1" <?= $qAnon ? 'checked' : '' ?>>
                Afficher comme « Patient anonyme » en Front Office
            </label>
        </div>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editQuestion !== null ? 'Enregistrer la question' : 'Créer la question' ?>
            </button>
            <?php if ($editQuestion !== null): ?>
                <a href="index.php?action=admin_questions" class="btn btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</section>

<!-- ===== TABLE DES RÉPONSES ===== -->
<section class="admin-card mb-24" id="answers">
    <div class="admin-card-header">
        <h2>Réponses des médecins (<?= count($answers) ?>)</h2>
    </div>

    <?php if (empty($answers)): ?>
        <p class="muted">Aucune réponse enregistrée.</p>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Question</th>
                        <th>Médecin</th>
                        <th>Extrait</th>
                        <th>Statut</th>
                        <th class="table-actions">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($answers as $ans): ?>
                        <tr>
                            <td data-label="#"><?= $ans->getId() ?></td>
                            <td data-label="Question"><?= $e(mb_substr($ans->getQuestionTitle(), 0, 50)) ?><?= mb_strlen($ans->getQuestionTitle()) > 50 ? '…' : '' ?></td>
                            <td data-label="Médecin">
                                <strong><?= $e($ans->getDoctorName()) ?></strong><br>
                                <small class="muted"><?= $e($ans->getDoctorSpecialty()) ?></small>
                            </td>
                            <td data-label="Extrait">
                                <span title="<?= $e($ans->getBody()) ?>">
                                    <?= $e(mb_substr($ans->getBody(), 0, 70)) ?><?= mb_strlen($ans->getBody()) > 70 ? '…' : '' ?>
                                </span>
                            </td>
                            <td data-label="Statut">
                                <span class="badge <?= $ans->getStatus() === 'published' ? 'badge-success' : 'badge-warning' ?>">
                                    <?= $ans->getStatus() === 'published' ? 'Publiée' : 'Masquée' ?>
                                </span>
                            </td>
                            <td class="table-actions">
                                <a href="index.php?action=admin_questions&edit_answer=<?= $ans->getId() ?>#answer-form"
                                   class="btn btn-outline btn-sm">Modifier</a>
                                <form method="POST" action="index.php?action=admin_answer_delete" style="display:inline"
                                      data-confirm="Supprimer la réponse #<?= $ans->getId() ?> ?" data-validate="true" novalidate>
                                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                    <input type="hidden" name="answer_id" value="<?= $ans->getId() ?>">
                                    <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<!-- ===== FORMULAIRE RÉPONSE (CRÉATION / ÉDITION) ===== -->
<section class="admin-card" id="answer-form">
    <div class="admin-card-header">
        <h2><?= $editAnswer !== null ? 'Modifier la réponse #' . $editAnswer->getId() : 'Ajouter une réponse médicale' ?></h2>
    </div>

    <form method="POST" action="index.php?action=admin_answer_save" class="admin-form-grid" data-validate="true" novalidate>
        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
        <input type="hidden" name="form" value="admin_answer">
        <?php if ($editAnswer !== null): ?>
            <input type="hidden" name="answer_id" value="<?= $editAnswer->getId() ?>">
            <input type="hidden" name="question_id" value="<?= $editAnswer->getQuestionId() ?>">
            <input type="hidden" name="doctor_id" value="<?= $editAnswer->getDoctorId() ?>">
        <?php endif; ?>

        <?php if ($editAnswer === null): ?>
            <div class="form-group">
                <label for="aa_q">Question *</label>
                <select id="aa_q" name="question_id" required>
                    <option value="">— Choisir une question —</option>
                    <?php foreach ($questions as $q): ?>
                        <option value="<?= $q->getId() ?>" <?= $aQuestionId === $q->getId() ? 'selected' : '' ?>>
                            #<?= $q->getId() ?> — <?= $e(mb_substr($q->getTitle(), 0, 70)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"><?= $e((string) ($aErrors['question_id'] ?? '')) ?></small>
            </div>

            <div class="form-group">
                <label for="aa_doc">Médecin *</label>
                <select id="aa_doc" name="doctor_id" required>
                    <option value="">— Choisir un médecin —</option>
                    <?php foreach ($doctors as $doc): ?>
                        <option value="<?= $doc->getId() ?>" <?= $aDoctorId === $doc->getId() ? 'selected' : '' ?>>
                            <?= $e($doc->getDisplayName() . ' (' . $doc->getSpecialty() . ')') ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <small class="field-error" aria-live="polite"><?= $e((string) ($aErrors['doctor_id'] ?? '')) ?></small>
            </div>
        <?php else: ?>
            <p class="span-all muted">
                Question : <strong><?= $e($editAnswer->getQuestionTitle()) ?></strong> &bull;
                Médecin : <strong><?= $e($editAnswer->getDoctorName()) ?></strong>
            </p>
        <?php endif; ?>

        <div class="form-group">
            <label for="aa_status">Statut *</label>
            <select id="aa_status" name="answer_status" required>
                <option value="published" <?= $aStatus === 'published' ? 'selected' : '' ?>>Publiée</option>
                <option value="hidden"    <?= $aStatus === 'hidden'    ? 'selected' : '' ?>>Masquée</option>
            </select>
            <small class="field-error" aria-live="polite"><?= $e((string) ($aErrors['answer_status'] ?? '')) ?></small>
        </div>

        <div class="form-group span-all">
            <label for="aa_body">Réponse * <span class="muted">(10 à 3 000 caractères)</span></label>
            <textarea id="aa_body" name="answer_body" rows="5" required
                      data-validate-minlen="10" data-validate-maxlen="3000"><?= $e($aBody) ?></textarea>
            <small class="field-error" aria-live="polite"><?= $e((string) ($aErrors['answer_body'] ?? '')) ?></small>
        </div>

        <div class="action-row span-all">
            <button type="submit" class="btn btn-primary">
                <?= $editAnswer !== null ? 'Enregistrer la réponse' : 'Ajouter la réponse' ?>
            </button>
            <?php if ($editAnswer !== null): ?>
                <a href="index.php?action=admin_questions#answers" class="btn btn-outline">Annuler</a>
            <?php endif; ?>
        </div>
    </form>
</section>
