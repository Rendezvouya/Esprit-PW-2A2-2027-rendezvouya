<?php

declare(strict_types=1);

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/QuestionModel.php';
require_once __DIR__ . '/../models/QuestionAnswerModel.php';
require_once __DIR__ . '/Controller.php';
require_once __DIR__ . '/AuthController.php';

/**
 * QuestionController — Questions médicales : questions JOIN question_answers JOIN users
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

    /** Liste publique (published, answered, closed). $state : '' | 'open' (sans réponse) | 'answered'. Si $authorId > 0 : toutes les questions de cet auteur. @return QuestionModel[] */
    public function searchQuestions(string $specialty, string $search, string $state, int $authorId = 0): array
    {
        return [];
    }

    /** Une question en attente est visible seulement par son auteur et par l'admin. */
    public function findVisibleQuestion(int $id, int $viewerId, bool $isAdmin): ?QuestionModel
    {
        return null;
    }

    /** Question de cet auteur, encore sans réponse (pending ou published). */
    public function findEditableQuestion(int $id, int $userId): ?QuestionModel
    {
        return null;
    }

    /** Réponses publiées d'une question. @return QuestionAnswerModel[] */
    public function getAnswers(int $questionId): array
    {
        return [];
    }

    /** Crée ou modifie (question_id > 0) la question de l'auteur ; elle repasse en attente de validation. */
    public function saveQuestion(array $post, int $userId): array
    {
        return [];
    }

    /** $userId = null : suppression par l'admin. */
    public function deleteQuestion(int $id, ?int $userId): array
    {
        return [];
    }

    /** Crée ou modifie (answer_id > 0) la réponse du médecin connecté ; la question devient « answered ». */
    public function saveAnswer(array $post, int $doctorId): array
    {
        return [];
    }

    /** $doctorId = null : suppression par l'admin. */
    public function deleteAnswer(int $id, ?int $doctorId): array
    {
        return [];
    }

    /** Back Office : tous les statuts. @return QuestionModel[] */
    public function getAllQuestions(string $status, string $search): array
    {
        return [];
    }

    /** Back Office : réponses publiées et masquées. @return QuestionAnswerModel[] */
    public function getAllAnswers(): array
    {
        return [];
    }

    /** Crée ou modifie une question et choisit son statut. */
    public function saveQuestionByAdmin(array $post, int $adminId): array
    {
        return [];
    }

    /** Publier / clôturer / remettre en attente. */
    public function setQuestionStatus(int $id, string $status): array
    {
        return [];
    }

    /** Crée (doctor_id choisi) ou modifie une réponse et son statut published/hidden. */
    public function saveAnswerByAdmin(array $post): array
    {
        return [];
    }
}
