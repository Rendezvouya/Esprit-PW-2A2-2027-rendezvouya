<?php
$isLogged = isset($_SESSION['user_id'], $_SESSION['role']);
$currentPage = (string) ($currentPage ?? 'home');
$role = (string) ($_SESSION['role'] ?? '');
$displayName = htmlspecialchars((string) ($_SESSION['full_name'] ?? ($_SESSION['username'] ?? '')), ENT_QUOTES, 'UTF-8');
$cartCount = (int) ($cartCount ?? 0);

// Liens publics : action => [icône, libellé]
$publicLinks = [
    'directory'   => ['fa-user-doctor', 'Médecins'],
    'body_map'    => ['fa-cube', 'Corps 3D'],
    'pharmacies'  => ['fa-prescription-bottle-medical', 'Pharmacies'],
    'medications' => ['fa-pills', 'Médicaments'],
    'store'       => ['fa-kit-medical', 'Parapharmacie'],
    'questions'   => ['fa-comments', 'Questions'],
    'blood_drives' => ['fa-droplet', 'Don du sang'],
];
if (!$isLogged) {
    unset($publicLinks['store']); // la parapharmacie demande un compte
}

// Liens du menu « Mon espace » : action => [icône, libellé], selon le rôle
$patientLinks = [
    'user_space' => ['fa-calendar-check', 'Ma fiche & mes rendez-vous'],
    'medical_passport' => ['fa-id-card', 'Passeport médical & carte ICE'],
    'assistant'  => ['fa-comment-medical', 'Assistant symptômes'],
    'offers'     => ['fa-briefcase-medical', 'Offres des cliniques'],
    'store'      => ['fa-kit-medical', 'Parapharmacie'],
];
$spaceLinks = match ($role) {
    'admin'     => ['admin_space' => ['fa-shield-halved', 'Back Office']] + $patientLinks,
    'doctor'    => ['doctor_space' => ['fa-stethoscope', 'Mon cabinet'], 'medication_form' => ['fa-pills', 'Ajouter un médicament']] + $patientLinks,
    'secretary' => ['secretary_space' => ['fa-clipboard-user', 'Espace secrétaire']],
    'clinic'    => ['clinic_space' => ['fa-hospital-user', 'Espace clinique'], 'my_facilities' => ['fa-house-medical', 'Mes établissements & gardes']] + $patientLinks,
    default     => $patientLinks,
};
$roleLabel = ['admin' => 'Admin', 'doctor' => 'Médecin', 'secretary' => 'Secrétaire', 'clinic' => 'Clinique'][$role] ?? 'Patient';
$spaceLinks['profile'] = ['fa-user-pen', 'Mon profil'];
?>
<header class="fo-navbar" id="site-header">
    <div class="container nav-inner">
        <a href="index.php?action=home" class="brand-logo">
            <span class="brand-icon"><img src="assets/img/brand-icon.png" alt=""></span>
            <span>Rendezvouya</span>
        </a>

        <button type="button" id="nav-toggle" class="nav-toggle" aria-expanded="false" aria-controls="primary-nav-links">
            <i class="fa-solid fa-bars" aria-hidden="true"></i> Menu
        </button>

        <nav id="primary-nav-links" class="nav-links" aria-label="Navigation principale">
            <?php foreach ($publicLinks as $page => [$icon, $label]): ?>
                <a href="index.php?action=<?= $page ?>"
                   class="nav-link <?= $page === 'pharmacies' ? 'nav-link--garde' : '' ?> <?= $page === $currentPage ? 'active' : '' ?>"
                   <?= $page === $currentPage ? 'aria-current="page"' : '' ?>>
                    <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i>
                    <span><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?></span>
                </a>
            <?php endforeach; ?>
        </nav>

        <div class="nav-user-actions">
            <button type="button" class="palette-trigger" data-open-palette aria-haspopup="dialog" aria-keyshortcuts="Control+K" title="Rechercher une page (Ctrl+K)" hidden>
                <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> <span>Rechercher</span> <kbd aria-hidden="true">Ctrl K</kbd>
            </button>
            <?php if ($isLogged): ?>
                <details class="nav-menu">
                    <summary>
                        <i class="fa-regular fa-circle-user" aria-hidden="true"></i>
                        <span class="nav-user-name" title="<?= $displayName ?>"><?= $displayName ?></span>
                        <span class="role-badge"><?= $roleLabel ?></span>
                    </summary>
                    <div class="nav-menu-panel">
                        <?php foreach ($spaceLinks as $page => [$icon, $label]): ?>
                            <a href="index.php?action=<?= $page ?>" class="<?= $page === $currentPage ? 'active' : '' ?>">
                                <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                                <?php if ($page === 'store' && $cartCount > 0): ?><span class="cart-badge"><?= $cartCount ?></span><?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                        <form method="POST" action="index.php?action=logout" data-validate="true" novalidate>
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
                            <button type="submit" class="btn btn-outline-danger btn-sm btn-block">Déconnexion</button>
                        </form>
                    </div>
                </details>
            <?php else: ?>
                <a href="index.php?action=login" class="btn btn-outline btn-sm btn-pill">Connexion</a>
                <a href="index.php?action=register" class="btn btn-primary btn-sm btn-pill">Créer un compte</a>
            <?php endif; ?>
        </div>
    </div>
</header>
