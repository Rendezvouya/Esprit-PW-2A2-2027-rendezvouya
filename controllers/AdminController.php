<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ClinicOfferModel.php';
require_once __DIR__ . '/../models/CandidatureModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * AdminController — Back Office Rendezvouya (Workshop 1 + Workshop 2)
 * Protégé strictement par AuthController::requireRole('admin').
 * Supervise le CRUD complet Utilisateurs & Rôles ainsi que tous les modules métiers.
 */
class AdminController extends Controller
{
    /**
     * Exports CSV : jeu de données => [libellé du bouton, en-têtes, requête SQL].
     * Volontairement absents : mots de passe, dossiers médicaux et motif des rendez-vous.
     */
    public const CSV_EXPORTS = [
        'appointments' => [
            'Rendez-vous',
            ['ID', 'Date', 'Heure', 'Patient', 'Médecin', 'Spécialité', 'Gouvernorat', 'Statut', 'Remboursement estimé (TND)', 'Reste patient (TND)', 'Créé le'],
            "SELECT a.id, a.appointment_date, a.appointment_time, p.full_name, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)),
                    d.specialty, d.governorate, a.status, a.estimated_reimbursement, a.patient_pay_rest, a.created_at
             FROM appointments a
             JOIN users p ON a.patient_id = p.id
             JOIN users d ON a.doctor_id = d.id
             ORDER BY a.appointment_date DESC, a.id DESC",
        ],
        'users' => [
            'Utilisateurs',
            ['ID', 'Identifiant', 'Nom complet', 'Email', 'Téléphone', 'Rôle', 'Spécialité', 'Gouvernorat', 'Créé le'],
            'SELECT id, username, full_name, email, phone, role, specialty, governorate, created_at FROM users ORDER BY id',
        ],
        'questions' => [
            'Questions',
            ['ID', 'Spécialité', 'Titre', 'Auteur', 'Statut', 'Réponses publiées', 'Créée le'],
            "SELECT q.id, q.specialty, q.title, CASE WHEN q.is_anonymous = 1 THEN 'Patient anonyme' ELSE u.full_name END, q.status,
                    (SELECT COUNT(*) FROM question_answers qa WHERE qa.question_id = q.id AND qa.status = 'published'), q.created_at
             FROM questions q
             JOIN users u ON q.user_id = u.id
             ORDER BY q.id DESC",
        ],
    ];

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    public function getDashboardData(string $search = '', string $roleFilter = ''): array
    {
        $this->auth->requireRole('admin');

        $users = $this->auth->getAllUsers($search, $roleFilter);

        $rdvRows = $this->db->query(
            "SELECT a.*, p.full_name AS patient_name, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name, d.specialty AS doctor_specialty, d.governorate AS doctor_governorate
             FROM appointments a
             JOIN users p ON a.patient_id = p.id
             JOIN users d ON a.doctor_id = d.id
             ORDER BY a.id DESC LIMIT 20"
        )->fetchAll();
        $appointments = array_map(static fn (array $r): AppointmentModel => AppointmentModel::fromArray($r), $rdvRows);

        $offerRows = $this->db->query('SELECT * FROM clinic_offers ORDER BY id DESC LIMIT 20')->fetchAll();
        $offers = array_map(static fn (array $r): ClinicOfferModel => ClinicOfferModel::fromArray($r), $offerRows);

        $candRows = $this->db->query(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             JOIN clinic_offers o ON c.offer_id = o.id
             ORDER BY c.id DESC LIMIT 20'
        )->fetchAll();
        $candidatures = array_map(static fn (array $r): CandidatureModel => CandidatureModel::fromArray($r), $candRows);

        $prodRows = $this->db->query(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN product_categories c ON p.category_id = c.id
             ORDER BY p.id DESC LIMIT 20'
        )->fetchAll();
        $products = array_map(static fn (array $r): ProductModel => ProductModel::fromArray($r), $prodRows);

        $orderRows = $this->db->query('SELECT * FROM orders ORDER BY id DESC LIMIT 20')->fetchAll();
        $orders = array_map(static fn (array $r): OrderModel => OrderModel::fromArray($r), $orderRows);

        $categories = $this->db->query('SELECT * FROM product_categories ORDER BY id ASC')->fetchAll();

        $analytics = $this->getAnalytics();

        return [
            'analytics' => $analytics,
            'stats' => [
                'total_users'   => $this->auth->countAllUsers(),
                'admins'        => $this->auth->countByRole('admin'),
                'doctors'       => $this->auth->countByRole('doctor'),
                'patients'      => $this->auth->countByRole('user'),
                'clinics'       => $this->auth->countByRole('clinic'),
                'appointments'  => array_sum($analytics['statuses']), // le tableau est limité à 20 lignes, pas le total
                'orders'        => count($orders),
            ],
            'users'        => $users,
            'appointments' => $appointments,
            'offers'       => $offers,
            'candidatures' => $candidatures,
            'products'     => $products,
            'orders'       => $orders,
            'categories'   => $categories,
        ];
    }

    /**
     * Chiffres des graphiques, calculés en SQL (GROUP BY / COUNT) sur toute la base.
     */
    private function getAnalytics(): array
    {
        $statuses = $this->db->query('SELECT status, COUNT(*) FROM appointments GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);

        $specialties = $this->db->query(
            "SELECT COALESCE(NULLIF(d.specialty, ''), 'Médecine Générale') AS specialty_name, COUNT(*) AS total
             FROM appointments a
             JOIN users d ON a.doctor_id = d.id
             GROUP BY specialty_name
             ORDER BY total DESC, specialty_name ASC
             LIMIT 6"
        )->fetchAll(PDO::FETCH_KEY_PAIR);

        // Une question en attente de modération n'est pas visible des médecins : elle ne compte pas
        $questions = $this->db->query(
            "SELECT COUNT(*) AS published,
                    COUNT(CASE WHEN EXISTS (
                        SELECT 1 FROM question_answers qa WHERE qa.question_id = q.id AND qa.status = 'published'
                    ) THEN 1 END) AS answered
             FROM questions q
             WHERE q.status <> 'pending'"
        )->fetch();

        return [
            'statuses'            => array_map('intval', $statuses),
            'specialties'         => array_map('intval', $specialties),
            'questions_published' => (int) $questions['published'],
            'questions_answered'  => (int) $questions['answered'],
            'pending_reviews'     => (int) $this->db->query("SELECT COUNT(*) FROM reviews WHERE status = 'pending'")->fetchColumn(),
        ];
    }

    /**
     * Neutralise l'injection de formule : Excel exécute une cellule qui commence par = + - ou @.
     */
    public static function csvCell(mixed $value): string
    {
        $text = (string) $value;
        return preg_match('/^\s*[=+\-@]/', $text) === 1 ? "'" . $text : $text;
    }

    /**
     * Envoie un export CSV ligne par ligne. Le nom du jeu de données est vérifié avant l'appel.
     */
    public function streamCsv(string $dataset, int $adminId): void
    {
        $this->auth->requireRole('admin');
        [$label, $headers, $sql] = self::CSV_EXPORTS[$dataset];
        $stmt = $this->db->query($sql);
        $this->auth->logHistory($adminId, 'CSV_EXPORT', 'Export CSV : ' . $label);

        header('Content-Type: text/csv; charset=UTF-8');
        header('Content-Disposition: attachment; filename="rendezvouya_' . $dataset . '_' . date('Y-m-d') . '.csv"');
        header('Cache-Control: private, no-store');

        $output = fopen('php://output', 'wb');
        fwrite($output, "\xEF\xBB\xBF"); // BOM UTF-8 : Excel affiche correctement les accents
        // Point-virgule : séparateur attendu par Excel en français
        fputcsv($output, $headers, ';', '"', '');
        while ($row = $stmt->fetch(PDO::FETCH_NUM)) {
            fputcsv($output, array_map([self::class, 'csvCell'], $row), ';', '"', '');
        }
        fclose($output);
    }

    public function deleteAppointment(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM appointments WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Rendez-vous #{$id} supprimé."];
    }

    public function createCategory(array $post): array
    {
        $this->auth->requireRole('admin');
        $name = trim((string) ($post['name'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        if (mb_strlen($name) < 3) {
            return ['success' => false, 'errors' => ['name' => 'Le nom de la catégorie doit contenir au moins 3 caractères.']];
        }
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        $stmt = $this->db->prepare('INSERT INTO product_categories (name, slug, description) VALUES (:name, :slug, :desc)');
        try {
            $stmt->execute([':name' => $name, ':slug' => $slug, ':desc' => $desc]);
        } catch (PDOException $e) {
            return ['success' => false, 'errors' => ['name' => 'Une catégorie avec ce nom existe déjà.']];
        }
        return ['success' => true, 'message' => "Catégorie « {$name} » créée."];
    }

    public function updateProduct(array $post): array
    {
        $this->auth->requireRole('admin');
        $id = (int) ($post['product_id'] ?? 0);
        $price = (float) ($post['price_tnd'] ?? 0);
        $stock = (int) ($post['stock'] ?? 0);
        if ($id <= 0 || $price <= 0 || $stock < 0) {
            return ['success' => false, 'errors' => ['Prix (> 0) et stock (>= 0) invalides.']];
        }
        $stmt = $this->db->prepare('UPDATE products SET price_tnd = :price, stock = :stock WHERE id = :id');
        $stmt->execute([':price' => $price, ':stock' => $stock, ':id' => $id]);
        return ['success' => true, 'message' => "Produit #{$id} mis à jour ({$price} TND, stock : {$stock})."];
    }

    public function updateAppointmentStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        if (!in_array($status, ['confirmed', 'pending', 'cancelled', 'completed'], true)) {
            return ['success' => false, 'errors' => ['Statut RDV invalide.']];
        }
        $stmt = $this->db->prepare('UPDATE appointments SET status = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        return ['success' => true, 'message' => "Statut du rendez-vous #{$id} mis à jour ({$status})."];
    }

    public function createClinicOffer(array $post): array
    {
        $this->auth->requireRole('admin');
        $clinic = trim((string) ($post['clinic_name'] ?? ''));
        $title = trim((string) ($post['title'] ?? ''));
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $governorate = trim((string) ($post['governorate'] ?? 'Tunis'));
        $contract = trim((string) ($post['contract_type'] ?? 'CDI'));
        $salary = trim((string) ($post['salary_range'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($clinic) < 3) {
            $errors['clinic_name'] = 'Nom de clinique requis.';
        }
        if (mb_strlen($title) < 4) {
            $errors['title'] = 'Intitulé du poste requis.';
        }
        if (mb_strlen($specialty) < 2) {
            $errors['specialty'] = 'Spécialité requise.';
        }
        if (mb_strlen($desc) < 10) {
            $errors['description'] = 'Description requise (min 10 caractères).';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO clinic_offers (clinic_name, title, specialty, governorate, contract_type, salary_range, description, status)
             VALUES (:clinic, :title, :spec, :gov, :contract, :salary, :desc, 'open')"
        );
        $stmt->execute([
            ':clinic'   => $clinic,
            ':title'    => $title,
            ':spec'     => $specialty,
            ':gov'      => $governorate,
            ':contract' => $contract,
            ':salary'   => $salary,
            ':desc'     => $desc,
        ]);

        return ['success' => true, 'message' => "Offre « {$title} » publiée."];
    }

    public function updateCandidatureStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        if (!in_array($status, ['pending', 'accepted', 'rejected'], true)) {
            return ['success' => false, 'errors' => ['Statut candidature invalide.']];
        }
        $stmt = $this->db->prepare('UPDATE candidatures SET status = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        return ['success' => true, 'message' => "Candidature #{$id} mise à jour ({$status})."];
    }

    public function createProduct(array $post): array
    {
        $this->auth->requireRole('admin');
        $catId = (int) ($post['category_id'] ?? 1);
        $name = trim((string) ($post['name'] ?? ''));
        $sku = strtoupper(trim((string) ($post['sku'] ?? '')));
        $price = (float) ($post['price_tnd'] ?? 0);
        $stock = (int) ($post['stock'] ?? 0);
        $cnam = isset($post['cnam_reimbursable']) ? 1 : 0;
        $desc = trim((string) ($post['description'] ?? ''));

        $errors = [];
        if (mb_strlen($name) < 3) {
            $errors['name'] = 'Nom du produit requis.';
        }
        if (!preg_match('/^[A-Z0-9\-]{3,40}$/', $sku)) {
            $errors['sku'] = 'Référence SKU invalide (lettres majuscules, chiffres, tirets).';
        }
        if ($price <= 0) {
            $errors['price_tnd'] = 'Le prix TND doit être positif.';
        }
        if ($stock < 0) {
            $errors['stock'] = 'Le stock ne peut pas être négatif.';
        }

        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            'INSERT INTO products (category_id, name, sku, price_tnd, stock, cnam_reimbursable, description)
             VALUES (:cat, :name, :sku, :price, :stock, :cnam, :desc)'
        );
        try {
            $stmt->execute([
                ':cat'   => $catId,
                ':name'  => $name,
                ':sku'   => $sku,
                ':price' => $price,
                ':stock' => $stock,
                ':cnam'  => $cnam,
                ':desc'  => $desc,
            ]);
        } catch (PDOException $e) {
            return ['success' => false, 'errors' => ['sku' => 'Ce SKU existe déjà ou la catégorie est invalide.']];
        }

        return ['success' => true, 'message' => "Produit médical « {$name} » ajouté au catalogue."];
    }

    public function deleteProduct(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('DELETE FROM products WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return ['success' => true, 'message' => "Produit #{$id} supprimé."];
    }

    public function updateOrderStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        if (!in_array($status, ['paid', 'pending', 'shipped', 'cancelled'], true)) {
            return ['success' => false, 'errors' => ['Statut commande invalide.']];
        }
        $stmt = $this->db->prepare('UPDATE orders SET status = :st WHERE id = :id');
        $stmt->execute([':st' => $status, ':id' => $id]);
        return ['success' => true, 'message' => "Commande #{$id} passée en statut « {$status} »."];
    }
}
