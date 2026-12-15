<?php

declare(strict_types=1);

/**
 * ReviewModel — Entité « Avis patient » (table reviews)
 */
class ReviewModel
{
    public function __construct(
        private int $id = 0,
        private int $appointmentId = 0,
        private int $rating = 0,
        private string $comment = '',
        private string $status = '',
        private string $createdAt = '',
        // Colonnes lues par jointure (JOIN)
        private string $patientName = '',
        private int $doctorId = 0,
        private string $doctorName = '',
        private string $appointmentDate = '',
    ) {
    }

    public function getId(): int { return $this->id; }
    public function setId(int $id): void { $this->id = $id; }

    public function getAppointmentId(): int { return $this->appointmentId; }
    public function setAppointmentId(int $appointmentId): void { $this->appointmentId = $appointmentId; }

    public function getRating(): int { return $this->rating; }
    public function setRating(int $rating): void { $this->rating = $rating; }

    public function getComment(): string { return $this->comment; }
    public function setComment(string $comment): void { $this->comment = $comment; }

    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }

    public function getCreatedAt(): string { return $this->createdAt; }
    public function setCreatedAt(string $createdAt): void { $this->createdAt = $createdAt; }

    public function getPatientName(): string { return $this->patientName; }
    public function setPatientName(string $patientName): void { $this->patientName = $patientName; }

    public function getDoctorId(): int { return $this->doctorId; }
    public function setDoctorId(int $doctorId): void { $this->doctorId = $doctorId; }

    public function getDoctorName(): string { return $this->doctorName; }
    public function setDoctorName(string $doctorName): void { $this->doctorName = $doctorName; }

    public function getAppointmentDate(): string { return $this->appointmentDate; }
    public function setAppointmentDate(string $appointmentDate): void { $this->appointmentDate = $appointmentDate; }

    public static function fromArray(array $row): self
    {
        return new self(
            id: (int) ($row['id'] ?? 0),
            appointmentId: (int) ($row['appointment_id'] ?? 0),
            rating: (int) ($row['rating'] ?? 0),
            comment: (string) ($row['comment'] ?? ''),
            status: (string) ($row['status'] ?? ''),
            createdAt: (string) ($row['created_at'] ?? ''),
            patientName: (string) ($row['patient_name'] ?? ''),
            doctorId: (int) ($row['doctor_id'] ?? 0),
            doctorName: (string) ($row['doctor_name'] ?? ''),
            appointmentDate: (string) ($row['appointment_date'] ?? ''),
        );
    }
}
