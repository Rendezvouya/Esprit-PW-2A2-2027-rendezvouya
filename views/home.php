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
?>

<!-- EN-TETE : promesse du site + pharmacies ouvertes cette nuit -->
<section class="home-hero" aria-labelledby="hero-title">
    <div>
        <h1 id="hero-title">Trouver un médecin, <em>même ce soir.</em></h1>
        <p class="lead">
            Réservez une consultation, repérez la pharmacie de garde de votre gouvernorat
            et posez vos questions à des médecins, partout en Tunisie.
        </p>
    </div>

    <aside class="duty-card" aria-labelledby="night-title">
        <h2 id="night-title">Cette nuit à Tunis</h2>
        <?php if (empty($nightDuties)): ?>
            <p class="muted">Aucune pharmacie de nuit n'est enregistrée pour ce soir.</p>
        <?php else: ?>
            <?php foreach ($nightDuties as $duty): ?>
                <div>
                    <strong><?= $e($duty->getFacilityName()) ?></strong><br>
                    <span class="muted"><?= $e($duty->getAddress()) ?></span><br>
                    <a href="tel:+216<?= $e($duty->getPhone()) ?>" class="mono"><?= $e($duty->getPhone()) ?></a>
                    <span class="mono muted">jusqu'à <?= $e($duty->getEndTime()) ?></span>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
        <a href="index.php?action=pharmacies&when=tonight">Voir les autres gouvernorats</a>
    </aside>
</section>

<!-- RECHERCHE A ONGLETS : un formulaire GET par type de recherche -->
<section class="search-switcher" aria-label="Que cherchez-vous ?">
    <div class="search-tabs" role="tablist" aria-label="Type de recherche">
        <button type="button" class="search-tab" role="tab" id="tab-doctor" aria-controls="panel-doctor">Médecin</button>
        <button type="button" class="search-tab" role="tab" id="tab-duty" aria-controls="panel-duty">Pharmacie de garde</button>
        <button type="button" class="search-tab" role="tab" id="tab-medication" aria-controls="panel-medication">Médicament</button>
        <button type="button" class="search-tab" role="tab" id="tab-question" aria-controls="panel-question">Question médicale</button>
        <span class="search-indicator" aria-hidden="true"></span>
    </div>

    <form method="GET" action="index.php" class="search-panel-body" id="panel-doctor" role="tabpanel" aria-labelledby="tab-doctor">
        <input type="hidden" name="action" value="directory">
        <div class="search-row">
            <div class="form-group">
                <label for="home_doctor_q">Nom du médecin</label>
                <input type="search" id="home_doctor_q" name="q" placeholder="Ex : Amira Khelifi">
            </div>
            <div class="form-group">
                <label for="home_spec">Spécialité</label>
                <select id="home_spec" name="specialty">
                    <option value="">Toutes</option>
                    <?php foreach ($specialties as $spec): ?>
                        <option value="<?= $e($spec) ?>"><?= $e($spec) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="home_gov">Gouvernorat</label>
                <select id="home_gov" name="governorate">
                    <option value="">Tous</option>
                    <?php foreach ($governorates as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Chercher un médecin</button>
        </div>
        <div class="toggle-row">
            <?php foreach ($doctorFilters as $key => $label): ?>
                <label class="toggle"><input type="checkbox" name="<?= $e($key) ?>" value="1"> <?= $e($label) ?></label>
            <?php endforeach; ?>
        </div>
    </form>

    <form method="GET" action="index.php" class="search-panel-body" id="panel-duty" role="tabpanel" aria-labelledby="tab-duty">
        <input type="hidden" name="action" value="pharmacies">
        <div class="search-row">
            <div class="form-group">
                <label for="home_duty_gov">Gouvernorat</label>
                <select id="home_duty_gov" name="governorate">
                    <option value="">Tous</option>
                    <?php foreach ($governorates as $gov): ?>
                        <option value="<?= $e($gov) ?>"><?= $e($gov) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label for="home_duty_when">Quand</label>
                <select id="home_duty_when" name="when">
                    <option value="today">Aujourd'hui</option>
                    <option value="tonight">Cette nuit</option>
                    <option value="tomorrow">Demain</option>
                </select>
            </div>
            <button type="submit" class="btn btn-accent">Trouver une pharmacie</button>
        </div>
    </form>

    <form method="GET" action="index.php" class="search-panel-body" id="panel-medication" role="tabpanel" aria-labelledby="tab-medication">
        <input type="hidden" name="action" value="medications">
        <div class="search-row">
            <div class="form-group">
                <label for="home_med_q">Nom du médicament ou molécule</label>
                <input type="search" id="home_med_q" name="q" placeholder="Ex : paracétamol">
            </div>
            <div class="form-group">
                <label for="home_med_cat">Classe thérapeutique</label>
                <select id="home_med_cat" name="category">
                    <option value="">Toutes</option>
                    <?php foreach ($categories as $category): ?>
                        <option value="<?= $category->getId() ?>"><?= $e($category->getName()) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Chercher un médicament</button>
        </div>
    </form>

    <form method="GET" action="index.php" class="search-panel-body" id="panel-question" role="tabpanel" aria-labelledby="tab-question">
        <input type="hidden" name="action" value="questions">
        <div class="search-row">
            <div class="form-group">
                <label for="home_q_q">Mot-clé</label>
                <input type="search" id="home_q_q" name="q" placeholder="Ex : tension, fièvre">
            </div>
            <div class="form-group">
                <label for="home_q_spec">Spécialité</label>
                <select id="home_q_spec" name="specialty">
                    <option value="">Toutes</option>
                    <?php foreach ($specialties as $spec): ?>
                        <option value="<?= $e($spec) ?>"><?= $e($spec) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit" class="btn btn-primary">Chercher une réponse</button>
        </div>
    </form>
</section>

<!-- STUDIO ANATOMIE 3D & TRIAGE SYMPTOMES -->
<section class="cta-banner" aria-labelledby="body-map-spotlight-title" data-reveal>
    <div>
        <span class="mono" style="font-size:0.8rem;letter-spacing:0.08em;text-transform:uppercase;opacity:0.85;">
            <i class="fa-solid fa-cube" aria-hidden="true"></i> Nouveau · Studio Anatomie 3D
        </span>
        <h2 id="body-map-spotlight-title" style="margin-top:0.35rem;">Où avez-vous mal ?</h2>
        <p>Explorez l'anatomie 3D interactive, localisez votre douleur sur le squelette ou les muscles et trouvez immédiatement le bon spécialiste.</p>
    </div>
    <a href="index.php?action=body_map" class="btn btn-lg">
        <i class="fa-solid fa-person" aria-hidden="true"></i> Explorer le corps 3D
    </a>
</section>

<!-- SPECIALITES -->
<section class="section" aria-labelledby="specialties-title" data-reveal>
    <div class="section-title">
        <h2 id="specialties-title">Choisir une spécialité</h2>
        <span class="muted"><span class="mono"><?= (int) $doctorCount ?></span> médecins dans <span class="mono"><?= count($governorates) ?></span> gouvernorats</span>
    </div>
    <ul class="rule-list rule-list--columns">
        <?php foreach ($specialties as $spec): ?>
            <li>
                <a class="rule-link" href="index.php?action=directory&specialty=<?= urlencode($spec) ?>">
                    <?= $e($spec) ?> <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<!-- MEDECINS LES PLUS PROCHES DE TUNIS -->
<section class="section" aria-labelledby="doctors-title" data-reveal>
    <div class="section-title">
        <h2 id="doctors-title">Médecins près du centre de Tunis</h2>
        <a href="index.php?action=directory">Voir tout l'annuaire</a>
    </div>
    <div class="grid-3">
        <?php foreach ($doctors as $doc): ?>
            <article class="card doctor-preview-card">
                <header class="doc-preview-top">
                    <div class="doc-avatar <?= $doc->getDoctorTitle() === 'Pr.' ? 'doc-avatar--prof' : '' ?>" aria-hidden="true"><?= $e($initialsFor($doc->getFullName())) ?></div>
                    <div class="doc-preview-info">
                        <h3><?= $e($doc->getDisplayName()) ?></h3>
                        <span class="muted"><?= $e($doc->getSpecialty() ?: 'Médecine Générale') ?></span>
                    </div>
                </header>
                <div class="doc-preview-details">
                    <span><i class="fa-solid fa-location-dot" aria-hidden="true"></i> <?= $e($doc->getGovernorate()) ?></span>
                    <span><i class="fa-solid fa-shield-heart" aria-hidden="true"></i> <?= $e($doc->getCnamMode()) ?></span>
                    <?php if ($doc->getRatingCount() > 0): ?>
                        <span class="rating">★ <?= number_format($doc->getRatingAverage(), 1, ',') ?> (<?= $doc->getRatingCount() ?>)</span>
                    <?php endif; ?>
                </div>
                <footer class="doc-preview-footer">
                    <strong class="price-tag"><?= number_format($doc->getConsultationFee(), 0) ?> TND</strong>
                    <a href="index.php?action=doctor_profile&id=<?= $doc->getId() ?>" class="btn btn-primary btn-sm">Prendre rendez-vous</a>
                </footer>
            </article>
        <?php endforeach; ?>
    </div>
</section>

<!-- DERNIERES REPONSES DES MEDECINS -->
<section class="section home-split" aria-labelledby="questions-title" data-reveal>
    <div>
        <h2 id="questions-title" style="margin-top:0;font-size:clamp(1.6rem, 3vw, 2.2rem);">Des médecins répondent à vos questions</h2>
        <p class="muted">Votre question est relue avant publication. Vous pouvez rester anonyme.</p>
        <a href="index.php?action=question_form" class="btn btn-outline">Poser une question</a>
    </div>
    <ul class="rule-list">
        <?php foreach ($latestQuestions as $question): ?>
            <li>
                <a class="rule-link" href="index.php?action=question_show&id=<?= $question->getId() ?>">
                    <span><?= $e($question->getTitle()) ?><br><small class="muted"><?= $e($question->getSpecialty()) ?></small></span>
                    <span class="mono muted"><?= $question->getAnswerCount() ?> rép.</span>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
</section>

<!-- AUTRES SERVICES -->
<section class="section home-split" id="services" aria-labelledby="services-title" data-reveal>
    <h2 id="services-title" style="margin-top:0;font-size:clamp(1.6rem, 3vw, 2.2rem);">Aussi sur Rendezvouya</h2>
    <ul class="rule-list">
        <li><a class="rule-link" href="index.php?action=assistant"><span><strong>Assistant symptômes</strong><br><span class="muted">Décrivez vos symptômes, il vous oriente vers une spécialité et signale les urgences.</span></span></a></li>
        <li><a class="rule-link" href="index.php?action=store"><span><strong>Parapharmacie</strong><br><span class="muted">Tensiomètres, oxymètres et trousses de secours, livrés chez vous.</span></span></a></li>
        <li><a class="rule-link" href="index.php?action=facilities"><span><strong>Cliniques et laboratoires</strong><br><span class="muted">Adresses, horaires, conventions CNAM et services d'urgence.</span></span></a></li>
        <li><a class="rule-link" href="index.php?action=offers"><span><strong>Offres des cliniques</strong><br><span class="muted">Les établissements recrutent, les soignants postulent en ligne.</span></span></a></li>
    </ul>
</section>

<!-- LES ETAPES D'UNE RESERVATION -->
<section class="section home-split" id="comment-ca-marche" aria-labelledby="steps-title" data-reveal>
    <h2 id="steps-title" style="margin-top:0;font-size:clamp(1.6rem, 3vw, 2.2rem);">Réserver en trois étapes</h2>
    <ol class="rule-list steps">
        <li><span><strong>Cherchez un médecin</strong><br><span class="muted">Par spécialité, gouvernorat ou service, comme la visite à domicile.</span></span></li>
        <li><span><strong>Choisissez un créneau libre</strong><br><span class="muted">Les horaires déjà pris sont barrés. Le tarif et le remboursement CNAM sont affichés.</span></span></li>
        <li><span><strong>Suivez votre rendez-vous</strong><br><span class="muted">Annulez si besoin, puis donnez votre avis après la consultation.</span></span></li>
    </ol>
</section>

<?php if (!$isLogged): ?>
<section class="cta-banner" aria-labelledby="cta-title">
    <div>
        <h2 id="cta-title">Votre compte patient est gratuit</h2>
        <p>Il garde vos rendez-vous, vos médecins favoris et vos questions au même endroit.</p>
    </div>
    <a href="index.php?action=register" class="btn btn-lg">Créer un compte</a>
</section>
<?php endif; ?>
