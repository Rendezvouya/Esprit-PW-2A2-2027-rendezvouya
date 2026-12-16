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
    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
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

        if ($indications === '') {
            $errors['indications'] = 'Les indications sont obligatoires.';
        }

        if ($contraind === '') {
            $errors['contraindications'] = 'Les contre-indications sont obligatoires.';
        }

        if ($sideEffects === '') {
            $errors['side_effects'] = 'Les effets indésirables sont obligatoires.';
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
