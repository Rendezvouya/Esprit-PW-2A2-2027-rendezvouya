<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var QuestionModel[] $questions */
/** @var array<int, QuestionAnswerModel[]> $answersByQuestion */
$questions         = $questions ?? [];
$answersByQuestion = $answersByQuestion ?? [];
$specialties       = $specialties ?? [];
$filterSpec        = (string) ($filterSpec ?? '');
$filterQuery       = (string) ($filterQuery ?? '');
$filterState       = (string) ($filterState ?? '');
$showMine          = (bool) ($showMine ?? false);
$currentUserId     = (int) ($currentUserId ?? 0);
$currentRole       = (string) ($currentRole ?? '');
$csrfToken         = (string) ($csrfToken ?? '');
$old               = $old ?? [];

$initials = static function (string $name): string {
    $parts = preg_split('/\s+/', trim($name)) ?: [];
    $out = '';
    foreach (array_slice($parts, 0, 2) as $p) {
        $out .= mb_strtoupper(mb_substr($p, 0, 1));
    }
    return $out !== '' ? $out : 'U';
};

$fmtDate = static function (string $dt): string {
    $ts = strtotime($dt);
    return $ts ? date('d/m/Y à H:i', $ts) : $dt;
};
?>

<style>
.feed-shell { max-width: 760px; margin: 0 auto; }
.feed-composer, .feed-post {
    background: #fff;
    border: 1px solid #e7e2e4;
    border-radius: 14px;
    padding: 18px 20px;
    margin-bottom: 18px;
    box-shadow: 0 2px 8px rgba(36,29,31,.04);
}
.feed-post-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 12px; }
.feed-author { display: flex; align-items: center; gap: 11px; }
.feed-avatar {
    width: 40px; height: 40px; border-radius: 50%;
    background: #b00d22; color: #fff; font-weight: 700; font-size: .88rem;
    display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0;
}
.feed-avatar--doc { background: #286e58; }
.feed-avatar--sm { width: 32px; height: 32px; font-size: .78rem; }
.feed-meta { font-size: .82rem; color: #75686b; }
.feed-title { margin: 0 0 6px; font-size: 1.08rem; color: #241d1f; }
.feed-body { margin: 0 0 10px; white-space: pre-line; line-height: 1.55; color: #2f2729; }
.feed-bar {
    display: flex; align-items: center; justify-content: space-between;
    border-top: 1px solid #f0eaec; padding-top: 10px; margin-top: 10px;
    font-size: .85rem; color: #75686b;
}
.feed-comments { margin-top: 12px; display: flex; flex-direction: column; gap: 10px; }
.feed-comment { display: flex; align-items: flex-start; gap: 9px; }
.feed-bubble {
    background: #f6f3f4; border-radius: 14px; padding: 9px 13px; flex: 1;
}
.feed-bubble--doc { background: #eef7f3; border: 1px solid #cfe7dd; }
.feed-bubble-head { display: flex; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 3px; }
.feed-bubble p { margin: 0; font-size: .92rem; white-space: pre-line; color: #241d1f; }
.feed-reply-form { display: flex; gap: 8px; margin-top: 12px; align-items: center; }
.feed-reply-form input[type="text"] {
    flex: 1; border-radius: 999px; padding: 9px 14px; border: 1px solid #dfd7d9; background: #faf7f7;
}
.feed-reply-form input[type="text"]:focus { background: #fff; outline: none; border-color: #b00d22; }
</style>

<div class="feed-shell">
    <div class="page-header" style="margin-bottom:16px;">
        <h1>Communauté santé</h1>
        <p>Partagez une question ou une expérience, et échangez avec les membres et les médecins.</p>
    </div>

    <?php require __DIR__ . '/includes/flash.php'; ?>

    <!-- Compositeur façon fil d'actualité -->
    <section class="feed-composer" aria-label="Publier dans la communauté">
        <?php if ($currentUserId > 0): ?>
            <form method="POST" action="index.php?action=question_save" data-validate="true" novalidate>
                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                <input type="hidden" name="redirect_to" value="questions">
                <div class="form-row-2" style="margin-bottom:10px;">
                    <div class="form-group" style="margin-bottom:0;">
                        <input type="text" name="title" value="<?= $e((string) ($old['title'] ?? '')) ?>"
                               required data-validate-minlen="8" maxlength="180"
                               placeholder="Titre de votre publication (ex : Douleur au genou après le sport)…">
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group" style="margin-bottom:0;">
                        <select name="specialty" required>
                            <option value="">Choisir une spécialité…</option>
                            <?php foreach ($specialties as $s): ?>
                                <option value="<?= $e($s) ?>" <?= ((string) ($old['specialty'] ?? '')) === $s ? 'selected' : '' ?>><?= $e($s) ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                </div>
                <div class="form-group" style="margin-bottom:10px;">
                    <textarea name="body" rows="3" required data-validate-minlen="20" maxlength="3000"
                              placeholder="Exprimez-vous : symptômes, question, conseil recherché…"><?= $e((string) ($old['body'] ?? '')) ?></textarea>
                    <small class="field-error" aria-live="polite"></small>
                </div>
                <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;">
                    <label class="toggle" style="margin:0;">
                        <input type="checkbox" name="is_anonymous" value="1" <?= !empty($old['is_anonymous']) ? 'checked' : '' ?>>
                        Publier en anonyme
                    </label>
                    <button type="submit" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-paper-plane" aria-hidden="true"></i> Publier
                    </button>
                </div>
            </form>
        <?php else: ?>
            <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;">
                <span class="muted">Connectez-vous pour publier un message ou commenter.</span>
                <a href="index.php?action=login" class="btn btn-primary btn-sm">Se connecter</a>
            </div>
        <?php endif; ?>
    </section>

    <!-- Filtres compacts -->
    <form method="GET" action="index.php" class="filter-bar mb-20" role="search">
        <input type="hidden" name="action" value="questions">
        <div class="search-row">
            <div class="form-group">
                <input type="search" name="q" value="<?= $e($filterQuery) ?>" placeholder="Rechercher une publication…">
            </div>
            <div class="form-group">
                <select name="specialty">
                    <option value="">Toutes spécialités</option>
                    <?php foreach ($specialties as $s): ?>
                        <option value="<?= $e($s) ?>" <?= $filterSpec === $s ? 'selected' : '' ?>><?= $e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <select name="state">
                    <option value="">Tous</option>
                    <option value="open" <?= $filterState === 'open' ? 'selected' : '' ?>>Sans commentaire</option>
                    <option value="answered" <?= $filterState === 'answered' ? 'selected' : '' ?>>Commentées</option>
                </select>
            </div>
            <button type="submit" class="btn btn-outline btn-sm">Filtrer</button>
        </div>
        <?php if ($currentUserId > 0): ?>
            <div class="toggle-row" style="margin-top:8px;">
                <label class="toggle">
                    <input type="checkbox" name="mine" value="1" data-autosubmit <?= $showMine ? 'checked' : '' ?>>
                    Mes publications seulement
                </label>
            </div>
        <?php endif; ?>
    </form>

    <!-- Fil des publications -->
    <?php if (empty($questions)): ?>
        <div class="empty-state">
            <p>Aucune publication pour le moment. Soyez le premier à lancer la discussion !</p>
        </div>
    <?php else: ?>
        <?php foreach ($questions as $q): ?>
            <?php $comments = $answersByQuestion[$q->getId()] ?? []; ?>
            <article class="feed-post" id="post-<?= $q->getId() ?>">
                <header class="feed-post-head">
                    <div class="feed-author">
                        <span class="feed-avatar"><?= $e($initials($q->getAuthorName())) ?></span>
                        <div>
                            <?php if ($q->isAnonymous()): ?>
                                <strong><?= $e($q->getAuthorName()) ?></strong>
                            <?php else: ?>
                                <a href="index.php?action=user_profile&id=<?= $q->getUserId() ?>" style="color:inherit;text-decoration:none;">
                                    <strong><?= $e($q->getAuthorName()) ?></strong>
                                </a>
                            <?php endif; ?>
                            <div class="feed-meta"><?= $e($fmtDate($q->getCreatedAt())) ?> · <span class="badge"><?= $e($q->getSpecialty()) ?></span></div>
                        </div>
                    </div>
                    <div style="display:flex;align-items:center;gap:6px;">
                        <a href="index.php?action=question_show&id=<?= $q->getId() ?>" class="btn btn-outline btn-sm" title="Ouvrir le fil">Voir</a>
                        <?php if ($currentUserId > 0 && ($q->getUserId() === $currentUserId || $currentRole === 'admin')): ?>
                            <form method="POST" action="index.php?action=question_delete" data-confirm="Supprimer cette publication ?" style="display:inline;">
                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
                                <button type="submit" class="btn btn-outline-danger btn-sm" aria-label="Supprimer">×</button>
                            </form>
                        <?php endif; ?>
                    </div>
                </header>

                <h2 class="feed-title"><?= $e($q->getTitle()) ?></h2>
                <p class="feed-body"><?= $e($q->getBody()) ?></p>
                <?php if ($q->getMedicalContext() !== ''): ?>
                    <p class="feed-meta" style="margin-bottom:8px;"><em>Contexte : <?= $e($q->getMedicalContext()) ?></em></p>
                <?php endif; ?>

                <div class="feed-bar">
                    <span><i class="fa-regular fa-comment" aria-hidden="true"></i> <?= count($comments) ?> commentaire<?= count($comments) > 1 ? 's' : '' ?></span>
                    <?php if ($q->getStatus() === 'closed'): ?>
                        <span class="badge">Clôturée</span>
                    <?php endif; ?>
                </div>

                <?php if (!empty($comments)): ?>
                    <div class="feed-comments">
                        <?php foreach ($comments as $c): ?>
                            <?php $isDoc = $c->getAuthorRole() === 'doctor'; ?>
                            <div class="feed-comment">
                                <span class="feed-avatar feed-avatar--sm <?= $isDoc ? 'feed-avatar--doc' : '' ?>"><?= $e($initials($c->getDoctorName())) ?></span>
                                <div class="feed-bubble <?= $isDoc ? 'feed-bubble--doc' : '' ?>">
                                    <div class="feed-bubble-head">
                                        <div>
                                            <a href="index.php?action=<?= $isDoc ? 'doctor_profile' : 'user_profile' ?>&id=<?= $c->getDoctorId() ?>" style="color:inherit;text-decoration:none;">
                                                <strong><?= $e($c->getDoctorName()) ?></strong>
                                            </a>
                                            <?php if ($isDoc): ?>
                                                <span class="badge badge-success" style="font-size:.72rem;margin-left:4px;">✓ Médecin<?= $c->getDoctorSpecialty() !== '' ? ' · ' . $e($c->getDoctorSpecialty()) : '' ?></span>
                                            <?php endif; ?>
                                            <span class="feed-meta" style="margin-left:6px;"><?= $e($fmtDate($c->getCreatedAt())) ?></span>
                                        </div>
                                        <?php if ($currentUserId > 0 && $c->getDoctorId() === $currentUserId): ?>
                                            <form method="POST" action="index.php?action=answer_delete" data-confirm="Supprimer ce commentaire ?" style="display:inline;">
                                                <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                                                <input type="hidden" name="answer_id" value="<?= $c->getId() ?>">
                                                <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
                                                <input type="hidden" name="redirect_to" value="questions">
                                                <button type="submit" class="btn btn-outline-danger btn-sm" style="padding:1px 7px;font-size:.75rem;">×</button>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                    <p><?= $e($c->getBody()) ?></p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ($currentUserId > 0 && in_array($q->getStatus(), ['published', 'answered'], true)): ?>
                    <form method="POST" action="index.php?action=answer_save" class="feed-reply-form">
                        <input type="hidden" name="csrf_token" value="<?= $e($csrfToken) ?>">
                        <input type="hidden" name="question_id" value="<?= $q->getId() ?>">
                        <input type="hidden" name="redirect_to" value="questions">
                        <input type="text" name="answer_body" required minlength="3" maxlength="3000" placeholder="Écrire un commentaire…">
                        <button type="submit" class="btn btn-primary btn-sm">Envoyer</button>
                    </form>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
