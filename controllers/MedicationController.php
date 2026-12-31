<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/MedicationModel.php';
require_once __DIR__ . '/../models/MedicationCategoryModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * MedicationController — Répertoire des médicaments : medications JOIN medication_categories
 */
class MedicationController extends Controller
{
    /** Le vérificateur compare 2 à 4 médicaments. */
    public const MAX_CHECKED = 4;

    /** Niveaux d'interaction, du plus grave au plus rassurant : clé => [libellé, classe du badge]. */
    public const INTERACTION_LEVELS = [
        'major'   => ['Risque majeur', 'badge-danger'],
        'caution' => ['Précaution', 'badge-warning'],
        'unknown' => ['Non vérifiable', ''],
        'none'    => ['Aucune interaction connue', 'badge-success'],
    ];

    /** Famille => mots cherchés dans la molécule active (minuscules, sans accents). */
    private const FAMILIES = [
        'ains'               => ['ibuprofene', 'diclofenac', 'ketoprofene', 'naproxene', 'piroxicam', 'meloxicam', 'celecoxib', 'indometacine', 'acide niflumique'],
        'aspirine'           => ['acetylsalicyl', 'aspirine'],
        'antiagregant'       => ['clopidogrel', 'ticagrelor', 'prasugrel'],
        'anticoagulant'      => ['acenocoumarol', 'warfarine', 'fluindione', 'rivaroxaban', 'apixaban', 'dabigatran', 'enoxaparine', 'heparine'],
        'paracetamol'        => ['paracetamol'],
        'penicilline'        => ['amoxicilline', 'clavulanique', 'ampicilline', 'oxacilline'],
        'macrolide'          => ['azithromycine', 'clarithromycine', 'erythromycine'],
        'autre_antibiotique' => ['ciprofloxacine', 'levofloxacine', 'ofloxacine', 'doxycycline', 'cefixime', 'cefuroxime', 'metronidazole'],
        'antiacide'          => ['aluminium', 'hydroxyde de magnesium', 'carbonate de calcium', 'diosmectite', 'alginate'],
        'ipp'                => ['omeprazole', 'esomeprazole', 'pantoprazole', 'lansoprazole', 'rabeprazole'],
        'iec'                => ['perindopril', 'ramipril', 'enalapril', 'captopril', 'lisinopril'],
        'inhibiteur_calcique' => ['amlodipine', 'nifedipine', 'lercanidipine'],
        'statine'            => ['atorvastatine', 'simvastatine', 'rosuvastatine', 'pravastatine'],
        'metformine'         => ['metformine'],
        'insuline'           => ['insuline'],
        'thyroide'           => ['levothyroxine'],
        'bronchodilatateur'  => ['salbutamol', 'terbutaline'],
        'antihistaminique'   => ['cetirizine', 'loratadine', 'fexofenadine'],
        'antispasmodique'    => ['phloroglucinol'],
        'alcool'             => ['alcool'],
    ];

    private const ANTIBIOTICS = ['penicilline', 'macrolide', 'autre_antibiotique'];

    /**
     * Matrice des interactions : [familles A, familles B, niveau, titre, conseil].
     * La première règle qui correspond gagne : les règles majeures sont donc en premier.
     */
    private const INTERACTION_RULES = [
        [['ains'], ['aspirine', 'antiagregant', 'anticoagulant'], 'major', 'Risque hémorragique majeur',
            'Ces médicaments augmentent ensemble le risque de saignement digestif. Ne les associez pas sans avis médical.'],
        [['aspirine', 'antiagregant'], ['anticoagulant'], 'major', 'Risque hémorragique majeur',
            'Association réservée à un suivi spécialisé. Consultez en urgence en cas de saignement inhabituel.'],
        [['ains'], ['ains'], 'major', 'Deux anti-inflammatoires associés',
            'Risque accru d\'ulcère et d\'hémorragie digestive, sans soulager davantage. Gardez un seul anti-inflammatoire.'],
        [['paracetamol'], ['paracetamol'], 'caution', 'Risque de surdosage hépatique',
            'Les deux médicaments contiennent du paracétamol. Additionnez les doses : 3 g par jour au maximum sans avis médical.'],
        [['aspirine'], ['antiagregant'], 'caution', 'Risque hémorragique augmenté',
            'Cette double prévention existe en cardiologie, mais uniquement sur prescription et avec un suivi.'],
        [['antiacide'], self::ANTIBIOTICS, 'caution', 'Précaution d\'absorption',
            'Le pansement digestif ou l\'antiacide peut réduire l\'effet de l\'antibiotique. Espacez les prises d\'au moins deux heures.'],
        [self::ANTIBIOTICS, ['alcool'], 'caution', 'Précaution avec l\'alcool',
            'L\'alcool accentue les troubles digestifs et peut provoquer un malaise avec certains antibiotiques. Évitez-le pendant le traitement.'],
        [self::ANTIBIOTICS, ['anticoagulant'], 'caution', 'Surveillance de la coagulation',
            'Une infection et son antibiotique peuvent modifier l\'effet de l\'anticoagulant. Demandez un contrôle (INR) à votre médecin.'],
        [['antiagregant'], ['ipp'], 'caution', 'Efficacité réduite de l\'antiagrégant',
            'Certains protecteurs gastriques, comme l\'oméprazole, diminuent l\'effet du clopidogrel. Demandez à votre médecin lequel choisir.'],
        [['paracetamol'], ['alcool'], 'caution', 'Risque pour le foie',
            'L\'alcool augmente la toxicité du paracétamol pour le foie. Évitez l\'association.'],
        [['ains', 'aspirine', 'anticoagulant', 'antiagregant'], ['alcool'], 'caution', 'Risque de saignement digestif',
            'L\'alcool irrite l\'estomac et favorise les saignements avec ce traitement.'],
        [['metformine', 'insuline'], ['alcool'], 'caution', 'Risque d\'hypoglycémie ou d\'acidose lactique',
            'Évitez l\'alcool, surtout à jeun, et surveillez votre glycémie.'],
        [['antihistaminique'], ['alcool'], 'caution', 'Somnolence renforcée',
            'Ne conduisez pas et évitez l\'alcool pendant le traitement.'],
        [['ains'], ['iec', 'inhibiteur_calcique'], 'caution', 'Tension et reins à surveiller',
            'L\'anti-inflammatoire peut réduire l\'effet du traitement de la tension et fatiguer les reins.'],
        [['ains'], ['metformine'], 'caution', 'Fonction rénale à surveiller',
            'L\'anti-inflammatoire peut altérer les reins et faire monter le taux de metformine. Buvez suffisamment et demandez un avis.'],
        [['anticoagulant'], ['paracetamol', 'statine', 'thyroide'], 'caution', 'Effet anticoagulant à surveiller',
            'L\'association peut renforcer l\'effet de l\'anticoagulant. Un contrôle (INR) peut être nécessaire.'],
        [['macrolide'], ['statine'], 'caution', 'Risque de douleurs musculaires',
            'Signalez vite une douleur ou une faiblesse musculaire à votre médecin.'],
        [['insuline'], ['iec', 'bronchodilatateur'], 'caution', 'Glycémie à surveiller',
            'L\'association peut modifier la glycémie. Contrôlez-la plus souvent au début du traitement.'],
        [['thyroide'], ['ipp'], 'caution', 'Précaution d\'absorption',
            'Le protecteur gastrique peut réduire l\'absorption de l\'hormone thyroïdienne. Un contrôle de la TSH peut être utile.'],
        [['antiacide'], ['ains', 'aspirine', 'antiagregant', 'anticoagulant', 'paracetamol', 'ipp', 'iec', 'inhibiteur_calcique', 'statine', 'metformine', 'thyroide', 'antihistaminique', 'antispasmodique'],
            'caution', 'Précaution d\'absorption', 'Espacez d\'au moins deux heures le pansement digestif ou l\'antiacide et les autres médicaments pris par la bouche.'],
    ];

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    // -------------------------------------------------------------------------
    // VÉRIFICATEUR D'INTERACTIONS
    // -------------------------------------------------------------------------

    /**
     * Familles d'une molécule. Un médicament combiné peut en avoir plusieurs.
     * @return string[]
     */
    private static function getFamilies(string $ingredient): array
    {
        $text = strtr(mb_strtolower($ingredient, 'UTF-8'), ['é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'ï' => 'i', 'î' => 'i', 'ô' => 'o', 'â' => 'a', 'à' => 'a']);
        $families = [];
        foreach (self::FAMILIES as $family => $keywords) {
            foreach ($keywords as $keyword) {
                if (str_contains($text, $keyword)) {
                    $families[] = $family;
                    break;
                }
            }
        }
        return $families;
    }

    /**
     * Compare deux molécules avec la matrice.
     * @return array{level: string, title: string, advice: string}
     */
    public static function findInteraction(string $ingredientA, string $ingredientB): array
    {
        $a = self::getFamilies($ingredientA);
        $b = self::getFamilies($ingredientB);

        foreach (self::INTERACTION_RULES as [$left, $right, $level, $title, $advice]) {
            $direct  = array_intersect($a, $left) !== [] && array_intersect($b, $right) !== [];
            $reverse = array_intersect($b, $left) !== [] && array_intersect($a, $right) !== [];
            if ($direct || $reverse) {
                return ['level' => $level, 'title' => $title, 'advice' => $advice];
            }
        }
        if (array_intersect($a, $b) !== []) {
            return ['level' => 'caution', 'title' => 'Même famille de médicaments',
                'advice' => 'Ces deux médicaments font double emploi. Demandez à votre médecin lequel garder.'];
        }
        // Une molécule (ou un composant d'un médicament combiné) absente de la matrice :
        // ne jamais afficher un résultat rassurant
        foreach (preg_split('/[+,\/]/', $ingredientA . '+' . $ingredientB) as $component) {
            if (self::getFamilies($component) === []) {
                return ['level' => 'unknown', 'title' => 'Molécule absente de notre matrice',
                    'advice' => 'Nous ne pouvons pas vérifier cette association. Posez la question à votre pharmacien.'];
            }
        }
        return ['level' => 'none', 'title' => 'Aucune interaction connue',
            'advice' => 'Aucune interaction n\'est répertoriée dans notre matrice pour cette paire.'];
    }

    /**
     * Vérifie chaque paire d'une sélection (et l'alcool si la case est cochée).
     * @param mixed $ids Identifiants reçus dans l'URL (?ids[]=1&ids[]=21)
     */
    public function checkInteractions(mixed $ids, bool $withAlcohol): array
    {
        $ids = is_array($ids) ? array_filter($ids, 'is_scalar') : [];
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), static fn (int $id): bool => $id > 0)));
        if (count($ids) > self::MAX_CHECKED) {
            return ['success' => false, 'errors' => ['Choisissez au maximum ' . self::MAX_CHECKED . ' médicaments.']];
        }

        $items = [];
        foreach ($ids as $id) {
            $medication = $this->findMedication($id);
            if ($medication === null) {
                return ['success' => false, 'errors' => ['Un médicament sélectionné est introuvable.']];
            }
            $items[] = [$medication->getName() . ' ' . $medication->getDosage(), $medication->getActiveIngredient()];
        }
        if ($withAlcohol) {
            $items[] = ['Alcool', 'alcool'];
        }
        if (count($items) < 2) {
            return ['success' => false, 'errors' => ['Choisissez au moins deux éléments à comparer.']];
        }

        $pairs = [];
        foreach ($items as $i => [$nameA, $ingredientA]) {
            foreach (array_slice($items, $i + 1) as [$nameB, $ingredientB]) {
                $pair = self::findInteraction($ingredientA, $ingredientB);
                [$pair['label'], $pair['badge']] = self::INTERACTION_LEVELS[$pair['level']];
                $pairs[] = ['names' => $nameA . ' + ' . $nameB] + $pair;
            }
        }
        // Le plus grave en premier
        $order = array_flip(array_keys(self::INTERACTION_LEVELS));
        usort($pairs, static fn (array $x, array $y): int => $order[$x['level']] <=> $order[$y['level']]);

        return ['success' => true, 'pairs' => $pairs];
    }

    // -------------------------------------------------------------------------
    // LECTURE PUBLIQUE
    // -------------------------------------------------------------------------

    /**
     * Liste des médicaments avec filtres.
     * La recherche porte sur le nom OU la molécule active.
     * @return MedicationModel[]
     */
    public function searchMedications(string $search, int $categoryId, bool $cnamOnly): array
    {
        // On construit la requête dynamiquement selon les filtres actifs
        $where  = [];
        $params = [];

        if ($search !== '') {
            // On cherche dans le nom ou la molécule active
            $like           = '%' . $search . '%';
            $where[]        = '(m.name LIKE :search_name OR m.active_ingredient LIKE :search_mol)';
            $params[':search_name'] = $like;
            $params[':search_mol']  = $like;
        }

        if ($categoryId > 0) {
            $where[]               = 'm.category_id = :cat_id';
            $params[':cat_id']     = $categoryId;
        }

        if ($cnamOnly) {
            $where[] = 'm.cnam_covered = 1';
        }

        $whereClause = $where !== [] ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "SELECT m.*, mc.name AS category_name
                FROM medications m
                JOIN medication_categories mc ON mc.id = m.category_id
                {$whereClause}
                ORDER BY m.name ASC";

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // On transforme chaque ligne en objet MedicationModel
        return array_map(
            static fn (array $row): MedicationModel => MedicationModel::fromArray($row),
            $rows
        );
    }

    /**
     * Fiche complète d'un médicament avec le nom de sa classe.
     */
    public function findMedication(int $id): ?MedicationModel
    {
        $stmt = $this->db->prepare(
            'SELECT m.*, mc.name AS category_name
             FROM medications m
             JOIN medication_categories mc ON mc.id = m.category_id
             WHERE m.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row !== false ? MedicationModel::fromArray($row) : null;
    }

    /**
     * Classes thérapeutiques avec leur nombre de médicaments.
     * @return MedicationCategoryModel[]
     */
    public function getCategories(): array
    {
        $stmt = $this->db->query(
            'SELECT mc.*, COUNT(m.id) AS medication_count
             FROM medication_categories mc
             LEFT JOIN medications m ON m.category_id = mc.id
             GROUP BY mc.id
             ORDER BY mc.name ASC'
        );

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(
            static fn (array $row): MedicationCategoryModel => MedicationCategoryModel::fromArray($row),
            $rows
        );
    }

    // -------------------------------------------------------------------------
    // ÉCRITURE : MÉDICAMENTS
    // -------------------------------------------------------------------------

    /**
     * Crée ou modifie un médicament.
     * Un médecin ne peut modifier que les fiches dont il est l'auteur (created_by).
     * L'admin peut tout modifier ; il ne touche pas au created_by existant.
     */
    public function saveMedication(array $post, int $userId, bool $isAdmin): array
    {
        // --- Validation ---
        $errors = [];

        $medicationId   = (int) ($post['medication_id']   ?? 0);
        $name           = trim((string) ($post['name']            ?? ''));
        $activeIng      = trim((string) ($post['active_ingredient'] ?? ''));
        $dosage         = trim((string) ($post['dosage']          ?? ''));
        $form           = trim((string) ($post['form_name']        ?? ''));
        $lab            = trim((string) ($post['laboratory']      ?? ''));
        $categoryId     = (int) ($post['category_id']     ?? 0);
        $cnam           = !empty($post['cnam_covered']);
        $prescription   = !empty($post['needs_prescription']);
        $indications    = trim((string) ($post['indications']     ?? ''));
        $contraind      = trim((string) ($post['contraindications'] ?? ''));
        $sideEffects    = trim((string) ($post['side_effects']    ?? ''));

        // Champs obligatoires avec longueur max calée sur les colonnes SQL
        if ($name === '') {
            $errors['name'] = 'Le nom du médicament est obligatoire.';
        } elseif (mb_strlen($name) > 150) {
            $errors['name'] = 'Le nom ne peut pas dépasser 150 caractères.';
        }

        if ($activeIng === '') {
            $errors['active_ingredient'] = 'La molécule active est obligatoire.';
        } elseif (mb_strlen($activeIng) > 150) {
            $errors['active_ingredient'] = 'La molécule active ne peut pas dépasser 150 caractères.';
        }

        if ($dosage === '') {
            $errors['dosage'] = 'Le dosage est obligatoire.';
        } elseif (mb_strlen($dosage) > 60) {
            $errors['dosage'] = 'Le dosage ne peut pas dépasser 60 caractères.';
        }

        if ($form === '') {
            $errors['form'] = 'La forme galénique est obligatoire.';
        } elseif (mb_strlen($form) > 60) {
            $errors['form'] = 'La forme galénique ne peut pas dépasser 60 caractères.';
        }

        if ($lab === '') {
            $errors['laboratory'] = 'Le laboratoire est obligatoire.';
        } elseif (mb_strlen($lab) > 100) {
            $errors['laboratory'] = 'Le laboratoire ne peut pas dépasser 100 caractères.';
        }

        array_push($errors, ...self::checkFormat([
            'Nom' => ['label', $name],
            'Molécule active' => ['label', $activeIng],
            'Dosage' => ['chars', $dosage],
            'Forme galénique' => ['label', $form],
            'Laboratoire' => ['label', $lab],
            'Indications' => ['text', $indications, 3000],
            'Contre-indications' => ['text', $contraind, 3000],
            'Effets indésirables' => ['text', $sideEffects, 3000],
        ]));
        if (mb_strlen($indications) < 5) {
            $errors['indications'] = 'Les indications sont obligatoires (minimum 5 caractères).';
        } elseif (mb_strlen($indications) > 3000) {
            $errors['indications'] = 'Les indications ne peuvent pas dépasser 3000 caractères.';
        }

        if (mb_strlen($contraind) < 5) {
            $errors['contraindications'] = 'Les contre-indications sont obligatoires (minimum 5 caractères).';
        } elseif (mb_strlen($contraind) > 3000) {
            $errors['contraindications'] = 'Les contre-indications ne peuvent pas dépasser 3000 caractères.';
        }

        if (mb_strlen($sideEffects) < 5) {
            $errors['side_effects'] = 'Les effets indésirables sont obligatoires (minimum 5 caractères).';
        } elseif (mb_strlen($sideEffects) > 3000) {
            $errors['side_effects'] = 'Les effets indésirables ne peuvent pas dépasser 3000 caractères.';
        }

        // La catégorie doit exister
        if ($categoryId <= 0) {
            $errors['category_id'] = 'Choisissez une classe thérapeutique.';
        } else {
            $stmt = $this->db->prepare('SELECT id FROM medication_categories WHERE id = :id');
            $stmt->execute([':id' => $categoryId]);
            if ($stmt->fetchColumn() === false) {
                $errors['category_id'] = "Cette classe thérapeutique n'existe pas.";
            }
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        // --- Unicité (name, dosage, form) : message convivial ---
        $uniqSql = 'SELECT id FROM medications WHERE name = :n AND dosage = :d AND form = :f';
        $uniqParams = [':n' => $name, ':d' => $dosage, ':f' => $form];
        if ($medicationId > 0) {
            // On exclut la fiche en cours de modification
            $uniqSql .= ' AND id != :excl';
            $uniqParams[':excl'] = $medicationId;
        }
        $dup = $this->db->prepare($uniqSql);
        $dup->execute($uniqParams);
        if ($dup->fetchColumn() !== false) {
            return ['success' => false, 'errors' => [
                'name' => "Un médicament avec ce nom, ce dosage et cette forme existe déjà.",
            ]];
        }

        // --- Création ---
        if ($medicationId === 0) {
            $stmt = $this->db->prepare(
                'INSERT INTO medications
                    (category_id, created_by, name, active_ingredient, dosage, form,
                     laboratory, cnam_covered, needs_prescription, indications,
                     contraindications, side_effects)
                 VALUES
                    (:cat, :author, :name, :mol, :dos, :form,
                     :lab, :cnam, :pres, :ind, :cont, :side)'
            );
            $stmt->execute([
                ':cat'    => $categoryId,
                ':author' => $userId,
                ':name'   => $name,
                ':mol'    => $activeIng,
                ':dos'    => $dosage,
                ':form'   => $form,
                ':lab'    => $lab,
                ':cnam'   => $cnam ? 1 : 0,
                ':pres'   => $prescription ? 1 : 0,
                ':ind'    => $indications,
                ':cont'   => $contraind,
                ':side'   => $sideEffects,
            ]);

            $newId = (int) $this->db->lastInsertId();
            $this->auth->logHistory($userId, 'MED_CREATE', "Fiche médicament créée : {$name} {$dosage}");

            return ['success' => true, 'message' => "La fiche « {$name} » a été créée."];
        }

        // --- Modification ---
        // Vérification d'appartenance (médecin) ou admin
        if (!$isAdmin) {
            $own = $this->db->prepare('SELECT id FROM medications WHERE id = :id AND created_by = :uid');
            $own->execute([':id' => $medicationId, ':uid' => $userId]);
            if ($own->fetchColumn() === false) {
                return ['success' => false, 'errors' => ['global' => 'Vous ne pouvez modifier que vos propres fiches.']];
            }
        }

        // L'admin ne touche pas au created_by : on ne le passe pas dans UPDATE
        $stmt = $this->db->prepare(
            'UPDATE medications
             SET category_id = :cat, name = :name, active_ingredient = :mol,
                 dosage = :dos, form = :form, laboratory = :lab,
                 cnam_covered = :cnam, needs_prescription = :pres,
                 indications = :ind, contraindications = :cont, side_effects = :side
             WHERE id = :id'
        );
        $stmt->execute([
            ':cat'  => $categoryId,
            ':name' => $name,
            ':mol'  => $activeIng,
            ':dos'  => $dosage,
            ':form' => $form,
            ':lab'  => $lab,
            ':cnam' => $cnam ? 1 : 0,
            ':pres' => $prescription ? 1 : 0,
            ':ind'  => $indications,
            ':cont' => $contraind,
            ':side' => $sideEffects,
            ':id'   => $medicationId,
        ]);

        $this->auth->logHistory($userId, 'MED_UPDATE', "Fiche médicament modifiée : {$name} {$dosage}");

        return ['success' => true, 'message' => "La fiche « {$name} » a été mise à jour."];
    }

    /**
     * Supprime un médicament.
     * Un médecin ne peut supprimer que ses propres fiches (created_by).
     */
    public function deleteMedication(int $id, int $userId, bool $isAdmin): array
    {
        if ($id <= 0) {
            return ['success' => false, 'errors' => ['Identifiant invalide.']];
        }

        // Vérification d'appartenance en SQL
        if ($isAdmin) {
            $stmt = $this->db->prepare('SELECT name FROM medications WHERE id = :id');
            $stmt->execute([':id' => $id]);
        } else {
            $stmt = $this->db->prepare('SELECT name FROM medications WHERE id = :id AND created_by = :uid');
            $stmt->execute([':id' => $id, ':uid' => $userId]);
        }

        $name = $stmt->fetchColumn();
        if ($name === false) {
            return ['success' => false, 'errors' => ["Fiche introuvable ou vous n'êtes pas l'auteur."]];
        }

        $this->db->prepare('DELETE FROM medications WHERE id = :id')->execute([':id' => $id]);
        $this->auth->logHistory($userId, 'MED_DELETE', "Fiche médicament supprimée : {$name} (#{$id})");

        return ['success' => true, 'message' => "La fiche « {$name} » a été supprimée."];
    }

    // -------------------------------------------------------------------------
    // ÉCRITURE : CATÉGORIES
    // -------------------------------------------------------------------------

    /**
     * Crée ou modifie (category_id > 0) une classe thérapeutique.
     */
    public function saveCategory(array $post): array
    {
        $errors = [];

        $categoryId  = (int) ($post['category_id']  ?? 0);
        $name        = trim((string) ($post['cat_name']        ?? ''));
        $description = trim((string) ($post['cat_description'] ?? ''));

        if ($name === '') {
            $errors['cat_name'] = 'Le nom de la classe thérapeutique est obligatoire.';
        } elseif (mb_strlen($name) > 100) {
            $errors['cat_name'] = 'Le nom ne peut pas dépasser 100 caractères.';
        }

        array_push($errors, ...self::checkFormat([
            'Classe thérapeutique' => ['label', $name],
            'Description' => ['text', $description],
        ]));
        if (mb_strlen($description) > 255) {
            $errors['cat_description'] = 'La description ne peut pas dépasser 255 caractères.';
        }

        if ($errors !== []) {
            return ['success' => false, 'errors' => $errors];
        }

        // Unicité du nom (catégorie)
        $uniqSql    = 'SELECT id FROM medication_categories WHERE name = :n';
        $uniqParams = [':n' => $name];
        if ($categoryId > 0) {
            $uniqSql .= ' AND id != :excl';
            $uniqParams[':excl'] = $categoryId;
        }
        $dup = $this->db->prepare($uniqSql);
        $dup->execute($uniqParams);
        if ($dup->fetchColumn() !== false) {
            return ['success' => false, 'errors' => ['cat_name' => "Une classe « {$name} » existe déjà."]];
        }

        if ($categoryId === 0) {
            $stmt = $this->db->prepare(
                'INSERT INTO medication_categories (name, description) VALUES (:n, :d)'
            );
            $stmt->execute([':n' => $name, ':d' => $description]);
            return ['success' => true, 'message' => "La classe « {$name} » a été créée."];
        }

        $stmt = $this->db->prepare(
            'UPDATE medication_categories SET name = :n, description = :d WHERE id = :id'
        );
        $stmt->execute([':n' => $name, ':d' => $description, ':id' => $categoryId]);
        return ['success' => true, 'message' => "La classe « {$name} » a été mise à jour."];
    }

    /**
     * Supprime une classe thérapeutique si elle n'a aucun médicament.
     */
    public function deleteCategory(int $id): array
    {
        if ($id <= 0) {
            return ['success' => false, 'errors' => ['Identifiant invalide.']];
        }

        // Vérification : combien de médicaments utilisent encore cette classe ?
        $countStmt = $this->db->prepare(
            'SELECT COUNT(*) FROM medications WHERE category_id = :id'
        );
        $countStmt->execute([':id' => $id]);
        $count = (int) $countStmt->fetchColumn();

        if ($count > 0) {
            return ['success' => false, 'errors' => [
                "Impossible de supprimer cette classe : elle contient encore {$count} médicament(s). Déplacez ou supprimez-les d'abord.",
            ]];
        }

        $nameStmt = $this->db->prepare('SELECT name FROM medication_categories WHERE id = :id');
        $nameStmt->execute([':id' => $id]);
        $name = $nameStmt->fetchColumn();
        if ($name === false) {
            return ['success' => false, 'errors' => ['Classe thérapeutique introuvable.']];
        }

        $this->db->prepare('DELETE FROM medication_categories WHERE id = :id')->execute([':id' => $id]);
        return ['success' => true, 'message' => "La classe « {$name} » a été supprimée."];
    }
}
