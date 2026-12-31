<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../config/flouci.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ClinicOfferModel.php';
require_once __DIR__ . '/../models/CandidatureModel.php';
require_once __DIR__ . '/../models/ProductCategoryModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/../models/OrderLineModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/OrderController.php';

/**
 * FrontController — Orchestration des 6 Modules Front Office Rendezvouya :
 * 1. Espace Utilisateur (Fiche & Historique)
 * 2. Annuaire Med.tn "1-2-3 Ultra-Simple" + Simulateur CNAM + RDV Calendrier
 * 3. Cliniques / Offres / Candidatures
 * 4 & 5. Produits / Catégories / Panier / Paiement Carte & e-Dinar
 * 6. Chat IA Symptômes -> Médecin + Secrétaire IA
 */
class FrontController extends Controller
{
    /** Quantité maximale d'un même produit dans le panier. */
    public const MAX_PER_PRODUCT = 3;

    /** Tris de la parapharmacie : valeur de l'URL => [libellé, ORDER BY]. */
    public const PRODUCTS_PER_PAGE = 12;

    public const PRODUCT_SORTS = [
        ''           => ['Ordre du catalogue', 'p.id ASC'],
        'price_asc'  => ['Prix croissant', 'p.price_tnd ASC, p.id ASC'],
        'price_desc' => ['Prix décroissant', 'p.price_tnd DESC, p.id ASC'],
        'name_asc'   => ['Nom (A à Z)', 'p.name ASC, p.id ASC'],
    ];

    private PDO $db;
    private AuthController $auth;

    /** Filtres de l'annuaire : clé dans l'URL => libellé affiché. */
    public const DOCTOR_FILTERS = [
        'cnam'             => 'CNAM',
        'teleconsultation' => 'Téléconsultation',
        'home_visit'       => 'Visite à domicile',
        'open_24_7'        => 'Disponible 24h/24',
    ];

    /** Types de visite proposés à la réservation : valeur du formulaire => libellé affiché. */
    public const VISIT_TYPES = [
        'cabinet'          => 'Cabinet (présentiel)',
        'teleconsultation' => 'Téléconsultation',
        'home_visit'       => 'Visite à domicile',
    ];

    /** Le type de visite est écrit en première ligne des notes (pas de nouvelle colonne en base). */
    private const VISIT_TYPE_PREFIX = 'Type de visite : ';

    /** Horaires de réservation, tous les jours : [début, fin]. Lus par les créneaux et par le profil. */
    public const OPENING_WINDOWS = [['08:30', '12:30'], ['14:00', '17:30']];

    /** Statuts d'un rendez-vous : valeur en base => [libellé, classe du badge]. */
    public const APPOINTMENT_STATUSES = [
        'confirmed' => ['Confirmé', 'badge-success'],
        'pending'   => ['En attente', 'badge-warning'],
        'completed' => ['Terminé', 'badge-info'],
        'cancelled' => ['Annulé', 'badge-danger'],
    ];

    /** Modes proposés au paiement : valeur en base => [libellé, icône, précision]. */
    public const PAYMENT_METHODS = [
        'cash_on_delivery' => ['Paiement à la livraison', 'fa-money-bill-wave', 'En espèces, à la réception du colis'],
        'card'             => ['Carte e-Dinar / Bancaire — Simulation', 'fa-credit-card', 'Projet étudiant : aucun débit réel'],
        'flouci'           => ['Paiement en ligne Flouci', 'fa-credit-card', 'Carte bancaire ou application Flouci'],
        'pickup'           => ['Retrait en pharmacie', 'fa-store', 'Sans frais, vous réglez sur place avec votre code'],
    ];

    /** Statuts d'une commande : valeur en base => [libellé, classe du badge]. */
    public const ORDER_STATUSES = [
        'paid'      => ['Payée', 'badge-success'],
        'pending'   => ['À régler', 'badge-warning'],
        'shipped'   => ['Expédiée', 'badge-info'],
        'completed' => ['Terminée', 'badge-success'],
        'cancelled' => ['Annulée', 'badge-danger'],
    ];

    public const FREE_DELIVERY_FROM_TND = 80.0;
    public const DELIVERY_FEE_TND = 7.0;

    /** Régimes CNAM : valeur de cnam_card_type => libellé affiché. */
    public const CNAM_CARDS = [
        'jaune' => 'Carnet Jaune',
        'rouge' => 'Carnet Rouge',
        'apci'  => 'APCI (maladie chronique)',
        'none'  => 'Sans CNAM',
    ];

    /**
     * Barème du simulateur CNAM (taux en %, montants en TND).
     * Taux : décret JORT n° 41 du 11 mai 2021, repris par le CLEISS. Tarifs et tickets publics : rapport OSAR, février 2025.
     * Tarifs privés : grille CNOM (voir AuthController::getRegulatedConsultationFee). Le prix des examens est un exemple modifiable.
     */
    public const CNAM_GRID = [
        'consultation' => 70,
        'doctors' => [
            'generaliste' => ['label' => 'Médecine Générale', 'code' => 'C', 'range' => '40 – 55 TND', 'fee' => 50, 'max_base' => 55, 'public_fee' => 7, 'public_ticket' => 2],
            'specialiste' => ['label' => 'Spécialiste', 'code' => 'CS', 'range' => '55 – 80 TND', 'fee' => 80, 'max_base' => 80, 'public_fee' => 10, 'public_ticket' => 3],
            'professeur'  => ['label' => 'Professeur', 'code' => 'CS', 'range' => '55 – 80 TND', 'fee' => 80, 'max_base' => 80, 'public_fee' => 14, 'public_ticket' => 4.5],
        ],
        'acts' => [
            'ecg'   => ['label' => 'ECG', 'rate' => 80, 'price' => 40],
            'echo'  => ['label' => 'Échographie', 'rate' => 75, 'price' => 80],
            'bilan' => ['label' => 'Bilan biologique', 'rate' => 75, 'price' => 60],
            'radio' => ['label' => 'Radio', 'rate' => 75, 'price' => 45],
        ],
        'medications' => [
            'vital'         => ['label' => 'Vitaux', 'rate' => 100],
            'essentiel'     => ['label' => 'Essentiels', 'rate' => 85],
            'intermediaire' => ['label' => 'Intermédiaires', 'rate' => 40],
            'confort'       => ['label' => 'De confort', 'rate' => 0],
        ],
        'pathways' => [
            'publique' => [
                'label' => 'Filière publique',
                'hint'  => 'Hôpitaux et centres de santé publics',
                'steps' => [
                    'Présentez votre carte de soins dans une structure publique.',
                    'Réglez seulement le ticket modérateur : 2 TND à l\'hôpital local, 3 TND au régional, 4,5 TND au CHU.',
                    'La CNAM paie directement la structure. Une hospitalisation vous coûte 80 TND au maximum.',
                ],
            ],
            'famille' => [
                'label' => 'Médecin de famille',
                'hint'  => 'Privé conventionné, tiers payant',
                'steps' => [
                    'Consultez d\'abord votre médecin de famille. L\'accès est direct en gynécologie, ophtalmologie, pédiatrie et soins dentaires.',
                    'Réglez seulement votre part et un éventuel dépassement d\'honoraires.',
                    'La CNAM paie le reste au médecin et à la pharmacie conventionnés.',
                ],
            ],
            'libre' => [
                'label' => 'Remboursement libre',
                'hint'  => 'Vous avancez tous les frais',
                'steps' => [
                    'Choisissez librement un médecin conventionné.',
                    'Payez la totalité et gardez le bulletin de soins signé.',
                    'Déposez le bulletin à la CNAM dans les 60 jours pour être remboursé.',
                ],
            ],
            'apci' => [
                'label' => 'APCI 100 %',
                'hint'  => 'Maladie chronique ou grave reconnue',
                'steps' => [
                    'Demandez l\'accord de la CNAM : il précise la maladie prise en charge.',
                    'Les soins liés à cette maladie sont couverts en totalité, au tarif conventionnel.',
                    'Ces soins ne comptent pas dans votre plafond annuel.',
                ],
            ],
        ],
    ];

    public const DAYS_FR = [1 => 'lundi', 'mardi', 'mercredi', 'jeudi', 'vendredi', 'samedi', 'dimanche'];
    public const MONTHS_FR = [1 => 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /** Médecins + services proposés + moyenne des avis approuvés (2 LEFT JOIN). */
    private const DOCTOR_SELECT = "SELECT u.*, s.teleconsultation, s.home_visit, s.open_24_7, r.rating_avg, r.rating_count
        FROM users u
        LEFT JOIN doctor_services s ON s.doctor_id = u.id
        LEFT JOIN (
            SELECT a.doctor_id, AVG(rv.rating) AS rating_avg, COUNT(*) AS rating_count
            FROM reviews rv
            JOIN appointments a ON rv.appointment_id = a.id
            WHERE rv.status = 'approved'
            GROUP BY a.doctor_id
        ) r ON r.doctor_id = u.id
        WHERE u.role = 'doctor'";

    /** Rendez-vous + noms du patient et du médecin (2 JOIN sur users). */
    private const APPOINTMENT_SELECT = "SELECT a.*, p.full_name AS patient_name, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name, d.specialty AS doctor_specialty, d.governorate AS doctor_governorate
        FROM appointments a
        JOIN users p ON a.patient_id = p.id
        JOIN users d ON a.doctor_id = d.id";

    /** Signes d'urgence vitale (SAMU 190), lus par l'orientation des symptômes et par le Secrétaire IA. */
    private const RED_FLAG_PATTERN = '/(douleur\s*thoracique|oppression|perte\s*de\s*connaissance|paralysie|avc|détresse\s*respiratoire|saignement\s*abondant|étouffement|chest\s*pain|sadr)/ui';

    /** Besoins cochés à la réservation (voir doctor_profile.php) => préparation conseillée à l'accueil. */
    private const ACCESSIBILITY_TIPS = [
        'Sourd / Malentendant'        => 'Échanger par écrit, ne pas appeler au téléphone.',
        'Accès PMR'                   => 'Vérifier l\'accès de plain-pied et la place pour un fauteuil.',
        'Langue des signes (LSF/LST)' => 'Prévoir un interprète en langue des signes.',
    ];

    /** Secrétaire IA : intention => mots qui la déclenchent. La première qui correspond l'emporte. */
    private const SECRETARY_INTENTS = [
        'reminders'     => '/rappel|relance|sms|whatsapp|message|mail/u',
        'accessibility' => '/accessib|handicap|pmr|fauteuil|sourd|malentend|langue des signes/u',
        'urgent'        => '/urgen|triage|priorit|alerte/u',
        'pending'       => '/attente|confirmer|valider/u',
        'tomorrow'      => '/demain/u',
        'summary'       => '/r[ée]sum|bri?ef|bilan|jour|planning|agenda|programme/u',
    ];

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    // ------------------------------------------------------------------------
    // MODULE 2 : ANNUAIRE MEDECINS & PRISE DE RDV
    // ------------------------------------------------------------------------

    /**
     * Liste simple des spécialités médicales disponibles.
     */
    public function getMedSpecialtyCatalog(): array
    {
        return [
            'Médecine Générale'  => ['icon' => 'fa-stethoscope',         'simple_fr' => 'Bilan général, certificats et suivi familial.'],
            'Cardiologie'        => ['icon' => 'fa-heart-pulse',         'simple_fr' => 'Cœur, tension artérielle, ECG et essoufflement.'],
            'Dentiste'           => ['icon' => 'fa-tooth',               'simple_fr' => 'Soins dentaires, détartrage et orthodontie.'],
            'Dermatologie'       => ['icon' => 'fa-hand-dots',           'simple_fr' => 'Peau, allergies cutanées, acné et cheveux.'],
            'Pédiatrie'          => ['icon' => 'fa-baby',                'simple_fr' => 'Santé, croissance et vaccination des enfants.'],
            'Ophtalmologie'      => ['icon' => 'fa-eye',                 'simple_fr' => 'Yeux, acuité visuelle, fond d\'œil et lunettes.'],
            'ORL'                => ['icon' => 'fa-ear-listen',          'simple_fr' => 'Oreilles, nez, gorge, sinus et vertiges.'],
            'Gynécologie'        => ['icon' => 'fa-person-pregnant',     'simple_fr' => 'Suivi gynécologique, grossesse et échographie.'],
            'Orthopédie'         => ['icon' => 'fa-bone',                'simple_fr' => 'Os, articulations, fractures et traumatologie.'],
            'Neurologie'         => ['icon' => 'fa-head-side-virus',     'simple_fr' => 'Migraines, nerfs, épilepsie et système nerveux.'],
            'Pneumologie'        => ['icon' => 'fa-lungs',               'simple_fr' => 'Poumons, asthme, toux chronique et sommeil.'],
            'Gastro-entérologie' => ['icon' => 'fa-notes-medical',       'simple_fr' => 'Estomac, digestion, foie et endoscopie.'],
            'Endocrinologie'     => ['icon' => 'fa-droplet',             'simple_fr' => 'Diabète, thyroïde et équilibre hormonal.'],
            'Urologie'           => ['icon' => 'fa-kit-medical',         'simple_fr' => 'Reins, voies urinaires et santé masculine.'],
            'Rhumatologie'       => ['icon' => 'fa-person-walking',      'simple_fr' => 'Arthrose, rhumatismes et douleurs chroniques.'],
            'Néphrologie'        => ['icon' => 'fa-vial-circle-check',   'simple_fr' => 'Maladies rénales et hypertension rénale.'],
            'Psychiatrie'        => ['icon' => 'fa-brain',               'simple_fr' => 'Santé mentale, anxiété, dépression et sommeil.'],
            'Psychothérapie'     => ['icon' => 'fa-comments',            'simple_fr' => 'Thérapie comportementale et suivi psychologique.'],
            'Radiologie'         => ['icon' => 'fa-x-ray',               'simple_fr' => 'IRM, scanner, radiographie et échographie.'],
            'Kinésithérapie'     => ['icon' => 'fa-dumbbell',            'simple_fr' => 'Rééducation fonctionnelle et post-traumatique.'],
            'Nutrition'          => ['icon' => 'fa-apple-whole',         'simple_fr' => 'Diététique, métabolisme et suivi nutritionnel.'],
            'Chirurgie Générale' => ['icon' => 'fa-user-doctor',         'simple_fr' => 'Interventions chirurgicales et suivi opératoire.'],
            'Oncologie'          => ['icon' => 'fa-ribbon',              'simple_fr' => 'Dépistage, suivi et traitements oncologiques.'],
            'Allergologie'       => ['icon' => 'fa-shield-virus',        'simple_fr' => 'Allergies respiratoires, alimentaires et cutanées.'],
        ];
    }

    /**
     * Actes courants d'une spécialité (information générale affichée sur le profil).
     * @return string[]
     */
    public static function getSpecialtyActs(string $specialty): array
    {
        return [
            'Médecine Générale'  => ['Consultation et examen clinique', 'Suivi des maladies chroniques', 'Vaccination', 'Certificat médical'],
            'Cardiologie'        => ['Électrocardiogramme (ECG)', 'Échographie cardiaque', 'Holter tensionnel ou rythmique', 'Suivi de l\'hypertension'],
            'Dermatologie'       => ['Dermatoscopie des grains de beauté', 'Traitement de l\'acné et de l\'eczéma', 'Cryothérapie', 'Biopsie cutanée'],
            'Pédiatrie'          => ['Suivi de croissance', 'Vaccination de l\'enfant', 'Consultation du nouveau-né', 'Maladies infantiles'],
            'Ophtalmologie'      => ['Examen de la vue', 'Fond d\'œil', 'Mesure de la tension oculaire', 'Prescription de lunettes'],
            'ORL'                => ['Audiogramme', 'Examen des vertiges', 'Traitement des otites et sinusites', 'Nasofibroscopie'],
            'Gynécologie'        => ['Suivi de grossesse', 'Échographie pelvienne et obstétricale', 'Frottis de dépistage', 'Contraception'],
            'Orthopédie'         => ['Traitement des fractures et entorses', 'Infiltration articulaire', 'Suivi de l\'arthrose', 'Avis chirurgical'],
            'Gastro-entérologie' => ['Fibroscopie', 'Coloscopie', 'Suivi des maladies du foie', 'Traitement du reflux'],
            'Endocrinologie'     => ['Suivi du diabète', 'Bilan de la thyroïde', 'Échographie thyroïdienne', 'Troubles hormonaux'],
            'Psychiatrie'        => ['Première évaluation', 'Suivi de l\'anxiété et de la dépression', 'Troubles du sommeil', 'Suivi du traitement'],
            'Neurologie'         => ['Consultation migraine', 'Électroencéphalogramme (EEG)', 'Électromyogramme (EMG)', 'Suivi de l\'épilepsie'],
            'Psychothérapie'     => ['Premier entretien', 'Thérapie comportementale et cognitive', 'Gestion du stress', 'Suivi individuel'],
        ][$specialty] ?? ['Consultation et examen clinique', 'Suivi médical', 'Certificat médical'];
    }

    /** « 2026-12-29 » => « mardi 29 décembre 2026 ». */
    public static function formatDateFr(string $date): string
    {
        $time = strtotime($date);
        if ($time === false) {
            return $date;
        }
        return self::DAYS_FR[(int) date('N', $time)] . ' ' . date('j', $time) . ' '
            . self::MONTHS_FR[(int) date('n', $time)] . ' ' . date('Y', $time);
    }

    /**
     * @param string[] $filters Clés de DOCTOR_FILTERS cochées par le visiteur
     * @return UserModel[]
     */
    public function getDoctors(
        string $specialty = '',
        string $governorate = '',
        string $search = '',
        ?float $userLat = 36.8065,
        ?float $userLng = 10.1815,
        array $filters = []
    ): array {
        $sql = self::DOCTOR_SELECT;
        $params = [];

        if (in_array('cnam', $filters, true)) {
            $sql .= " AND u.cnam_mode IN ('Conventionné CNAM', 'Tiers Payant CNAM')";
        }
        if (in_array('teleconsultation', $filters, true)) {
            $sql .= ' AND s.teleconsultation = 1';
        }
        if (in_array('home_visit', $filters, true)) {
            $sql .= ' AND s.home_visit = 1';
        }
        if (in_array('open_24_7', $filters, true)) {
            $sql .= ' AND s.open_24_7 = 1';
        }
        if ($specialty !== '') {
            $sql .= ' AND specialty = :specialty';
            $params[':specialty'] = $specialty;
        }
        if ($governorate !== '') {
            $sql .= ' AND governorate = :governorate';
            $params[':governorate'] = $governorate;
        }
        if ($search !== '') {
            $sql .= ' AND (full_name LIKE :s1 OR specialty LIKE :s2 OR governorate LIKE :s3 OR doctor_title LIKE :s4 OR address LIKE :s5)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
            $params[':s4'] = $like;
            $params[':s5'] = $like;
        }

        $sql .= ' ORDER BY full_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $doctors = [];
        foreach ($stmt->fetchAll() as $row) {
            $doctors[] = UserModel::fromArray($row);
        }

        // Tri du plus proche au plus loin selon la position de l'utilisateur (Haversine)
        if ($userLat !== null && $userLng !== null) {
            $dist = static function (?float $lat, ?float $lng) use ($userLat, $userLng): float {
                if ($lat === null || $lng === null) {
                    return 99999.0;
                }
                $dLat = deg2rad($lat - $userLat);
                $dLon = deg2rad($lng - $userLng);
                $a = sin($dLat / 2) ** 2 + cos(deg2rad($userLat)) * cos(deg2rad($lat)) * sin($dLon / 2) ** 2;
                return 6371.0 * 2.0 * atan2(sqrt($a), sqrt(max(0.0, 1.0 - $a)));
            };

            usort($doctors, static function (UserModel $a, UserModel $b) use ($dist): int {
                $da = $dist($a->getLatitude(), $a->getLongitude());
                $db = $dist($b->getLatitude(), $b->getLongitude());
                return $da <=> $db;
            });
        }

        return $doctors;
    }

    public function getDoctorById(int $id): ?UserModel
    {
        $stmt = $this->db->prepare(self::DOCTOR_SELECT . ' AND u.id = :id');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ? UserModel::fromArray($row) : null;
    }

    /**
     * Le médecin coche les services visibles dans l'annuaire (une seule ligne par médecin).
     */
    public function saveDoctorServices(int $doctorId, array $post): array
    {
        $stmt = $this->db->prepare(
            'REPLACE INTO doctor_services (doctor_id, teleconsultation, home_visit, open_24_7)
             VALUES (:id, :tele, :home, :h24)'
        );
        $stmt->execute([
            ':id'   => $doctorId,
            ':tele' => isset($post['teleconsultation']) ? 1 : 0,
            ':home' => isset($post['home_visit']) ? 1 : 0,
            ':h24'  => isset($post['open_24_7']) ? 1 : 0,
        ]);
        return ['success' => true, 'message' => 'Vos services ont été mis à jour.'];
    }

    public function simulateCnam(float $fee, string $cardType): array
    {
        $fee = max(0.0, $fee);
        $rate = match ($cardType) {
            'jaune' => 0.70,
            'rouge' => 0.90,
            'apci'  => 1.00,
            default => 0.00,
        };

        $reimbursement = round($fee * $rate, 2);
        $patientPay = round(max(0.0, $fee - $reimbursement), 2);

        return [
            'fee'           => $fee,
            'rate_percent'  => (int) round($rate * 100),
            'reimbursement' => $reimbursement,
            'patient_pay'   => $patientPay,
        ];
    }

    /**
     * Durée moyenne officielle d'une consultation selon la spécialité (en minutes).
     * Empêche tout chevauchement de rendez-vous.
     */
    public static function getSpecialtyDurationMinutes(string $specialty): int
    {
        $s = mb_strtolower(trim($specialty), 'UTF-8');
        if (str_contains($s, 'psychothér') || str_contains($s, 'psychother')) {
            return 60;
        }
        if (str_contains($s, 'psych') || str_contains($s, 'neuro')) {
            return 45;
        }
        if (
            str_contains($s, 'cardio') ||
            str_contains($s, 'gyn') ||
            str_contains($s, 'ortho') ||
            str_contains($s, 'gastro') ||
            str_contains($s, 'endocr')
        ) {
            return 30;
        }
        // Médecine Générale, Dermatologie, Pédiatrie, Ophtalmologie, ORL
        return 20;
    }

    /**
     * Génère les créneaux horaires exacts (OPENING_WINDOWS : matin 08:30–12:30, après-midi 14:00–17:30)
     * espacés de la durée de la spécialité, avec état libre / occupé pour une date donnée.
     * Les créneaux déjà passés ne sont pas proposés.
     */
    public function getDoctorScheduleSlots(int $doctorId, string $specialty, string $date): array
    {
        $duration = self::getSpecialtyDurationMinutes($specialty);
        $booked = [];

        if ($doctorId > 0 && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            $stmt = $this->db->prepare(
                "SELECT appointment_time FROM appointments
                 WHERE doctor_id = :did AND appointment_date = :d AND status <> 'cancelled'"
            );
            $stmt->execute([':did' => $doctorId, ':d' => $date]);
            foreach ($stmt->fetchAll() as $row) {
                $booked[(string) $row['appointment_time']] = true;
            }
        }

        $slots = [];
        $now = date('Y-m-d H:i');

        foreach (self::OPENING_WINDOWS as [$start, $end]) {
            // Heures converties en minutes depuis minuit : '08:30' => 510
            $startMin = (int) substr($start, 0, 2) * 60 + (int) substr($start, 3, 2);
            $endMin = (int) substr($end, 0, 2) * 60 + (int) substr($end, 3, 2);
            for ($m = $startMin; $m + $duration <= $endMin; $m += $duration) {
                $timeStr = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
                if ("{$date} {$timeStr}" <= $now) {
                    continue;
                }
                $slots[] = [
                    'time'      => $timeStr,
                    'available' => !isset($booked[$timeStr]),
                ];
            }
        }

        return [
            'duration' => $duration,
            'date'     => $date,
            'slots'    => $slots,
        ];
    }

    /** Date réelle au format AAAA-MM-JJ (refuse 2026-02-31), aujourd'hui ou future. */
    private function isBookableDate(string $date): bool
    {
        $parsed = DateTime::createFromFormat('!Y-m-d', $date);
        $maxDate = date('Y-m-d', strtotime('+1 year'));
        return $parsed !== false && $parsed->format('Y-m-d') === $date && $date >= date('Y-m-d') && $date <= $maxDate;
    }

    /**
     * Verrouille la ligne du médecin jusqu'au commit : deux patients qui valident
     * le même créneau en même temps passent l'un après l'autre.
     */
    private function lockDoctorAgenda(int $doctorId): void
    {
        $this->db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE')->execute([':id' => $doctorId]);
    }

    /** Créneau déjà pris par un rendez-vous non annulé ($ignoreId : le rendez-vous que l'on déplace). */
    private function isSlotTaken(int $doctorId, string $date, string $time, int $ignoreId = 0): bool
    {
        $stmt = $this->db->prepare(
            "SELECT COUNT(*) FROM appointments
             WHERE doctor_id = :doc_id AND appointment_date = :dt AND appointment_time = :tm
               AND status != 'cancelled' AND id != :ignore_id"
        );
        $stmt->execute([':doc_id' => $doctorId, ':dt' => $date, ':tm' => $time, ':ignore_id' => $ignoreId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    /**
     * Types de visite acceptés par ce médecin (le cabinet est toujours proposé).
     * @return array<string, string> valeur => libellé
     */
    public static function getSupportedVisitTypes(UserModel $doctor): array
    {
        $types = self::VISIT_TYPES;
        if (!$doctor->isTeleconsultation()) {
            unset($types['teleconsultation']);
        }
        if (!$doctor->isHomeVisit()) {
            unset($types['home_visit']);
        }
        return $types;
    }

    /** Libellé du type de visite d'un rendez-vous, lu en première ligne des notes. */
    public static function getVisitTypeLabel(AppointmentModel $rdv): string
    {
        $firstLine = explode("\n", $rdv->getNotes())[0];
        return str_starts_with($firstLine, self::VISIT_TYPE_PREFIX)
            ? substr($firstLine, strlen(self::VISIT_TYPE_PREFIX))
            : self::VISIT_TYPES['cabinet'];
    }

    /** Notes écrites par le patient, sans la première ligne réservée au type de visite. */
    public static function getPatientNotes(AppointmentModel $rdv): string
    {
        return trim(str_starts_with($rdv->getNotes(), self::VISIT_TYPE_PREFIX)
            ? explode("\n", $rdv->getNotes(), 2)[1] ?? ''
            : $rdv->getNotes());
    }

    public function bookAppointment(int $patientId, array $post): array
    {
        if ($this->auth->findById($patientId)?->getRole() === 'clinic') {
            return ['success' => false, 'errors' => ['Un compte clinique ne peut pas prendre de rendez-vous.']];
        }

        $errors = [];
        $doctorId = (int) ($post['doctor_id'] ?? 0);
        if ($doctorId > 0 && $doctorId === $patientId) {
            return ['success' => false, 'errors' => ['Vous ne pouvez pas prendre rendez-vous avec votre propre compte médecin.']];
        }
        $date = trim((string) ($post['appointment_date'] ?? ''));
        $time = trim((string) ($post['appointment_time'] ?? ''));
        $visitType = trim((string) ($post['visit_type'] ?? 'cabinet'));
        $reason = trim((string) ($post['visit_reason'] ?? ''));
        $cnamCard = trim((string) ($post['cnam_card_type'] ?? 'jaune'));
        $notes = trim((string) ($post['notes'] ?? ''));

        $doctor = $this->getDoctorById($doctorId);
        if ($doctor === null) {
            $errors[] = 'Médecin sélectionné introuvable.';
        } elseif (!isset(self::getSupportedVisitTypes($doctor)[$visitType])) {
            $errors[] = 'Ce médecin ne propose pas ce type de visite.';
        }

        if (!$this->isBookableDate($date)) {
            $errors[] = 'La date du rendez-vous doit être aujourd\'hui ou une date future.';
        } elseif ($doctor !== null) {
            $schedule = $this->getDoctorScheduleSlots($doctorId, $doctor->getSpecialty(), $date);
            $allowedSlots = array_column($schedule['slots'], 'time');
            if (!in_array($time, $allowedSlots, true)) {
                $errors[] = 'Créneau horaire invalide ou déjà passé (séances de ' . $schedule['duration'] . ' min pour cette spécialité).';
            }
        }

        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            $errors[] = 'Veuillez préciser le motif de la consultation (3 à 150 caractères).';
        }
        array_push($errors, ...self::checkFormat([
            'Motif' => ['text', $reason],
        ]));
        if (mb_strlen($notes) > 500) {
            $errors[] = 'Les notes ne doivent pas dépasser 500 caractères.';
        }

        if (!in_array($cnamCard, ['jaune', 'rouge', 'apci', 'none'], true)) {
            $cnamCard = 'jaune';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $sim = $this->simulateCnam($doctor->getConsultationFee(), $cnamCard);
        $this->ensureTriageColumns();
        $triageSnapshotPath = $this->saveTriageSnapshot((string) ($post['triage_snapshot'] ?? ''));
        $triageZones = mb_substr(trim((string) ($post['triage_zones'] ?? '')), 0, 400);

        // Vérification du créneau et insertion dans la même transaction : pas de double réservation
        $this->db->beginTransaction();
        $this->lockDoctorAgenda($doctorId);
        if ($this->isSlotTaken($doctorId, $date, $time)) {
            $this->db->rollBack();
            return ['success' => false, 'errors' => ['Ce créneau est déjà réservé chez ce médecin. Choisissez un autre horaire.']];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO appointments (patient_id, doctor_id, appointment_date, appointment_time, visit_reason, cnam_card_type, estimated_reimbursement, patient_pay_rest, status, notes, triage_snapshot_path, triage_zones)
             VALUES (:patient_id, :doctor_id, :dt, :tm, :reason, :card, :reimb, :rest, 'confirmed', :notes, :triage_path, :triage_zones)"
        );
        $stmt->execute([
            ':patient_id'   => $patientId,
            ':doctor_id'    => $doctorId,
            ':dt'           => $date,
            ':tm'           => $time,
            ':reason'       => $reason,
            ':card'         => $cnamCard,
            ':reimb'        => $sim['reimbursement'],
            ':rest'         => $sim['patient_pay'],
            ':notes'        => trim(self::VISIT_TYPE_PREFIX . self::VISIT_TYPES[$visitType] . "\n" . $notes),
            ':triage_path'  => $triageSnapshotPath !== '' ? $triageSnapshotPath : null,
            ':triage_zones' => $triageZones !== '' ? $triageZones : null,
        ]);
        $reference = AppointmentModel::formatReference((int) $this->db->lastInsertId());
        $this->db->commit();

        $this->auth->logHistory(
            $patientId,
            'RDV_BOOKED',
            'RDV ' . $reference . ' confirmé le ' . $date . ' à ' . $time . ' avec ' . $doctor->getDisplayName()
                . ($triageSnapshotPath !== '' ? ' (capture 3D jointe)' : '')
        );

        return [
            'success' => true,
            'message' => 'Rendez-vous confirmé avec ' . $doctor->getDisplayName() . ' le ' . self::formatDateFr($date)
                . " à {$time}. Votre référence : {$reference}."
                . ($triageSnapshotPath !== '' ? ' La capture 3D de vos zones douloureuses a été transmise au médecin.' : ''),
        ];
    }

    /** Migration douce : garantit la présence des colonnes de capture 3D sur appointments. */
    private function ensureTriageColumns(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;
        try {
            $cols = $this->db->query("SHOW COLUMNS FROM appointments LIKE 'triage_snapshot_path'")->fetchAll();
            if (empty($cols)) {
                $this->db->exec("ALTER TABLE appointments ADD COLUMN triage_snapshot_path VARCHAR(255) NULL DEFAULT NULL AFTER notes");
            }
            $cols2 = $this->db->query("SHOW COLUMNS FROM appointments LIKE 'triage_zones'")->fetchAll();
            if (empty($cols2)) {
                $this->db->exec("ALTER TABLE appointments ADD COLUMN triage_zones TEXT NULL DEFAULT NULL AFTER triage_snapshot_path");
            }
        } catch (Throwable $e) {
            // Ignore si déjà présentes ou droits restreints
        }
    }

    /** Valide et enregistre la capture PNG du Studio 3D (<= 2 Mo, magic bytes PNG vérifiés). */
    private function saveTriageSnapshot(string $dataUrl): string
    {
        $dataUrl = trim($dataUrl);
        if ($dataUrl === '' || !str_starts_with($dataUrl, 'data:image/png;base64,')) {
            return '';
        }
        $b64 = substr($dataUrl, strlen('data:image/png;base64,'));
        $raw = base64_decode($b64, true);
        if ($raw === false || strlen($raw) < 64 || strlen($raw) > 2 * 1024 * 1024) {
            return '';
        }
        if (substr($raw, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            return '';
        }
        $info = @getimagesizefromstring($raw);
        if (!is_array($info) || ($info['mime'] ?? '') !== 'image/png') {
            return '';
        }
        $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'triage';
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        $filename = 'triage_' . date('Ymd_His') . '_' . bin2hex(random_bytes(5)) . '.png';
        $fullPath = $dir . DIRECTORY_SEPARATOR . $filename;
        if (@file_put_contents($fullPath, $raw) === false) {
            return '';
        }
        return 'uploads/triage/' . $filename;
    }

    /** Rendez-vous pris par l'admin pour un patient : mêmes règles que la réservation en ligne. */
    public function bookAppointmentByAdmin(int $adminId, array $post): array
    {
        $patient = $this->auth->findById((int) ($post['patient_id'] ?? 0));
        if ($patient === null || $patient->getRole() !== 'user') {
            return ['success' => false, 'errors' => ['Choisissez un patient de la liste.']];
        }

        $result = $this->bookAppointment($patient->getId(), $post);
        if ($result['success']) {
            $this->auth->logHistory($adminId, 'ADMIN_RDV_CREATE', 'Rendez-vous créé pour ' . $patient->getDisplayName());
            $result['message'] = 'Patient : ' . $patient->getDisplayName() . '. ' . str_replace('Votre référence', 'Référence', $result['message']);
        }
        return $result;
    }

    /**
     * Modification complète par l'admin : médecin, date, créneau, motif et carte CNAM.
     * Règle métier : un rendez-vous terminé ne change plus de médecin ni de date (un avis peut y être rattaché).
     */
    public function updateAppointmentByAdmin(int $appointmentId, int $adminId, array $post): array
    {
        $find = $this->db->prepare('SELECT * FROM appointments WHERE id = :id');
        $find->execute([':id' => $appointmentId]);
        $row = $find->fetch();
        if (!$row) {
            return ['success' => false, 'errors' => ['Rendez-vous introuvable.']];
        }
        $rdv = AppointmentModel::fromArray($row);

        $doctorId = (int) ($post['doctor_id'] ?? 0);
        $date = trim((string) ($post['appointment_date'] ?? ''));
        $time = trim((string) ($post['appointment_time'] ?? ''));
        $reason = trim((string) ($post['visit_reason'] ?? ''));
        $card = (string) ($post['cnam_card_type'] ?? '');
        $isMoved = $doctorId !== $rdv->getDoctorId() || $date !== $rdv->getAppointmentDate() || $time !== $rdv->getAppointmentTime();

        $errors = [];
        $doctor = $this->getDoctorById($doctorId);
        if ($doctor === null) {
            $errors[] = 'Médecin sélectionné introuvable.';
        } elseif ($isMoved && $rdv->getStatus() === 'completed') {
            $errors[] = 'Un rendez-vous terminé ne peut plus changer de médecin, de date ou d\'heure.';
        } elseif ($isMoved) {
            if (!in_array(self::getVisitTypeLabel($rdv), self::getSupportedVisitTypes($doctor), true)) {
                $errors[] = 'Ce médecin ne propose pas ce type de visite.';
            }
            $slots = $this->isBookableDate($date) ? $this->getDoctorScheduleSlots($doctorId, $doctor->getSpecialty(), $date)['slots'] : [];
            if (!in_array($time, array_column($slots, 'time'), true)) {
                $errors[] = 'Date ou créneau horaire invalide, ou déjà passé.';
            }
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            $errors[] = 'Veuillez préciser le motif de la consultation (3 à 150 caractères).';
        }
        array_push($errors, ...self::checkFormat([
            'Motif' => ['text', $reason],
        ]));
        if (!in_array($card, ['jaune', 'rouge', 'apci', 'none'], true)) {
            $errors[] = 'Carte CNAM invalide.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $sim = $this->simulateCnam($doctor->getConsultationFee(), $card);
        $this->db->beginTransaction();
        $this->lockDoctorAgenda($doctorId);
        if ($isMoved && $rdv->getStatus() !== 'cancelled' && $this->isSlotTaken($doctorId, $date, $time, $appointmentId)) {
            $this->db->rollBack();
            return ['success' => false, 'errors' => ['Ce créneau est déjà occupé chez ce médecin.']];
        }
        $this->db->prepare(
            'UPDATE appointments
             SET doctor_id = :did, appointment_date = :dt, appointment_time = :tm, visit_reason = :reason,
                 cnam_card_type = :card, estimated_reimbursement = :reimb, patient_pay_rest = :rest
             WHERE id = :id'
        )->execute([
            ':did'    => $doctorId,
            ':dt'     => $date,
            ':tm'     => $time,
            ':reason' => $reason,
            ':card'   => $card,
            ':reimb'  => $sim['reimbursement'],
            ':rest'   => $sim['patient_pay'],
            ':id'     => $appointmentId,
        ]);
        $this->db->commit();

        $this->auth->logHistory($adminId, 'ADMIN_RDV_UPDATE', 'Rendez-vous ' . $rdv->getReference() . ' modifié');
        return ['success' => true, 'message' => 'Rendez-vous ' . $rdv->getReference() . ' modifié.'];
    }

    public function rescheduleAppointment(int $appointmentId, int $userId, array $post): array
    {
        $date = trim((string) ($post['appointment_date'] ?? ''));
        $time = trim((string) ($post['appointment_time'] ?? ''));
        $reason = trim((string) ($post['visit_reason'] ?? ''));

        if (!$this->isBookableDate($date)) {
            return ['success' => false, 'errors' => ['La nouvelle date doit être aujourd\'hui ou future.']];
        }
        if (mb_strlen($reason) < 3 || mb_strlen($reason) > 150) {
            return ['success' => false, 'errors' => ['Motif invalide (3 à 150 caractères).']];
        }
        if ($errors = self::checkFormat(['Motif' => ['text', $reason]])) {
            return ['success' => false, 'errors' => $errors];
        }

        // Un rendez-vous annulé ou terminé ne se déplace plus
        $find = $this->db->prepare(
            "SELECT a.doctor_id, d.specialty
             FROM appointments a
             JOIN users d ON a.doctor_id = d.id
             WHERE a.id = :id AND a.patient_id = :uid AND a.status IN ('pending', 'confirmed')"
        );
        $find->execute([':id' => $appointmentId, ':uid' => $userId]);
        $row = $find->fetch();
        if (!$row) {
            return ['success' => false, 'errors' => ['Rendez-vous introuvable, déjà clôturé ou non autorisé.']];
        }

        // Mêmes créneaux que la réservation : ils dépendent de la durée de la spécialité
        $doctorId = (int) $row['doctor_id'];
        $schedule = $this->getDoctorScheduleSlots($doctorId, (string) $row['specialty'], $date);
        if (!in_array($time, array_column($schedule['slots'], 'time'), true)) {
            return ['success' => false, 'errors' => ['Créneau horaire invalide ou déjà passé.']];
        }

        // Règle métier : anti-double réservation sur le nouveau créneau
        $this->db->beginTransaction();
        $this->lockDoctorAgenda($doctorId);
        if ($this->isSlotTaken($doctorId, $date, $time, $appointmentId)) {
            $this->db->rollBack();
            return ['success' => false, 'errors' => ['Ce créneau est déjà occupé chez ce médecin.']];
        }

        $stmt = $this->db->prepare(
            "UPDATE appointments
             SET appointment_date = :dt, appointment_time = :tm, visit_reason = :reason, status = 'confirmed'
             WHERE id = :id AND patient_id = :uid"
        );
        $stmt->execute([':dt' => $date, ':tm' => $time, ':reason' => $reason, ':id' => $appointmentId, ':uid' => $userId]);
        $this->db->commit();

        $reference = AppointmentModel::formatReference($appointmentId);
        $this->auth->logHistory($userId, 'RDV_UPDATED', "Reprogrammation du RDV {$reference} au {$date} à {$time}");
        return ['success' => true, 'message' => "Rendez-vous {$reference} déplacé au " . self::formatDateFr($date) . " à {$time}."];
    }

    /** Rendez-vous lisible par son patient, son médecin ou un administrateur ; sinon null. */
    public function findAppointmentForUser(int $appointmentId, int $userId, bool $isAdmin): ?AppointmentModel
    {
        $stmt = $this->db->prepare(
            self::APPOINTMENT_SELECT . ' WHERE a.id = :id'
        );
        $stmt->execute([':id' => $appointmentId]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }
        $rdv = AppointmentModel::fromArray($row);
        $isConcerned = $rdv->getPatientId() === $userId || $rdv->getDoctorId() === $userId;
        return $isConcerned || $isAdmin ? $rdv : null;
    }

    /**
     * Fichier iCalendar (RFC 5545) d'un rendez-vous, lisible par Google Agenda, Apple Calendrier et Outlook.
     * Le motif et les notes n'y figurent pas : un agenda est souvent partagé.
     */
    public static function buildAppointmentIcs(AppointmentModel $rdv, UserModel $doctor): string
    {
        // Les caractères \ ; , et les retours à la ligne ont un sens dans ce format
        $escape = static fn (string $text): string => str_replace(
            ['\\', ';', ',', "\r\n", "\n", "\r"],
            ['\\\\', '\\;', '\\,', '\\n', '\\n', ''],
            $text
        );

        $utc = new DateTimeZone('UTC');
        $start = new DateTimeImmutable($rdv->getAppointmentDate() . ' ' . $rdv->getAppointmentTime(), new DateTimeZone('Africa/Tunis'));
        $end = $start->modify('+' . self::getSpecialtyDurationMinutes($doctor->getSpecialty()) . ' minutes');

        $visitType = self::getVisitTypeLabel($rdv);
        $location = $visitType === self::VISIT_TYPES['cabinet']
            ? ($doctor->getAddress() ?: $doctor->getGovernorate())
            : $visitType;
        $status = ['pending' => 'TENTATIVE', 'cancelled' => 'CANCELLED'][$rdv->getStatus()] ?? 'CONFIRMED';

        $lines = [
            'BEGIN:VCALENDAR',
            'VERSION:2.0',
            'PRODID:-//Rendezvouya//Rendez-vous medical//FR',
            'CALSCALE:GREGORIAN',
            'METHOD:PUBLISH',
            'BEGIN:VEVENT',
            'UID:rdv-' . $rdv->getId() . '@rendezvouya.tn',
            'DTSTAMP:' . gmdate('Ymd\THis\Z'),
            'DTSTART:' . $start->setTimezone($utc)->format('Ymd\THis\Z'),
            'DTEND:' . $end->setTimezone($utc)->format('Ymd\THis\Z'),
            'SUMMARY:' . $escape('Rendez-vous médical — ' . $doctor->getDisplayName()),
            'LOCATION:' . $escape($location),
            'DESCRIPTION:' . $escape('Référence : ' . $rdv->getReference() . "\nType de visite : " . $visitType . "\nTéléphone : " . ($doctor->getPhone() ?: 'non renseigné')),
            'STATUS:' . $status,
            'END:VEVENT',
            'END:VCALENDAR',
        ];

        // Une ligne dépasse rarement 75 octets : la suite commence alors par une espace
        $output = '';
        foreach ($lines as $line) {
            while (strlen($line) > 75) {
                $part = mb_strcut($line, 0, 75, 'UTF-8');
                $output .= $part . "\r\n";
                $line = ' ' . substr($line, strlen($part));
            }
            $output .= $line . "\r\n";
        }
        return $output;
    }

    /**
     * Sépare les rendez-vous à venir (du plus proche au plus lointain) de l'historique (du plus récent au plus ancien).
     * @param AppointmentModel[] $appointments triés par date croissante
     * @return array{0: AppointmentModel[], 1: AppointmentModel[]}
     */
    public static function splitUpcomingAndPast(array $appointments): array
    {
        $now = date('Y-m-d H:i');
        $upcoming = [];
        $past = [];
        foreach ($appointments as $rdv) {
            $isActive = in_array($rdv->getStatus(), ['confirmed', 'pending'], true);
            if ($isActive && $rdv->getAppointmentDate() . ' ' . $rdv->getAppointmentTime() >= $now) {
                $upcoming[] = $rdv;
            } else {
                $past[] = $rdv;
            }
        }
        return [$upcoming, array_reverse($past)];
    }

    public function cancelAppointment(int $appointmentId, int $userId): array
    {
        if ($this->findAppointmentForUser($appointmentId, $userId, false)?->getStatus() === 'cancelled') {
            return ['success' => true, 'message' => 'Aucun changement : ce rendez-vous est déjà annulé.'];
        }

        $stmt = $this->db->prepare(
            "UPDATE appointments SET status = 'cancelled'
             WHERE id = :id AND status != 'completed' AND (patient_id = :uid OR doctor_id = :did)"
        );
        $stmt->execute([':id' => $appointmentId, ':uid' => $userId, ':did' => $userId]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Rendez-vous introuvable, déjà terminé ou non autorisé.']];
        }

        $this->auth->logHistory($userId, 'RDV_CANCELLED', "Annulation du rendez-vous #{$appointmentId}");
        return ['success' => true, 'message' => "Rendez-vous #{$appointmentId} annulé."];
    }

    /**
     * @return AppointmentModel[]
     */
    public function getUserAppointments(int $userId, string $role = 'user'): array
    {
        $sql = self::APPOINTMENT_SELECT;

        if ($role === 'doctor') {
            $sql .= ' WHERE a.doctor_id = :uid';
        } else {
            $sql .= ' WHERE a.patient_id = :uid';
        }
        $sql .= ' ORDER BY a.appointment_date ASC, a.appointment_time ASC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute([':uid' => $userId]);

        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = AppointmentModel::fromArray($row);
        }
        return $list;
    }

    // ------------------------------------------------------------------------
    // MODULE 3 : CLINIQUE / OFFRE / CANDIDATURE
    // ------------------------------------------------------------------------

    /**
     * @return ClinicOfferModel[]
     */
    public function getClinicOffers(string $governorate = ''): array
    {
        $sql = "SELECT * FROM clinic_offers WHERE status = 'open'";
        $params = [];

        if ($governorate !== '') {
            $sql .= ' AND governorate = :gov';
            $params[':gov'] = $governorate;
        }
        $sql .= ' ORDER BY id DESC';

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $offers = [];
        foreach ($stmt->fetchAll() as $row) {
            $offers[] = ClinicOfferModel::fromArray($row);
        }
        return $offers;
    }

    public function submitCandidature(int $userId, array $post): array
    {
        $errors = [];
        $offerId = (int) ($post['offer_id'] ?? 0);
        // Le formulaire ne demande ni le nom ni l'email : ce sont ceux du compte connecté
        $applicant = $this->auth->findById($userId);
        $name = $applicant?->getFullName() ?: (string) $applicant?->getUsername();
        $email = (string) $applicant?->getEmail();
        $phone = trim((string) ($post['applicant_phone'] ?? ''));
        $specialty = (string) $applicant?->getSpecialty();
        $rawExp = trim((string) ($post['experience_years'] ?? '0'));
        if ($rawExp === '' || !ctype_digit($rawExp)) {
            $errors['experience_years'] = 'Les années d\'expérience doivent être un entier positif (0 à 50).';
            $exp = 0;
        } else {
            $exp = (int) $rawExp;
        }
        $motivation = trim((string) ($post['motivation'] ?? ''));

        $checkOffer = $this->db->prepare("SELECT id, title, specialty FROM clinic_offers WHERE id = :id AND status = 'open'");
        $checkOffer->execute([':id' => $offerId]);
        $offer = $checkOffer->fetch();

        if (!$offer) {
            $errors[] = 'L\'offre sélectionnée n\'existe plus ou est clôturée.';
        }
        if (mb_strlen($name) < 3) {
            $errors[] = 'Votre nom complet est requis (min 3 caractères).';
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Adresse email invalide.';
        }
        if (!preg_match('/^[2-9][0-9]{7}$/', preg_replace('/\s+/', '', $phone))) {
            $errors['applicant_phone'] = 'Téléphone invalide (8 chiffres, commençant par 2 à 9).';
        }
        if ($specialty === '' && $offer) {
            $specialty = (string) $offer['specialty']; // compte sans spécialité : celle du poste demandé
        }
        if ($exp < 0 || $exp > 50) {
            $errors['experience_years'] = 'Nombre d\'années d\'expérience invalide (0 à 50).';
        }
        if (mb_strlen($motivation) < 15) {
            $errors['motivation'] = 'Votre message de motivation doit contenir au moins 15 caractères.';
        }
        array_push($errors, ...self::checkFormat([
            'Motivation' => ['text', $motivation, 3000],
        ]));

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO candidatures (offer_id, user_id, applicant_name, applicant_email, applicant_phone, specialty, experience_years, motivation, status)
             VALUES (:offer_id, :user_id, :name, :email, :phone, :spec, :exp, :motivation, 'pending')"
        );
        $stmt->execute([
            ':offer_id'   => $offerId,
            ':user_id'    => $userId,
            ':name'       => $name,
            ':email'      => $email,
            ':phone'      => preg_replace('/\s+/', '', $phone),
            ':spec'       => $specialty,
            ':exp'        => $exp,
            ':motivation' => $motivation,
        ]);

        $this->auth->logHistory($userId, 'CANDIDATURE_SENT', 'Candidature envoyée pour : ' . $offer['title']);
        return ['success' => true, 'message' => 'Votre candidature pour « ' . $offer['title'] . ' » a été transmise à la clinique.'];
    }

    /**
     * @return CandidatureModel[]
     */
    public function getUserCandidatures(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             JOIN clinic_offers o ON c.offer_id = o.id
             WHERE c.user_id = :uid
             ORDER BY c.id DESC'
        );
        $stmt->execute([':uid' => $userId]);

        $list = [];
        foreach ($stmt->fetchAll() as $row) {
            $list[] = CandidatureModel::fromArray($row);
        }
        return $list;
    }

    // ------------------------------------------------------------------------
    // MODULES 4 & 5 : PRODUIT / CATEGORIE // PANIER / CARTE / PAIEMENT
    // ------------------------------------------------------------------------

    /** @return ProductCategoryModel[] */
    public function getCategories(): array
    {
        $stmt = $this->db->query('SELECT * FROM product_categories ORDER BY id ASC');
        return array_map(static fn (array $row): ProductCategoryModel => ProductCategoryModel::fromArray($row), $stmt->fetchAll());
    }

    /**
     * Mots d'une recherche : chacun doit être trouvé, dans n'importe quel ordre.
     * Le « s » ou le « x » final est retiré : « tensiomètres » trouve « Tensiomètre ».
     * @return string[]
     */
    public static function searchWords(string $search): array
    {
        $words = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        return array_map(static fn (string $word): string => mb_strlen($word) > 3 ? (string) preg_replace('/[sx]$/iu', '', $word) : $word, array_slice($words, 0, 10));
    }

    /**
     * Une page du catalogue. Le tri « newest » (derniers ajouts d'abord) sert au Back Office.
     * @return array{products: ProductModel[], total: int, page: int, pages: int}
     */
    public function getProductPage(int $categoryId = 0, string $search = '', string $sort = '', int $page = 1): array
    {
        $where = [];
        $params = [];

        if ($categoryId > 0) {
            $where[] = 'p.category_id = :cat_id';
            $params[':cat_id'] = $categoryId;
        }
        foreach (self::searchWords($search) as $i => $word) {
            $where[] = "CONCAT_WS(' ', p.name, p.description, p.sku, c.name) LIKE :q{$i}";
            // % et _ sont cherchés comme du texte, pas comme des jokers SQL
            $params[":q{$i}"] = '%' . addcslashes($word, '%_\\') . '%';
        }
        $from = ' FROM products p JOIN product_categories c ON p.category_id = c.id'
            . ($where === [] ? '' : ' WHERE ' . implode(' AND ', $where));

        $count = $this->db->prepare('SELECT COUNT(*)' . $from);
        $count->execute($params);
        $total = (int) $count->fetchColumn();
        $pages = max(1, (int) ceil($total / self::PRODUCTS_PER_PAGE));
        $page = max(1, min($pages, $page)); // une page trop grande affiche la dernière

        // Liste blanche : le texte de l'URL n'entre jamais dans la requête SQL
        $order = $sort === 'newest' ? 'p.id DESC' : (self::PRODUCT_SORTS[$sort] ?? self::PRODUCT_SORTS[''])[1];
        $stmt = $this->db->prepare(
            'SELECT p.*, c.name AS category_name' . $from . " ORDER BY {$order}"
            . ' LIMIT ' . self::PRODUCTS_PER_PAGE . ' OFFSET ' . ($page - 1) * self::PRODUCTS_PER_PAGE
        );
        $stmt->execute($params);

        return [
            'products' => array_map(static fn (array $row): ProductModel => ProductModel::fromArray($row), $stmt->fetchAll()),
            'total'    => $total,
            'page'     => $page,
            'pages'    => $pages,
        ];
    }

    public function addToCart(int $productId, int $qty): array
    {
        if ($productId <= 0 || $qty <= 0) {
            return ['success' => false, 'errors' => ['Quantité invalide.']];
        }

        $stmt = $this->db->prepare('SELECT id, name, price_tnd, stock FROM products WHERE id = :id');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();

        if (!$product) {
            return ['success' => false, 'errors' => ['Produit introuvable.']];
        }
        if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }

        $currentQty = (int) ($_SESSION['cart'][$productId] ?? 0);
        $nextQty = $currentQty + $qty;
        if ($nextQty > self::MAX_PER_PRODUCT) {
            return ['success' => false, 'errors' => [self::maxPerProductMessage((string) $product['name'], $currentQty)]];
        }
        if ($nextQty > (int) $product['stock']) {
            return ['success' => false, 'errors' => ['Stock insuffisant pour « ' . $product['name'] . ' » (' . $product['stock'] . ' en stock).']];
        }

        $_SESSION['cart'][$productId] = $nextQty;
        $_SESSION['cart_seen'][$productId] ??= ['name' => (string) $product['name'], 'price' => (float) $product['price_tnd']];
        return ['success' => true, 'message' => '« ' . $product['name'] . ' » ajouté au panier (' . $nextQty . ').'];
    }

    public static function maxPerProductMessage(string $name, int $inCart): string
    {
        return 'Maximum ' . self::MAX_PER_PRODUCT . ' « ' . $name . ' » par panier' . ($inCart > 0 ? ' (vous en avez déjà ' . $inCart . ').' : '.');
    }

    /** Boutons − et + du panier : remplace la quantité d'un article déjà ajouté. */
    public function updateCartQty(int $productId, int $qty): array
    {
        if (!isset($_SESSION['cart'][$productId])) {
            return ['success' => false, 'errors' => ['Cet article n\'est plus dans votre panier.']];
        }
        $stmt = $this->db->prepare('SELECT name, stock FROM products WHERE id = :id');
        $stmt->execute([':id' => $productId]);
        $product = $stmt->fetch();
        if ($product && $qty < (int) $_SESSION['cart'][$productId] && (int) $product['stock'] > 0) {
            $qty = min($qty, (int) $product['stock']); // le bouton − marche toujours, même si le stock a baissé
        }
        if (!$product || $qty < 1 || $qty > (int) $product['stock']) {
            return ['success' => false, 'errors' => ['Quantité invalide : ' . (int) ($product['stock'] ?? 0) . ' unité(s) en stock.']];
        }
        if ($qty > self::MAX_PER_PRODUCT) {
            return ['success' => false, 'errors' => [self::maxPerProductMessage((string) $product['name'], (int) $_SESSION['cart'][$productId])]];
        }
        $_SESSION['cart'][$productId] = $qty;
        return ['success' => true, 'message' => '« ' . $product['name'] . ' » : quantité ' . $qty . '.'];
    }

    public function removeFromCart(int $productId): void
    {
        if (isset($_SESSION['cart'][$productId])) {
            unset($_SESSION['cart'][$productId], $_SESSION['cart_seen'][$productId]);
        }
    }

    /**
     * Compare le panier avec la boutique et le corrige : produit supprimé ou épuisé, stock réduit, prix modifié.
     * Renvoie un message par changement ; chaque changement n'est annoncé qu'une fois.
     * @return string[]
     */
    public function refreshCart(): array
    {
        $cart = is_array($_SESSION['cart'] ?? null) ? $_SESSION['cart'] : [];
        $notices = [];
        $stmt = $this->db->prepare('SELECT name, price_tnd, stock FROM products WHERE id = :id');
        foreach ($cart as $productId => $qty) {
            $seen = $_SESSION['cart_seen'][$productId] ?? null; // nom et prix montrés au client
            $stmt->execute([':id' => (int) $productId]);
            $product = $stmt->fetch();
            $name = (string) ($product['name'] ?? $seen['name'] ?? 'Un produit');
            if (!$product || (int) $product['stock'] < 1) {
                $notices[] = "« {$name} » " . ($product ? 'n\'est plus en stock' : 'n\'est plus vendu') . ' : il est retiré de votre panier.';
                unset($_SESSION['cart'][$productId], $_SESSION['cart_seen'][$productId]);
                continue;
            }
            if ((int) $qty > (int) $product['stock']) {
                $_SESSION['cart'][$productId] = (int) $product['stock'];
                $notices[] = "« {$name} » : il n'en reste que {$product['stock']}, la quantité est réduite.";
            }
            $price = (float) $product['price_tnd'];
            if ($seen !== null && abs($seen['price'] - $price) >= 0.005) {
                $notices[] = "« {$name} » : le prix est passé de " . self::formatTnd($seen['price']) . ' à ' . self::formatTnd($price) . '.';
            }
            $_SESSION['cart_seen'][$productId] = ['name' => $name, 'price' => $price];
        }
        return $notices;
    }

    /** Contenu du panier. « count » est le nombre de produits différents, pas le nombre d'unités. */
    public function getCartSummary(): array
    {
        $cart = $_SESSION['cart'] ?? [];
        if (empty($cart) || !is_array($cart)) {
            return ['items' => [], 'total' => 0.0, 'count' => 0];
        }

        $items = [];
        $total = 0.0;

        $stmt = $this->db->prepare('SELECT id, name, price_tnd, stock FROM products WHERE id = :id');
        foreach ($cart as $pid => $qty) {
            $qty = min((int) $qty, self::MAX_PER_PRODUCT); // vaut aussi pour la commande, qui lit ce résumé
            $stmt->execute([':id' => (int) $pid]);
            $prod = $stmt->fetch();
            if ($prod && $qty > 0) {
                $lineTotal = (float) $prod['price_tnd'] * $qty;
                $items[] = [
                    'id'         => (int) $prod['id'],
                    'name'       => (string) $prod['name'],
                    'price_tnd'  => (float) $prod['price_tnd'],
                    'stock'      => (int) $prod['stock'],
                    'qty'        => $qty,
                    'line_total' => $lineTotal,
                ];
                $total += $lineTotal;
            }
        }

        return ['items' => $items, 'total' => round($total, 2), 'count' => count($items)];
    }

    /** Frais de livraison : gratuits en retrait ou dès FREE_DELIVERY_FROM_TND d'achats. */
    public static function getDeliveryFee(float $subtotal, string $paymentMethod): float
    {
        return $paymentMethod === 'pickup' || $subtotal >= self::FREE_DELIVERY_FROM_TND ? 0.0 : self::DELIVERY_FEE_TND;
    }

    /** Modes proposés maintenant : Flouci remplace la carte simulée dès que ses clés sont renseignées. */
    public static function availablePaymentMethods(): array
    {
        return array_diff_key(self::PAYMENT_METHODS, [Flouci::isConfigured() ? 'card' : 'flouci' => true]);
    }

    /** « 12/28 » : format MM/AA, mois non dépassé et année plausible (<= +15 ans). */
    public static function isCardExpiryValid(string $expiry, ?string $currentMonth = null): bool
    {
        if (preg_match('/\A(0[1-9]|1[0-2])\/([0-9]{2})\z/', $expiry, $parts) !== 1) {
            return false;
        }
        $now = $currentMonth ?? date('Y-m');
        $year = (int) ('20' . $parts[2]);
        $maxYear = (int) substr($now, 0, 4) + 15;
        return $year <= $maxYear && ('20' . $parts[2] . '-' . $parts[1]) >= $now;
    }

    /**
     * Numéro de carte : 12 à 19 chiffres et clé de Luhn (détecte une faute de frappe).
     * Même règle que validateFormat() de validation.js.
     */
    public static function isCardNumberValid(string $number): bool
    {
        $digits = (string) preg_replace('/[\s-]+/', '', $number);
        if (preg_match('/\A[0-9]{12,19}\z/', $digits) !== 1 || preg_match('/\A(.)\1+\z/', $digits) === 1) {
            return false;
        }
        $sum = 0;
        foreach (array_reverse(str_split($digits)) as $i => $digit) {
            $value = (int) $digit * ($i % 2 === 0 ? 1 : 2);
            $sum += $value > 9 ? $value - 9 : $value;
        }
        return $sum % 10 === 0;
    }

    public static function formatTnd(float $amount): string
    {
        return number_format($amount, 2, ',', ' ') . ' TND';
    }

    /** Libellé d'un mode de paiement ; « edinar » n'existe plus que sur d'anciennes commandes. */
    public static function getPaymentLabel(string $method): string
    {
        return self::PAYMENT_METHODS[$method][0] ?? 'Carte e-Dinar — Simulation';
    }

    /**
     * Valide la livraison et le paiement, puis enregistre la commande, ses lignes et le stock dans une seule transaction.
     * Retrait en pharmacie : code à 6 chiffres, délai et nombre limités (voir OrderController).
     * Paiement par carte simulé : le format est contrôlé, puis la carte est oubliée (ni base de données, ni session).
     */
    public function checkoutOrder(int $userId, array $post): array
    {
        // Double clic sur « Valider » : le deuxième envoi du même formulaire renvoie au reçu de la première commande
        $token = is_string($post['checkout_token'] ?? null) ? $post['checkout_token'] : '';
        $placedId = (int) ($_SESSION['placed_orders'][$token] ?? 0);
        if ($placedId > 0) {
            return ['success' => true, 'order_id' => $placedId, 'message' => 'Commande ' . OrderModel::formatReference($placedId) . ' déjà enregistrée. Voici votre reçu.'];
        }

        // Le client confirme ce qu'il a vu : tout changement est annoncé avant de commander
        $notices = $this->refreshCart();
        if ($notices !== []) {
            return ['success' => false, 'errors' => [...$notices, 'Vérifiez votre panier, puis validez de nouveau.']];
        }

        $cart = $this->getCartSummary();
        if (empty($cart['items'])) {
            return ['success' => false, 'errors' => ['Votre panier est vide. Ajoutez un dispositif médical avant de commander.']];
        }

        $errors = [];
        $pharmacyId = null;
        $name = trim((string) ($post['customer_name'] ?? ''));
        $phone = preg_replace('/\s+/', '', (string) ($post['customer_phone'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? ''));
        $address = trim((string) ($post['delivery_address'] ?? ''));
        $paymentMethod = trim((string) ($post['payment_method'] ?? ''));

        if (mb_strlen($name) < 3 || mb_strlen($name) > 120) {
            $errors['customer_name'] = 'Le nom du destinataire est requis (3 à 120 caractères).';
        } elseif ($format = self::checkFormat(['Nom complet' => ['name', $name]])) {
            $errors['customer_name'] = $format[0];
        }
        if (!preg_match('/\A[2-9][0-9]{7}\z/', $phone)) {
            $errors['customer_phone'] = 'Téléphone invalide (8 chiffres, commençant par 2 à 9).';
        }
        if (!isset(self::availablePaymentMethods()[$paymentMethod])) {
            $errors['payment_method'] = 'Mode de paiement invalide.';
        } elseif ($paymentMethod === 'pickup') {
            // Le lieu de retrait vient de la base, jamais du formulaire
            $stmt = $this->db->prepare("SELECT id, name, address, governorate FROM facilities WHERE id = :id AND type = 'pharmacy'");
            $stmt->execute([':id' => (int) ($post['pickup_pharmacy_id'] ?? 0)]);
            $pharmacy = $stmt->fetch();
            if ($pharmacy) {
                $pharmacyId = (int) $pharmacy['id'];
                $governorate = (string) $pharmacy['governorate'];
                $address = mb_substr($pharmacy['name'] . ', ' . $pharmacy['address'], 0, 255);
            } else {
                $errors['pickup_pharmacy_id'] = 'Choisissez une pharmacie de retrait.';
            }
        } else {
            if (!in_array($governorate, AuthController::ALLOWED_GOVERNORATES, true)) {
                $errors['governorate'] = 'Choisissez un gouvernorat de la liste.';
            }
            if (mb_strlen($address) < 8 || mb_strlen($address) > 255) {
                $errors['delivery_address'] = 'L\'adresse de livraison complète est requise (8 à 255 caractères).';
            } elseif ($format = self::checkFormat(['Adresse' => ['label', $address]])) {
                $errors['delivery_address'] = $format[0];
            }
        }

        if ($paymentMethod === 'card') {
            $cardHolder = trim((string) ($post['card_holder'] ?? ''));
            if (mb_strlen($cardHolder) < 3 || mb_strlen($cardHolder) > 120) {
                $errors['card_holder'] = 'Le nom du titulaire de la carte est obligatoire (3 à 120 caractères).';
            } elseif ($format = self::checkFormat(['Titulaire de la carte' => ['name', $cardHolder]])) {
                $errors['card_holder'] = $format[0];
            }
            if (!self::isCardNumberValid((string) ($post['card_number'] ?? ''))) {
                $errors['card_number'] = 'Numéro de carte invalide : vérifiez les chiffres.';
            }
            if (!self::isCardExpiryValid(trim((string) ($post['card_expiry'] ?? '')))) {
                $errors['card_expiry'] = 'Date d\'expiration invalide ou dépassée (format MM/AA).';
            }
            if (!preg_match('/\A[0-9]{3,4}\z/', trim((string) ($post['card_cvv'] ?? '')))) {
                $errors['card_cvv'] = 'Code CVV invalide (3 ou 4 chiffres).';
            }
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $total = $cart['total'] + self::getDeliveryFee($cart['total'], $paymentMethod);
        $items = $cart['items'];
        usort($items, static fn (array $a, array $b): int => $a['id'] <=> $b['id']); // même ordre de verrouillage pour toutes les commandes

        try {
            $result = OrderController::inTransaction($this->db, function () use ($userId, $name, $phone, $governorate, $address, $pharmacyId, $paymentMethod, $total, $items): array {
                if ($paymentMethod === 'pickup') {
                    // Client verrouillé : deux commandes envoyées ensemble ne dépassent pas la limite
                    $this->db->prepare('SELECT id FROM users WHERE id = :id FOR UPDATE')->execute([':id' => $userId]);
                    $waiting = $this->db->prepare("SELECT COUNT(*) FROM orders WHERE user_id = :id AND payment_method = 'pickup' AND status = 'pending'");
                    $waiting->execute([':id' => $userId]);
                    if ((int) $waiting->fetchColumn() >= OrderController::MAX_WAITING_PICKUPS) {
                        return ['success' => false, 'errors' => ['payment_method' => 'Vous avez déjà ' . OrderController::MAX_WAITING_PICKUPS
                            . ' retraits en attente. Récupérez-les ou annulez-en un dans « Mes commandes », ou choisissez un autre mode de paiement.']];
                    }
                }

                // Produits verrouillés : prix et stock ne bougent plus jusqu'à la fin de la commande
                $find = $this->db->prepare('SELECT price_tnd, stock FROM products WHERE id = :id FOR UPDATE');
                foreach ($items as $item) {
                    $find->execute([':id' => $item['id']]);
                    $product = $find->fetch();
                    if (!$product || (int) $product['stock'] < $item['qty'] || abs((float) $product['price_tnd'] - $item['price_tnd']) >= 0.005) {
                        return ['success' => false, 'changed' => true];
                    }
                }

                $this->db->prepare(
                    'INSERT INTO orders (user_id, customer_name, customer_phone, governorate, delivery_address, pickup_facility_id, pickup_code,
                                         payment_method, total_tnd, status, items_summary, expires_at, paid_at)
                     VALUES (:uid, :name, :phone, :gov, :addr, :pharmacy, :code, :pm, :total, :status, :summary,
                             NOW() + INTERVAL :minutes MINUTE, IF(:paid = 1, NOW(), NULL))'
                )->execute([
                    ':uid'      => $userId,
                    ':name'     => $name,
                    ':phone'    => $phone,
                    ':gov'      => $governorate,
                    ':addr'     => $address,
                    ':pharmacy' => $pharmacyId,
                    ':code'     => $paymentMethod === 'pickup' ? OrderController::newPickupCode() : '',
                    ':pm'       => $paymentMethod,
                    ':total'    => $total,
                    ':status'   => $paymentMethod === 'card' ? 'paid' : 'pending',
                    ':summary'  => implode(' | ', array_map(static fn (array $item): string => $item['qty'] . 'x ' . $item['name'], $items)),
                    ':minutes'  => match ($paymentMethod) {
                        'pickup' => OrderController::PICKUP_HOLD_HOURS * 60,
                        'flouci' => OrderController::FLOUCI_HOLD_MINUTES,
                        default  => null, // n'expire pas
                    },
                    ':paid'     => (int) ($paymentMethod === 'card'),
                ]);
                $orderId = (int) $this->db->lastInsertId();

                $line = $this->db->prepare(
                    'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity)
                     VALUES (:order_id, :product_id, :name, :price, :qty)'
                );
                $take = $this->db->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id');
                foreach ($items as $item) {
                    $line->execute([
                        ':order_id'   => $orderId,
                        ':product_id' => $item['id'],
                        ':name'       => $item['name'],
                        ':price'      => $item['price_tnd'],
                        ':qty'        => $item['qty'],
                    ]);
                    $take->execute([':qty' => $item['qty'], ':id' => $item['id']]);
                }
                return ['success' => true, 'order_id' => $orderId];
            });
        } catch (Throwable $e) {
            error_log('Commande refusée : ' . $e->getMessage());
            return ['success' => false, 'errors' => ['La commande n\'a pas pu être enregistrée. Rien n\'a été débité et votre panier est intact : réessayez dans un instant.']];
        }
        if (!empty($result['changed'])) {
            // Un autre client ou l'admin est passé juste avant
            return ['success' => false, 'errors' => [...$this->refreshCart(), 'Vérifiez votre panier, puis validez de nouveau.']];
        }
        if (!$result['success']) {
            return $result;
        }

        $orderId = $result['order_id'];
        $_SESSION['cart_seen'] = [];
        if (preg_match('/\A[a-f0-9]{16}\z/', $token) === 1) {
            $_SESSION['placed_orders'] = array_slice([$token => $orderId] + ($_SESSION['placed_orders'] ?? []), 0, 5, true);
        }
        $_SESSION['cart'] = [];
        $reference = OrderModel::formatReference($orderId);
        $this->auth->logHistory($userId, 'ORDER_PLACED', 'Commande ' . $reference . ' validée (' . self::formatTnd($total) . ')');

        return [
            'success'  => true,
            'order_id' => $orderId,
            'message'  => 'Commande ' . $reference . ' confirmée : ' . self::formatTnd($total) . '. Voici votre reçu.',
        ];
    }

    /** Commande lisible par son client ou un administrateur ; sinon null. */
    public function findOrderForUser(int $orderId, int $userId, bool $isAdmin): ?OrderModel
    {
        $stmt = $this->db->prepare('SELECT * FROM orders WHERE id = :id');
        $stmt->execute([':id' => $orderId]);
        $row = $stmt->fetch();
        return $row && ($isAdmin || (int) $row['user_id'] === $userId) ? OrderModel::fromArray($row) : null;
    }

    /**
     * Lignes du reçu, au prix payé (orders 1 -- N order_items N -- 0..1 products).
     * Vide pour une commande passée avant la table order_items : le reçu affiche alors items_summary.
     * @return OrderLineModel[]
     */
    public function getOrderLines(int $orderId): array
    {
        $stmt = $this->db->prepare(
            'SELECT i.*, p.sku
             FROM order_items i
             LEFT JOIN products p ON p.id = i.product_id
             WHERE i.order_id = :id
             ORDER BY i.id ASC'
        );
        $stmt->execute([':id' => $orderId]);
        return array_map(static fn (array $row): OrderLineModel => OrderLineModel::fromArray($row), $stmt->fetchAll());
    }

    // ------------------------------------------------------------------------
    // MODULE 6 : CHAT IA ORIENTATION SYMPTOMES -> MEDECIN + SECRETAIRE IA
    // ------------------------------------------------------------------------

    public function analyzeSymptomsAndOrient(int $userId, array $post): array
    {
        $symptoms = trim((string) ($post['symptoms'] ?? ''));
        $ageGroup = trim((string) ($post['age_group'] ?? 'adult'));

        if (mb_strlen($symptoms) < 4 || mb_strlen($symptoms) > 1000) {
            return [
                'success' => false,
                'errors'  => ['Décrivez vos symptômes entre 4 et 1000 caractères (exemple : douleur poitrine, éruption cutanée, fièvre enfant, vision floue).'],
            ];
        }
        if ($format = self::checkFormat(['Symptômes' => ['text', $symptoms, 1000]])) {
            return ['success' => false, 'errors' => $format];
        }

        if (!in_array($ageGroup, ['adult', 'child', 'senior'], true)) {
            $ageGroup = 'adult';
        }

        $lower = mb_strtolower($symptoms, 'UTF-8');

        // Détection d'urgence vitale (SAMU 190 Tunisie)
        $isEmergency = preg_match(self::RED_FLAG_PATTERN, $lower) === 1;

        // Cartographie Symptômes -> Spécialité Médicale
        $specialty = 'Médecine Générale';
        $guidance = 'Votre profil de symptômes oriente vers un Médecin Généraliste (médecin de famille) pour un bilan complet de première ligne.';

        if (preg_match('/(cœur|coeur|poitrine|tension|palpitation|essoufflement|tachycardie|hypertension|cardio|9alb)/ui', $lower)) {
            $specialty = 'Cardiologie';
            $guidance = 'Vos symptômes évoquent un besoin d\'évaluation cardiovasculaire (ECG, mesure tensionnelle, échocardiographie). Consultez un Cardiologue rapidement.';
        } elseif ($ageGroup === 'child' || preg_match('/(bébé|bebe|enfant|nourrisson|vaccin|pédiatr|sgir|radhi3)/ui', $lower)) {
            $specialty = 'Pédiatrie';
            $guidance = 'Compte tenu de l\'âge pédiatrique, un Pédiatre est le spécialiste le plus adapté pour l\'examen clinique et le suivi du carnet de santé.';
        } elseif (preg_match('/(peau|bouton|eczéma|eczema|démangeaison|allergie|tache|acné|psoriasis|chute\s*de\s*cheveux|jeld)/ui', $lower)) {
            $specialty = 'Dermatologie';
            $guidance = 'Les signes cutanés nécessitent l\'avis d\'un Dermatologue (dermatoscopie, bilan allergique et prescription topique adaptée).';
        } elseif (preg_match('/(œil|oeil|yeux|vision|vue|flou|lunette|myopie|larmoiement|3in)/ui', $lower)) {
            $specialty = 'Ophtalmologie';
            $guidance = 'Pour les troubles visuels ou oculaires, consultez un Ophtalmologue pour un examen de réfraction et contrôle du fond d\'œil.';
        } elseif (preg_match('/(oreille|otite|sinus|gorge|angine|nez|vertige|acouphène|audition|wedhn)/ui', $lower)) {
            $specialty = 'ORL';
            $guidance = 'Les douleurs d\'oreille, sinus, gorge ou vertiges relèvent d\'un médecin ORL (Oto-Rhino-Laryngologiste).';
        }

        $urgencyBadge = $isEmergency ? 'URGENCE — Appelez le SAMU 190' : 'Orientation : ' . $specialty;
        if ($isEmergency) {
            $guidance = 'ALERTE URGENCE : En cas de douleur thoracique intense, paralysie ou détresse respiratoire, contactez immédiatement le SAMU 190 ou rendez-vous aux urgences les plus proches. ' . $guidance;
        }

        $matchingDoctors = $this->getDoctors($specialty);
        if (empty($matchingDoctors)) {
            $matchingDoctors = $this->getDoctors();
        }
        $recommendedDocName = !empty($matchingDoctors) ? $matchingDoctors[0]->getDisplayName() : 'Médecin de garde Rendezvouya';

        $stmt = $this->db->prepare(
            'INSERT INTO ai_consultations (user_id, age_group, symptoms, recommended_specialty, recommended_doctor, urgency_badge, guidance_text)
             VALUES (:uid, :age, :sym, :spec, :doc, :urg, :guide)'
        );
        $stmt->execute([
            ':uid'   => $userId,
            ':age'   => $ageGroup,
            ':sym'   => $symptoms,
            ':spec'  => $specialty,
            ':doc'   => $recommendedDocName,
            ':urg'   => $urgencyBadge,
            ':guide' => $guidance,
        ]);

        $this->auth->logHistory($userId, 'AI_TRIAGE', "Orientation IA : {$specialty} ({$recommendedDocName})");

        return [
            'success'               => true,
            'is_emergency'          => $isEmergency,
            'recommended_specialty' => $specialty,
            'recommended_doctor'    => $recommendedDocName,
            'urgency_badge'         => $urgencyBadge,
            'guidance'              => $guidance,
            'matching_doctors'      => $matchingDoctors,
        ];
    }

    public function getRecentAiConsultations(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT * FROM ai_consultations WHERE user_id = :uid ORDER BY id DESC LIMIT 10'
        );
        $stmt->execute([':uid' => $userId]);
        return $stmt->fetchAll();
    }

    /** Besoins écrits par la réservation : « [Accessibilité : Accès PMR · Sourd / Malentendant] ». @return string[] */
    public static function getAccessibilityNeeds(AppointmentModel $rdv): array
    {
        preg_match_all('/\[Accessibilité\s*:\s*([^\]]+)\]/u', $rdv->getNotes(), $tags);
        return array_values(array_unique(array_filter(array_map('trim', explode('·', implode('·', $tags[1]))))));
    }

    /**
     * Fiche courte d'un rendez-vous pour le Secrétaire IA : étiquettes, conseil d'accueil et priorité (0 = la plus haute).
     * L'assistant signale un mot du motif, il ne pose pas de diagnostic : le médecin décide.
     */
    public static function describeForSecretary(AppointmentModel $rdv): array
    {
        $text = $rdv->getVisitReason() . ' ' . self::getPatientNotes($rdv);
        $tags = [];
        $advice = [];
        $priority = 4;

        if (preg_match(self::RED_FLAG_PATTERN, $text) === 1 || preg_match('/(?<!non )(?<!pas )\burgen(t|ce)/ui', $text) === 1) {
            $tags[] = 'Urgent';
            $advice[] = 'Prévenir le médecin tout de suite. Si les signes sont présents maintenant : SAMU 190.';
            $priority = 0;
        }
        if (preg_match('/Triage 3D/ui', $text) === 1) {
            $tags[] = 'Triage 3D';
            $advice[] = 'Montrer le motif au médecin avant la consultation.';
            $priority = min($priority, 1);
        }
        foreach (self::getAccessibilityNeeds($rdv) as $need) {
            $tags[] = $need;
            $advice[] = self::ACCESSIBILITY_TIPS[$need] ?? 'Préparer l\'accueil selon ce besoin.';
            $priority = min($priority, 2);
        }
        if ($rdv->getStatus() === 'pending') {
            $tags[] = 'En attente';
            $advice[] = 'Confirmer ou proposer un autre créneau.';
            $priority = min($priority, 3);
        }

        return [
            'reference' => $rdv->getReference(),
            'patient'   => $rdv->getPatientName(),
            'doctor'    => $rdv->getDoctorName(),
            'when'      => self::formatDateFr($rdv->getAppointmentDate()) . ' à ' . $rdv->getAppointmentTime(),
            'reason'    => $rdv->getVisitReason(),
            'tags'      => $tags,
            'advice'    => implode(' ', $advice),
            'priority'  => $priority,
        ];
    }

    /**
     * Tri de l'agenda pour le Secrétaire IA. Seuls les rendez-vous en attente ou confirmés comptent.
     * @param AppointmentModel[] $appointments triés par date croissante
     * @return array{today: AppointmentModel[], tomorrow: AppointmentModel[], upcoming: AppointmentModel[], pending: AppointmentModel[],
     *     urgent: AppointmentModel[], accessibility: AppointmentModel[], overdue: AppointmentModel[], alerts: AppointmentModel[],
     *     summary: string, actions: string[]}
     */
    public static function buildSecretaryBriefing(array $appointments, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime($today . ' +1 day'));
        $groups = array_fill_keys(['today', 'tomorrow', 'upcoming', 'pending', 'urgent', 'accessibility', 'overdue', 'alerts'], []);

        foreach ($appointments as $rdv) {
            if (!in_array($rdv->getStatus(), ['pending', 'confirmed'], true)) {
                continue;
            }
            if ($rdv->getAppointmentDate() < $today) {
                $groups['overdue'][] = $rdv;
                continue;
            }
            $priority = self::describeForSecretary($rdv)['priority'];
            $groups['upcoming'][] = $rdv;
            if ($rdv->getAppointmentDate() === $today) {
                $groups['today'][] = $rdv;
            } elseif ($rdv->getAppointmentDate() === $tomorrow) {
                $groups['tomorrow'][] = $rdv;
            }
            if ($rdv->getStatus() === 'pending') {
                $groups['pending'][] = $rdv;
            }
            if ($priority <= 1) {
                $groups['urgent'][] = $rdv;
            }
            if (self::getAccessibilityNeeds($rdv) !== []) {
                $groups['accessibility'][] = $rdv;
            }
            if ($priority < 4) {
                $groups['alerts'][] = $rdv;
            }
        }

        // usort est stable depuis PHP 8 : à priorité égale, la date la plus proche reste en tête
        $byPriority = static fn (AppointmentModel $a, AppointmentModel $b): int
            => self::describeForSecretary($a)['priority'] <=> self::describeForSecretary($b)['priority'];
        usort($groups['urgent'], $byPriority);
        usort($groups['alerts'], $byPriority);

        $actions = [];
        if ($groups['urgent'] !== []) {
            $first = $groups['urgent'][0];
            $actions[] = 'Faire lire au médecin le motif de ' . $first->getPatientName() . ' (' . $first->getReference() . ')'
                . (count($groups['urgent']) > 1 ? ', puis ' . self::countLabel(count($groups['urgent']) - 1, 'autre') . '.' : '.');
        }
        if ($groups['pending'] !== []) {
            $first = $groups['pending'][0];
            $actions[] = 'Répondre à ' . self::countLabel(count($groups['pending']), 'demande') . ' en attente. La plus proche : '
                . $first->getPatientName() . ', ' . self::formatDateFr($first->getAppointmentDate()) . '.';
        }
        if ($groups['accessibility'] !== []) {
            $actions[] = 'Préparer l\'accueil de ' . self::countLabel(count($groups['accessibility']), 'patient') . ' avec un besoin d\'accessibilité.';
        }
        if ($groups['tomorrow'] !== []) {
            $actions[] = 'Envoyer ' . self::countLabel(count($groups['tomorrow']), 'rappel') . ' pour demain.';
        }
        if ($groups['overdue'] !== []) {
            $actions[] = 'Clôturer ' . self::countLabel(count($groups['overdue']), 'rendez-vous') . ' dont la date est passée.';
        }

        return $groups + [
            'summary' => 'Aujourd\'hui, ' . self::formatDateFr($today) . ' : ' . self::countLabel(count($groups['today']), 'rendez-vous')
                . '. Demain : ' . count($groups['tomorrow']) . '. À venir : ' . count($groups['upcoming'])
                . ', dont ' . count($groups['pending']) . ' en attente.',
            'actions' => $actions,
        ];
    }

    /** « 1 demande », « 3 demandes », « 2 rendez-vous ». */
    private static function countLabel(int $count, string $noun): string
    {
        return $count . ' ' . $noun . ($count > 1 && !str_ends_with($noun, 's') ? 's' : '');
    }

    /**
     * Messages prêts à copier pour un patient, selon le statut et la date du rendez-vous.
     * Le motif n'y figure jamais, et le SMS ne nomme pas le besoin d'accessibilité : il s'affiche sur un écran verrouillé.
     * @return array{sms: string, whatsapp: string, email: string}
     */
    public static function buildReminderMessages(AppointmentModel $rdv, ?UserModel $doctor, ?string $today = null): array
    {
        $when = self::formatDateFr($rdv->getAppointmentDate()) . ' à ' . $rdv->getAppointmentTime();
        $with = $rdv->getDoctorName();
        $needs = self::getAccessibilityNeeds($rdv);
        $phone = $doctor?->getPhone() ?? '';
        $isOpen = in_array($rdv->getStatus(), ['pending', 'confirmed'], true) && $rdv->getAppointmentDate() >= ($today ?? date('Y-m-d'));

        [$subject, $body] = match (true) {
            $rdv->getStatus() === 'cancelled' => ['Annulation de votre rendez-vous', "Votre rendez-vous du {$when} avec {$with} est annulé."],
            $rdv->getStatus() === 'completed' => ['Suite à votre rendez-vous', "Merci de votre visite du {$when} avec {$with}."],
            !$isOpen                          => ['Votre rendez-vous passé', "Vous aviez rendez-vous le {$when} avec {$with}."],
            $rdv->getStatus() === 'pending'   => ['Votre demande de rendez-vous', "Nous avons bien reçu votre demande de rendez-vous le {$when} avec {$with}. Merci de confirmer votre présence."],
            default                           => ['Rappel de votre rendez-vous', "Nous vous rappelons votre rendez-vous le {$when} avec {$with}."],
        };

        $purpose = $isOpen ? 'En cas d\'empêchement' : 'Pour choisir une autre date';
        $writes = array_intersect($needs, ['Sourd / Malentendant', 'Langue des signes (LSF/LST)']) !== [];
        $contact = $purpose . match (true) {
            $writes       => ', répondez par écrit à ce message.',
            $phone !== '' => ", appelez le {$phone}.",
            default       => ', contactez le cabinet.',
        };

        $details = [];
        if ($isOpen) {
            $visitType = self::getVisitTypeLabel($rdv);
            $address = $visitType === self::VISIT_TYPES['cabinet'] ? ($doctor?->getAddress() ?? '') : '';
            $details[] = $address !== '' ? 'Adresse : ' . $address : 'Type de visite : ' . $visitType;
            if ($needs !== []) {
                $details[] = 'Besoin d\'accessibilité noté : ' . implode(', ', $needs);
            }
            $details[] = 'À apporter : ' . ($rdv->getCnamCardType() !== 'none' ? 'votre carnet CNAM et ' : '') . 'vos anciens examens';
        }
        $details[] = 'Référence : ' . $rdv->getReference();

        $hello = 'Bonjour ' . $rdv->getPatientName() . ",\n";
        $detailText = implode("\n", $details);
        return [
            'sms'      => 'Bonjour ' . $rdv->getPatientName() . '. ' . $body
                . ($isOpen && $needs !== [] ? ' Vos besoins d\'accessibilité sont notés.' : '')
                . ' ' . $contact . ' Réf. ' . $rdv->getReference(),
            'whatsapp' => $hello . $body . "\n\n" . $detailText . "\n\n" . $contact,
            'email'    => 'Objet : ' . $subject . ' (' . $rdv->getReference() . ")\n\n" . $hello . "\n" . $body . "\n\n"
                . $detailText . "\n\n" . $contact . "\n\nCordialement,\nLe secrétariat de " . $with,
        ];
    }

    /**
     * Moteur local du Secrétaire IA : reconnaît la demande et répond avec les rendez-vous reçus, sans réseau.
     * @param AppointmentModel[] $appointments triés par date croissante
     * @return array{intent: string, answer: string, appointments: AppointmentModel[], actions: string[]}
     */
    public static function answerSecretaryQuestion(array $appointments, string $question, ?string $today = null): array
    {
        $today ??= date('Y-m-d');
        $asked = mb_strtolower($question, 'UTF-8');
        $intent = 'unknown';
        foreach (self::SECRETARY_INTENTS as $key => $pattern) {
            if (preg_match($pattern, $asked) === 1) {
                $intent = $key;
                break;
            }
        }

        // Un nom de patient dans la question limite la réponse à ce patient (la réponse le dit toujours)
        $scope = '';
        $words = preg_split('/[^\p{L}]+/u', $asked, -1, PREG_SPLIT_NO_EMPTY);
        $named = array_filter($appointments, static function (AppointmentModel $rdv) use ($words): bool {
            $names = preg_split('/[^\p{L}]+/u', mb_strtolower($rdv->getPatientName(), 'UTF-8'), -1, PREG_SPLIT_NO_EMPTY);
            $names = array_filter($names, static fn (string $name): bool => mb_strlen($name) >= 4 && $name !== 'patient');
            return array_intersect($names, $words) !== [];
        });
        if ($named !== []) {
            $appointments = array_values($named);
            $scope = 'Pour ' . implode(', ', array_unique(array_map(static fn (AppointmentModel $rdv): string => $rdv->getPatientName(), $appointments))) . ' : ';
            $intent = $intent === 'unknown' ? 'patient' : $intent;
        }

        $brief = self::buildSecretaryBriefing($appointments, $today);
        $actions = [];

        switch ($intent) {
            case 'reminders':
                $isToday = str_contains($asked, 'aujourd');
                $list = $named !== [] ? $brief['upcoming'] : ($isToday ? $brief['today'] : $brief['tomorrow']);
                $answer = self::countLabel(count($list), 'message') . ' à envoyer' . ($named !== [] ? '.' : ($isToday ? ' pour aujourd\'hui.' : ' pour demain.'));
                if ($list === [] && $brief['upcoming'] !== []) {
                    // Rien à cette date : on prépare la prochaine journée qui contient des rendez-vous
                    $nextDate = $brief['upcoming'][0]->getAppointmentDate();
                    $list = array_values(array_filter($brief['upcoming'], static fn (AppointmentModel $rdv): bool => $rdv->getAppointmentDate() === $nextDate));
                    $answer = 'Aucun rendez-vous ' . ($isToday ? 'aujourd\'hui' : 'demain') . '. Prochaine journée : ' . self::formatDateFr($nextDate)
                        . ', ' . self::countLabel(count($list), 'message') . ' à envoyer.';
                }
                $answer .= $list !== [] ? ' Ouvrez « Rappel IA » pour relire et copier.' : '';
                break;
            case 'accessibility':
                $list = $brief['accessibility'];
                $answer = $list === [] ? 'Aucun besoin d\'accessibilité signalé dans les rendez-vous à venir.'
                    : self::countLabel(count($list), 'patient') . ' à venir avec un besoin d\'accessibilité.';
                break;
            case 'urgent':
                $list = $brief['urgent'];
                $answer = $list === [] ? 'Aucun motif urgent ni triage 3D dans les rendez-vous à venir.'
                    : self::countLabel(count($list), 'rendez-vous') . ' à montrer au médecin en premier. Je repère des mots du motif, je ne pose pas de diagnostic.';
                break;
            case 'pending':
                $list = $brief['pending'];
                $answer = $list === [] ? 'Aucune demande en attente.' : self::countLabel(count($list), 'demande') . ' en attente de confirmation.';
                break;
            case 'tomorrow':
                $list = $brief['tomorrow'];
                $answer = $list === [] ? 'Aucun rendez-vous demain.' : self::countLabel(count($list), 'rendez-vous') . ' demain.';
                break;
            case 'patient':
                $list = $brief['upcoming'];
                $answer = $list === [] ? 'aucun rendez-vous à venir.' : self::countLabel(count($list), 'rendez-vous') . ' à venir.';
                break;
            case 'summary':
                $list = $brief['today'];
                $answer = $brief['summary'];
                $actions = $brief['actions'];
                break;
            default:
                $list = [];
                $answer = 'Je n\'ai pas compris. Demandez le résumé du jour, les rendez-vous en attente ou urgents, les besoins d\'accessibilité, les rappels de demain, ou citez le nom d\'un patient.';
        }

        return ['intent' => $intent, 'answer' => $scope . $answer, 'appointments' => $list, 'actions' => $actions];
    }

    /**
     * Rendez-vous que ce compte a le droit de voir : son cabinet (médecin, secrétaire) ou tous les cabinets (admin).
     * @return AppointmentModel[]|null null si le compte n'a pas de cabinet
     */
    private function getSecretaryAgenda(UserModel $actor): ?array
    {
        if ($actor->getRole() === 'admin') {
            $stmt = $this->db->prepare(self::APPOINTMENT_SELECT . " WHERE a.status IN ('pending', 'confirmed') ORDER BY a.appointment_date ASC, a.appointment_time ASC");
            $stmt->execute();
            return array_map(static fn (array $row): AppointmentModel => AppointmentModel::fromArray($row), $stmt->fetchAll());
        }
        $doctorId = match ($actor->getRole()) {
            'doctor'    => $actor->getId(),
            'secretary' => (int) $actor->getEmployerDoctorId(),
            default     => 0,
        };
        return $doctorId > 0 ? $this->getUserAppointments($doctorId, 'doctor') : null;
    }

    /**
     * Question posée au Secrétaire IA. Les faits viennent toujours de PDO ;
     * Gemini (facultatif) n'ajoute qu'un conseil d'organisation, à partir de nombres sans aucune donnée de patient.
     */
    public function askSecretaryAi(UserModel $actor, string $question): array
    {
        $question = trim($question);
        if (mb_strlen($question) < 3 || mb_strlen($question) > 300) {
            return ['success' => false, 'errors' => ['Écrivez une question de 3 à 300 caractères.']];
        }
        $agenda = $this->getSecretaryAgenda($actor);
        if ($agenda === null) {
            return ['success' => false, 'errors' => ['Aucun cabinet n\'est associé à votre compte.']];
        }

        $reply = self::answerSecretaryQuestion($agenda, $question);
        $shown = array_slice($reply['appointments'], 0, 20);
        $doctors = [];
        $items = [];
        foreach ($shown as $rdv) {
            $doctors[$rdv->getDoctorId()] ??= $this->getDoctorById($rdv->getDoctorId());
            $items[] = self::describeForSecretary($rdv) + ['messages' => self::buildReminderMessages($rdv, $doctors[$rdv->getDoctorId()])];
        }

        $tip = null;
        if ($reply['intent'] === 'summary') {
            $brief = self::buildSecretaryBriefing($agenda);
            $tip = $this->suggestSecretaryTipWithGemini(array_map('count', array_filter($brief, 'is_array')));
        }

        return [
            'success' => true,
            'intent'  => $reply['intent'],
            'answer'  => $reply['answer'],
            'actions' => $reply['actions'],
            'items'   => $items,
            'more'    => count($reply['appointments']) - count($shown),
            'tip'     => $tip,
        ];
    }

    /** @param array<string, int> $counts nombres de rendez-vous par catégorie (aucun nom, aucun motif) */
    private function suggestSecretaryTipWithGemini(array $counts): ?string
    {
        $parsed = $this->callGeminiJson(
            "Tu aides une secrétaire médicale tunisienne à organiser sa journée. Nombre de rendez-vous par catégorie : "
            . json_encode($counts) . ".\nDonne un seul conseil d'organisation, sans avis médical et sans inventer de chiffre.\n"
            . 'Réponds STRICTEMENT en JSON valide : {"tip": "une phrase courte en français"}'
        );
        $tip = is_string($parsed['tip'] ?? null) ? trim(mb_substr($parsed['tip'], 0, 300, 'UTF-8')) : '';
        return $tip !== '' ? $tip : null;
    }

    // ------------------------------------------------------------------------
    // ESPACE MEDECIN : GESTION DE L'AGENDA & STATUT RDV
    // ------------------------------------------------------------------------

    public function updateDoctorAppointmentStatus(int $appointmentId, int $doctorId, string $status): array
    {
        $result = $this->updateAppointmentStatus($appointmentId, $status, $doctorId);
        if (!empty($result['changed'])) {
            $this->auth->logHistory($doctorId, 'RDV_STATUS', "Mise à jour du RDV #{$appointmentId} en {$status}");
        }
        return $result;
    }

    /**
     * Change le statut d'un rendez-vous (médecin, secrétaire ou admin).
     * Règle métier : un rendez-vous annulé ne redevient actif que si son créneau est encore libre.
     * @param int|null $doctorId limite au médecin indiqué ; null pour l'administrateur
     */
    public function updateAppointmentStatus(int $appointmentId, string $status, ?int $doctorId = null): array
    {
        if ($appointmentId <= 0 || !isset(self::APPOINTMENT_STATUSES[$status])) {
            return ['success' => false, 'errors' => ['Statut ou rendez-vous invalide.']];
        }

        $find = $this->db->prepare('SELECT doctor_id, appointment_date, appointment_time, status FROM appointments WHERE id = :id');
        $find->execute([':id' => $appointmentId]);
        $row = $find->fetch();
        if (!$row || ($doctorId !== null && (int) $row['doctor_id'] !== $doctorId)) {
            return ['success' => false, 'errors' => ['Rendez-vous introuvable ou non autorisé.']];
        }

        $this->db->beginTransaction();
        try {
            // Même verrou que la réservation, puis relecture : le rendez-vous a pu changer entre-temps
            $this->lockDoctorAgenda((int) $row['doctor_id']);
            $find->execute([':id' => $appointmentId]);
            $row = $find->fetch() ?: $row;

            if ($row['status'] === $status) {
                $this->db->rollBack();
                return ['success' => true, 'message' => 'Aucun changement : ce rendez-vous a déjà le statut « ' . self::APPOINTMENT_STATUSES[$status][0] . ' ».'];
            }
            if ($row['status'] === 'cancelled'
                && $this->isSlotTaken((int) $row['doctor_id'], (string) $row['appointment_date'], (string) $row['appointment_time'], $appointmentId)) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['Impossible de réactiver ce rendez-vous : son créneau est déjà réservé par un autre patient.']];
            }

            $this->db->prepare('UPDATE appointments SET status = :status WHERE id = :id')
                ->execute([':status' => $status, ':id' => $appointmentId]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['success' => true, 'changed' => true, 'message' => 'Statut du rendez-vous mis à jour.'];
    }

    // ------------------------------------------------------------------------
    // ESPACE CLINIQUE : MEDECINS, OFFRES & CANDIDATURES RECUES
    // ------------------------------------------------------------------------

    public function getClinicDashboardData(UserModel $clinic): array
    {
        // Médecins rattachés à la clinique (même gouvernorat uniquement)
        $stmtDoc = $this->db->prepare(
            "SELECT * FROM users WHERE role = 'doctor' AND governorate = :gov ORDER BY full_name ASC"
        );
        $stmtDoc->execute([':gov' => $clinic->getGovernorate()]);
        $doctors = [];
        foreach ($stmtDoc->fetchAll() as $row) {
            $doctors[] = UserModel::fromArray($row);
        }

        // Offres de ce compte clinique : owner_id, jamais le nom, que chacun peut modifier
        $stmtOff = $this->db->prepare(
            'SELECT * FROM clinic_offers WHERE owner_id = :owner ORDER BY id DESC'
        );
        $stmtOff->execute([':owner' => $clinic->getId()]);
        $offers = [];
        foreach ($stmtOff->fetchAll() as $row) {
            $offers[] = ClinicOfferModel::fromArray($row);
        }

        // Candidatures reçues pour les offres de cette clinique (jointure candidatures + clinic_offers)
        $stmtCand = $this->db->prepare(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE o.owner_id = :owner
             ORDER BY c.id DESC'
        );
        $stmtCand->execute([':owner' => $clinic->getId()]);
        $candidatures = [];
        foreach ($stmtCand->fetchAll() as $row) {
            $candidatures[] = CandidatureModel::fromArray($row);
        }

        return [
            'doctors'      => $doctors,
            'offers'       => $offers,
            'candidatures' => $candidatures,
        ];
    }

    public function createOfferByClinic(UserModel $clinic, array $post): array
    {
        $clinicName = $clinic->getFullName() ?: $clinic->getUsername();
        $title = trim((string) ($post['title'] ?? ''));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? $clinic->getGovernorate()));
        $contractType = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salaryRange = trim((string) ($post['salary_range'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($title) < 4 || mb_strlen($title) > 150) {
            $errors['title'] = 'Le titre du poste est obligatoire (4 à 150 caractères).';
        } elseif ($f = self::checkFormat(['Intitulé du poste' => ['label', $title, 150]])) {
            $errors['title'] = $f[0];
        }
        if (mb_strlen($specialty) < 2 || mb_strlen($specialty) > 100) {
            $errors['specialty'] = 'La spécialité recherchée est obligatoire (2 à 100 caractères).';
        } elseif ($f = self::checkFormat(['Spécialité' => ['label', $specialty, 100]])) {
            $errors['specialty'] = $f[0];
        }
        if (!in_array($governorate, AuthController::ALLOWED_GOVERNORATES, true)) {
            $errors['governorate'] = 'Choisissez un gouvernorat valide.';
        }
        if (mb_strlen($description) < 10 || mb_strlen($description) > 3000) {
            $errors['description'] = 'La description du poste doit contenir entre 10 et 3000 caractères.';
        } elseif ($f = self::checkFormat(['Description' => ['text', $description, 3000]])) {
            $errors['description'] = $f[0];
        }
        array_push($errors, ...self::checkFormat([
            'Type de contrat' => ['label', $contractType, 40],
            'Rémunération' => ['chars', $salaryRange, 80],
        ]));

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO clinic_offers (owner_id, clinic_name, title, specialty, governorate, contract_type, salary_range, description, status)
             VALUES (:owner, :cname, :title, :spec, :gov, :contract, :salary, :desc, :status)'
        );
        $stmt->execute([
            ':owner'    => $clinic->getId(),
            ':cname'    => $clinicName,
            ':title'    => $title,
            ':spec'     => $specialty,
            ':gov'      => $governorate,
            ':contract' => $contractType !== '' ? $contractType : 'CDI',
            ':salary'   => $salaryRange,
            ':desc'     => $description,
            ':status'   => 'open',
        ]);

        $this->auth->logHistory($clinic->getId(), 'OFFER_CREATE', "Offre publiée : {$title}");
        return ['success' => true, 'message' => 'Offre publiée avec succès.'];
    }

    /** Offre que ce compte peut gérer : toutes pour l'admin, seulement les siennes pour une clinique ou un médecin. */
    public function findManageableOffer(int $offerId, UserModel $actor): ?ClinicOfferModel
    {
        $stmt = $this->db->prepare('SELECT * FROM clinic_offers WHERE id = :id');
        $stmt->execute([':id' => $offerId]);
        $row = $stmt->fetch();
        $offer = $row ? ClinicOfferModel::fromArray($row) : null;

        if ($offer === null || $actor->getRole() === 'admin') {
            return $offer;
        }
        $isOwner = in_array($actor->getRole(), ['clinic', 'doctor'], true) && $offer->getOwnerId() === $actor->getId();
        return $isOwner ? $offer : null;
    }

    public function updateOffer(int $offerId, UserModel $actor, array $post): array
    {
        $offer = $this->findManageableOffer($offerId, $actor);
        if ($offer === null) {
            return ['success' => false, 'errors' => ['Offre introuvable ou non autorisée.']];
        }

        $title = trim((string) ($post['title'] ?? ''));
        // Une offre de cabinet reste une offre de secrétariat
        $specialty = $actor->getRole() === 'doctor' ? $offer->getSpecialty() : trim((string) ($post['specialty'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? ''));
        $contract = trim((string) ($post['contract_type'] ?? ''));
        $salary = trim((string) ($post['salary_range'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        $status = (string) ($post['status'] ?? '');

        $errors = [];
        if (mb_strlen($title) < 4 || mb_strlen($title) > 150) {
            $errors['title'] = 'L\'intitulé du poste doit contenir entre 4 et 150 caractères.';
        }
        if (mb_strlen($specialty) < 2 || mb_strlen($specialty) > 100) {
            $errors['specialty'] = 'La spécialité doit contenir entre 2 et 100 caractères.';
        }
        if (!in_array($governorate, AuthController::ALLOWED_GOVERNORATES, true)) {
            $errors['governorate'] = 'Gouvernorat invalide.';
        }
        if (mb_strlen($contract) < 2 || mb_strlen($contract) > 40) {
            $errors['contract_type'] = 'Le type de contrat doit contenir entre 2 et 40 caractères.';
        }
        if (mb_strlen($salary) > 80) {
            $errors['salary_range'] = 'La rémunération ne doit pas dépasser 80 caractères.';
        }
        if (mb_strlen($description) < 10 || mb_strlen($description) > 3000) {
            $errors['description'] = 'La description doit contenir entre 10 et 3000 caractères.';
        }
        array_push($errors, ...self::checkFormat([
            'Intitulé du poste' => ['label', $title, 150],
            'Spécialité' => ['label', $specialty, 100],
            'Type de contrat' => ['label', $contract, 40],
            'Rémunération' => ['chars', $salary, 80],
            'Description' => ['text', $description, 3000],
        ]));
        if (!in_array($status, ['open', 'closed'], true)) {
            $errors['status'] = 'Statut de l\'offre invalide.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->db->prepare(
            'UPDATE clinic_offers
             SET title = :title, specialty = :spec, governorate = :gov, contract_type = :contract,
                 salary_range = :salary, description = :desc, status = :status
             WHERE id = :id'
        )->execute([
            ':title'    => $title,
            ':spec'     => $specialty,
            ':gov'      => $governorate,
            ':contract' => $contract,
            ':salary'   => $salary,
            ':desc'     => $description,
            ':status'   => $status,
            ':id'       => $offerId,
        ]);

        $this->auth->logHistory($actor->getId(), 'OFFER_UPDATE', "Offre #{$offerId} modifiée : {$title}");
        return ['success' => true, 'message' => "Offre « {$title} » modifiée."];
    }

    /** Supprime l'offre et, par la clé étrangère, les candidatures reçues pour elle. */
    public function deleteOffer(int $offerId, UserModel $actor): array
    {
        $offer = $this->findManageableOffer($offerId, $actor);
        if ($offer === null) {
            return ['success' => false, 'errors' => ['Offre introuvable ou non autorisée.']];
        }
        $this->db->prepare('DELETE FROM clinic_offers WHERE id = :id')->execute([':id' => $offerId]);

        $this->auth->logHistory($actor->getId(), 'OFFER_DELETE', "Offre #{$offerId} supprimée : " . $offer->getTitle());
        return ['success' => true, 'message' => 'Offre « ' . $offer->getTitle() . ' » supprimée, avec ses candidatures.'];
    }

    /** Règle métier : un candidat retire sa candidature tant qu'elle est en attente ; l'admin les supprime toutes. */
    public function deleteCandidature(int $candidatureId, UserModel $actor): array
    {
        $isAdmin = $actor->getRole() === 'admin';
        $stmt = $this->db->prepare(
            'DELETE FROM candidatures WHERE id = :id' . ($isAdmin ? '' : " AND user_id = :uid AND status = 'pending'")
        );
        $stmt->execute([':id' => $candidatureId] + ($isAdmin ? [] : [':uid' => $actor->getId()]));
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => [$isAdmin
                ? 'Candidature introuvable.'
                : 'Seule une candidature encore en attente peut être retirée.']];
        }

        $this->auth->logHistory($actor->getId(), 'CANDIDATURE_DELETE', "Candidature #{$candidatureId} supprimée");
        return ['success' => true, 'message' => $isAdmin ? "Candidature #{$candidatureId} supprimée." : 'Votre candidature a été retirée.'];
    }

    public function updateCandidatureStatusByClinic(UserModel $clinic, int $candidatureId, string $status): array
    {
        $allowed = ['pending', 'accepted', 'rejected'];
        if ($candidatureId <= 0 || !in_array($status, $allowed, true)) {
            return ['success' => false, 'errors' => ['Statut ou candidature invalide.']];
        }

        $stmt = $this->db->prepare(
            'UPDATE candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             SET c.status = :status
             WHERE c.id = :id AND o.owner_id = :owner'
        );
        $stmt->execute([
            ':status' => $status,
            ':id'     => $candidatureId,
            ':owner'  => $clinic->getId(),
        ]);

        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['Candidature introuvable pour votre clinique.']];
        }

        $this->auth->logHistory($clinic->getId(), 'CAND_STATUS', "Candidature #{$candidatureId} marquée {$status}");
        return ['success' => true, 'message' => 'Statut de la candidature mis à jour.'];
    }

    // ------------------------------------------------------------------------
    // FICHES PATIENTS PRIVEES DU CABINET (MEDECIN + SECRETAIRE)
    // ------------------------------------------------------------------------

    /**
     * Retourne toutes les fiches patients du cabinet d'un médecin (filtrables par nom/tél/email) + leurs consultations.
     */
    public function getCabinetFiches(int $doctorId, string $search = ''): array
    {
        $sql = 'SELECT pf.*, u.full_name AS patient_name, u.email AS patient_email, u.phone AS patient_phone, u.governorate AS patient_gov
                FROM patient_fiches pf
                INNER JOIN users u ON u.id = pf.patient_id
                WHERE pf.doctor_id = :did';
        $params = [':did' => $doctorId];

        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE :s1 OR u.phone LIKE :s2 OR u.email LIKE :s3)';
            $like = '%' . $search . '%';
            $params[':s1'] = $like;
            $params[':s2'] = $like;
            $params[':s3'] = $like;
        }

        $sql .= ' ORDER BY u.full_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $fiches = $stmt->fetchAll();

        $entryStmt = $this->db->prepare(
            'SELECT fe.*, u.full_name AS author_name
             FROM fiche_entries fe
             INNER JOIN users u ON u.id = fe.created_by
             WHERE fe.fiche_id = :fid
             ORDER BY fe.visit_date DESC, fe.id DESC'
        );

        foreach ($fiches as &$f) {
            $entryStmt->execute([':fid' => (int) $f['id']]);
            $f['entries'] = $entryStmt->fetchAll();
        }
        unset($f);

        return $fiches;
    }

    /**
     * Liste des patients du cabinet (ayant déjà pris RDV avec ce médecin ou tous les patients inscrits).
     */
    public function getSelectablePatientsForCabinet(int $doctorId): array
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT u.id, u.full_name, u.email, u.phone
             FROM users u
             LEFT JOIN appointments a ON a.patient_id = u.id AND a.doctor_id = :did
             WHERE u.role = 'user'
             ORDER BY (a.id IS NOT NULL) DESC, u.full_name ASC"
        );
        $stmt->execute([':did' => $doctorId]);
        return $stmt->fetchAll();
    }

    /**
     * Création ou mise à jour de la fiche administrative/médicale par la Secrétaire ou le Médecin.
     */
    public function saveCabinetFiche(int $doctorId, int $actorUserId, array $post): array
    {
        $patientId = (int) ($post['patient_id'] ?? 0);
        $cnamStatus = trim((string) ($post['cnam_status'] ?? 'Non vérifié'));
        $bloodGroup = trim((string) ($post['blood_group'] ?? ''));
        $allergies = trim((string) ($post['allergies'] ?? ''));
        $chronic = trim((string) ($post['chronic_conditions'] ?? ''));
        $adminNotes = trim((string) ($post['admin_notes'] ?? ''));

        $patient = $this->auth->findById($patientId);
        if ($patient === null || $patient->getRole() !== 'user') {
            return ['success' => false, 'errors' => ['Patient introuvable.']];
        }
        if (!in_array($bloodGroup, AuthController::ALLOWED_BLOOD_GROUPS, true)) {
            $bloodGroup = '';
        }
        $ficheErrors = self::checkFormat([
            'Statut CNAM'          => ['label', $cnamStatus, 60],
            'Allergies'            => ['text', $allergies, 500],
            'Maladies chroniques'  => ['text', $chronic, 1000],
            'Notes administratives'=> ['text', $adminNotes, 1000],
        ]);
        if ($ficheErrors !== []) {
            return ['success' => false, 'errors' => $ficheErrors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO patient_fiches (doctor_id, patient_id, cnam_status, blood_group, allergies, chronic_conditions, admin_notes, updated_by)
             VALUES (:did, :pid, :cnam, :bg, :all, :chr, :notes, :actor)
             ON DUPLICATE KEY UPDATE
               cnam_status = VALUES(cnam_status),
               blood_group = VALUES(blood_group),
               allergies = VALUES(allergies),
               chronic_conditions = VALUES(chronic_conditions),
               admin_notes = VALUES(admin_notes),
               updated_by = VALUES(updated_by)'
        );
        $stmt->execute([
            ':did'   => $doctorId,
            ':pid'   => $patientId,
            ':cnam'  => mb_substr($cnamStatus !== '' ? $cnamStatus : 'Non vérifié', 0, 60),
            ':bg'    => $bloodGroup,
            ':all'   => $allergies,
            ':chr'   => $chronic,
            ':notes' => $adminNotes,
            ':actor' => $actorUserId,
        ]);

        $this->auth->logHistory($actorUserId, 'CABINET_FICHE', 'Mise à jour fiche cabinet pour ' . $patient->getFullName());
        return ['success' => true, 'message' => 'Fiche patient enregistrée dans le cabinet.'];
    }

    /**
     * Ajout d'une consultation / ordonnance — STRICTEMENT réservé au Médecin.
     */
    public function addOrdonnanceEntry(int $doctorId, array $post): array
    {
        $ficheId = (int) ($post['fiche_id'] ?? 0);
        $visitDate = trim((string) ($post['visit_date'] ?? date('Y-m-d')));
        $vitals = trim((string) ($post['vitals'] ?? ''));
        $diagnosis = trim((string) ($post['diagnosis'] ?? ''));
        $ordonnance = trim((string) ($post['ordonnance'] ?? ''));

        $errors = [];
        if ($ficheId <= 0) {
            $errors[] = 'Fiche patient invalide.';
        }
        if (preg_match('/\A(\d{4})-(\d{2})-(\d{2})\z/', $visitDate, $dm) !== 1
            || !checkdate((int) $dm[2], (int) $dm[3], (int) $dm[1])
            || $visitDate < '2000-01-01'
            || $visitDate > date('Y-m-d')) {
            $errors[] = 'Date de consultation invalide (format AAAA-MM-JJ, non future).';
        }
        if (mb_strlen($diagnosis) < 3 || mb_strlen($diagnosis) > 500) {
            $errors[] = 'Le diagnostic / motif clinique est requis (3 à 500 caractères).';
        }
        if (mb_strlen($ordonnance) < 3 || mb_strlen($ordonnance) > 3000) {
            $errors[] = 'Le contenu de l\'ordonnance est requis (3 à 3000 caractères).';
        }
        array_push($errors, ...self::checkFormat([
            'Constantes' => ['chars', $vitals, 150],
            'Diagnostic' => ['text', $diagnosis, 500],
            'Ordonnance' => ['text', $ordonnance, 3000],
        ]));
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Vérifier que cette fiche appartient bien à ce médecin
        $check = $this->db->prepare('SELECT id FROM patient_fiches WHERE id = :fid AND doctor_id = :did');
        $check->execute([':fid' => $ficheId, ':did' => $doctorId]);
        if (!$check->fetch()) {
            return ['success' => false, 'errors' => ['Accès refusé : cette fiche n\'appartient pas à votre cabinet.']];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO fiche_entries (fiche_id, visit_date, vitals, diagnosis, ordonnance, created_by)
             VALUES (:fid, :vdate, :vitals, :diag, :ord, :did)'
        );
        $stmt->execute([
            ':fid'    => $ficheId,
            ':vdate'  => $visitDate,
            ':vitals' => mb_substr($vitals, 0, 150),
            ':diag'   => $diagnosis,
            ':ord'    => $ordonnance,
            ':did'    => $doctorId,
        ]);

        $this->auth->logHistory($doctorId, 'ORDONNANCE_ADD', "Ordonnance enregistrée sur la fiche #{$ficheId}");
        return ['success' => true, 'message' => 'Ordonnance et note médicale ajoutées à la fiche.'];
    }

    // ------------------------------------------------------------------------
    // RECRUTEMENT DE SECRETAIRE PAR UN MEDECIN (OFFRES & CANDIDATURES)
    // ------------------------------------------------------------------------

    public function getDoctorSecretaryRecruitment(UserModel $doctor): array
    {
        $stmtOff = $this->db->prepare(
            'SELECT * FROM clinic_offers WHERE owner_id = :owner ORDER BY id DESC'
        );
        $stmtOff->execute([':owner' => $doctor->getId()]);
        $offers = [];
        foreach ($stmtOff->fetchAll() as $row) {
            $offers[] = ClinicOfferModel::fromArray($row);
        }

        $stmtCand = $this->db->prepare(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE o.owner_id = :owner
             ORDER BY c.id DESC'
        );
        $stmtCand->execute([':owner' => $doctor->getId()]);
        $candidatures = [];
        foreach ($stmtCand->fetchAll() as $row) {
            $candidatures[] = CandidatureModel::fromArray($row);
        }

        return ['offers' => $offers, 'candidatures' => $candidatures];
    }

    public function createSecretaryOfferByDoctor(UserModel $doctor, array $post): array
    {
        $cabinetLabel = 'Cabinet ' . $doctor->getDisplayName();
        $title = trim((string) ($post['title'] ?? 'Secrétaire Médicale'));
        $contract = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salary = trim((string) ($post['salary_range'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($title) < 4) {
            $errors[] = 'L\'intitulé du poste est requis (min 4 caractères).';
        }
        if (mb_strlen($desc) < 10) {
            $errors[] = 'La description du poste est requise (min 10 caractères).';
        }
        array_push($errors, ...self::checkFormat([
            'Intitulé du poste' => ['label', $title, 150],
            'Type de contrat' => ['label', $contract, 40],
            'Rémunération' => ['chars', $salary, 80],
            'Description' => ['text', $desc, 3000],
        ]));
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO clinic_offers (owner_id, clinic_name, title, specialty, governorate, contract_type, salary_range, description, status)
             VALUES (:owner, :cname, :title, :spec, :gov, :contract, :salary, :desc, :status)'
        );
        $stmt->execute([
            ':owner'    => $doctor->getId(),
            ':cname'    => $cabinetLabel,
            ':title'    => $title,
            ':spec'     => 'Secrétariat Médical',
            ':gov'      => $doctor->getGovernorate(),
            ':contract' => $contract !== '' ? $contract : 'CDI',
            ':salary'   => $salary,
            ':desc'     => $desc,
            ':status'   => 'open',
        ]);

        $this->auth->logHistory($doctor->getId(), 'SEC_OFFER_CREATE', "Offre recrutement secrétaire publiée : {$title}");
        return ['success' => true, 'message' => 'Offre de recrutement publiée ! Les candidats peuvent désormais postuler depuis la page Offres.'];
    }

    public function hireSecretaryFromCandidature(UserModel $doctor, int $candidatureId): array
    {
        $stmt = $this->db->prepare(
            'SELECT c.id, c.user_id, c.applicant_name
             FROM candidatures c
             INNER JOIN clinic_offers o ON o.id = c.offer_id
             WHERE c.id = :cid AND o.owner_id = :owner'
        );
        $stmt->execute([':cid' => $candidatureId, ':owner' => $doctor->getId()]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['success' => false, 'errors' => ['Candidature introuvable pour votre cabinet.']];
        }

        $this->db->prepare("UPDATE candidatures SET status = 'accepted' WHERE id = :cid")
            ->execute([':cid' => $candidatureId]);

        $this->db->prepare("UPDATE users SET role = 'secretary', employer_doctor_id = :did WHERE id = :uid AND role IN ('user', 'secretary')")
            ->execute([':did' => $doctor->getId(), ':uid' => (int) $row['user_id']]);

        $this->auth->logHistory($doctor->getId(), 'SEC_HIRED', 'Secrétaire recrutée : ' . (string) $row['applicant_name']);
        return ['success' => true, 'message' => (string) $row['applicant_name'] . ' a été recrutée et rattachée comme secrétaire de votre cabinet !'];
    }

    // ------------------------------------------------------------------------
    // STUDIO ANATOMIE 3D : TRIAGE CLINIQUE MULTI-ZONES (MOTEUR PHP + GEMINI)
    // ------------------------------------------------------------------------

    /**
     * Analyse les zones anatomiques 3D sélectionnées + le ressenti patient,
     * détecte les signes d'alerte (drapeaux rouges), enrichit via Gemini si configuré,
     * et retourne jusqu'à 4 médecins réels correspondants depuis MySQL.
     */
    public function analyzeAnatomyTriage(array $payload): array
    {
        // 1. Nettoyage et bornage des entrées
        $rawParts = is_array($payload['parts'] ?? null) ? array_slice($payload['parts'], 0, 12) : [];
        $parts = [];
        foreach ($rawParts as $item) {
            if (!is_array($item)) {
                continue;
            }
            $name = trim(mb_substr((string) ($item['name'] ?? ''), 0, 120, 'UTF-8'));
            $rawName = trim(mb_substr((string) ($item['rawName'] ?? ''), 0, 120, 'UTF-8'));
            $system = trim(mb_substr((string) ($item['system'] ?? ''), 0, 60, 'UTF-8'));
            $normY = isset($item['normY']) && is_numeric($item['normY']) ? (float) $item['normY'] : null;
            if ($name === '' && $rawName === '') {
                continue;
            }
            $parts[] = [
                'name'    => $name !== '' ? $name : $rawName,
                'rawName' => $rawName !== '' ? $rawName : $name,
                'system'  => $system,
                'normY'   => $normY,
            ];
        }

        $description = trim(mb_substr((string) ($payload['description'] ?? ''), 0, 1200, 'UTF-8'));
        $intensity = max(1, min(10, (int) ($payload['intensity'] ?? 5)));
        $duration = (string) ($payload['duration'] ?? 'days');
        if (!in_array($duration, ['today', 'days', 'chronic'], true)) {
            $duration = 'days';
        }

        // 2. Orientation par spécialité selon les zones sélectionnées (système + nom exact) et le texte libre
        $specialtyRules = [
            'Cardiologie'                  => [
                'heart', 'cardiac', 'cardio', 'aorta', 'aortic', 'coronary', 'myocard', 'pericard', 'endocard', 'epicard',
                'atrium', 'atrioventricular', 'interventricular', 'mitral', 'tricuspid', 'semilunar', 'papillary muscle',
                'pulmonary trunk', 'vena cava', 'coronary sinus', 'brachiocephalic', 'subclavian', 'carotid',
                'coeur', 'cœur', 'cardiaque', 'palpitation', 'tachycard', 'bradycard', 'arythm', 'angine de poitrine',
                'angina', 'infarctus', 'oppression thoracique', 'douleur thoracique', 'douleur poitrine', 'chest pain',
                'tension artérielle', 'hypertension', 'serrement poitrine',
            ],
            'Neurologie'                   => [
                'brain', 'cerebr', 'cerebell', 'midbrain', 'brainstem', 'medulla oblongata', 'pons', 'thalamus',
                'hypothalamus', 'hippocampus', 'amygdala', 'cortex', 'basal ganglia', 'corpus callosum', 'aqueduct',
                'olive', 'pyramid', 'colliculus', 'peduncle', 'nucleus', 'nerv', 'plexus', 'spinal cord', 'meninges',
                'crani', 'skull', 'frontal bone', 'parietal bone', 'temporal bone', 'occipital bone', 'sphenoid',
                'cerveau', 'cervelet', 'crâne', 'crane', 'migraine', 'céphalée', 'cephalee', 'vertige', 'nerf',
                'sciatique', 'engourdissement', 'fourmillement', 'paralys', 'convulsion', 'épilepsie', 'epilepsie',
                'headache', 'dizziness', 'numbness', 'seizure',
            ],
            'Pneumologie'                  => [
                'lung', 'bronch', 'trachea', 'pleura', 'pulmon', 'alveol', 'diaphragm', 'intercostal',
                'poumon', 'bronche', 'trachée', 'trachee', 'toux', 'asthme', 'essoufflement', 'dyspnée', 'dyspnee',
                'respir', 'shortness of breath', 'cough', 'wheezing', 'breathing',
            ],
            'Gastro-entérologie'           => [
                'stomach', 'liver', 'colon', 'intestin', 'duoden', 'jejun', 'ileum', 'rectum', 'caec', 'cecum',
                'appendix', 'omentum', 'mesocolon', 'mesentery', 'taenia', 'pancrea', 'gallbladder', 'bile', 'biliary',
                'oesophag', 'esophag', 'gastr', 'hepat', 'abdomen', 'pylor', 'splenic',
                'estomac', 'foie', 'ventre', 'digest', 'nausée', 'nausee', 'vomiss', 'reflux', 'brûlure', 'diarrh',
                'constipat', 'ulcère', 'ulcere', 'nausea', 'stomachache', 'abdominal',
            ],
            'Urologie / Néphrologie'       => [
                'kidney', 'renal', 'bladder', 'ureter', 'urethra', 'prostate', 'testis', 'testic', 'epididym',
                'seminal', 'vas deferens', 'scrot', 'penis', 'rein', 'rénal', 'vessie', 'urinaire', 'urine',
                'calcul rénal', 'infection urinaire', 'miction',
            ],
            'Gynécologie'                  => [
                'uterus', 'ovary', 'ovarian', 'fallopian', 'vagina', 'cervix', 'endometr', 'utérus', 'ovaire',
                'règles', 'regles', 'grossesse', 'pelvien', 'gynéco',
            ],
            'Endocrinologie'               => [
                'thyroid', 'parathyroid', 'adrenal', 'suprarenal', 'pituitary', 'pineal', 'thyroïde', 'thyroide',
                'diabète', 'diabete', 'hormon', 'glycémie', 'glycemie',
            ],
            'Ophtalmologie'                => [
                'eye', 'optic', 'retina', 'cornea', 'sclera', 'iris', 'lens', 'orbit', 'lacrimal', 'eyelid',
                'orbicularis oculi', 'oeil', 'œil', 'yeux', 'vision', 'vue', 'flou visuel', 'conjonctivite',
            ],
            'Dentiste'                     => [
                'tooth', 'teeth', 'dental', 'gingiva', 'mandible', 'maxilla', 'alveolar', 'temporomandibular',
                'masseter', 'pterygoid', 'dent', 'mâchoire', 'machoire', 'gencive', 'carie', 'rage de dent', 'jaw',
            ],
            'ORL'                          => [
                'ear', 'malleus', 'incus', 'stapes', 'cochlea', 'tympan', 'auricul', 'nose', 'nasal', 'vomer', 'concha',
                'throat', 'larynx', 'pharynx', 'sinus', 'tonsil', 'uvula', 'palate', 'parotid', 'submandibular',
                'sublingual', 'hyoid', 'vocal', 'oreille', 'nez', 'gorge', 'otite', 'sinusite', 'angine',
                'acouphène', 'acouphene', 'surdité', 'enrouement', 'sore throat', 'earache',
            ],
            'Rhumatologie / Orthopédie'    => [
                'vertebra', 'spine', 'spinal', 'lumbar', 'cervical', 'thoracic vertebra', 'sacrum', 'coccyx',
                'atlas', 'axis', 'intervertebral', 'sacroiliac', 'erector spinae', 'multifidus', 'quadratus lumborum',
                'colonne', 'vertèbre', 'vertebre', 'lombaire', 'dorsal', 'dos', 'lumbago', 'hernie', 'arthrose',
                'arthrite', 'rhumatisme', 'back pain', 'lower back',
            ],
            'Orthopédie / Kinésithérapie'  => [
                'muscle', 'tendon', 'ligament', 'capsule', 'meniscus', 'labrum', 'cartilage', 'bursa',
                'femur', 'tibia', 'fibula', 'humerus', 'radius', 'ulna', 'patella', 'clavicle', 'scapula', 'pelvis',
                'ilium', 'ischium', 'pubis', 'carpal', 'metacarpal', 'tarsal', 'metatarsal', 'phalan', 'calcaneus',
                'talus', 'rib', 'sternum', 'costal', 'deltoid', 'biceps', 'triceps', 'pectoral', 'quadriceps',
                'hamstring', 'gastrocnemius', 'soleus', 'gluteus', 'trapezius', 'latissimus', 'rectus abdominis',
                'oblique', 'genou', 'épaule', 'epaule', 'coude', 'poignet', 'cheville', 'hanche', 'pied', 'main',
                'articulation', 'entorse', 'fracture', 'tendinite', 'crampe', 'déchirure', 'knee', 'shoulder', 'ankle',
            ],
            'Médecine Interne / Hématologie' => [
                'lymph', 'spleen', 'thymus', 'marrow', 'node', 'ganglion', 'rate', 'lymphatique', 'anémie', 'anemie',
            ],
        ];

        $systemFallback = [
            'cardiovascular' => 'Cardiologie',
            'nervous'        => 'Neurologie',
            'visceral'       => 'Gastro-entérologie',
            'respiratory'    => 'Pneumologie',
            'digestive'      => 'Gastro-entérologie',
            'urinary'        => 'Urologie / Néphrologie',
            'skeletal'       => 'Orthopédie / Kinésithérapie',
            'muscular'       => 'Orthopédie / Kinésithérapie',
            'joints'         => 'Orthopédie / Kinésithérapie',
            'lymphatic'      => 'Médecine Interne / Hématologie',
        ];

        $scores = [];
        $hasCardiacZone = false;
        $hasNeuroZone = false;
        $hasRespZone = false;
        $hasArmOrJawZone = false;

        foreach ($parts as $part) {
            $sysKey = mb_strtolower($part['system'], 'UTF-8');
            $nameText = mb_strtolower($part['name'] . ' ' . $part['rawName'], 'UTF-8');
            $matchedPart = false;

            // Priorité au système anatomique pour lever les ambiguïtés (ex: Fourth ventricle = cerveau, Left ventricle = cœur)
            if ($sysKey === 'cardiovascular') {
                $scores['Cardiologie'] = ($scores['Cardiologie'] ?? 0) + 8;
                $hasCardiacZone = true;
                $matchedPart = true;
                if (preg_match('/lung|pulmonary artery|pulmonary vein|lobar|segmental/u', $nameText)) {
                    $scores['Pneumologie'] = ($scores['Pneumologie'] ?? 0) + 3;
                    $hasRespZone = true;
                }
            } elseif ($sysKey === 'nervous') {
                $scores['Neurologie'] = ($scores['Neurologie'] ?? 0) + 8;
                $hasNeuroZone = true;
                $matchedPart = true;
            } elseif ($sysKey === 'lymphatic') {
                $scores['Médecine Interne / Hématologie'] = ($scores['Médecine Interne / Hématologie'] ?? 0) + 6;
                if (preg_match('/auricular|parotid|mandibular|cervical|tonsil|nasolabial/u', $nameText)) {
                    $scores['ORL'] = ($scores['ORL'] ?? 0) + 4;
                }
                $matchedPart = true;
            } else {
                foreach ($specialtyRules as $spec => $keywords) {
                    foreach ($keywords as $kw) {
                        if (str_contains($nameText, $kw)) {
                            $scores[$spec] = ($scores[$spec] ?? 0) + 4;
                            $matchedPart = true;
                            break;
                        }
                    }
                }
                if (!$matchedPart && isset($systemFallback[$sysKey])) {
                    $spec = $systemFallback[$sysKey];
                    $scores[$spec] = ($scores[$spec] ?? 0) + 4;
                }
            }

            if (preg_match('/heart|cardiac|aorta|aortic|coronary|ventricle|atrium|mitral|tricuspid|pericard|myocard|coeur|cœur|thorax|poitrine/u', $nameText) && $sysKey !== 'nervous') {
                $hasCardiacZone = true;
                $scores['Cardiologie'] = ($scores['Cardiologie'] ?? 0) + 4;
            }
            if (preg_match('/brain|cerebr|nerv|head|crani|skull|cerveau|tête|tete/u', $nameText)) {
                $hasNeuroZone = true;
            }
            if (preg_match('/lung|bronch|trachea|pleura|pulmon|poumon|bronche/u', $nameText)) {
                $hasRespZone = true;
            }
            if (preg_match('/humerus|biceps|deltoid|arm|bras|mandible|jaw|mâchoire|machoire/u', $nameText)) {
                $hasArmOrJawZone = true;
            }
        }

        $descLower = mb_strtolower($description, 'UTF-8');
        if ($descLower !== '') {
            // Priorité forte si l'utilisateur décrit explicitement une douleur cardiaque/thoracique
            if (preg_match('/heart|cœur|coeur|cardiaque|palpitation|oppression|chest pain|douleur.*poitrine|douleur.*thorax|infarctus|angina/u', $descLower)) {
                $scores['Cardiologie'] = ($scores['Cardiologie'] ?? 0) + 10;
                $hasCardiacZone = true;
            }
            foreach ($specialtyRules as $spec => $keywords) {
                foreach ($keywords as $kw) {
                    if (str_contains($descLower, $kw)) {
                        $scores[$spec] = ($scores[$spec] ?? 0) + 3;
                        break;
                    }
                }
            }
        }

        arsort($scores);
        $rankedSpecs = array_keys($scores);
        $primarySpecialty = $rankedSpecs[0] ?? 'Médecine Générale';
        $secondarySpecialties = array_slice($rankedSpecs, 1, 3);
        if (empty($secondarySpecialties) && $primarySpecialty !== 'Médecine Générale') {
            $secondarySpecialties = ['Médecine Générale'];
        }

        // 3. Détection des drapeaux rouges (Red Flags -> Urgence SAMU 190)
        $redFlagReason = '';

        $cardiacAlertWords = (bool) preg_match('/essouffl|dyspn|sueur|sweat|bras gauche|left arm|mâchoire|machoire|jaw|oppression|serrement|écrasement|crushing|malaise|syncope|shortness of breath|chest pain|heart pain|pain.*heart|douleur.*cœur|douleur.*coeur|mal.*cœur|mal.*coeur/u', $descLower);
        $neuroAlertWords = (bool) preg_match('/brutal|coup de tonnerre|thunderclap|raideur.*nuque|stiff neck|perte.*vision|vision loss|paralys|faiblesse|engourdissement|numbness|confusion|parole|slurred|fièvre|fievre|fever/u', $descLower);
        $respAlertWords = (bool) preg_match('/étouff|etouff|impossible de respirer|can\'t breathe|cannot breathe|détresse respiratoire|lèvres bleues|cyanose|crach.*sang|hemoptys/u', $descLower);
        $acuteGeneralAlert = (bool) preg_match('/perte de connaissance|évanoui|evanoui|unconscious|fainting|hémorragie|hemorragie|severe bleeding/u', $descLower);

        if ($hasCardiacZone && ($intensity >= 7 || $cardiacAlertWords || $hasArmOrJawZone)) {
            $redFlagReason = 'douleur ou symptôme thoracique/cardiaque avec signes d\'alerte';
        } elseif ($hasNeuroZone && ($intensity >= 9 || $neuroAlertWords)) {
            $redFlagReason = 'symptôme neurologique ou céphalée sévère avec signe d\'alarme';
        } elseif ($respAlertWords || ($hasRespZone && $intensity >= 8)) {
            $redFlagReason = 'gêne respiratoire importante';
        } elseif ($acuteGeneralAlert || ($intensity >= 9 && $duration === 'today')) {
            $redFlagReason = 'symptôme aigu d\'intensité critique';
        }

        if ($redFlagReason !== '') {
            $urgency = 'urgent';
            $urgencyLabel = 'Urgence immédiate — Appelez le SAMU 190';
        } elseif ($hasCardiacZone || $intensity >= 6 || $duration === 'chronic' || count($rankedSpecs) >= 3) {
            $urgency = 'soon';
            $urgencyLabel = 'Consultation rapide recommandée (24–48h)';
        } else {
            $urgency = 'routine';
            $urgencyLabel = 'Consultation programmée (suivi habituel)';
        }

        // 4. Construction de la synthèse clinique en français
        $partNames = array_values(array_unique(array_map(static fn (array $p): string => $p['name'], $parts)));
        $partsListText = !empty($partNames) ? implode(', ', $partNames) : 'zone non précisée';
        $durationLabel = match ($duration) {
            'today'   => 'apparu aujourd\'hui',
            'chronic' => 'persistant depuis plus d\'une semaine',
            default   => 'évoluant depuis quelques jours',
        };

        $descSnippet = $description !== ''
            ? ' Vous décrivez : « ' . mb_substr($description, 0, 180, 'UTF-8') . (mb_strlen($description, 'UTF-8') > 180 ? '…' : '') . ' ».'
            : '';

        if ($urgency === 'urgent') {
            $summary = "Alerte clinique : vos sélections ({$partsListText}) avec une intensité de {$intensity}/10 ({$durationLabel}) évoquent un signe d'alarme ({$redFlagReason}).{$descSnippet} Appelez immédiatement le SAMU 190 ou rendez-vous aux urgences les plus proches sans conduire vous-même.";
        } elseif ($urgency === 'soon') {
            $summary = "Zones analysées : {$partsListText} (intensité {$intensity}/10, {$durationLabel}).{$descSnippet} Une évaluation médicale rapide sous 24 à 48h en {$primarySpecialty} est recommandée pour confirmer l'origine des symptômes et adapter la prise en charge.";
        } else {
            $summary = "Zones analysées : {$partsListText} (intensité {$intensity}/10, {$durationLabel}).{$descSnippet} Ce tableau oriente en priorité vers un avis en {$primarySpecialty} dans le cadre d'une consultation programmée.";
        }

        $selfCareTips = $this->buildTriageSelfCareTips($urgency, $primarySpecialty);
        $questionsForDoctor = $this->buildTriageDoctorQuestions($partsListText, $primarySpecialty, $durationLabel);

        // 5. Enrichissement optionnel par Gemini (gemini-2.5-flash, timeout 8s)
        $aiSource = 'clinical_engine';
        $geminiData = $this->enrichAnatomyTriageWithGemini([
            'parts'             => $partNames,
            'description'       => $description,
            'intensity'         => $intensity,
            'duration'          => $durationLabel,
            'urgency'           => $urgency,
            'primary_specialty' => $primarySpecialty,
        ]);

        if ($geminiData !== null) {
            $summary = $geminiData['summary'];
            $selfCareTips = $geminiData['self_care_tips'];
            $questionsForDoctor = $geminiData['questions_for_doctor'];
            $aiSource = 'gemini';
        }

        // 6. Recherche de médecins réels correspondants dans MySQL (max 4)
        $doctors = $this->findTriageDoctors($primarySpecialty, $secondarySpecialties, 4);

        return [
            'summary'               => $summary,
            'urgency'               => $urgency,
            'urgency_label'         => $urgencyLabel,
            'primary_specialty'     => $primarySpecialty,
            'secondary_specialties' => $secondarySpecialties,
            'self_care_tips'        => $selfCareTips,
            'questions_for_doctor'  => $questionsForDoctor,
            'disclaimer'            => 'Outil d\'orientation clinique uniquement : cette analyse ne constitue pas un diagnostic médical. En cas d\'urgence vitale, appelez immédiatement le SAMU 190.',
            'ai_source'             => $aiSource,
            'doctors'               => $doctors,
        ];
    }

    /**
     * Conseils pratiques de premiers soins adaptés à l'urgence et à la spécialité.
     * @return string[]
     */
    private function buildTriageSelfCareTips(string $urgency, string $primarySpecialty): array
    {
        if ($urgency === 'urgent') {
            return [
                'Appelez immédiatement le SAMU 190 ou faites-vous accompagner aux urgences sans conduire.',
                'Restez au repos en position semi-assise, desserrez tout vêtement serré et ne faites aucun effort.',
                'Ne prenez aucun médicament non prescrit (notamment anti-inflammatoires) avant l\'avis d\'un médecin urgentiste.',
                'Préparez votre liste de traitements actuels, allergies connues et carte CNAM.',
            ];
        }

        $tipsBySpec = [
            'Cardiologie'                  => 'Évitez les efforts physiques intenses, la caféine et le tabac jusqu\'à la consultation, et surveillez votre tension si vous avez un tensiomètre.',
            'Neurologie'                   => 'Reposez-vous dans un endroit calme et peu lumineux, hydratez-vous bien et évitez les écrans prolongés.',
            'Pneumologie'                  => 'Aérez la pièce, maintenez une bonne hydratation, évitez la fumée et dormez la tête légèrement surélevée.',
            'Gastro-entérologie'           => 'Privilégiez des repas légers fractionnés, hydratez-vous par petites gorgées et évitez les plats gras, épicés ou acides.',
            'Orthopédie / Kinésithérapie'  => 'Mettez la zone sollicitée au repos, évitez les mouvements qui déclenchent la douleur et appliquez du froid protégé 15 minutes si gonflement.',
            'Rhumatologie / Orthopédie'    => 'Évitez le port de charges lourdes et les torsions brusques ; privilégiez une posture neutre et une marche douce si tolérée.',
            'ORL'                          => 'Hydratez-vous régulièrement, réalisez des lavages au sérum physiologique et évitez les environnements enfumés ou climatisés.',
        ];

        $specificTip = $tipsBySpec[$primarySpecialty]
            ?? 'Reposez-vous, hydratez-vous régulièrement et évitez l\'automédication sans avis pharmaceutique ou médical.';

        return [
            $specificTip,
            'Notez l\'horaire d\'apparition, les facteurs déclenchants et l\'évolution de la douleur sur 24 heures.',
            'Consultez en urgence (SAMU 190) si la douleur s\'aggrave brutalement ou s\'accompagne de fièvre élevée, malaise ou essoufflement.',
        ];
    }

    /**
     * 3 questions ciblées à poser au médecin lors du rendez-vous.
     * @return string[]
     */
    private function buildTriageDoctorQuestions(string $partsListText, string $primarySpecialty, string $durationLabel): array
    {
        return [
            "Quels examens complémentaires sont nécessaires pour explorer mes symptômes au niveau de : {$partsListText} ?",
            "Compte tenu de l'évolution ({$durationLabel}), quels signes doivent m'amener à reconsulter en urgence ?",
            "Quel traitement ou suivi en {$primarySpecialty} recommandez-vous pour soulager durablement ces symptômes ?",
        ];
    }

    /**
     * Enrichissement optionnel de la rédaction du triage 3D par Gemini.
     */
    private function enrichAnatomyTriageWithGemini(array $context): ?array
    {
        $partsText = !empty($context['parts']) ? implode(', ', $context['parts']) : 'non précisées';
        $urgencyRule = $context['urgency'] === 'urgent'
            ? 'IMPORTANT : urgence détectée, mentionne clairement d\'appeler le SAMU 190 ou d\'aller aux urgences.'
            : 'Reste rassurant, clair et structuré, sans poser de diagnostic définitif.';

        $prompt = "Tu es un assistant d'orientation clinique francophone pour la plateforme médicale tunisienne Rendezvouya.\n"
            . "Zones anatomiques 3D sélectionnées : {$partsText}.\n"
            . "Description patient : " . ($context['description'] !== '' ? $context['description'] : 'aucune description complémentaire') . ".\n"
            . "Intensité : {$context['intensity']}/10. Durée : {$context['duration']}.\n"
            . "Spécialité pressentie : {$context['primary_specialty']}. Niveau d'urgence : {$context['urgency']}.\n"
            . "{$urgencyRule}\n"
            . "Réponds STRICTEMENT en JSON valide avec exactement ces 3 clés :\n"
            . '{"summary": "2 à 3 phrases naturelles en français nommant les zones sélectionnées et le ressenti", '
            . '"self_care_tips": ["conseil 1", "conseil 2", "conseil 3"], '
            . '"questions_for_doctor": ["question 1", "question 2", "question 3"]}';

        $parsed = $this->callGeminiJson($prompt);
        if ($parsed === null) {
            return null;
        }

        $summary = trim((string) ($parsed['summary'] ?? ''));
        $tips = array_values(array_filter(
            is_array($parsed['self_care_tips'] ?? null) ? $parsed['self_care_tips'] : [],
            static fn ($v): bool => is_string($v) && trim($v) !== ''
        ));
        $questions = array_values(array_filter(
            is_array($parsed['questions_for_doctor'] ?? null) ? $parsed['questions_for_doctor'] : [],
            static fn ($v): bool => is_string($v) && trim($v) !== ''
        ));

        if ($summary === '' || count($tips) < 2 || count($questions) < 2) {
            return null;
        }

        return [
            'summary'              => $summary,
            'self_care_tips'       => array_slice(array_map('trim', $tips), 0, 4),
            'questions_for_doctor' => array_slice(array_map('trim', $questions), 0, 3),
        ];
    }

    /**
     * Appel optionnel à Gemini (gemini-2.5-flash, timeout 8s), réponse JSON décodée.
     * Retourne null en cas d'absence de clé, d'erreur réseau ou de JSON invalide.
     */
    private function callGeminiJson(string $prompt): ?array
    {
        $apiKey = function_exists('app_env') ? trim((string) app_env('GEMINI_API_KEY', '')) : '';
        if ($apiKey === '' || !function_exists('curl_init')) {
            return null;
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent?key=' . rawurlencode($apiKey);
        $body = json_encode([
            'contents' => [
                ['parts' => [['text' => $prompt]]],
            ],
            'generationConfig' => [
                'temperature'      => 0.3,
                'maxOutputTokens'  => 550,
                'responseMimeType' => 'application/json',
            ],
        ], JSON_UNESCAPED_UNICODE);

        if ($body === false) {
            return null;
        }

        $ch = curl_init($url);
        if ($ch === false) {
            return null;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => $body,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_TIMEOUT        => 8,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($response) || $httpCode < 200 || $httpCode >= 300) {
            return null;
        }

        $outer = json_decode($response, true);
        $text = $outer['candidates'][0]['content']['parts'][0]['text'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            return null;
        }

        $parsed = json_decode(trim($text), true);
        return is_array($parsed) ? $parsed : null;
    }

    /**
     * Retourne jusqu'à $limit médecins réels depuis MySQL correspondant à la spécialité
     * (avec correspondance catalogue + repli Médecine Générale).
     */
    private function findTriageDoctors(string $primarySpecialty, array $secondarySpecialties, int $limit = 4): array
    {
        $dbSpecialtyMap = [
            'Cardiologie'                    => ['Cardiologie'],
            'Neurologie'                     => ['Neurologie'],
            'Gastro-entérologie'             => ['Gastro-entérologie'],
            'Ophtalmologie'                  => ['Ophtalmologie'],
            'ORL'                            => ['ORL'],
            'Dentiste'                       => ['Dentiste'],
            'Rhumatologie / Orthopédie'      => ['Rhumatologie', 'Orthopédie'],
            'Orthopédie / Kinésithérapie'    => ['Orthopédie', 'Kinésithérapie'],
            'Pneumologie'                    => ['Pneumologie'],
            'Urologie / Néphrologie'         => ['Urologie', 'Néphrologie'],
            'Médecine Interne / Hématologie' => ['Médecine Générale'],
            'Médecine Générale'              => ['Médecine Générale'],
        ];

        $userLat = isset($_SESSION['user_lat']) ? (float) $_SESSION['user_lat'] : 36.8065;
        $userLng = isset($_SESSION['user_lng']) ? (float) $_SESSION['user_lng'] : 10.1815;

        $candidates = array_merge([$primarySpecialty], $secondarySpecialties, ['Médecine Générale']);
        $collected = [];
        $seenIds = [];

        foreach ($candidates as $spec) {
            if (count($collected) >= $limit) {
                break;
            }
            $matching = [];
            foreach ($dbSpecialtyMap[$spec] ?? [$spec] as $mapped) {
                array_push($matching, ...$this->getDoctors($mapped, '', '', $userLat, $userLng));
            }
            foreach ($matching as $doc) {
                if (isset($seenIds[$doc->getId()])) {
                    continue;
                }
                $seenIds[$doc->getId()] = true;
                $collected[] = $doc;
                if (count($collected) >= $limit) {
                    break;
                }
            }
        }

        return array_map(static fn (UserModel $doc): array => [
            'id'           => $doc->getId(),
            'display_name' => $doc->getDisplayName(),
            'specialty'    => $doc->getSpecialty() ?: 'Médecine Générale',
            'governorate'  => $doc->getGovernorate(),
            'fee'          => (int) round($doc->getConsultationFee()),
            'cnam_mode'    => $doc->getCnamMode(),
        ], $collected);
    }
}
