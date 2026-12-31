<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var QuestionModel $question */
/** @var QuestionAnswerModel[] $answers */
$answers       = $answers ?? [];
$editAnswer    = (int) ($editAnswer ?? 0);
$currentUserId = (int) ($currentUserId ?? 0);
$currentRole   = (string) ($currentRole ?? '');
$csrfToken     = (string) ($csrfToken ?? '');
$errors        = $errors ?? [];
$old           = $old ?? [];
$flashSuccess  = (string) ($flashSuccess ?? '');

// Quelle forme a été soumise lors du dernier POST échoué ?
$oldForm = (string) ($old['form'] ?? '');
?>

<nav aria-label="Fil d'Ariane" style="margin-bottom:1rem">
    <a href="index.php?action=questions">← Questions médicales</a>
</nav>

<?php require __DIR__ . '/includes/flash.php'; ?>

<article class="card" aria-labelledby="q-title">
    <header>
        <div class="badge-row">
            <span class="badge"><?= $e($question->getSpecialty()) ?></span>
            <?php if ($question->getStatus() === 'answered'): ?>
                <span class="badge badge-success">Répondue</span>
            <?php elseif ($question->getStatus() === 'closed'): ?>
                <span class="badge">Clôturée</span>
            <?php elseif ($question->getStatus() === 'pending'): ?>
                <span class="badge badge-warning">En attente de validation</span>
            <?php endif; ?>
        </div>
        <h1 id="q-title"><?= $e($question->getTitle()) ?></h1>
        <p class="muted">
            Posée par <strong><?= $e($question->getAuthorName()) ?></strong> —
            <time datetime="<?= $e(substr($question->getCreatedAt(), 0, 10)) ?>"><?= $e(substr($question->getCreatedAt(), 0, 10)) ?></time>
        </p>
    </header>

    <div class="prose">
        <p><?= nl2br($e($question->getBody())) ?></p>
    </div>

    <?php if ($question->getMedicalContext() !== ''): ?>
    <details style="margin-top:1rem">
        <summary>Contexte médical</summary>
        <div class="detail-list" style="margin-top:0.75rem">
            <p><?= nl2br($e($question->getMedicalContext())) ?></p>
        </div>
    </details>
    <?php endif; ?>

    <?php if ($question->getUserId() === $currentUserId && in_array($question->getStatus(), ['pending','published'], true) && $question->getAnswerCount() === 0): ?>
    <div class="action-row" style="margin-top:1rem">
        <a href="index.php?action=question_form&id=<?= $question->getId() ?>" class="btn btn-outline btn-sm">Modifier</a>
        <form method="POST" action="index.php?action=question_delete"
              data-confirm="Supprimer cette question définitivement ?" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
            <input type="hidden" name="question_id" value="<?= $question->getId() ?>">
            <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
        </form>
    </div>
    <?php endif; ?>
</article>

<!-- Réponses des médecins -->
<section aria-labelledby="answers-heading" style="margin-top:2rem">
    <h2 id="answers-heading">
        <?php if (count($answers) === 0): ?>Aucune réponse pour le moment<?php else: ?>
            <?= count($answers) ?> réponse<?= count($answers) > 1 ? 's' : '' ?> de médecin<?= count($answers) > 1 ? 's' : '' ?>
        <?php endif; ?>
    </h2>

    <?php if (empty($answers)): ?>
        <div class="empty-state"><p>Aucun médecin n'a encore répondu à cette question.</p></div>
    <?php endif; ?>

    <?php foreach ($answers as $ans): ?>
        <?php
        // Afficher le formulaire d'édition si :
        // - ?edit_answer=ID dans l'URL, ou
        // - le dernier POST a échoué sur ce formulaire (old['form'] = 'edit_answer' + old['answer_id'] = ce même ID)
        $isEditing = ($currentUserId > 0 && $currentUserId === $ans->getDoctorId())
            && ($editAnswer === $ans->getId()
                || ($oldForm === 'edit_answer' && (int) ($old['answer_id'] ?? 0) === $ans->getId()));
        $isDoc = $ans->getAuthorRole() === 'doctor';
        ?>
        <div class="answer">
            <div class="answer-author">
                <strong>
                    <?php if ($isDoc): ?>
                        <a href="index.php?action=doctor_profile&id=<?= $ans->getDoctorId() ?>">
                            <?= $e($ans->getDoctorName()) ?>
                        </a>
                    <?php else: ?>
                        <a href="index.php?action=user_profile&id=<?= $ans->getDoctorId() ?>">
                            <?= $e($ans->getDoctorName()) ?>
                        </a>
                    <?php endif; ?>
                </strong>
                <?php if ($isDoc): ?>
                    <span class="badge badge-success">✓ Médecin<?= $ans->getDoctorSpecialty() !== '' ? ' · ' . $e($ans->getDoctorSpecialty()) : '' ?></span>
                <?php endif; ?>
                <time class="muted" style="margin-left:auto"><?= $e(substr($ans->getCreatedAt(), 0, 10)) ?></time>
            </div>

            <?php if ($isEditing): ?>
                <form method="POST" action="index.php?action=answer_save" data-validate="true" novalidate>
                    <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                    <input type="hidden" name="form" value="edit_answer">
                    <input type="hidden" name="answer_id" value="<?= $ans->getId() ?>">
                    <input type="hidden" name="question_id" value="<?= $question->getId() ?>">
                    <div class="form-group">
                        <label for="edit-ans-<?= $ans->getId() ?>">Modifier la réponse *</label>
                        <textarea id="edit-ans-<?= $ans->getId() ?>" name="answer_body" rows="4"
                            required data-validate-minlen="3" data-validate-maxlen="3000"
                            ><?= $e($oldForm === 'edit_answer' ? (string) ($old['answer_body'] ?? '') : $ans->getBody()) ?></textarea>
                        <small class="field-error" aria-live="polite"><?= $e($oldForm === 'edit_answer' ? (string) ($errors['answer_body'] ?? '') : '') ?></small>
                    </div>
                    <div class="action-row">
                        <button type="submit" class="btn btn-primary btn-sm">Enregistrer</button>
                        <a href="index.php?action=question_show&id=<?= $question->getId() ?>" class="btn btn-outline btn-sm">Annuler</a>
                    </div>
                </form>
            <?php else: ?>
                <div class="prose"><?= nl2br($e($ans->getBody())) ?></div>
                <?php if ($currentUserId > 0 && $currentUserId === $ans->getDoctorId()): ?>
                <div class="action-row" style="margin-top:0.75rem">
                    <a href="index.php?action=question_show&id=<?= $question->getId() ?>&edit_answer=<?= $ans->getId() ?>"
                       class="btn btn-outline btn-sm">Modifier</a>
                    <form method="POST" action="index.php?action=answer_delete"
                          data-confirm="Supprimer cette réponse ?" data-validate="true" novalidate>
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="answer_id" value="<?= $ans->getId() ?>">
                        <input type="hidden" name="question_id" value="<?= $question->getId() ?>">
                        <button type="submit" class="btn btn-outline-danger btn-sm">Supprimer</button>
                    </form>
                </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>

    <?php if ($currentUserId > 0
            && in_array($question->getStatus(), ['published','answered'], true)
            && $editAnswer === 0 && $oldForm !== 'edit_answer'): ?>
        <div class="answer" style="border-top:2px solid var(--primary)">
            <h3>Ajouter un commentaire</h3>
            <form method="POST" action="index.php?action=answer_save" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="form" value="new_answer">
                <input type="hidden" name="question_id" value="<?= $question->getId() ?>">
                <div class="form-group">
                    <label for="new-answer-body">Votre commentaire *</label>
                    <textarea id="new-answer-body" name="answer_body" rows="4"
                        required data-validate-minlen="3" data-validate-maxlen="3000"
                        placeholder="Écrivez votre commentaire ou réponse…"
                        ><?= $e($oldForm === 'new_answer' ? (string) ($old['answer_body'] ?? '') : '') ?></textarea>
                    <small class="field-error" aria-live="polite"><?= $e($oldForm === 'new_answer' ? (string) ($errors['answer_body'] ?? '') : '') ?></small>
                </div>
                <button type="submit" class="btn btn-primary">Publier la réponse</button>
            </form>
        </div>
    <?php endif; ?>
</section>

<!-- Avertissement légal obligatoire -->
<aside class="duty-card" style="margin-top:2rem" role="note" aria-label="Avertissement">
    <p>
        Les réponses publiées sur Rendezvouya ne remplacent pas une consultation médicale.
        En cas d'urgence, appelez le SAMU au <strong class="mono">190</strong>.
    </p>
</aside>
