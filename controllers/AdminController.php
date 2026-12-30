<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/UserModel.php';
require_once __DIR__ . '/../models/AppointmentModel.php';
require_once __DIR__ . '/../models/ClinicOfferModel.php';
require_once __DIR__ . '/../models/CandidatureModel.php';
require_once __DIR__ . '/../models/ProductCategoryModel.php';
require_once __DIR__ . '/../models/ProductModel.php';
require_once __DIR__ . '/../models/OrderModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/FrontController.php';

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
             ORDER BY a.id DESC"
        )->fetchAll();
        $appointments = array_map(static fn (array $r): AppointmentModel => AppointmentModel::fromArray($r), $rdvRows);

        $offerRows = $this->db->query('SELECT * FROM clinic_offers ORDER BY id DESC')->fetchAll();
        $offers = array_map(static fn (array $r): ClinicOfferModel => ClinicOfferModel::fromArray($r), $offerRows);

        $candRows = $this->db->query(
            'SELECT c.*, o.title AS offer_title, o.clinic_name
             FROM candidatures c
             JOIN clinic_offers o ON c.offer_id = o.id
             ORDER BY c.id DESC'
        )->fetchAll();
        $candidatures = array_map(static fn (array $r): CandidatureModel => CandidatureModel::fromArray($r), $candRows);

        $prodRows = $this->db->query(
            'SELECT p.*, c.name AS category_name
             FROM products p
             JOIN product_categories c ON p.category_id = c.id
             ORDER BY p.id DESC'
        )->fetchAll();
        $products = array_map(static fn (array $r): ProductModel => ProductModel::fromArray($r), $prodRows);

        $orderRows = $this->db->query('SELECT * FROM orders ORDER BY id DESC')->fetchAll();
        $orders = array_map(static fn (array $r): OrderModel => OrderModel::fromArray($r), $orderRows);

        $categoryRows = $this->db->query('SELECT c.*, (SELECT COUNT(*) FROM products p WHERE p.category_id = c.id) AS product_count FROM product_categories c ORDER BY c.id ASC')->fetchAll();
        $categories = array_map(static fn (array $r): ProductCategoryModel => ProductCategoryModel::fromArray($r), $categoryRows);

        $certificates = $this->db->query(
            "SELECT c.*, TRIM(CONCAT(d.doctor_title, ' ', d.full_name)) AS doctor_name
             FROM doctor_certificates c
             JOIN users d ON c.doctor_id = d.id
             ORDER BY c.id DESC"
        )->fetchAll();

        $analytics = $this->getAnalytics();

        return [
            'analytics' => $analytics,
            'stats' => [
                'total_users'   => $this->auth->countAllUsers(),
                'admins'        => $this->auth->countByRole('admin'),
                'doctors'       => $this->auth->countByRole('doctor'),
                'patients'      => $this->auth->countByRole('user'),
                'clinics'       => $this->auth->countByRole('clinic'),
                'appointments'  => array_sum($analytics['statuses']),
                'orders'        => count($orders),
            ],
            'users'        => $users,
            'doctorList'   => $search === '' && $roleFilter === '' ? $users : $this->auth->getAllUsers('', 'doctor'),
            'appointments' => $appointments,
            'offers'       => $offers,
            'candidatures' => $candidatures,
            'products'     => $products,
            'orders'       => $orders,
            'categories'   => $categories,
            'certificates' => $certificates,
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

    /** Contrôles communs à la création et à la modification d'une catégorie. @return string[] */
    public static function checkCategory(string $name, string $desc): array
    {
        $errors = self::checkFormat(['Nom de la catégorie' => ['label', $name], 'Description' => ['text', $desc, 255]]);
        if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
            $errors[] = 'Le nom de la catégorie doit contenir entre 3 et 100 caractères.';
        }
        return $errors;
    }

    /** Le slug est unique en base, mais deux noms différents peuvent donner le même (nom arabe, ancien nom) : on ajoute alors un numéro. */
    private function uniqueCategorySlug(string $name): string
    {
        $base = substr(strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-')), 0, 90) ?: 'categorie';
        $find = $this->db->prepare('SELECT COUNT(*) FROM product_categories WHERE slug = :slug');
        $slug = $base;
        for ($n = 2; ; $n++) {
            $find->execute([':slug' => $slug]);
            if ((int) $find->fetchColumn() === 0) {
                return $slug;
            }
            $slug = $base . '-' . $n;
        }
    }

    public function createCategory(array $post): array
    {
        $this->auth->requireRole('admin');
        $name = trim((string) ($post['name'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        if ($errors = self::checkCategory($name, $desc)) {
            return ['success' => false, 'errors' => $errors];
        }
        $find = $this->db->prepare('SELECT COUNT(*) FROM product_categories WHERE name = :name');
        $find->execute([':name' => $name]);
        if ((int) $find->fetchColumn() > 0) {
            return ['success' => false, 'errors' => ['name' => 'Une catégorie avec ce nom existe déjà.']];
        }
        $slug = $this->uniqueCategorySlug($name);
        $stmt = $this->db->prepare('INSERT INTO product_categories (name, slug, description) VALUES (:name, :slug, :desc)');
        try {
            $stmt->execute([':name' => $name, ':slug' => $slug, ':desc' => $desc]);
        } catch (PDOException $e) {
            return ['success' => false, 'errors' => ['name' => 'Une catégorie avec ce nom existe déjà.']];
        }
        return ['success' => true, 'message' => "Catégorie « {$name} » créée."];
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
        array_push($errors, ...self::checkFormat([
            'Clinique' => ['label', $clinic, 120],
            'Intitulé du poste' => ['label', $title, 150],
            'Spécialité' => ['label', $specialty, 100],
            'Type de contrat' => ['label', $contract, 40],
            'Rémunération' => ['chars', $salary, 80],
            'Description' => ['text', $desc, 3000],
        ]));
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare(
            "INSERT INTO clinic_offers (owner_id, clinic_name, title, specialty, governorate, contract_type, salary_range, description, status)
             VALUES (:owner, :clinic, :title, :spec, :gov, :contract, :salary, :desc, 'open')"
        );
        $stmt->execute([
            ':owner'    => $this->findClinicIdByName($clinic),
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

    /** Compte clinique qui porte exactement ce nom ; null s'il n'y en a pas, ou s'il y en a plusieurs. */
    private function findClinicIdByName(string $name): ?int
    {
        $stmt = $this->db->prepare("SELECT id FROM users WHERE role = 'clinic' AND full_name = :name LIMIT 2");
        $stmt->execute([':name' => $name]);
        $ids = $stmt->fetchAll(PDO::FETCH_COLUMN);
        return count($ids) === 1 ? (int) $ids[0] : null;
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

    /** Candidature saisie par l'admin : seul le contenu change, l'offre et le compte restent les mêmes. */
    public function updateCandidature(int $id, array $post): array
    {
        $this->auth->requireRole('admin');
        $values = [
            ':name'       => trim((string) ($post['applicant_name'] ?? '')),
            ':email'      => trim((string) ($post['applicant_email'] ?? '')),
            ':phone'      => preg_replace('/\s+/', '', (string) ($post['applicant_phone'] ?? '')),
            ':spec'       => trim((string) ($post['specialty'] ?? '')),
            ':exp'        => (int) ($post['experience_years'] ?? -1),
            ':motivation' => trim((string) ($post['motivation'] ?? '')),
        ];

        $errors = [];
        if (mb_strlen($values[':name']) < 3 || mb_strlen($values[':name']) > 120) {
            $errors[] = 'Le nom du candidat doit contenir entre 3 et 120 caractères.';
        }
        if (!filter_var($values[':email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values[':email']) > 120) {
            $errors[] = 'Adresse email invalide.';
        }
        if (!preg_match('/\A[2-9][0-9]{7}\z/', $values[':phone'])) {
            $errors[] = 'Téléphone invalide (8 chiffres, commençant par 2 à 9).';
        }
        if (mb_strlen($values[':spec']) < 2 || mb_strlen($values[':spec']) > 100) {
            $errors[] = 'La spécialité doit contenir entre 2 et 100 caractères.';
        }
        if ($values[':exp'] < 0 || $values[':exp'] > 50) {
            $errors[] = 'Nombre d\'années d\'expérience invalide (0 à 50).';
        }
        if (mb_strlen($values[':motivation']) < 15 || mb_strlen($values[':motivation']) > 3000) {
            $errors[] = 'La motivation doit contenir entre 15 et 3000 caractères.';
        }
        array_push($errors, ...self::checkFormat([
            'Nom du candidat' => ['name', $values[':name']],
            'Spécialité' => ['label', $values[':spec']],
            'Motivation' => ['text', $values[':motivation']],
        ]));
        $find = $this->db->prepare('SELECT id FROM candidatures WHERE id = :id');
        $find->execute([':id' => $id]);
        if ($find->fetchColumn() === false) {
            $errors = ['Candidature introuvable.'];
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->db->prepare(
            'UPDATE candidatures
             SET applicant_name = :name, applicant_email = :email, applicant_phone = :phone,
                 specialty = :spec, experience_years = :exp, motivation = :motivation
             WHERE id = :id'
        )->execute($values + [':id' => $id]);
        return ['success' => true, 'message' => "Candidature #{$id} modifiée."];
    }

    public function updateCertificate(int $id, array $post): array
    {
        $this->auth->requireRole('admin');
        $title = trim((string) ($post['cert_title'] ?? ''));
        $institution = trim((string) ($post['cert_institution'] ?? ''));
        $year = trim((string) ($post['cert_year'] ?? ''));

        if (mb_strlen($title) < 3 || mb_strlen($title) > 150 || mb_strlen($institution) > 150) {
            return ['success' => false, 'errors' => ['Intitulé (3 à 150 caractères) ou établissement (150 maximum) invalide.']];
        }
        if ($errors = self::checkFormat(['Intitulé' => ['label', $title], 'Établissement' => ['label', $institution]])) {
            return ['success' => false, 'errors' => $errors];
        }
        if ($year !== '' && !preg_match('/\A(19|20)[0-9]{2}\z/', $year)) {
            return ['success' => false, 'errors' => ['Année invalide (4 chiffres).']];
        }
        $find = $this->db->prepare('SELECT id FROM doctor_certificates WHERE id = :id');
        $find->execute([':id' => $id]);
        if ($find->fetchColumn() === false) {
            return ['success' => false, 'errors' => ['Diplôme introuvable.']];
        }

        $this->db->prepare('UPDATE doctor_certificates SET title = :title, institution = :inst, year_obtained = :yr WHERE id = :id')
            ->execute([':title' => $title, ':inst' => $institution, ':yr' => $year, ':id' => $id]);
        return ['success' => true, 'message' => "Diplôme « {$title} » modifié."];
    }

    /** Destinataire d'une commande : [valeurs SQL, erreurs]. */
    private function readOrderRecipient(array $post): array
    {
        $values = [
            ':name'  => trim((string) ($post['customer_name'] ?? '')),
            ':phone' => preg_replace('/\s+/', '', (string) ($post['customer_phone'] ?? '')),
            ':gov'   => trim((string) ($post['governorate'] ?? '')),
            ':addr'  => trim((string) ($post['delivery_address'] ?? '')),
        ];

        $errors = [];
        if (mb_strlen($values[':name']) < 3 || mb_strlen($values[':name']) > 120) {
            $errors[] = 'Le nom du destinataire est requis (3 à 120 caractères).';
        }
        if (!preg_match('/\A[2-9][0-9]{7}\z/', $values[':phone'])) {
            $errors[] = 'Téléphone invalide (8 chiffres, commençant par 2 à 9).';
        }
        if (!in_array($values[':gov'], AuthController::ALLOWED_GOVERNORATES, true)) {
            $errors[] = 'Choisissez un gouvernorat de la liste.';
        }
        if (mb_strlen($values[':addr']) < 8 || mb_strlen($values[':addr']) > 255) {
            $errors[] = 'L\'adresse de livraison complète est requise (8 à 255 caractères).';
        }
        array_push($errors, ...self::checkFormat([
            'Destinataire' => ['name', $values[':name']],
            'Adresse' => ['label', $values[':addr']],
        ]));
        return [$values, $errors];
    }

    /** Commande prise par l'admin (téléphone, comptoir) : réglée à la livraison, stock retiré comme sur la boutique. */
    public function createOrder(array $post): array
    {
        $this->auth->requireRole('admin');
        [$values, $errors] = $this->readOrderRecipient($post);

        $customer = $this->auth->findById((int) ($post['user_id'] ?? 0));
        if ($customer === null) {
            $errors[] = 'Choisissez le compte client.';
        }

        // Lignes du formulaire : product_1/qty_1 à product_3/qty_3 ; le même produit choisi deux fois est additionné
        $quantities = [];
        for ($i = 1; $i <= 3; $i++) {
            $productId = (int) ($post["product_{$i}"] ?? 0);
            $qty = (int) ($post["qty_{$i}"] ?? 0);
            if ($productId <= 0) {
                continue;
            }
            if ($qty < 1 || $qty > 99) {
                $errors[] = "Quantité invalide pour le produit {$i} (1 à 99).";
            }
            $quantities[$productId] = ($quantities[$productId] ?? 0) + $qty;
        }
        if (empty($quantities)) {
            $errors[] = 'Choisissez au moins un produit.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        ksort($quantities); // même ordre de verrouillage pour toutes les commandes
        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare('SELECT id, name, price_tnd, stock FROM products WHERE id = :id FOR UPDATE');
            $lines = [];
            $subtotal = 0.0;
            foreach ($quantities as $productId => $qty) {
                $find->execute([':id' => $productId]);
                $product = $find->fetch();
                if (!$product || (int) $product['stock'] < $qty) {
                    $this->db->rollBack();
                    return ['success' => false, 'errors' => [$product
                        ? "Stock insuffisant pour « {$product['name']} » ({$product['stock']} disponible(s))."
                        : 'Un des produits n\'existe plus.']];
                }
                $lines[] = $product + ['qty' => $qty];
                $subtotal += (float) $product['price_tnd'] * $qty;
            }

            $total = $subtotal + FrontController::getDeliveryFee($subtotal, 'cash_on_delivery');
            $this->db->prepare(
                "INSERT INTO orders (user_id, customer_name, customer_phone, governorate, delivery_address, payment_method, total_tnd, status, items_summary)
                 VALUES (:uid, :name, :phone, :gov, :addr, 'cash_on_delivery', :total, 'pending', :summary)"
            )->execute($values + [
                ':uid'     => $customer->getId(),
                ':total'   => $total,
                ':summary' => implode(' | ', array_map(static fn (array $line): string => $line['qty'] . 'x ' . $line['name'], $lines)),
            ]);
            $orderId = (int) $this->db->lastInsertId();

            $insert = $this->db->prepare(
                'INSERT INTO order_items (order_id, product_id, product_name, unit_price, quantity) VALUES (:oid, :pid, :name, :price, :qty)'
            );
            $take = $this->db->prepare('UPDATE products SET stock = stock - :qty WHERE id = :id');
            foreach ($lines as $line) {
                $insert->execute([':oid' => $orderId, ':pid' => $line['id'], ':name' => $line['name'], ':price' => $line['price_tnd'], ':qty' => $line['qty']]);
                $take->execute([':qty' => $line['qty'], ':id' => $line['id']]);
            }
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        $reference = OrderModel::formatReference($orderId);
        $this->auth->logHistory($customer->getId(), 'ORDER_PLACED', "Commande {$reference} créée par l'administrateur");
        return ['success' => true, 'message' => "Commande {$reference} créée : " . FrontController::formatTnd($total) . ', à régler à la livraison.'];
    }

    /** Modifie le destinataire. Les articles et le total ne changent pas : ils figurent sur le reçu du client. */
    public function updateOrder(int $id, array $post): array
    {
        $this->auth->requireRole('admin');
        [$values, $errors] = $this->readOrderRecipient($post);
        $find = $this->db->prepare('SELECT id FROM orders WHERE id = :id');
        $find->execute([':id' => $id]);
        if ($find->fetchColumn() === false) {
            $errors = ['Commande introuvable.'];
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        $this->db->prepare(
            'UPDATE orders SET customer_name = :name, customer_phone = :phone, governorate = :gov, delivery_address = :addr WHERE id = :id'
        )->execute($values + [':id' => $id]);
        return ['success' => true, 'message' => 'Commande ' . OrderModel::formatReference($id) . ' modifiée.'];
    }

    /** Règle métier : supprimer une commande pas encore expédiée remet ses articles en stock. */
    public function deleteOrder(int $id): array
    {
        $this->auth->requireRole('admin');
        $this->db->beginTransaction();
        try {
            $find = $this->db->prepare('SELECT status FROM orders WHERE id = :id FOR UPDATE');
            $find->execute([':id' => $id]);
            $status = $find->fetchColumn();
            if ($status === false) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['Commande introuvable.']];
            }

            $restock = in_array($status, ['paid', 'pending'], true);
            if ($restock) {
                $this->db->prepare(
                    'UPDATE products p
                     JOIN (SELECT product_id, SUM(quantity) AS qty FROM order_items WHERE order_id = :id GROUP BY product_id) i ON i.product_id = p.id
                     SET p.stock = p.stock + i.qty'
                )->execute([':id' => $id]);
            }
            $this->db->prepare('DELETE FROM orders WHERE id = :id')->execute([':id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        return ['success' => true, 'message' => 'Commande ' . OrderModel::formatReference($id) . ' supprimée.' . ($restock ? ' Ses articles sont remis en stock.' : '')];
    }

    public function updateCategory(int $id, array $post): array
    {
        $this->auth->requireRole('admin');
        $name = trim((string) ($post['name'] ?? ''));
        $desc = trim((string) ($post['description'] ?? ''));
        if ($errors = self::checkCategory($name, $desc)) {
            return ['success' => false, 'errors' => $errors];
        }

        $stmt = $this->db->prepare('SELECT id FROM product_categories WHERE id = :id OR name = :name');
        $stmt->execute([':id' => $id, ':name' => $name]);
        $ids = array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN));
        if (!in_array($id, $ids, true)) {
            return ['success' => false, 'errors' => ['Catégorie introuvable.']];
        }
        if (count($ids) > 1) {
            return ['success' => false, 'errors' => ['Une catégorie avec ce nom existe déjà.']];
        }

        $this->db->prepare('UPDATE product_categories SET name = :name, description = :desc WHERE id = :id')
            ->execute([':name' => $name, ':desc' => $desc, ':id' => $id]);
        return ['success' => true, 'message' => "Catégorie « {$name} » modifiée."];
    }

    /** Règle métier : une catégorie qui contient des produits n'est pas supprimée (la base les effacerait avec elle). */
    public function deleteCategory(int $id): array
    {
        $this->auth->requireRole('admin');
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM products WHERE category_id = :id');
        $stmt->execute([':id' => $id]);
        $count = (int) $stmt->fetchColumn();
        if ($count > 0) {
            return ['success' => false, 'errors' => ["Cette catégorie contient {$count} produit(s) : supprimez-les d'abord."]];
        }

        $stmt = $this->db->prepare('DELETE FROM product_categories WHERE id = :id');
        $stmt->execute([':id' => $id]);
        return $stmt->rowCount() === 0
            ? ['success' => false, 'errors' => ['Catégorie introuvable.']]
            : ['success' => true, 'message' => "Catégorie #{$id} supprimée."];
    }

    /** Contrôles communs à la création et à la modification : [valeurs SQL, erreurs]. */
    public static function readProduct(array $post): array
    {
        $price = str_replace(',', '.', trim((string) ($post['price_tnd'] ?? '')));
        $stock = trim((string) ($post['stock'] ?? ''));
        $values = [
            ':cat'   => (int) ($post['category_id'] ?? 0),
            ':name'  => trim((string) ($post['name'] ?? '')),
            ':sku'   => strtoupper(trim((string) ($post['sku'] ?? ''))),
            ':price' => is_numeric($price) ? round((float) $price, 2) : 0.0, // arrondi avant le contrôle : 0,001 devient 0
            ':stock' => (int) $stock,
            ':cnam'  => isset($post['cnam_reimbursable']) ? 1 : 0,
            ':desc'  => trim((string) ($post['description'] ?? '')),
        ];

        $errors = [];
        if (mb_strlen($values[':name']) < 3 || mb_strlen($values[':name']) > 150) {
            $errors['name'] = 'Le nom du produit doit contenir entre 3 et 150 caractères.';
        }
        if (!preg_match('/^[A-Z0-9\-]{3,40}$/', $values[':sku'])) {
            $errors['sku'] = 'Référence SKU invalide (lettres majuscules, chiffres, tirets).';
        }
        if ($values[':price'] <= 0 || $values[':price'] > 99999) {
            $errors['price_tnd'] = 'Le prix doit être compris entre 0,01 et 99 999 TND.';
        }
        if (!ctype_digit($stock) || $values[':stock'] > 100000) {
            $errors['stock'] = 'Le stock doit être un nombre entier compris entre 0 et 100 000.';
        }
        if (mb_strlen($values[':desc']) < 5) {
            $errors['description'] = 'La description doit contenir au moins 5 caractères.';
        }
        array_push($errors, ...self::checkFormat([
            'Nom du produit' => ['label', $values[':name']],
            'Description' => ['text', $values[':desc'], 1000],
        ]));
        return [$values, $errors];
    }

    /** Photo envoyée avec le formulaire : son chemin, ou null si aucun fichier n'est choisi. */
    private function readProductImage(array $files, array &$errors): ?string
    {
        $file = $files['image'] ?? null;
        if (!is_array($file) || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
            return null;
        }
        return $this->auth->handleImageUpload($file, 'products', $errors);
    }

    /** Efface une photo envoyée par l'admin. Les photos de démonstration (assets/) sont gardées. */
    private function deleteProductImage(string $path): void
    {
        if (preg_match('#^uploads/products/[a-z0-9]+\.(jpg|png|webp)$#', $path) === 1) {
            @unlink(__DIR__ . '/../' . $path);
        }
    }

    public function createProduct(array $post, array $files = []): array
    {
        $this->auth->requireRole('admin');
        [$values, $errors] = self::readProduct($post);
        $image = empty($errors) ? $this->readProductImage($files, $errors) : null;
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        try {
            $this->db->prepare(
                'INSERT INTO products (category_id, name, sku, price_tnd, stock, cnam_reimbursable, description, image)
                 VALUES (:cat, :name, :sku, :price, :stock, :cnam, :desc, :image)'
            )->execute($values + [':image' => (string) $image]);
        } catch (PDOException $e) {
            $this->deleteProductImage((string) $image);
            return ['success' => false, 'errors' => ['sku' => 'Ce SKU existe déjà ou la catégorie est invalide.']];
        }
        return ['success' => true, 'message' => "Produit médical « {$values[':name']} » ajouté au catalogue."];
    }

    public function updateProduct(array $post, array $files = []): array
    {
        $this->auth->requireRole('admin');
        $id = (int) ($post['product_id'] ?? 0);
        $find = $this->db->prepare('SELECT image FROM products WHERE id = :id');
        $find->execute([':id' => $id]);
        $oldImage = $find->fetchColumn();
        if ($oldImage === false) {
            return ['success' => false, 'errors' => ['Produit introuvable.']];
        }
        [$values, $errors] = self::readProduct($post);
        $newImage = empty($errors) ? $this->readProductImage($files, $errors) : null;
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        // Nouvelle photo, sinon retrait demandé, sinon photo actuelle
        $image = $newImage ?? (isset($post['remove_image']) ? '' : (string) $oldImage);
        $seen = (int) ($post['stock_seen'] ?? -1); // stock affiché à l'ouverture du formulaire
        $this->db->beginTransaction();
        try {
            // Ligne verrouillée : une vente faite pendant la saisie ne doit pas être effacée
            $lock = $this->db->prepare('SELECT stock FROM products WHERE id = :id FOR UPDATE');
            $lock->execute([':id' => $id]);
            $current = (int) $lock->fetchColumn();
            if ($values[':stock'] === $seen) {
                $values[':stock'] = $current;
            } elseif ($current !== $seen) {
                $this->db->rollBack();
                $this->deleteProductImage((string) $newImage);
                return ['success' => false, 'errors' => ['stock_changed' => "Rien n'est enregistré : le stock a changé pendant votre saisie, il est maintenant de {$current}. Vérifiez le stock, puis enregistrez."]];
            }
            $this->db->prepare(
                'UPDATE products
                 SET category_id = :cat, name = :name, sku = :sku, price_tnd = :price, stock = :stock,
                     cnam_reimbursable = :cnam, description = :desc, image = :image
                 WHERE id = :id'
            )->execute($values + [':id' => $id, ':image' => $image]);
            $this->db->commit();
        } catch (PDOException $e) {
            $this->db->rollBack();
            $this->deleteProductImage((string) $newImage);
            return ['success' => false, 'errors' => ['sku' => 'Ce SKU existe déjà ou la catégorie est invalide.']];
        }
        if ($image !== $oldImage) {
            $this->deleteProductImage((string) $oldImage);
        }
        return ['success' => true, 'message' => "Produit « {$values[':name']} » modifié."];
    }

    /** Règle métier : un produit d'une commande pas encore expédiée est gardé, sinon l'annuler ne remettrait plus son stock. */
    public function deleteProduct(int $id): array
    {
        $this->auth->requireRole('admin');
        $this->db->beginTransaction();
        try {
            // Produit verrouillé : une commande passée au même moment est comptée
            $find = $this->db->prepare('SELECT name, image FROM products WHERE id = :id FOR UPDATE');
            $find->execute([':id' => $id]);
            $product = $find->fetch();
            if (!$product) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['Produit introuvable.']];
            }

            $orders = $this->db->prepare(
                "SELECT COUNT(DISTINCT o.id) FROM order_items i JOIN orders o ON o.id = i.order_id
                 WHERE i.product_id = :id AND o.status IN ('paid', 'pending')"
            );
            $orders->execute([':id' => $id]);
            $count = (int) $orders->fetchColumn();
            if ($count > 0) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ["« {$product['name']} » est dans {$count} commande(s) pas encore expédiée(s) : expédiez-les ou annulez-les d'abord. Pour arrêter la vente tout de suite, mettez le stock à 0."]];
            }

            $this->db->prepare('DELETE FROM products WHERE id = :id')->execute([':id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }
        $this->deleteProductImage((string) $product['image']);
        return ['success' => true, 'message' => "Produit « {$product['name']} » supprimé."];
    }

    /**
     * Règle métier : annuler une commande remet ses articles en stock ;
     * la réactiver les reprend, si le stock le permet encore.
     */
    public function updateOrderStatus(int $id, string $status): array
    {
        $this->auth->requireRole('admin');
        if (!in_array($status, ['paid', 'pending', 'shipped', 'cancelled'], true)) {
            return ['success' => false, 'errors' => ['Statut commande invalide.']];
        }

        $this->db->beginTransaction();
        try {
            // Ligne verrouillée : deux clics simultanés ne rendent pas le stock deux fois
            $find = $this->db->prepare('SELECT status FROM orders WHERE id = :id FOR UPDATE');
            $find->execute([':id' => $id]);
            $current = $find->fetchColumn();
            if ($current === false) {
                $this->db->rollBack();
                return ['success' => false, 'errors' => ['Commande introuvable.']];
            }

            $stockNote = '';
            if (($current === 'cancelled') !== ($status === 'cancelled')) {
                $lines = $this->db->prepare('SELECT product_id, product_name, quantity FROM order_items WHERE order_id = :id AND product_id IS NOT NULL ORDER BY product_id');
                $lines->execute([':id' => $id]);
                $restock = $status === 'cancelled';
                $move = $this->db->prepare($restock
                    ? 'UPDATE products SET stock = stock + :qty WHERE id = :pid'
                    : 'UPDATE products SET stock = stock - :qty WHERE id = :pid AND stock >= :min');
                foreach ($lines->fetchAll() as $line) {
                    $params = [':qty' => (int) $line['quantity'], ':pid' => (int) $line['product_id']];
                    $move->execute($restock ? $params : $params + [':min' => (int) $line['quantity']]);
                    if (!$restock && $move->rowCount() === 0) {
                        $this->db->rollBack();
                        return ['success' => false, 'errors' => ['Stock insuffisant pour réactiver la commande : « ' . $line['product_name'] . ' ».']];
                    }
                    $stockNote = $restock ? ' Les articles sont remis en stock.' : ' Les articles sont repris du stock.';
                }
            }

            $this->db->prepare('UPDATE orders SET status = :st WHERE id = :id')->execute([':st' => $status, ':id' => $id]);
            $this->db->commit();
        } catch (Throwable $e) {
            $this->db->rollBack();
            throw $e;
        }

        return ['success' => true, 'message' => "Commande #{$id} passée en statut « {$status} »." . $stockNote];
    }
}
