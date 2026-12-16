<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var QuestionModel[] $questions */
$questions   = $questions ?? [];
$specialties = $specialties ?? [];
$filterSpec  = (string) ($filterSpec ?? '');
$filterQuery = (string) ($filterQuery ?? '');
$filterState = (string) ($filterState ?? '');
$showMine    = (bool) ($showMine ?? false);
$currentUserId = (int) ($currentUserId ?? 0);
$currentRole   = (string) ($currentRole ?? '');
$csrfToken     = (string) ($csrfToken ?? '');
$errors        = $errors ?? [];
$flashSuccess  = (string) ($flashSuccess ?? '');

// Couleur du badge selon le statut
$statusBadge = static function (string $status): string {
    return match ($status) {
        'pending'   => '<span class="badge badge-warning">En attente</span>',
        'published' => '<span class="badge badge-info">Publiée</span>',
        'answered'  => '<span class="badge badge-success">Répondue</span>',
        'closed'    => '<span class="badge">Clôturée</span>',
        default     => '',
    };
};
?>

<div class="page-header">
    <h1>Questions médicales</h1>
    <p>Lisez les questions posées à nos médecins ou soumettez la vôtre.</p>
</div>

<?php require __DIR__ . '/includes/flash.php'; ?>

<form method="GET" action="index.php" class="filter-bar" data-reveal>
    <input type="hidden" name="action" value="questions">
    <?php if ($showMine): ?>
        <input type="hidden" name="mine" value="1">
    <?php endif; ?>
    <div class="search-row">
        <div class="form-group">
            <label for="q-search">Mot-clé</label>
            <input type="search" id="q-search" name="q" value="<?= $e($filterQuery) ?>" placeholder="Chercher dans les questions…">
        </div>
        <div class="form-group">
            <label for="q-spec">Spécialité</label>
            <select id="q-spec" name="specialty">
                <option value="">Toutes les spécialités</option>
                <?php foreach ($specialties as $s): ?>
                    <option value="<?= $e($s) ?>" <?= $filterSpec === $s ? 'selected' : '' ?>><?= $e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="q-state">État</label>
            <select id="q-state" name="state">
                <option value="">Tous</option>
                <option value="open" <?= $filterState === 'open' ? 'selected' : '' ?>>Sans réponse</option>
                <option value="answered" <?= $filterState === 'answered' ? 'selected' : '' ?>>Répondues</option>
            </select>
        </div>
        <div class="form-group">
            <button type="submit" class="btn btn-outline">Filtrer</button>
        </div>
    </div>

    <div class="toggle-row">
        <?php if ($currentUserId > 0): ?>
            <label class="toggle">
                <input type="checkbox" name="mine" value="1" <?= $showMine ? 'checked' : '' ?>
                    onchange="this.form.submit()">
                Mes questions seulement
            </label>
        <?php endif; ?>
        <?php if ($currentUserId > 0): ?>
            <a href="index.php?action=question_form" class="btn btn-primary btn-sm">Poser une question</a>
        <?php else: ?>
            <a href="index.php?action=login" class="btn btn-primary btn-sm">Connectez-vous pour poser une question</a>
        <?php endif; ?>
    </div>
</form>

<?php if (empty($questions)): ?>
    <div class="empty-state">
        <p>Aucune question ne correspond à vos critères.</p>
        <?php if ($currentUserId > 0): ?>
            <a href="index.php?action=question_form" class="btn btn-primary">Poser la première question</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <ul class="rule-list" aria-label="Liste des questions médicales">
        <?php foreach ($questions as $q): ?>
            <li>
                <a href="index.php?action=question_show&id=<?= $q->getId() ?>" class="rule-link">
                    <span>
                        <?= $e($q->getTitle()) ?>
                        <?php if ($showMine): ?>
                            <?= $statusBadge($q->getStatus()) ?>
                        <?php endif; ?>
                    </span>
                    <span class="badge-row">
                        <span class="badge"><?= $e($q->getSpecialty()) ?></span>
                        <?php if ($q->getAnswerCount() > 0): ?>
                            <span class="badge badge-success mono">
                                <?= $q->getAnswerCount() ?> réponse<?= $q->getAnswerCount() > 1 ? 's' : '' ?>
                            </span>
                        <?php else: ?>
                            <span class="badge badge-warning">Sans réponse</span>
                        <?php endif; ?>
                    </span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
<?php endif; ?>
