<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
$catalog = $specialtyCatalog ?? [];
$counts  = $specialtyCounts ?? [];
$query   = trim((string) ($specialtyQuery ?? ''));
?>

<a href="index.php?action=home" class="back-link">&larr; Retour à l'accueil</a>

<section class="section">
    <div class="section-head">
        <div>
            <span class="badge badge-info">Annuaire Médical Tunisie</span>
            <h1>Toutes les spécialités médicales (<?= count($catalog) ?>)</h1>
            <p class="section-sub">Sélectionnez une spécialité pour afficher tous les médecins vérifiés de cette catégorie.</p>
        </div>
        <a href="index.php?action=directory" class="btn btn-outline btn-sm">Voir tous les médecins &rarr;</a>
    </div>

    <form method="GET" action="index.php" class="filter-bar mb-24">
        <input type="hidden" name="action" value="specialties">
        <input type="search" name="q" value="<?= $e($query) ?>" placeholder="Rechercher une spécialité (ex : Cardiologie, Dentiste, Pédiatrie…)">
        <button type="submit" class="btn btn-primary">Filtrer</button>
        <?php if ($query !== ''): ?>
            <a href="index.php?action=specialties" class="btn btn-outline">Réinitialiser</a>
        <?php endif; ?>
    </form>

    <div class="specialties-catalog-grid">
        <?php foreach ($catalog as $name => $meta): ?>
            <?php
            if ($query !== '' && mb_stripos($name . ' ' . ($meta['simple_fr'] ?? ''), $query) === false) {
                continue;
            }
            $docCount = (int) ($counts[$name] ?? 0);
            $tariff = AuthController::getRegulatedConsultationFee($name);
            ?>
            <a href="index.php?action=directory&specialty=<?= urlencode($name) ?>" class="specialty-catalog-card">
                <div class="specialty-catalog-top">
                    <span class="specialty-catalog-icon"><i class="fa-solid <?= $e($meta['icon'] ?? 'fa-stethoscope') ?>" aria-hidden="true"></i></span>
                    <span class="badge <?= $docCount > 0 ? 'badge-success' : 'badge-info' ?>"><?= $docCount ?> médecin<?= $docCount > 1 ? 's' : '' ?></span>
                </div>
                <h2><?= $e($name) ?></h2>
                <p><?= $e($meta['simple_fr'] ?? 'Consultation spécialisée et suivi médical.') ?></p>
                <div class="specialty-catalog-foot">
                    <span class="mono">CNOM · <?= number_format((float) $tariff['fee'], 0) ?> TND</span>
                    <span class="text-red">Voir les médecins &rarr;</span>
                </div>
            </a>
        <?php endforeach; ?>
    </div>
</section>
