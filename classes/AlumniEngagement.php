<?php
/**
 * Entity Class: AlumniEngagement (Alumni Engagement)
 * Proposal Section 6.2 (OOSAD), Section 7.3, FR-11, FR-12
 */

declare(strict_types=1);

class AlumniEngagement
{
    public const ALLOWED_CONTRIBUTIONS = [
        'Talks',
        'Experience Sharing',
        'Career Advice',
        'Workshops',
        'Mentorship',
        'Event Participation',
    ];

    public const ALLOWED_ACTIVITY_TYPES = [
        'University Event',
        'Academic Program',
        'Workshop',
        'Seminar',
        'Technology Event',
        'Motivational Talk',
        'Experience Sharing',
        'Career Advice',
        'Mentorship',
    ];

    public const ALLOWED_PARTICIPATION_STATUSES = [
        'Published Event',
        'Interested',
        'Approved',
        'Completed',
        'Cancelled',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function getPublishedEvents(): array
    {
        $stmt = $this->pdo->query(
            'SELECT * FROM alumni_engagements
             WHERE participation_status = "Published Event"
             ORDER BY created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function getByAlumniId(int $alumniId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM alumni_engagements
             WHERE alumni_id = :alumni_id
             ORDER BY created_at DESC'
        );
        $stmt->execute([':alumni_id' => $alumniId]);
        return $stmt->fetchAll();
    }

    public function getAllAlumniSubmissions(): array
    {
        $stmt = $this->pdo->query(
            'SELECT ae.*, u.full_name AS alumnus_name, u.graduate_identifier, u.email
             FROM alumni_engagements ae
             INNER JOIN user_accounts u ON u.user_id = ae.alumni_id
             WHERE ae.alumni_id IS NOT NULL
             ORDER BY ae.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function createPublishedEvent(
        string $activityType,
        string $details,
        string $contribution
    ): int {
        if (!in_array($contribution, self::ALLOWED_CONTRIBUTIONS, true)) {
            throw new InvalidArgumentException('Invalid contribution category.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO alumni_engagements (
                 alumni_id, activity_type, event_or_program_details, contribution, participation_status
             ) VALUES (
                 NULL, :activity_type, :details, :contribution, "Published Event"
             )'
        );
        $stmt->execute([
            ':activity_type' => $activityType,
            ':details'       => $details,
            ':contribution'  => $contribution,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function createAlumniEngagement(
        int $alumniId,
        string $activityType,
        string $details,
        string $contribution,
        string $status = 'Interested'
    ): int {
        if (!in_array($contribution, self::ALLOWED_CONTRIBUTIONS, true)) {
            throw new InvalidArgumentException('Invalid contribution category.');
        }
        if (!in_array($status, self::ALLOWED_PARTICIPATION_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid participation status.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO alumni_engagements (
                 alumni_id, activity_type, event_or_program_details, contribution, participation_status
             ) VALUES (
                 :alumni_id, :activity_type, :details, :contribution, :status
             )'
        );
        $stmt->execute([
            ':alumni_id'     => $alumniId,
            ':activity_type' => $activityType,
            ':details'       => $details,
            ':contribution'  => $contribution,
            ':status'        => $status,
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function updateParticipationStatus(int $engagementId, string $newStatus): bool
    {
        if (!in_array($newStatus, ['Interested', 'Approved', 'Completed', 'Cancelled'], true)) {
            throw new InvalidArgumentException('Invalid participation status transition.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE alumni_engagements
             SET participation_status = :status
             WHERE engagement_id = :id AND alumni_id IS NOT NULL'
        );
        return $stmt->execute([
            ':status' => $newStatus,
            ':id'     => $engagementId,
        ]);
    }

    public function findPublishedEventById(int $engagementId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM alumni_engagements
             WHERE engagement_id = :id AND participation_status = "Published Event"
             LIMIT 1'
        );
        $stmt->execute([':id' => $engagementId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }
}
