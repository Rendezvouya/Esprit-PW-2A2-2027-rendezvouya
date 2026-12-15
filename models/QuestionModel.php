<?php

declare(strict_types=1);

/**
 * QuestionModel — Entité « Question médicale » (table questions)
 */
class QuestionModel
{
    public function __construct(
        private int $id = 0,
        private int $userId = 0,
        private string $specialty = '',
        private string $title = '',
        private string $body = '',
        private string $medicalContext = '',
        private bool $isAnonymous = false,
        private string $status = '',
        private string $createdAt = '',
        // Colonnes lues par jointure (JOIN)
        private string $authorName = '',
        private int $answerCount = 0,
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getUserId(): int { return $this->userId; }
    public function setUserId(int $userId): void { $this->userId = $userId; }

    public function getSpecialty(): string { return $this->specialty; }
    public function setSpecialty(string $specialty): void { $this->specialty = $specialty; }

    public function getTitle(): string { return $this->title; }
    public function setTitle(string $title): void { $this->title = $title; }

    public function getBody(): string { return $this->body; }
    public function setBody(string $body): void { $this->body = $body; }

    public function getMedicalContext(): string { return $this->medicalContext; }
    public function setMedicalContext(string $medicalContext): void { $this->medicalContext = $medicalContext; }

    public function isAnonymous(): bool { return $this->isAnonymous; }
    public function setAnonymous(bool $isAnonymous): void { $this->isAnonymous = $isAnonymous; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getAuthorName(): string { return $this->authorName; }
    public function setAuthorName(string $authorName): void { $this->authorName = $authorName; }

    public function getAnswerCount(): int { return $this->answerCount; }
    public function setAnswerCount(int $answerCount): void { $this->answerCount = $answerCount; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            userId: (int) ($row['user_id'] ?? 0),
            specialty: (string) ($row['specialty'] ?? ''),
            title: (string) ($row['title'] ?? ''),
            body: (string) ($row['body'] ?? ''),
            medicalContext: (string) ($row['medical_context'] ?? ''),
            isAnonymous: (bool) ($row['is_anonymous'] ?? false),
            status: (string) ($row['status'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
            authorName: (string) ($row['author_name'] ?? ''),
            answerCount: (int) ($row['answer_count'] ?? 0),
        );
    }
}
