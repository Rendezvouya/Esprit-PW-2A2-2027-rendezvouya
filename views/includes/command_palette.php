<?php
/**
 * Palette de navigation rapide (Ctrl+K), ouverte par app.js. Front Office et Back Office.
 * Chaque page : action => [icône, libellé, autres mots qui la trouvent]
 */
$mySpace = match ((string) ($_SESSION['role'] ?? '')) {
    'admin'     => 'admin_space',
    'doctor'    => 'doctor_space',
    'secretary' => 'secretary_space',
    'clinic'    => 'clinic_space',
    default     => 'user_space',
};
$palettePages = [
    'home'             => ['fa-house', 'Accueil', 'debut page principale'],
    'body_map'         => ['fa-cube', 'Corps Humain 3D & IA', 'anatomie triage symptomes douleur squelette muscle organe'],
    'directory'        => ['fa-user-doctor', 'Annuaire Médecins', 'docteur specialiste rendez-vous rdv reserver'],
    'pharmacies'       => ['fa-prescription-bottle-medical', 'Pharmacies de Garde', 'nuit urgence ouverte'],
    'facilities'       => ['fa-hospital', 'Cliniques & Labos', 'laboratoire analyses etablissement hopital'],
    'medications'      => ['fa-pills', 'Médicaments & Interactions', 'ordonnance molecule alcool'],
    'cnam_simulator'   => ['fa-calculator', 'Simulateur CNAM', 'remboursement reste a charge tarif prix apci'],
    'blood_drives'     => ['fa-droplet', 'Don du Sang', 'collecte donneur inscription groupe sanguin'],
    'questions'        => ['fa-comments', 'Questions Médicales', 'reponse avis forum'],
    'medical_passport' => ['fa-id-card', 'Ma Carte Santé ICE', 'passeport urgence allergie groupe sanguin'],
    'legal'            => ['fa-scale-balanced', 'Conformité CNOM & INPDP', 'mentions legales loi donnees deontologie'],
    $mySpace           => ['fa-circle-user', 'Mon Espace', 'compte cabinet dossier rendez-vous rdv connexion'],
];
?>
<dialog id="command-palette" class="palette" aria-label="Navigation rapide">
    <div class="palette-search">
        <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
        <input type="text" id="palette-input" role="combobox" aria-label="Rechercher une page" aria-expanded="true"
               aria-controls="palette-list" aria-autocomplete="list" placeholder="Où voulez-vous aller ?"
               autocomplete="off" spellcheck="false" autofocus>
        <button type="button" class="palette-close" aria-label="Fermer la navigation rapide"><kbd>Échap</kbd></button>
    </div>
    <ul id="palette-list" class="palette-list" role="listbox" aria-label="Pages">
        <?php foreach ($palettePages as $page => [$icon, $label, $words]): ?>
            <li role="presentation">
                <a href="index.php?action=<?= $page ?>" id="palette-<?= $page ?>" role="option" aria-selected="false" tabindex="-1"
                   data-words="<?= htmlspecialchars($label . ' ' . $words, ENT_QUOTES, 'UTF-8') ?>">
                    <i class="fa-solid <?= $icon ?>" aria-hidden="true"></i> <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </li>
        <?php endforeach; ?>
    </ul>
    <p class="palette-empty" role="status"></p>
    <p class="palette-help" aria-hidden="true"><kbd>↑</kbd> <kbd>↓</kbd> choisir <kbd>Entrée</kbd> ouvrir</p>
</dialog>
