<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/QuestionModel.php';
require_once __DIR__ . '/../models/QuestionAnswerModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * QuestionController – Questions médicales : questions JOIN question_answers JOIN users
 */
class QuestionController extends Controller
{
    /** Statuts d'une question : valeur en base => libellé affiché. */
    public const STATUSES = [
        'pending'   => 'En attente',
        'published' => 'Publiée',
        'answered'  => 'Répondue',
        'closed'    => 'Clôturée',
    ];

    private PDO $db;
    private AuthController $auth;

    public function __construct(AuthController $auth)
    {
        $this->db = Database::getConnexion();
        $this->auth = $auth;
    }

    // -------------------------------------------------------------------------
    // FRONT OFFICE
    // -------------------------------------------------------------------------

    /**
     * Liste publique (published, answered, closed). $state : '' | 'open' | 'answered'.
     * Si $authorId > 0 : toutes les questions de cet auteur, tous statuts.
     * @return QuestionModel[]
     */
    public function searchQuestions(string $specialty, string $search, string $state, int $authorId = 0): array
    {
        // Anonymisation dans la requête : seul getAllQuestions (admin) lit le vrai nom
        $sql = "SELECT q.*,
                CASE WHEN q.is_anonymous = 1 THEN 'Patient anonyme' ELSE u.full_name END AS author_name,
                (SELECT COUNT(*) FROM question_answers a WHERE a.question_id = q.id AND a.status = 'published') AS answer_count
                FROM questions q JOIN users u ON u.id = q.user_id
                WHERE 1=1";
        $params = [];

        if ($authorId > 0) {
            // L'auteur voit toutes ses questions, peu importe le statut
            $sql .= ' AND q.user_id = :uid';
            $params[':uid'] = $authorId;
        } else {
            // Les visiteurs ne voient que les questions publiques
            $sql .= " AND q.status IN ('published','answered','closed')";
        }

        if ($specialty !== '') {
            $sql .= ' AND q.specialty = :spec';
            $params[':spec'] = $specialty;
        }

        if ($search !== '') {
            // Deux paramètres distincts : avec émulation désactivée, un placeholder ne peut pas être réutilisé
            $sql .= ' AND (q.title LIKE :srch OR q.body LIKE :srch2)';
            $params[':srch']  = '%' . $search . '%';
            $params[':srch2'] = '%' . $search . '%';
        }

        if ($state === 'open') {
            // Questions sans aucune réponse publiée
            $sql .= " AND (SELECT COUNT(*) FROM question_answers a WHERE a.question_id = q.id AND a.status = 'published') = 0";
        } elseif ($state === 'answered') {
            $sql .= " AND (SELECT COUNT(*) FROM question_answers a WHERE a.question_id = q.id AND a.status = 'published') > 0";
        }

        $sql .= ' ORDER BY q.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([QuestionModel::class, 'fromArray'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Questions publiques auxquelles ce médecin a répondu, pour son profil.
     * @return QuestionModel[]
     */
    public function getQuestionsAnsweredBy(int $doctorId): array
    {
        $stmt = $this->db->prepare(
            "SELECT DISTINCT q.*
             FROM questions q
             JOIN question_answers qa ON qa.question_id = q.id
             WHERE qa.doctor_id = :doctor_id AND qa.status = 'published'
               AND q.status IN ('published', 'answered', 'closed')
             ORDER BY q.created_at DESC
             LIMIT 5"
        );
        $stmt->execute([':doctor_id' => $doctorId]);
        return array_map([QuestionModel::class, 'fromArray'], $stmt->fetchAll());
    }

    /** Une question en attente est visible seulement par son auteur et par l'admin. */
    public function findVisibleQuestion(int $id, int $viewerId, bool $isAdmin): ?QuestionModel
    {
        $stmt = $this->db->prepare(
            "SELECT q.*,
             CASE WHEN q.is_anonymous = 1 THEN 'Patient anonyme' ELSE u.full_name END AS author_name,
             (SELECT COUNT(*) FROM question_answers a WHERE a.question_id = q.id AND a.status = 'published') AS answer_count
             FROM questions q JOIN users u ON u.id = q.user_id WHERE q.id = :id"
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $q = QuestionModel::fromArray($row);
        // Une question pending n'est visible que par son auteur ou l'admin
        if ($q->getStatus() === 'pending' && !$isAdmin && $q->getUserId() !== $viewerId) {
            return null;
        }
        return $q;
    }

    /** Question de cet auteur, encore sans réponse publiée (statut pending ou published). */
    public function findEditableQuestion(int $id, int $userId): ?QuestionModel
    {
        $stmt = $this->db->prepare(
            "SELECT q.*,
             CASE WHEN q.is_anonymous = 1 THEN 'Patient anonyme' ELSE u.full_name END AS author_name,
             (SELECT COUNT(*) FROM question_answers a WHERE a.question_id = q.id AND a.status = 'published') AS answer_count
             FROM questions q JOIN users u ON u.id = q.user_id
             WHERE q.id = :id AND q.user_id = :uid AND q.status IN ('pending','published')"
        );
        $stmt->execute([':id' => $id, ':uid' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row === false) {
            return null;
        }
        $q = QuestionModel::fromArray($row);
        // Pas modifiable si un médecin a déjà répondu
        if ($q->getAnswerCount() > 0) {
            return null;
        }
        return $q;
    }

    /**
     * Réponses publiées d'une question (front office).
     * @return QuestionAnswerModel[]
     */
    public function getAnswers(int $questionId): array
    {
        $stmt = $this->db->prepare(
            "SELECT qa.*, u.full_name AS doctor_name, u.specialty AS doctor_specialty, u.role AS doctor_role, '' AS question_title
             FROM question_answers qa JOIN users u ON u.id = qa.doctor_id
             WHERE qa.question_id = :qid AND qa.status = 'published'
             ORDER BY qa.created_at ASC"
        );
        $stmt->execute([':qid' => $questionId]);
        return array_map([QuestionAnswerModel::class, 'fromArray'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** @param int[] $questionIds @return array<int, QuestionAnswerModel[]> */
    public function getAnswersByQuestionIds(array $questionIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $questionIds), static fn (int $i): bool => $i > 0)));
        if (empty($ids)) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->db->prepare(
            "SELECT qa.*, u.full_name AS doctor_name, u.specialty AS doctor_specialty, u.role AS doctor_role, '' AS question_title
             FROM question_answers qa JOIN users u ON u.id = qa.doctor_id
             WHERE qa.question_id IN ({$placeholders}) AND qa.status = 'published'
             ORDER BY qa.created_at ASC"
        );
        $stmt->execute($ids);
        $grouped = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $ans = QuestionAnswerModel::fromArray($row);
            $grouped[$ans->getQuestionId()][] = $ans;
        }
        return $grouped;
    }

    /** Crée ou modifie (question_id > 0) la question de l'auteur ; elle repasse en attente de validation. */
    public function saveQuestion(array $post, int $userId): array
    {
        $editId   = (int) ($post['question_id'] ?? 0);
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $title     = trim((string) ($post['title'] ?? ''));
        $body      = trim((string) ($post['body'] ?? ''));
        $context   = trim((string) ($post['medical_context'] ?? ''));
        $isAnon    = !empty($post['is_anonymous']) ? 1 : 0;

        $errors = $this->validateQuestion($specialty, $title, $body, $context);
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($editId > 0) {
            // Vérifie que la question est encore modifiable par cet auteur
            if ($this->findEditableQuestion($editId, $userId) === null) {
                return ['success' => false, 'errors' => ['global' => 'Cette question ne peut plus être modifiée.']];
            }
            $this->db->prepare(
                "UPDATE questions SET specialty = :spec, title = :title, body = :body,
                 medical_context = :ctx, is_anonymous = :anon, status = 'pending' WHERE id = :id"
            )->execute([':spec' => $specialty, ':title' => $title, ':body' => $body,
                        ':ctx' => $context, ':anon' => $isAnon, ':id' => $editId]);
            $this->auth->logHistory($userId, 'QUESTION_EDIT', "Question modifiée : {$title}");
            return ['success' => true, 'message' => 'Question modifiée et soumise à validation.'];
        }

        $this->db->prepare(
            "INSERT INTO questions (user_id, specialty, title, body, medical_context, is_anonymous, status)
             VALUES (:uid, :spec, :title, :body, :ctx, :anon, 'published')"
        )->execute([':uid' => $userId, ':spec' => $specialty, ':title' => $title,
                    ':body' => $body, ':ctx' => $context, ':anon' => $isAnon]);
        $this->auth->logHistory($userId, 'QUESTION_CREATE', "Nouvelle question : {$title}");
        return ['success' => true, 'message' => 'Votre publication a été partagée dans la communauté.'];
    }

    /** $userId = null : suppression par l'admin (sans vérifier l'auteur). */
    public function deleteQuestion(int $id, ?int $userId): array
    {
        if ($userId !== null) {
            // Un patient ne supprime que ses propres questions
            $stmt = $this->db->prepare('DELETE FROM questions WHERE id = :id AND user_id = :uid');
            $stmt->execute([':id' => $id, ':uid' => $userId]);
        } else {
            $stmt = $this->db->prepare('DELETE FROM questions WHERE id = :id');
            $stmt->execute([':id' => $id]);
        }
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['global' => 'Question introuvable ou suppression non autorisée.']];
        }
        return ['success' => true, 'message' => 'Question supprimée.'];
    }

    /** Crée ou modifie (answer_id > 0) la réponse du médecin connecté ; la question passe à « answered ». */
    public function saveAnswer(array $post, int $doctorId): array
    {
        $editId     = (int) ($post['answer_id'] ?? 0);
        $questionId = (int) ($post['question_id'] ?? 0);
        $body       = trim((string) ($post['answer_body'] ?? ''));

        if (mb_strlen($body) < 3) {
            return ['success' => false, 'errors' => ['answer_body' => 'Le commentaire doit contenir au moins 3 caractères.']];
        }
        if ($errors = self::checkFormat(['Réponse' => ['text', $body]])) {
            return ['success' => false, 'errors' => $errors];
        }
        if (mb_strlen($body) > 3000) {
            return ['success' => false, 'errors' => ['answer_body' => 'La réponse ne peut pas dépasser 3 000 caractères.']];
        }

        if ($editId > 0) {
            // Vérifie que la réponse appartient bien à ce médecin
            $existing = $this->fetchAnswer($editId);
            if ($existing === null || $existing->getDoctorId() !== $doctorId) {
                return ['success' => false, 'errors' => ['global' => 'Réponse introuvable ou modification non autorisée.']];
            }
            // Modifie sans toucher au statut : une réponse masquée reste masquée
            $this->db->prepare('UPDATE question_answers SET body = :body WHERE id = :id')
                ->execute([':body' => $body, ':id' => $editId]);
            return ['success' => true, 'message' => 'Réponse modifiée.'];
        }

        // Nouvelle réponse : la question doit être published ou answered (pas pending, pas closed)
        $qStmt = $this->db->prepare('SELECT status FROM questions WHERE id = :id');
        $qStmt->execute([':id' => $questionId]);
        $qRow = $qStmt->fetch(PDO::FETCH_ASSOC);
        if ($qRow === false) {
            return ['success' => false, 'errors' => ['global' => 'Question introuvable.']];
        }
        if (!in_array($qRow['status'], ['published', 'answered'], true)) {
            return ['success' => false, 'errors' => ['global' => 'Vous ne pouvez pas répondre à cette question.']];
        }

        $this->db->prepare(
            "INSERT INTO question_answers (question_id, doctor_id, body, status) VALUES (:qid, :did, :body, 'published')"
        )->execute([':qid' => $questionId, ':did' => $doctorId, ':body' => $body]);

        // La question passe à « answered »
        $this->db->prepare("UPDATE questions SET status = 'answered' WHERE id = :id")
            ->execute([':id' => $questionId]);

        $this->auth->logHistory($doctorId, 'ANSWER_CREATE', "Commentaire publié sur la question #{$questionId}");
        return ['success' => true, 'message' => 'Commentaire publié.'];
    }

    /** $doctorId = null : suppression par l'admin. */
    public function deleteAnswer(int $id, ?int $doctorId): array
    {
        $answer = $this->fetchAnswer($id);
        if ($answer === null) {
            return ['success' => false, 'errors' => ['global' => 'Réponse introuvable.']];
        }
        if ($doctorId !== null && $answer->getDoctorId() !== $doctorId) {
            return ['success' => false, 'errors' => ['global' => 'Suppression non autorisée.']];
        }
        $questionId = $answer->getQuestionId();
        $this->db->prepare('DELETE FROM question_answers WHERE id = :id')->execute([':id' => $id]);
        // Si c'était la dernière réponse publiée, la question repasse à « published »
        $this->syncQuestionStatus($questionId);
        return ['success' => true, 'message' => 'Réponse supprimée.'];
    }

    // -------------------------------------------------------------------------
    // BACK OFFICE
    // -------------------------------------------------------------------------

    /**
     * Tous les statuts, vrai nom (sans anonymisation).
     * @return QuestionModel[]
     */
    public function getAllQuestions(string $status, string $search): array
    {
        // Admin voit le vrai nom (pas de CASE WHEN is_anonymous)
        $sql = 'SELECT q.*, u.full_name AS author_name,
                (SELECT COUNT(*) FROM question_answers a WHERE a.question_id = q.id AND a.status = \'published\') AS answer_count
                FROM questions q JOIN users u ON u.id = q.user_id WHERE 1=1';
        $params = [];

        if ($status !== '' && array_key_exists($status, self::STATUSES)) {
            $sql .= ' AND q.status = :status';
            $params[':status'] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (q.title LIKE :srch OR q.body LIKE :srch2)';
            $params[':srch']  = '%' . $search . '%';
            $params[':srch2'] = '%' . $search . '%';
        }
        $sql .= ' ORDER BY q.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return array_map([QuestionModel::class, 'fromArray'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /**
     * Réponses publiées et masquées (back office).
     * @return QuestionAnswerModel[]
     */
    public function getAllAnswers(): array
    {
        $stmt = $this->db->query(
            'SELECT qa.*, u.full_name AS doctor_name, u.specialty AS doctor_specialty, q.title AS question_title
             FROM question_answers qa
             JOIN users u ON u.id = qa.doctor_id
             JOIN questions q ON q.id = qa.question_id
             ORDER BY qa.created_at DESC'
        );
        return array_map([QuestionAnswerModel::class, 'fromArray'], $stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    /** Crée ou modifie une question et choisit son statut. */
    public function saveQuestionByAdmin(array $post, int $adminId): array
    {
        $editId   = (int) ($post['question_id'] ?? 0);
        $specialty = trim((string) ($post['specialty'] ?? ''));
        $title     = trim((string) ($post['title'] ?? ''));
        $body      = trim((string) ($post['body'] ?? ''));
        $context   = trim((string) ($post['medical_context'] ?? ''));
        $isAnon    = !empty($post['is_anonymous']) ? 1 : 0;
        $status    = (string) ($post['status'] ?? 'pending');

        $errors = $this->validateQuestion($specialty, $title, $body, $context);
        if (!array_key_exists($status, self::STATUSES)) {
            $errors['status'] = 'Statut invalide.';
        }
        if (!empty($errors)) {
            return ['success' => false, 'errors' => $errors];
        }

        if ($editId > 0) {
            $this->db->prepare(
                'UPDATE questions SET specialty = :spec, title = :title, body = :body,
                 medical_context = :ctx, is_anonymous = :anon, status = :status WHERE id = :id'
            )->execute([':spec' => $specialty, ':title' => $title, ':body' => $body,
                        ':ctx' => $context, ':anon' => $isAnon, ':status' => $status, ':id' => $editId]);
            return ['success' => true, 'message' => "Question #{$editId} modifiée."];
        }

        // Création par l'admin : l'auteur est l'admin lui-même
        $this->db->prepare(
            'INSERT INTO questions (user_id, specialty, title, body, medical_context, is_anonymous, status)
             VALUES (:uid, :spec, :title, :body, :ctx, :anon, :status)'
        )->execute([':uid' => $adminId, ':spec' => $specialty, ':title' => $title,
                    ':body' => $body, ':ctx' => $context, ':anon' => $isAnon, ':status' => $status]);
        return ['success' => true, 'message' => 'Question créée.'];
    }

    /** Publier / clôturer / remettre en attente. */
    public function setQuestionStatus(int $id, string $status): array
    {
        if (!array_key_exists($status, self::STATUSES)) {
            return ['success' => false, 'errors' => ['global' => 'Statut invalide.']];
        }
        $stmt = $this->db->prepare('UPDATE questions SET status = :status WHERE id = :id');
        $stmt->execute([':status' => $status, ':id' => $id]);
        if ($stmt->rowCount() === 0) {
            return ['success' => false, 'errors' => ['global' => 'Question introuvable.']];
        }
        return ['success' => true, 'message' => 'Statut mis à jour.'];
    }

    /** Crée (doctor_id choisi) ou modifie une réponse et son statut published/hidden. */
    public function saveAnswerByAdmin(array $post): array
    {
        $editId     = (int) ($post['answer_id'] ?? 0);
        $questionId = (int) ($post['question_id'] ?? 0);
        $doctorId   = (int) ($post['doctor_id'] ?? 0);
        $body       = trim((string) ($post['answer_body'] ?? ''));
        $status     = (string) ($post['answer_status'] ?? 'published');

        if (mb_strlen($body) < 3) {
            return ['success' => false, 'errors' => ['answer_body' => 'Le commentaire doit contenir au moins 3 caractères.']];
        }
        if ($errors = self::checkFormat(['Réponse' => ['text', $body]])) {
            return ['success' => false, 'errors' => $errors];
        }
        if (mb_strlen($body) > 3000) {
            return ['success' => false, 'errors' => ['answer_body' => 'La réponse ne peut pas dépasser 3 000 caractères.']];
        }
        if (!in_array($status, ['published', 'hidden'], true)) {
            return ['success' => false, 'errors' => ['answer_status' => 'Statut invalide.']];
        }

        if ($editId > 0) {
            // Récupère la question_id avant la mise à jour (inchangée par l'UPDATE)
            $existing = $this->fetchAnswer($editId);
            if ($existing === null) {
                return ['success' => false, 'errors' => ['global' => 'Réponse introuvable.']];
            }
            $this->db->prepare('UPDATE question_answers SET body = :body, status = :status WHERE id = :id')
                ->execute([':body' => $body, ':status' => $status, ':id' => $editId]);
            // Si la réponse vient d'être masquée et était la dernière publiée, la question repasse à published
            $this->syncQuestionStatus($existing->getQuestionId());
            return ['success' => true, 'message' => 'Réponse modifiée.'];
        }

        // Création : vérifie que la question et le médecin existent
        if ($questionId <= 0) {
            return ['success' => false, 'errors' => ['question_id' => 'Question invalide.']];
        }
        $qStmt = $this->db->prepare('SELECT id FROM questions WHERE id = :id');
        $qStmt->execute([':id' => $questionId]);
        if ($qStmt->fetch() === false) {
            return ['success' => false, 'errors' => ['question_id' => 'Question introuvable.']];
        }
        if ($doctorId <= 0) {
            return ['success' => false, 'errors' => ['doctor_id' => 'Veuillez choisir un médecin.']];
        }
        $dStmt = $this->db->prepare("SELECT id FROM users WHERE id = :id AND role = 'doctor'");
        $dStmt->execute([':id' => $doctorId]);
        if ($dStmt->fetch() === false) {
            return ['success' => false, 'errors' => ['doctor_id' => 'Médecin introuvable.']];
        }

        $this->db->prepare(
            'INSERT INTO question_answers (question_id, doctor_id, body, status) VALUES (:qid, :did, :body, :status)'
        )->execute([':qid' => $questionId, ':did' => $doctorId, ':body' => $body, ':status' => $status]);

        // La question passe à « answered » si la réponse est publiée (et pas pending ou closed)
        if ($status === 'published') {
            $this->db->prepare(
                "UPDATE questions SET status = 'answered' WHERE id = :id AND status NOT IN ('pending','closed')"
            )->execute([':id' => $questionId]);
        }
        return ['success' => true, 'message' => 'Réponse ajoutée.'];
    }

    // -------------------------------------------------------------------------
    // PRIVÉ
    // -------------------------------------------------------------------------

    /**
     * Remet la question à « published » si elle n'a plus de réponse publiée.
     * Ne touche jamais pending ni closed (uniquement answered → published).
     */
    private function syncQuestionStatus(int $questionId): void
    {
        $stmt = $this->db->prepare(
            "SELECT q.status,
             (SELECT COUNT(*) FROM question_answers a WHERE a.question_id = q.id AND a.status = 'published') AS cnt
             FROM questions q WHERE q.id = :id"
        );
        $stmt->execute([':id' => $questionId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row !== false) {
            $cnt = (int) $row['cnt'];
            if ($row['status'] === 'answered' && $cnt === 0) {
                $this->db->prepare("UPDATE questions SET status = 'published' WHERE id = :id")
                    ->execute([':id' => $questionId]);
            } elseif ($row['status'] === 'published' && $cnt > 0) {
                $this->db->prepare("UPDATE questions SET status = 'answered' WHERE id = :id")
                    ->execute([':id' => $questionId]);
            }
        }
    }

    /** Charge une réponse par son identifiant (avec nom du médecin et titre de la question). */
    private function fetchAnswer(int $id): ?QuestionAnswerModel
    {
        $stmt = $this->db->prepare(
            'SELECT qa.*, u.full_name AS doctor_name, u.specialty AS doctor_specialty, q.title AS question_title
             FROM question_answers qa
             JOIN users u ON u.id = qa.doctor_id
             JOIN questions q ON q.id = qa.question_id
             WHERE qa.id = :id'
        );
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? QuestionAnswerModel::fromArray($row) : null;
    }

    /**
     * Valide les champs communs d'une question. Retourne un tableau d'erreurs indexées par nom de champ.
     * Liste des spécialités : miroir de FrontController::getMedSpecialtyCatalog (liste fixe).
     */
    private function validateQuestion(string $specialty, string $title, string $body, string $context): array
    {
        $validSpecs = [
            'Médecine Générale', 'Cardiologie', 'Dentiste', 'Dermatologie', 'Pédiatrie',
            'Ophtalmologie', 'ORL', 'Gynécologie', 'Orthopédie', 'Neurologie',
            'Pneumologie', 'Gastro-entérologie', 'Endocrinologie', 'Urologie',
            'Rhumatologie', 'Néphrologie', 'Psychiatrie', 'Psychothérapie',
            'Radiologie', 'Kinésithérapie', 'Nutrition', 'Chirurgie Générale',
            'Oncologie', 'Allergologie',
        ];
        $errors = [];
        if (!in_array($specialty, $validSpecs, true)) {
            $errors['specialty'] = 'Choisissez une spécialité valide.';
        }
        if (mb_strlen($title) < 5) {
            $errors['title'] = 'Le titre doit contenir au moins 5 caractères.';
        } elseif (mb_strlen($title) > 180) {
            $errors['title'] = 'Le titre ne peut pas dépasser 180 caractères.';
        }
        if (mb_strlen($body) < 20) {
            $errors['body'] = 'La question doit contenir au moins 20 caractères.';
        } elseif (mb_strlen($body) > 3000) {
            $errors['body'] = 'La question ne peut pas dépasser 3000 caractères.';
        }
        array_push($errors, ...self::checkFormat([
            'Titre' => ['text', $title],
            'Question' => ['text', $body, 3000],
            'Contexte médical' => ['text', $context],
        ]));
        if (mb_strlen($context) > 500) {
            $errors['medical_context'] = 'Le contexte médical ne peut pas dépasser 500 caractères.';
        }
        return $errors;
    }
}
