<?php

declare(strict_types=1);

/**
 * QuestionAnswerModel — Entité « Réponse d'un médecin » (table question_answers)
 */
class QuestionAnswerModel
{
    public function __construct(
        private int $id = 0,
        private int $questionId = 0,
        private int $doctorId = 0,
        private string $body = '',
        private string $status = '',
        private string $createdAt = '',
        // Colonnes lues par jointure (JOIN)
        private string $doctorName = '',
        private string $doctorSpecialty = '',
        private string $questionTitle = '',
        private string $authorRole = 'doctor',
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getQuestionId(): int { return $this->questionId; }
    public function setQuestionId(int $questionId): void { $this->questionId = $questionId; }

    public function getDoctorId(): int { return $this->doctorId; }
    public function setDoctorId(int $doctorId): void { $this->doctorId = $doctorId; }

    public function getBody(): string { return $this->body; }
    public function setBody(string $body): void { $this->body = $body; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getDoctorName(): string { return $this->doctorName; }
    public function setDoctorName(string $doctorName): void { $this->doctorName = $doctorName; }

    public function getDoctorSpecialty(): string { return $this->doctorSpecialty; }
    public function setDoctorSpecialty(string $doctorSpecialty): void { $this->doctorSpecialty = $doctorSpecialty; }

    public function getQuestionTitle(): string { return $this->questionTitle; }
    public function setQuestionTitle(string $questionTitle): void { $this->questionTitle = $questionTitle; }

    public function getAuthorRole(): string { return $this->authorRole; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            questionId: (int) ($row['question_id'] ?? 0),
            doctorId: (int) ($row['doctor_id'] ?? 0),
            body: (string) ($row['body'] ?? ''),
            status: (string) ($row['status'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
            doctorName: (string) ($row['doctor_name'] ?? ''),
            doctorSpecialty: (string) ($row['doctor_specialty'] ?? ''),
            questionTitle: (string) ($row['question_title'] ?? ''),
            authorRole: (string) ($row['doctor_role'] ?? 'doctor'),
        );
    }
}
