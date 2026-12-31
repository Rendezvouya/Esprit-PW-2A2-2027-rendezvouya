<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');

/** @var UserModel $profileUser */
/** @var ?UserModel $employerDoctor */
/** @var QuestionModel[] $publicPosts */
$profileUser    = $profileUser;
$employerDoctor = $employerDoctor ?? null;
$publicPosts    = $publicPosts ?? [];
$canSeePrivate  = (bool) ($canSeePrivate ?? false);
$isSelf         = (bool) ($isSelf ?? false);

$roleMeta = match ($profileUser->getRole()) {
    'doctor'    => ['Médecin', 'badge-success'],
    'secretary' => ['Secrétaire médicale', 'badge-info'],
    'clinic'    => ['Clinique / Établissement', 'badge-info'],
    'admin'     => ['Administrateur', 'badge-warning'],
    default     => ['Patient / Membre', 'badge'],
};

$name = $profileUser->getDisplayName();
$parts = preg_split('/\s+/', trim($name)) ?: [];
$initials = '';
foreach (array_slice($parts, 0, 2) as $p) {
    $initials .= mb_strtoupper(mb_substr($p, 0, 1));
}
$initials = $initials !== '' ? $initials : 'U';
?>

<div style="max-width:860px;margin:0 auto;">
    <div style="margin-bottom:14px;">
        <a href="javascript:history.back()" class="btn btn-outline btn-sm">← Retour</a>
    </div>

    <section class="card mb-20" style="padding:24px;">
        <div style="display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:16px;">
            <div style="display:flex;align-items:center;gap:16px;">
                <?php if ($profileUser->getAvatarPath() !== ''): ?>
                    <img src="<?= $e($profileUser->getAvatarPath()) ?>" alt="<?= $e($name) ?>"
                         style="width:72px;height:72px;border-radius:50%;object-fit:cover;border:2px solid #eadfe1;">
                <?php else: ?>
                    <div style="width:72px;height:72px;border-radius:50%;background:<?= $profileUser->getRole() === 'doctor' ? '#286e58' : '#b00d22' ?>;color:#fff;font-weight:700;font-size:1.45rem;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
                        <?= $e($initials) ?>
                    </div>
                <?php endif; ?>
                <div>
                    <h1 style="margin:0 0 4px;font-size:1.45rem;"><?= $e($name) ?></h1>
                    <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                        <span class="muted">@<?= $e($profileUser->getUsername()) ?></span>
                        <span class="badge <?= $e($roleMeta[1]) ?>"><?= $e($roleMeta[0]) ?></span>
                        <?php if ($profileUser->getSpecialty() !== ''): ?>
                            <span class="badge"><?= $e($profileUser->getSpecialty()) ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <div style="display:flex;gap:8px;flex-wrap:wrap;">
                <?php if ($profileUser->getRole() === 'doctor'): ?>
                    <a href="index.php?action=doctor_profile&id=<?= $profileUser->getId() ?>" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Cabinet & Rendez-vous
                    </a>
                <?php endif; ?>
                <?php if ($isSelf): ?>
                    <a href="index.php?action=profile" class="btn btn-outline btn-sm">Modifier mon profil</a>
                <?php endif; ?>
            </div>
        </div>

        <?php if ($profileUser->getBio() !== ''): ?>
            <p style="margin:18px 0 0;line-height:1.6;color:#2f2729;white-space:pre-line;"><?= $e($profileUser->getBio()) ?></p>
        <?php endif; ?>

        <div class="grid-3" style="margin-top:20px;padding-top:16px;border-top:1px solid #f0eaec;gap:14px;">
            <div>
                <div class="muted" style="font-size:.82rem;">Gouvernorat</div>
                <strong><?= $e($profileUser->getGovernorate() ?: 'Tunisie') ?></strong>
            </div>
            <div>
                <div class="muted" style="font-size:.82rem;">Membre depuis</div>
                <strong><?= $profileUser->getCreatedAt() !== '' ? date('d/m/Y', (int) strtotime($profileUser->getCreatedAt())) : '—' ?></strong>
            </div>
            <?php if ($employerDoctor !== null): ?>
                <div>
                    <div class="muted" style="font-size:.82rem;">Cabinet rattaché</div>
                    <strong>
                        <a href="index.php?action=doctor_profile&id=<?= $employerDoctor->getId() ?>">
                            <?= $e($employerDoctor->getDisplayName()) ?>
                        </a>
                    </strong>
                </div>
            <?php elseif ($profileUser->getRole() === 'doctor'): ?>
                <div>
                    <div class="muted" style="font-size:.82rem;">Tarif / CNAM</div>
                    <strong><?= number_format($profileUser->getConsultationFee(), 0) ?> TND · <?= $e($profileUser->getCnamMode()) ?></strong>
                </div>
            <?php else: ?>
                <div>
                    <div class="muted" style="font-size:.82rem;">Publications publiques</div>
                    <strong><?= count($publicPosts) ?></strong>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <?php if ($canSeePrivate): ?>
        <section class="card mb-20" style="padding:20px 24px;">
            <h2 style="margin:0 0 12px;font-size:1.1rem;">Coordonnées & Informations médicales</h2>
            <div class="grid-3" style="gap:14px;">
                <div>
                    <div class="muted" style="font-size:.82rem;">Email</div>
                    <strong><?= $e($profileUser->getEmail()) ?></strong>
                </div>
                <div>
                    <div class="muted" style="font-size:.82rem;">Téléphone</div>
                    <strong class="mono"><?= $e($profileUser->getPhone() ?: '—') ?></strong>
                </div>
                <div>
                    <div class="muted" style="font-size:.82rem;">Adresse</div>
                    <strong><?= $e($profileUser->getAddress() ?: '—') ?></strong>
                </div>
                <div>
                    <div class="muted" style="font-size:.82rem;">Groupe sanguin</div>
                    <strong><?= $e($profileUser->getBloodGroup() ?: 'Non renseigné') ?></strong>
                </div>
                <div>
                    <div class="muted" style="font-size:.82rem;">Allergies</div>
                    <strong><?= $e($profileUser->getAllergies() ?: 'Aucune') ?></strong>
                </div>
                <div>
                    <div class="muted" style="font-size:.82rem;">Maladies chroniques</div>
                    <strong><?= $e($profileUser->getChronicConditions() ?: 'Aucune') ?></strong>
                </div>
            </div>
        </section>
    <?php endif; ?>

    <section class="card" style="padding:20px 24px;">
        <h2 style="margin:0 0 12px;font-size:1.1rem;">Publications dans la communauté</h2>
        <?php if (empty($publicPosts)): ?>
            <p class="muted" style="margin:0;">Aucune publication publique pour le moment.</p>
        <?php else: ?>
            <ul class="rule-list">
                <?php foreach ($publicPosts as $post): ?>
                    <li>
                        <a href="index.php?action=question_show&id=<?= $post->getId() ?>" class="rule-link">
                            <span><?= $e($post->getTitle()) ?></span>
                            <span class="badge-row">
                                <span class="badge"><?= $e($post->getSpecialty()) ?></span>
                                <span class="badge badge-success mono"><?= $post->getAnswerCount() ?> comm.</span>
                            </span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>
