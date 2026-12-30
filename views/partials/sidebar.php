<?php
$activeTab = (string) ($activeTab ?? 'users');
$adminName = htmlspecialchars((string) ($_SESSION['full_name'] ?? ($_SESSION['username'] ?? 'Admin')), ENT_QUOTES, 'UTF-8');

// Menu du Back Office : clé de l'onglet actif => [adresse, icône, libellé]
$adminLinks = [
    'analytics'   => ['admin_space&tab=analytics', 'fa-chart-pie', 'Statistiques & exports'],
    'users'       => ['admin_space&tab=users', 'fa-users-gear', 'Utilisateurs'],
    'certificates' => ['admin_space&tab=certificates', 'fa-graduation-cap', 'Diplômes des médecins'],
    'rdv'         => ['admin_space&tab=rdv', 'fa-calendar-check', 'Rendez-vous'],
    'questions'   => ['admin_questions', 'fa-comments', 'Questions'],
    'reviews'     => ['admin_reviews', 'fa-star', 'Avis patients'],
    'facilities'  => ['admin_facilities', 'fa-house-medical', 'Établissements & gardes'],
    'blood'       => ['admin_blood', 'fa-droplet', 'Don du sang'],
    'medications' => ['admin_medications', 'fa-pills', 'Médicaments'],
    'clinics'     => ['admin_space&tab=clinics', 'fa-briefcase-medical', 'Offres & candidatures'],
    'store'       => ['admin_space&tab=store', 'fa-boxes-stacked', 'Produits & commandes'],
];
?>
<aside class="admin-sidebar">
    <a href="index.php?action=admin_space&tab=users" class="admin-brand">
        <img src="assets/img/brand-icon.png" alt="">
        <span>Rendezvouya <small>Back Office</small></span>
    </a>

    <nav class="admin-nav-links" aria-label="Navigation Back Office">
        <?php foreach ($adminLinks as $tab => [$target, $icon, $label]): ?>
            <a href="index.php?action=<?= $target ?>" class="admin-nav-link <?= $tab === $activeTab ? 'active' : '' ?>" <?= $tab === $activeTab ? 'aria-current="page"' : '' ?>>
                <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
            </a>
        <?php endforeach; ?>
    </nav>

    <div class="admin-sidebar-footer">
        <a href="index.php?action=home" class="admin-nav-link">
            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Voir le site
        </a>
        <span class="admin-user-chip"><?= $adminName ?></span>
        <form method="POST" action="index.php?action=logout" data-validate="true" novalidate>
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars((string) ($csrfToken ?? ''), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit" class="btn btn-outline btn-sm btn-block">Déconnexion</button>
        </form>
    </div>
</aside>
<div class="admin-main-col">
