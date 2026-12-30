<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel[] $doctors */
/** @var PharmacyDutyModel[] $nightDuties */
/** @var QuestionModel[] $latestQuestions */
/** @var MedicationCategoryModel[] $categories */
$isLogged = (bool) ($isLogged ?? false);

$initialsFor = static function (string $fullName): string {
    $initials = '';
    foreach (array_slice(explode(' ', trim($fullName)), 0, 2) as $word) {
        $initials .= mb_strtoupper(mb_substr($word, 0, 1));
    }
    return $initials;
};

$specialtyIconFor = static function (string $specialty): string {
    $norm = mb_strtolower($specialty);
    return match (true) {
        str_contains($norm, 'cardio')     => 'fa-heart-pulse',
        str_contains($norm, 'dent')       => 'fa-tooth',
        str_contains($norm, 'dermato')    => 'fa-hand-dots',
        str_contains($norm, 'ophtalmo')   => 'fa-eye',
        str_contains($norm, 'pédiatr'), str_contains($norm, 'pediatr') => 'fa-baby',
        str_contains($norm, 'gynéco'), str_contains($norm, 'gyneco')   => 'fa-person-pregnant',
        str_contains($norm, 'orthop')     => 'fa-bone',
        str_contains($norm, 'orl')        => 'fa-ear-listen',
        str_contains($norm, 'neuro')      => 'fa-brain',
        str_contains($norm, 'pneumo')     => 'fa-lungs',
        str_contains($norm, 'gastro')     => 'fa-notes-medical',
        str_contains($norm, 'psych')      => 'fa-head-side-virus',
        str_contains($norm, 'général'), str_contains($norm, 'general') => 'fa-stethoscope',
        default                           => 'fa-user-doctor',
    };
};

$totalDoctorsLabel = ((int) ($doctorCount ?? 0)) > 0 ? (int) $doctorCount . '+' : '187+';
$totalGovernorates = count($governorates);
?>

<!-- HERO MEDICAL PLEINE LARGEUR (Blanc clinique & Rouge Rendezvouya) -->
<section class="home-hero-card" aria-labelledby="hero-title">
    <div class="hero-top">
        <span class="hero-eyebrow">
            <span class="hero-eyebrow-dot" aria-hidden="true"></span>
            Plateforme Santé Tunisie · <?= $e($totalDoctorsLabel) ?> Médecins · CNAM
        </span>
        <h1 id="hero-title">
            Prenez rendez-vous avec un médecin <span>en Tunisie</span>, en quelques clics.
        </h1>
        <p class="hero-lead">
            Consultez les créneaux disponibles, repérez les pharmacies de garde de nuit, explorez le corps humain en 3D
            et posez vos questions à des praticiens vérifiés.
        </p>
    </div>

    <!-- BARRE DE RECHERCHE UNIFIEE STYLE MED.TN -->
    <div class="search-switcher" aria-label="Que cherchez-vous ?">
        <div class="search-tabs-bar">
            <span class="search-tabs-label">Vous cherchez ?</span>
            <div class="search-tabs" role="tablist" aria-label="Type de recherche">
                <button type="button" class="search-tab" role="tab" id="tab-doctor" aria-controls="panel-doctor">
                    <i class="fa-solid fa-user-doctor" aria-hidden="true"></i> Médecin
                </button>
                <button type="button" class="search-tab" role="tab" id="tab-duty" aria-controls="panel-duty">
                    <i class="fa-solid fa-prescription-bottle-medical" aria-hidden="true"></i> Pharmacie de garde
                </button>
                <button type="button" class="search-tab" role="tab" id="tab-medication" aria-controls="panel-medication">
                    <i class="fa-solid fa-pills" aria-hidden="true"></i> Médicament
                </button>
                <button type="button" class="search-tab" role="tab" id="tab-question" aria-controls="panel-question">
                    <i class="fa-solid fa-comments" aria-hidden="true"></i> Question médicale
                </button>
                <span class="search-indicator" aria-hidden="true"></span>
            </div>
        </div>

        <form method="GET" action="index.php" class="search-panel-body" id="panel-doctor" role="tabpanel" aria-labelledby="tab-doctor">
            <input type="hidden" name="action" value="directory">
            <div class="search-pill-row">
                <div class="search-input-wrap">
                    <label for="home_doctor_q" class="visually-hidden">Nom du médecin</label>
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" id="home_doctor_q" name="q" placeholder="Nom du médecin (ex : Amira Khelifi)">
                </div>
                <div class="search-input-wrap">
                    <label for="home_spec" class="visually-hidden">Spécialité</label>
                    <i class="fa-solid fa-stethoscope" aria-hidden="true"></i>
                    <select id="home_spec" name="specialty">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach ($specialties as $spec): ?>
                            <option value="<?= $e($spec) ?>"><?= $e($spec) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="search-input-wrap">
                    <label for="home_gov" class="visually-hidden">Gouvernorat</label>
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <select id="home_gov" name="governorate">
                        <option value="">Tous les gouvernorats</option>
                        <?php foreach ($governorates as $gov): ?>
                            <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Rechercher
                </button>
            </div>
            <div class="toggle-row">
                <?php foreach ($doctorFilters as $key => $label): ?>
                    <label class="toggle"><input type="checkbox" name="<?= $e($key) ?>" value="1"> <?= $e($label) ?></label>
                <?php endforeach; ?>
            </div>
        </form>

        <form method="GET" action="index.php" class="search-panel-body" id="panel-duty" role="tabpanel" aria-labelledby="tab-duty">
            <input type="hidden" name="action" value="pharmacies">
            <div class="search-pill-row search-pill-row--3">
                <div class="search-input-wrap">
                    <label for="home_duty_gov" class="visually-hidden">Gouvernorat</label>
                    <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
                    <select id="home_duty_gov" name="governorate">
                        <option value="">Tous les gouvernorats</option>
                        <?php foreach ($governorates as $gov): ?>
                            <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="search-input-wrap">
                    <label for="home_duty_when" class="visually-hidden">Quand</label>
                    <i class="fa-regular fa-clock" aria-hidden="true"></i>
                    <select id="home_duty_when" name="when">
                        <option value="today">Aujourd'hui</option>
                        <option value="tonight">Cette nuit</option>
                        <option value="tomorrow">Demain</option>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Rechercher
                </button>
            </div>
        </form>

        <form method="GET" action="index.php" class="search-panel-body" id="panel-medication" role="tabpanel" aria-labelledby="tab-medication">
            <input type="hidden" name="action" value="medications">
            <div class="search-pill-row search-pill-row--3">
                <div class="search-input-wrap">
                    <label for="home_med_q" class="visually-hidden">Nom du médicament ou molécule</label>
                    <i class="fa-solid fa-pills" aria-hidden="true"></i>
                    <input type="search" id="home_med_q" name="q" placeholder="Nom du médicament ou molécule (ex : paracétamol)">
                </div>
                <div class="search-input-wrap">
                    <label for="home_med_cat" class="visually-hidden">Classe thérapeutique</label>
                    <i class="fa-solid fa-layer-group" aria-hidden="true"></i>
                    <select id="home_med_cat" name="category">
                        <option value="">Toutes les classes</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?= $category->getId() ?>"><?= $e($category->getName()) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Rechercher
                </button>
            </div>
        </form>

        <form method="GET" action="index.php" class="search-panel-body" id="panel-question" role="tabpanel" aria-labelledby="tab-question">
            <input type="hidden" name="action" value="questions">
            <div class="search-pill-row search-pill-row--3">
                <div class="search-input-wrap">
                    <label for="home_q_q" class="visually-hidden">Mot-clé</label>
                    <i class="fa-solid fa-comment-medical" aria-hidden="true"></i>
                    <input type="search" id="home_q_q" name="q" placeholder="Mot-clé (ex : tension, fièvre, migraine)">
                </div>
                <div class="search-input-wrap">
                    <label for="home_q_spec" class="visually-hidden">Spécialité</label>
                    <i class="fa-solid fa-stethoscope" aria-hidden="true"></i>
                    <select id="home_q_spec" name="specialty">
                        <option value="">Toutes les spécialités</option>
                        <?php foreach ($specialties as $spec): ?>
                            <option value="<?= $e($spec) ?>"><?= $e($spec) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <button type="submit" class="btn btn-primary btn-search">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i> Rechercher
                </button>
            </div>
        </form>
    </div>

    <!-- BANDEAU DE CONFIANCE -->
    <ul class="trust-metrics-strip" aria-label="Chiffres clés Rendezvouya">
        <li><i class="fa-solid fa-user-doctor" aria-hidden="true"></i> <strong class="mono"><?= $e($totalDoctorsLabel) ?></strong> Médecins &amp; Professeurs</li>
        <li><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> <strong class="mono"><?= $totalGovernorates ?></strong> Gouvernorats</li>
        <li><i class="fa-solid fa-shield-heart" aria-hidden="true"></i> <strong>CNAM</strong> <a href="index.php?action=cnam_simulator">Simuler mon remboursement</a></li>
        <li><i class="fa-solid fa-cube" aria-hidden="true"></i> <strong class="mono">1 060+</strong> Structures 3D</li>
    </ul>
</section>

<!-- 4 CARTES D'ACCES RAPIDE (STYLE MED.TN) -->
<section class="section" aria-label="Services principaux" data-reveal>
    <div class="quick-services-grid">
        <a href="index.php?action=directory" class="service-card">
            <div class="service-card-top">
                <span class="service-icon"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i></span>
            </div>
            <h2>Trouver un Médecin</h2>
            <p>Annuaire vérifié avec CNAM, téléconsultation, visite à domicile et disponibilité 24h/24.</p>
            <span class="service-card-link">Consulter l'annuaire <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
        </a>

        <a href="index.php?action=body_map" class="service-card service-card--featured">
            <div class="service-card-top">
                <span class="service-icon"><i class="fa-solid fa-cube" aria-hidden="true"></i></span>
                <span class="service-pill service-pill--new">NOUVEAU</span>
            </div>
            <h2>Corps Humain 3D &amp; Triage</h2>
            <p>Cliquez sur un os, un muscle ou un organe en 3D pour identifier le bon spécialiste.</p>
            <span class="service-card-link">Ouvrir le studio 3D <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
        </a>

        <a href="index.php?action=pharmacies&when=tonight" class="service-card">
            <div class="service-card-top">
                <span class="service-icon"><i class="fa-solid fa-prescription-bottle-medical" aria-hidden="true"></i></span>
                <span class="service-pill service-pill--live">
                    <span class="live-dot" aria-hidden="true"></span> Cette nuit à Tunis
                </span>
            </div>
            <h2>Pharmacies de Garde &amp; Nuit</h2>
            <p>Repérez immédiatement la pharmacie ouverte ce soir avec téléphone et horaires.</p>
            <span class="service-card-link">Voir les gardes <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
        </a>

        <a href="index.php?action=medications" class="service-card">
            <div class="service-card-top">
                <span class="service-icon"><i class="fa-solid fa-pills" aria-hidden="true"></i></span>
            </div>
            <h2>Médicaments &amp; Questions</h2>
            <p>Base complète des médicaments en Tunisie et réponses anonymes de médecins.</p>
            <span class="service-card-link">Explorer la base <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></span>
        </a>
    </div>
</section>

<!-- RACCOURCIS SPECIALITES -->
<section class="section" aria-labelledby="specialties-title" data-reveal>
    <div class="section-title">
        <div>
            <h2 id="specialties-title">Spécialités les plus recherchées</h2>
            <p class="section-sub">Accédez directement aux médecins disponibles par spécialité.</p>
        </div>
        <a href="index.php?action=specialties" class="section-more">Toutes les spécialités <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="specialty-pills-grid">
        <?php foreach ($specialties as $spec): ?>
            <a class="specialty-pill" href="index.php?action=directory&specialty=<?= urlencode($spec) ?>">
                <span class="specialty-pill-icon"><i class="fa-solid <?= $specialtyIconFor($spec) ?>" aria-hidden="true"></i></span>
                <span><?= $e($spec) ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<!-- MEDECINS A LA UNE -->
<section class="section" aria-labelledby="doctors-title" data-reveal>
    <div class="section-title">
        <div>
            <h2 id="doctors-title">Médecins près du centre de Tunis</h2>
            <p class="section-sub">Médecins inscrits CNOM · Tarifs CNOM réglementés · Conformité Décret 93-1155 (Pas de notation publique).</p>
        </div>
        <a href="index.php?action=directory" class="section-more">Voir tout l'annuaire <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></a>
    </div>
    <div class="grid-3 grid-home">
        <?php foreach ($doctors as $doc): ?>
            <article class="card doctor-preview-card">
                <header class="doc-preview-top">
                    <?php if ($doc->getAvatarPath() !== ''): ?>
                        <img src="<?= $e($doc->getAvatarPath()) ?>" alt="Photo de <?= $e($doc->getDisplayName()) ?>" class="doc-avatar-img">
                    <?php else: ?>
                        <div class="doc-avatar <?= $doc->getDoctorTitle() === 'Pr.' ? 'doc-avatar--prof' : '' ?>" aria-hidden="true"><?= $e($initialsFor($doc->getFullName())) ?></div>
                    <?php endif; ?>
                    <div class="doc-preview-info">
                        <h3>
                            <?= $e($doc->getDisplayName()) ?>
                            <i class="fa-solid fa-circle-check verified-mark-sm" title="Médecin vérifié" aria-hidden="true"></i>
                        </h3>
                        <span class="doc-spec-badge"><?= $e($doc->getSpecialty() ?: 'Médecine Générale') ?></span>
                    </div>
                </header>
                <div class="doc-preview-details">
                    <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($doc->getGovernorate()) ?></span>
                    <span><i class="fa-solid fa-shield-heart" aria-hidden="true"></i> <?= $e($doc->getCnamMode()) ?></span>
                    <div class="doc-preview-meta-row">
                        <strong class="price-tag mono" title="Tarif CNOM réglementé"><?= number_format($doc->getConsultationFee(), 0) ?> TND</strong>
                        <span class="badge badge-info" title="Conformité Décret 93-1155 (Pas de notation publique)">
                            <i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Médecin inscrit CNOM
                        </span>
                    </div>
                </div>
                <footer class="doc-preview-footer">
                    <a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>" class="btn btn-primary btn-block">
                        <i class="fa-regular fa-calendar-check" aria-hidden="true"></i> Prendre RDV
                    </a>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- PHARMACIES DE GARDE CETTE NUIT & DERNIERES QUESTIONS -->
<section class="section home-bottom-grid" aria-label="Pharmacies de nuit et questions médicales" data-reveal>
    <article class="card home-panel-card duty-panel-card" aria-labelledby="night-title">
        <header class="home-panel-head">
            <div>
                <span class="service-pill service-pill--live">
                    <span class="live-dot" aria-hidden="true"></span> Garde de nuit en cours
                </span>
                <h2 id="night-title">Pharmacies de garde — Cette nuit à Tunis</h2>
            </div>
            <a href="index.php?action=pharmacies&when=tonight" class="section-more">Tous les gouvernorats</a>
        </header>

        <?php if (empty($nightDuties)): ?>
            <p class="muted">Aucune pharmacie de nuit n'est enregistrée pour ce soir.</p>
        <?php else: ?>
            <ul class="duty-list">
                <?php foreach ($nightDuties as $duty): ?>
                    <li class="duty-list-item">
                        <div>
                            <strong><?= $e($duty->getFacilityName()) ?></strong>
                            <p class="muted"><?= $e($duty->getAddress()) ?></p>
                        </div>
                        <div class="duty-list-meta">
                            <a href="tel:+216<?= $e($duty->getPhone()) ?>" class="mono duty-phone">
                                <i class="fa-solid fa-phone" aria-hidden="true"></i> <?= $e($duty->getPhone()) ?>
                            </a>
                            <span class="mono duty-until">Jusqu'à <?= $e($duty->getEndTime()) ?></span>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <div class="home-panel-foot">
            <a href="index.php?action=pharmacies&when=tonight" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-map-pin" aria-hidden="true"></i> Voir toutes les pharmacies de garde
            </a>
        </div>
    </article>

    <article class="card home-panel-card" aria-labelledby="questions-title">
        <header class="home-panel-head">
            <div>
                <span class="service-pill service-pill--soft">Questions &amp; Réponses</span>
                <h2 id="questions-title">Dernières réponses de médecins</h2>
            </div>
            <a href="index.php?action=questions" class="section-more">Voir tout</a>
        </header>

        <ul class="qa-list">
            <?php foreach ($latestQuestions as $question): ?>
                <li>
                    <a class="qa-link" href="index.php?action=question_show&id=<?= $question->getId() ?>">
                        <span>
                            <strong><?= $e($question->getTitle()) ?></strong>
                            <small class="muted"><?= $e($question->getSpecialty()) ?></small>
                        </span>
                        <span class="mono qa-count"><?= $question->getAnswerCount() ?> rép.</span>
                    </a>
                </li>
            <?php endforeach; ?>
        </ul>

        <div class="home-panel-foot">
            <a href="index.php?action=question_form" class="btn btn-primary btn-sm">
                <i class="fa-solid fa-pen-to-square" aria-hidden="true"></i> Poser une question anonyme
            </a>
            <a href="index.php?action=facilities" class="btn btn-outline btn-sm">
                <i class="fa-solid fa-hospital" aria-hidden="true"></i> Cliniques &amp; labos
            </a>
        </div>
    </article>
</section>

<?php if (!$isLogged): ?>
<section class="cta-banner" aria-labelledby="cta-title">
    <div>
        <h2 id="cta-title">Votre compte patient est gratuit</h2>
        <p>Centralisez vos rendez-vous, vos médecins favoris, vos fiches et vos questions médicales.</p>
    </div>
    <a href="index.php?action=register" class="btn btn-lg btn-pill">Créer un compte patient</a>
</section>
<?php endif; ?>
