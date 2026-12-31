<?php
$e = static fn (?string $val): string => htmlspecialchars((string) $val, ENT_QUOTES, 'UTF-8');
/** @var UserModel $doctor */
/** @var ReviewModel[] $reviews */
/** @var QuestionModel[] $answeredQuestions */
/** @var ?AppointmentModel $reviewableRdv */
$certificates      = $certificates ?? [];
$reviews           = $reviews ?? [];
$answeredQuestions = $answeredQuestions ?? [];
$reviewableRdv     = $reviewableRdv ?? null;
$isFavorite        = (bool) ($isFavorite ?? false);
$old               = $old ?? [];
$prefillReason     = (string) ($prefillReason ?? '');
$isLogged          = isset($_SESSION['user_id'], $_SESSION['role']);

// Après la connexion, le visiteur revient sur ce profil avec son motif de triage
$loginUrl = 'index.php?action=login&next=' . urlencode('index.php?' . http_build_query(array_filter([
    'action'         => 'doctor_profile',
    'id'             => $doctor->getId(),
    'prefill_reason' => $prefillReason,
])) . '#reserver');

$specialty  = $doctor->getSpecialty() ?: 'Médecine Générale';
$tariffInfo = $tariffInfo ?? AuthController::getRegulatedConsultationFee($specialty);
$duration   = FrontController::getSpecialtyDurationMinutes($specialty);
$acceptsCnamCard = in_array($doctor->getCnamMode(), ['Conventionné CNAM', 'Tiers Payant CNAM'], true);

// Monogramme : première lettre des deux premiers mots du nom
$initials = '';
foreach (array_slice(preg_split('/\s+/u', trim($doctor->getFullName() ?: 'MD')), 0, 2) as $word) {
    $initials .= mb_strtoupper(mb_substr($word, 0, 1));
}
?>

<a href="index.php?action=directory" class="back-link">&larr; Retour à l'annuaire</a>

<?php require __DIR__ . '/includes/flash.php'; ?>

<!-- EN-TETE DU PROFIL -->
<header class="profile-hero">
    <?php if ($doctor->getAvatarPath() !== ''): ?>
        <img src="<?= $e($doctor->getAvatarPath()) ?>" alt="Photo de <?= $e($doctor->getDisplayName()) ?>" class="profile-photo">
    <?php else: ?>
        <div class="profile-photo" aria-hidden="true"><?= $e($initials) ?></div>
    <?php endif; ?>

    <div class="profile-identity">
        <div class="badge-row">
            <span class="badge badge-info"><?= $e($specialty) ?></span>
            <?php if ($doctor->getDoctorTitle() === 'Pr.'): ?>
                <span class="badge badge-warning">Professeur</span>
            <?php endif; ?>
            <span class="badge badge-success"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Médecin inscrit CNOM</span>
            <span class="badge badge-info">Tarif CNOM réglementé</span>
            <a href="#avis" class="badge badge-warning" title="Code de Déontologie Médicale Tunisien — Décret n° 93-1155">Conformité Décret 93-1155 (Pas de notation publique)</a>
        </div>

        <h1>
            <bdi><?= $e($doctor->getDisplayName()) ?></bdi>
            <i class="fa-solid fa-circle-check verified-mark" role="img" aria-label="Compte médecin ouvert par l'administration Rendezvouya" title="Compte médecin ouvert par l'administration Rendezvouya"></i>
        </h1>

        <p class="profile-contact">
            <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <bdi><?= $e($doctor->getAddress() ?: $doctor->getGovernorate()) ?></bdi></span>
            <?php if ($doctor->getAddress() !== '' && !str_contains($doctor->getAddress(), $doctor->getGovernorate())): ?>
                <span><?= $e($doctor->getGovernorate()) ?></span>
            <?php endif; ?>
            <a href="#localisation" class="gmap-jump"><i class="fa-solid fa-map-location-dot" aria-hidden="true"></i> Voir sur Google Maps</a>
            <?php if ($doctor->getPhone() !== ''): ?>
                <a href="tel:+216<?= $e(preg_replace('/\D+/', '', $doctor->getPhone())) ?>" class="mono"><i class="fa-solid fa-phone" aria-hidden="true"></i> <?= $e($doctor->getPhone()) ?></a>
            <?php endif; ?>
            <span id="single-doc-distance" class="distance-badge is-hidden"></span>
        </p>

        <ul class="trust-badges" aria-label="Services et prise en charge">
            <li><?= $e($doctor->getCnamMode()) ?></li>
            <?php if ($acceptsCnamCard): ?><li title="Carte de soins CNAM : carnet jaune, rouge ou APCI">CARTE CNAM</li><?php endif; ?>
            <?php if ($doctor->isTeleconsultation()): ?><li>Téléconsultation</li><?php endif; ?>
            <?php if ($doctor->isHomeVisit()): ?><li>Visite à domicile</li><?php endif; ?>
            <?php if ($doctor->isOpen247()): ?><li>24h/24</li><?php endif; ?>
        </ul>
    </div>

    <div class="profile-aside">
        <?php if ($isLogged): ?>
            <?php
            $favoriteDoctorId = $doctor->getId();
            $favoriteBack     = 'profile';
            require __DIR__ . '/includes/favorite_button.php';
            ?>
        <?php else: ?>
            <a href="<?= $e($loginUrl) ?>" class="favorite-btn" aria-label="Se connecter pour ajouter ce médecin à mes favoris"><i class="fa-regular fa-heart" aria-hidden="true"></i></a>
        <?php endif; ?>
        <div class="profile-tariff">
            <strong class="mono"><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong>
            <span>Tarif CNOM <?= $e($tariffInfo['code']) ?></span>
            <span>Grille : <?= $e($tariffInfo['range']) ?></span>
        </div>
    </div>
</header>

<nav class="profile-subnav" aria-label="Sections du profil">
    <a href="#presentation" class="is-active"><i class="fa-solid fa-user-doctor" aria-hidden="true"></i> Présentation</a>
    <a href="#actes"><i class="fa-solid fa-stethoscope" aria-hidden="true"></i> Actes &amp; Tarifs</a>
    <a href="#horaires"><i class="fa-regular fa-clock" aria-hidden="true"></i> Horaires &amp; Accès</a>
    <a href="#avis"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i> Démarche Qualité CNOM</a>
    <a href="#questions"><i class="fa-regular fa-comments" aria-hidden="true"></i> Questions</a>
</nav>

<div class="profile-columns">
    <div class="profile-main">
        <!-- 1. PRESENTATION -->
        <section class="profile-section" id="presentation">
            <h2>Présentation</h2>
            <?php if ($doctor->getBio() !== ''): ?>
                <p class="prose" dir="auto"><?= $e($doctor->getBio()) ?></p>
            <?php else: ?>
                <p class="muted">Ce médecin n'a pas encore rédigé sa présentation.</p>
            <?php endif; ?>

            <dl class="detail-list">
                <dt>Langues parlées</dt>
                <dd>Arabe, français <small class="muted">(langues usuelles des consultations, à confirmer avec le cabinet)</small></dd>
                <dt>Assurances acceptées</dt>
                <dd>
                    <?= $e($doctor->getCnamMode()) ?>
                    <?php if ($acceptsCnamCard): ?><small class="muted">(carnet jaune, rouge et APCI)</small><?php endif; ?>
                </dd>
            </dl>

            <h3>Diplômes et certificats</h3>
            <?php if (empty($certificates)): ?>
                <p class="muted">Aucun diplôme publié pour le moment.</p>
            <?php else: ?>
                <div class="cert-grid">
                    <?php foreach ($certificates as $cert): ?>
                        <article class="cert-card">
                            <a href="<?= $e($cert['image_path']) ?>" target="_blank" rel="noopener">
                                <img src="<?= $e($cert['image_path']) ?>" alt="<?= $e($cert['title']) ?>" class="cert-thumb">
                            </a>
                            <div class="cert-body">
                                <strong><?= $e($cert['title']) ?></strong>
                                <?php if (!empty($cert['institution'])): ?>
                                    <small class="muted"><?= $e($cert['institution']) ?></small>
                                <?php endif; ?>
                                <?php if (!empty($cert['year_obtained'])): ?>
                                    <small class="muted mono"><?= $e($cert['year_obtained']) ?></small>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>

        <!-- 2. ACTES & SOINS -->
        <section class="profile-section" id="actes">
            <h2>Actes et soins</h2>
            <details class="accordion" open>
                <summary>Actes courants : <?= $e($specialty) ?></summary>
                <ul>
                    <?php foreach (FrontController::getSpecialtyActs($specialty) as $act): ?>
                        <li><?= $e($act) ?></li>
                    <?php endforeach; ?>
                </ul>
                <p class="muted">Liste indicative de la spécialité. Le cabinet confirme les actes réalisés sur place.</p>
            </details>
            <details class="accordion">
                <summary>Tarif et durée de la consultation</summary>
                <dl class="detail-list">
                    <dt>Consultation</dt>
                    <dd><?= number_format((float) $tariffInfo['fee'], 0) ?> TND (<?= $e($tariffInfo['category']) ?>, code <?= $e($tariffInfo['code']) ?>)</dd>
                    <dt>Grille CNOM</dt>
                    <dd><?= $e($tariffInfo['range']) ?></dd>
                    <dt>Durée</dt>
                    <dd><?= $duration ?> minutes</dd>
                </dl>
            </details>
        </section>

        <!-- 3. HORAIRES & CARTE -->
        <section class="profile-section" id="horaires">
            <h2>Horaires et accès</h2>
            <table class="hours-table">
                <caption class="visually-hidden">Horaires de réservation de la semaine</caption>
                <tbody>
                    <?php foreach (FrontController::DAYS_FR as $number => $dayName): ?>
                        <?php $isToday = $number === (int) date('N'); ?>
                        <tr <?= $isToday ? 'class="is-today"' : '' ?>>
                            <th scope="row"><?= $e(ucfirst($dayName)) ?><?php if ($isToday): ?> <span class="badge badge-success">Ouvert aujourd'hui</span><?php endif; ?></th>
                            <td class="mono">
                                <?php foreach (FrontController::OPENING_WINDOWS as [$start, $end]): ?>
                                    <span><?= $start ?>–<?= $end ?></span>
                                <?php endforeach; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
            <?php if ($doctor->isOpen247()): ?>
                <p class="muted">Ce médecin se déclare aussi disponible 24h/24 : en dehors de ces horaires, appelez le cabinet.</p>
            <?php endif; ?>

            <?php
            $hasCoords = $doctor->getLatitude() !== null && $doctor->getLongitude() !== null;
            $mapAddressLabel = trim(($doctor->getAddress() ?: '') . ($doctor->getGovernorate() ? ', ' . $doctor->getGovernorate() : ''), ', ');
            $mapQuery = $hasCoords
                ? sprintf('%s,%s', (string) $doctor->getLatitude(), (string) $doctor->getLongitude())
                : ($mapAddressLabel !== '' ? $mapAddressLabel . ', Tunisie' : 'Tunis, Tunisie');
            $gmapEmbedUrl = 'https://maps.google.com/maps?q=' . rawurlencode($mapQuery) . '&t=&z=15&ie=UTF8&iwloc=&output=embed';
            $gmapOpenUrl  = 'https://www.google.com/maps/search/?api=1&query=' . rawurlencode($mapQuery);
            $gmapDirUrl   = 'https://www.google.com/maps/dir/?api=1&destination=' . rawurlencode($mapQuery);
            ?>
            <div class="gmap-card" id="localisation">
                <div class="gmap-head">
                    <div>
                        <span class="gmap-kicker"><i class="fa-solid fa-location-dot" aria-hidden="true"></i> Localisation du cabinet</span>
                        <strong><?= $e($mapAddressLabel ?: 'Tunisie') ?></strong>
                    </div>
                    <div class="gmap-actions">
                        <a href="<?= $e($gmapDirUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-primary btn-sm">
                            <i class="fa-solid fa-diamond-turn-right" aria-hidden="true"></i> Itinéraire
                        </a>
                        <a href="<?= $e($gmapOpenUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline btn-sm">
                            <i class="fa-solid fa-arrow-up-right-from-square" aria-hidden="true"></i> Google Maps
                        </a>
                    </div>
                </div>
                <div class="gmap-frame-wrap">
                    <iframe
                        class="gmap-frame"
                        title="Carte Google Maps — <?= $e($doctor->getDisplayName()) ?>"
                        src="<?= $e($gmapEmbedUrl) ?>"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen>
                    </iframe>
                </div>
            </div>
        </section>

        <!-- 4. DEMARCHE QUALITE & DEONTOLOGIE CNOM -->
        <section class="profile-section" id="avis">
            <div class="section-title">
                <h2><i class="fa-solid fa-scale-balanced text-red" aria-hidden="true"></i> Démarche Qualité &amp; Déontologie CNOM</h2>
                <?php if ($reviewableRdv !== null): ?>
                    <a href="index.php?action=review_form&appointment_id=<?= $reviewableRdv->getId() ?>" class="btn btn-primary btn-sm">
                        <i class="fa-solid fa-lock" aria-hidden="true"></i> Transmettre un retour qualité confidentiel
                    </a>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="badge-row mb-16">
                    <span class="badge badge-success">Médecin inscrit CNOM</span>
                    <span class="badge badge-info">Tarif CNOM réglementé</span>
                    <span class="badge badge-warning">Conformité Décret 93-1155 (Pas de notation publique)</span>
                </div>
                <p class="prose">
                    Conformément au Code de Déontologie Médicale Tunisien (<strong>Décret n° 93-1155 du 17 mai 1993</strong>),
                    Rendezvouya ne publie aucune note étoilée ni aucun classement commercial des médecins.
                </p>
                <p class="prose">
                    Les patients ayant effectué une consultation terminée peuvent transmettre un
                    <strong>Retour Qualité Confidentiel</strong> portant sur l'accueil, la ponctualité et l'organisation du cabinet.
                    Ce retour demeure strictement privé : il est visible uniquement par le praticien concerné et l'administration qualité,
                    dans le respect de la loi organique n° 2004-63 (INPDP).
                </p>
                <p class="muted">
                    <a href="index.php?action=legal">En savoir plus sur la conformité CNOM &amp; INPDP &rarr;</a>
                </p>
            </div>
        </section>

        <!-- 5. QUESTIONS REPONDUES -->
        <section class="profile-section" id="questions">
            <h2>Questions médicales répondues par ce médecin</h2>
            <?php if (empty($answeredQuestions)): ?>
                <p class="muted">Ce médecin n'a pas encore répondu à une question publique.</p>
            <?php else: ?>
                <ul class="rule-list">
                    <?php foreach ($answeredQuestions as $question): ?>
                        <li>
                            <a href="index.php?action=question_show&id=<?= $question->getId() ?>" class="rule-link">
                                <span><?= $e($question->getTitle()) ?></span>
                                <small class="muted"><?= $e($question->getSpecialty()) ?></small>
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </section>
    </div>

    <!-- PRISE DE RENDEZ-VOUS (colonne de droite, fixe au défilement) -->
    <aside class="booking-card" id="reserver" aria-labelledby="booking-title">
        <?php
        // Restaurer la saisie uniquement si l'erreur venait de ce formulaire pour ce médecin
        $oldBooking = (int) ($old['doctor_id'] ?? 0) === $doctor->getId() ? $old : [];

        $visitTypes   = FrontController::getSupportedVisitTypes($doctor);
        $selectedType = isset($visitTypes[$oldBooking['visit_type'] ?? '']) ? $oldBooking['visit_type'] : 'cabinet';

        // Les 14 prochains jours ; demain est choisi par défaut
        $days = [];
        for ($i = 0; $i < 14; $i++) {
            $days[] = date('Y-m-d', strtotime("+{$i} day"));
        }
        $selectedDay = in_array($oldBooking['appointment_date'] ?? '', $days, true) ? $oldBooking['appointment_date'] : $days[1];
        ?>
        <?php if (($currentRole ?? '') === 'clinic'): ?>
            <h2 id="booking-title">Prendre rendez-vous</h2>
            <p class="muted">Un compte clinique ne peut pas prendre de rendez-vous.</p>
        <?php else: ?>
        <form method="POST" action="index.php?action=book_rdv" data-validate="true" novalidate class="booking-form">
            <div class="booking-head">
                <div>
                    <span class="booking-kicker"><i class="fa-solid fa-calendar-check" aria-hidden="true"></i> Réservation en ligne</span>
                    <h2 id="booking-title">Prendre rendez-vous</h2>
                </div>
                <span class="booking-duration-pill js-slot-duration"><i class="fa-regular fa-clock" aria-hidden="true"></i> <?= $duration ?> min</span>
            </div>

            <div class="booking-stepper" aria-hidden="true">
                <span class="step-pill is-active"><strong>1</strong> Mode</span>
                <span class="step-pill is-active"><strong>2</strong> Créneau</span>
                <span class="step-pill"><strong>3</strong> Confirmation</span>
            </div>

            <input type="hidden" name="csrf_token" value="<?= $e($csrfToken ?? '') ?>">
            <input type="hidden" name="doctor_id" value="<?= $doctor->getId() ?>">
            <input type="hidden" name="back" value="profile">
            <input type="hidden" name="triage_snapshot" id="dp_triage_snapshot" value="">
            <input type="hidden" name="triage_zones" id="dp_triage_zones" value="">

            <div class="triage-attach-card is-hidden" id="triage-snapshot-preview" aria-live="polite">
                <div class="triage-attach-head">
                    <span class="badge badge-info"><i class="fa-solid fa-cube" aria-hidden="true"></i> Capture 3D jointe au médecin</span>
                    <button type="button" class="triage-attach-remove" id="triage-snapshot-remove">Retirer</button>
                </div>
                <div class="triage-attach-body">
                    <img id="triage-snapshot-img" src="" alt="Capture 3D des zones douloureuses sélectionnées">
                    <div>
                        <strong>Zones douloureuses transmises après confirmation :</strong>
                        <p id="triage-snapshot-zones" class="muted"></p>
                    </div>
                </div>
            </div>

            <fieldset class="booking-step form-group">
                <legend><span class="step-num">1</span> Type de consultation</legend>
                <div class="visit-types">
                    <?php foreach ($visitTypes as $value => $label): ?>
                        <?php $vIcon = $value === 'teleconsultation' ? 'fa-video' : ($value === 'home_visit' ? 'fa-house-medical' : 'fa-hospital'); ?>
                        <label class="toggle visit-mode-pill">
                            <input type="radio" name="visit_type" value="<?= $e($value) ?>" data-label="<?= $e($label) ?>" <?= $value === $selectedType ? 'checked' : '' ?>>
                            <i class="fa-solid <?= $vIcon ?>" aria-hidden="true"></i>
                            <span><?= $e($label) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </fieldset>

            <fieldset class="booking-step form-group js-slot-picker" data-doctor-id="<?= $doctor->getId() ?>" data-selected-time="<?= $e($oldBooking['appointment_time'] ?? '') ?>">
                <legend><span class="step-num">2</span> Choisissez la date et l'heure</legend>
                <div class="date-strip">
                    <?php foreach ($days as $day): ?>
                        <?php
                        $dayTime = strtotime($day);
                        $dayName = FrontController::DAYS_FR[(int) date('N', $dayTime)];
                        $month   = FrontController::MONTHS_FR[(int) date('n', $dayTime)];
                        ?>
                        <label class="date-pill">
                            <input type="radio" name="appointment_date" value="<?= $day ?>"
                                   data-label="<?= $e(FrontController::formatDateFr($day)) ?>"
                                   aria-label="<?= $e(FrontController::formatDateFr($day)) ?>"
                                   data-validate-type="future_date" <?= $day === $selectedDay ? 'checked' : '' ?>>
                            <span><?= $e(mb_substr($dayName, 0, 3)) ?></span>
                            <strong><?= date('j', $dayTime) ?></strong>
                            <span><?= $e($month) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <input type="hidden" name="appointment_time" value="" required>
                <div class="slot-grid js-slot-grid" role="group" aria-label="Créneaux horaires"></div>
                <small class="muted booking-slot-hint"><i class="fa-solid fa-circle-info" aria-hidden="true"></i> Les horaires barrés sont déjà réservés.</small>
                <small class="field-error" aria-live="polite"></small>
            </fieldset>

            <?php if (!$isLogged): ?>
                <div class="booking-cnam-box">
                    <div>
                        <span>Tarif CNOM</span>
                        <strong class="mono"><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong>
                    </div>
                    <?php if ($acceptsCnamCard): ?>
                        <div>
                            <span>Remboursement CNAM estimé</span>
                            <strong class="mono text-red">~<?= number_format(round((float) $tariffInfo['fee'] * 0.6), 0) ?> TND</strong>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="booking-submit">
                    <a href="<?= $e($loginUrl) ?>" class="btn btn-primary btn-block btn-lg">Se connecter pour réserver &rarr;</a>
                    <p class="muted booking-trust-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Confirmation immédiate · Export .ics · <a href="index.php?action=register">Créer un compte</a></p>
                </div>
            <?php else: ?>
                <fieldset class="booking-step">
                    <legend><span class="step-num">3</span> Motif de la consultation</legend>
                    <div class="form-group">
                        <label for="dp_reason">Motif *</label>
                        <input type="text" id="dp_reason" name="visit_reason" value="<?= $e($oldBooking['visit_reason'] ?? $prefillReason) ?>"
                               placeholder="Ex : bilan annuel, suivi, douleur" required data-validate-minlen="3" data-validate-maxlen="150">
                        <?php if ($prefillReason !== '' && $oldBooking === []): ?>
                            <small class="form-hint"><i class="fa-solid fa-cube" aria-hidden="true"></i> Motif repris de votre triage 3D. Vous pouvez le modifier.</small>
                        <?php endif; ?>
                        <small class="field-error" aria-live="polite"></small>
                    </div>
                    <div class="form-group">
                        <label for="dp_notes">Notes pour le médecin (facultatif)</label>
                        <textarea id="dp_notes" name="notes" rows="2" data-validate-maxlen="500"
                                  placeholder="Traitement en cours, adresse si visite à domicile"><?= $e($oldBooking['notes'] ?? '') ?></textarea>
                        <small class="field-error" aria-live="polite"></small>

                        <div class="a11y-booking-box" role="group" aria-label="Besoins d'accessibilité pour la consultation">
                            <div class="a11y-booking-title">
                                <i class="fa-solid fa-universal-access" aria-hidden="true"></i>
                                <span>Besoin d'accessibilité (facultatif) :</span>
                            </div>
                            <div class="a11y-booking-pills">
                                <label class="a11y-booking-pill">
                                    <input type="checkbox" class="js-a11y-booking-pill" value="Sourd / Malentendant">
                                    <span>Sourd / Malentendant</span>
                                </label>
                                <label class="a11y-booking-pill">
                                    <input type="checkbox" class="js-a11y-booking-pill" value="Accès PMR">
                                    <span>Accès PMR</span>
                                </label>
                                <label class="a11y-booking-pill">
                                    <input type="checkbox" class="js-a11y-booking-pill" value="Langue des signes (LSF/LST)">
                                    <span>Langue des signes</span>
                                </label>
                            </div>
                        </div>
                    </div>
                </fieldset>

                <div class="booking-cnam-box">
                    <div>
                        <span>Tarif CNOM</span>
                        <strong class="mono"><?= number_format((float) $tariffInfo['fee'], 0) ?> TND</strong>
                    </div>
                    <?php if ($acceptsCnamCard): ?>
                        <div>
                            <span>Remboursement CNAM estimé</span>
                            <strong class="mono text-red">~<?= number_format(round((float) $tariffInfo['fee'] * 0.6), 0) ?> TND</strong>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="booking-submit">
                    <p class="js-booking-summary booking-summary" aria-live="polite"></p>
                    <button type="submit" class="btn btn-primary btn-block btn-lg">Confirmer le rendez-vous &rarr;</button>
                    <p class="muted booking-trust-note"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i> Confirmation instantanée · Export calendrier .ics · Annulation gratuite</p>
                </div>
            <?php endif; ?>
        </form>
        <?php endif; ?>
    </aside>
</div>
