<?php
/**
 * Onglet « Statistiques » du Back Office : indicateurs, graphiques SVG/CSS et exports CSV.
 * Variables attendues : array $stats, array $analytics (AdminController::getAnalytics), callable $e
 */
$statuses    = $analytics['statuses'];
$specialties = $analytics['specialties'];
$total       = array_sum($statuses);
$published   = $analytics['questions_published'];
$percent     = static fn (int $part, int $whole): string => $whole > 0 ? round($part / $whole * 100) . ' %' : '—';

// Statut => [libellé, couleur]. Mêmes couleurs que les badges de statut du site.
$statusStyles = [
    'confirmed' => ['Confirmés', 'var(--success)'],
    'pending'   => ['En attente', 'var(--warning)'],
    'completed' => ['Terminés', 'var(--info)'],
    'cancelled' => ['Annulés', 'var(--danger)'],
];

// Indicateur => [valeur, précision]
$kpis = [
    'Utilisateurs'          => [(string) $stats['total_users'], 'tous rôles confondus'],
    'Médecins vérifiés'     => [(string) $stats['doctors'], 'comptes ouverts par l\'administration'],
    'Pharmacies de nuit'    => [(string) $analytics['night_pharmacies'], 'de garde cette nuit'],
    'Questions répondues'   => [$percent($analytics['questions_answered'], $published), $analytics['questions_answered'] . ' sur ' . $published . ' publiées'],
    'Avis en attente'       => [(string) $analytics['pending_reviews'], 'à modérer'],
];
?>
<section class="kpi-grid" aria-label="Santé de la plateforme">
    <?php foreach ($kpis as $label => [$value, $detail]): ?>
        <div class="kpi-card">
            <span class="kpi-label"><?= $e($label) ?></span>
            <strong class="kpi-value"><?= $e($value) ?></strong>
            <small class="muted"><?= $e($detail) ?></small>
        </div>
    <?php endforeach; ?>
</section>

<div class="chart-grid mb-20">
    <section class="admin-card" aria-labelledby="chart-status">
        <div class="admin-card-header"><h2 id="chart-status">Rendez-vous par statut</h2></div>
        <?php if ($total === 0): ?>
            <p class="muted">Aucun rendez-vous enregistré.</p>
        <?php else: ?>
            <div class="donut-row">
                <!-- pathLength="100" : la longueur d'un arc est directement son pourcentage -->
                <svg class="donut" viewBox="0 0 120 120" role="img" aria-label="Répartition de <?= $total ?> rendez-vous, détail dans la liste">
                    <g transform="rotate(-90 60 60)">
                        <?php $start = 0.0; ?>
                        <?php foreach ($statusStyles as $status => [$label, $color]): ?>
                            <?php
                            $count = $statuses[$status] ?? 0;
                            if ($count === 0) {
                                continue;
                            }
                            $share = $count / $total * 100;
                            $arc   = $count === $total ? 100 : max(0.5, $share - 0.8); // petit espace blanc entre deux arcs
                            ?>
                            <circle cx="60" cy="60" r="48" fill="none" stroke-width="16" pathLength="100"
                                    style="stroke:<?= $color ?>"
                                    stroke-dasharray="<?= number_format($arc, 2, '.', '') ?> 100"
                                    stroke-dashoffset="<?= number_format(-$start, 2, '.', '') ?>">
                                <title><?= $e($label) ?> : <?= $count ?> (<?= $percent($count, $total) ?>)</title>
                            </circle>
                            <?php $start += $share; ?>
                        <?php endforeach; ?>
                    </g>
                    <text x="60" y="62" class="donut-total"><?= $total ?></text>
                    <text x="60" y="77" class="donut-caption">au total</text>
                </svg>
                <ul class="chart-legend">
                    <?php foreach ($statusStyles as $status => [$label, $color]): ?>
                        <?php $count = $statuses[$status] ?? 0; ?>
                        <li>
                            <span class="legend-key" style="background:<?= $color ?>" aria-hidden="true"></span>
                            <span><?= $e($label) ?></span>
                            <strong class="mono"><?= $count ?></strong>
                            <span class="mono muted"><?= $percent($count, $total) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>
    </section>

    <section class="admin-card" aria-labelledby="chart-specialties">
        <div class="admin-card-header"><h2 id="chart-specialties">Spécialités les plus réservées</h2></div>
        <?php if (empty($specialties)): ?>
            <p class="muted">Aucun rendez-vous enregistré.</p>
        <?php else: ?>
            <?php $max = max($specialties); ?>
            <ol class="bar-chart">
                <?php foreach ($specialties as $name => $count): ?>
                    <li title="<?= $e($name) ?> : <?= $count ?> rendez-vous (<?= $percent($count, $total) ?>)">
                        <span><?= $e($name) ?></span>
                        <span class="bar-track">
                            <span class="bar" style="width:<?= number_format($count / $max * 100, 2, '.', '') ?>%" aria-hidden="true"></span>
                            <strong class="mono"><?= $count ?></strong>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </section>
</div>

<section class="admin-card" aria-labelledby="csv-title">
    <div class="admin-card-header"><h2 id="csv-title">Rapports CSV</h2></div>
    <p class="muted">Fichiers UTF-8 prêts pour Excel. Ils ne contiennent ni mot de passe, ni dossier médical, ni motif de consultation. Une question anonyme reste anonyme.</p>
    <div class="table-actions">
        <?php foreach (AdminController::CSV_EXPORTS as $dataset => [$label]): ?>
            <a href="index.php?action=admin_export_csv&amp;dataset=<?= $e($dataset) ?>" class="btn btn-outline">
                <i class="fa-solid fa-file-csv" aria-hidden="true"></i> <?= $e($label) ?>
            </a>
        <?php endforeach; ?>
    </div>
</section>
