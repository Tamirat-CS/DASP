<?php
/**
 * Entity Class: DocumentRelease (Document Release Record)
 * Proposal Section 6.2 (OOSAD), Section 7.3, FR-09
 */

declare(strict_types=1);

class DocumentRelease
{
    public const ALLOWED_RELEASE_STATUSES = [
        'Ready for Collection',
        'Collected / Released',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByRequestId(int $requestId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT drr.*, u.full_name AS authorized_staff_name
             FROM document_release_records drr
             INNER JOIN user_accounts u ON u.user_id = drr.authorized_staff_id
             WHERE drr.request_id = :request_id
             LIMIT 1'
        );
        $stmt->execute([':request_id' => $requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function upsertRelease(
        int $requestId,
        string $releaseStatus,
        int $staffId,
        string $notes = ''
    ): bool {
        if (!in_array($releaseStatus, self::ALLOWED_RELEASE_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid release status.');
        }

        $sql = 'INSERT INTO document_release_records (
                    request_id, release_status, release_date, authorized_staff_id, release_notes
                ) VALUES (
                    :request_id, :release_status, CURRENT_TIMESTAMP, :staff_id, :notes
                )
                ON DUPLICATE KEY UPDATE
                    release_status = VALUES(release_status),
                    release_date = CURRENT_TIMESTAMP,
                    authorized_staff_id = VALUES(authorized_staff_id),
                    release_notes = VALUES(release_notes)';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':request_id'     => $requestId,
            ':release_status' => $releaseStatus,
            ':staff_id'       => $staffId,
            ':notes'          => $notes !== '' ? $notes : null,
        ]);
    }

    public function getAllReleases(): array
    {
        $stmt = $this->pdo->query(
            'SELECT drr.*, dr.requested_document_type, dr.current_status,
                    al.full_name AS alumnus_name, al.graduate_identifier,
                    st.full_name AS authorized_staff_name
             FROM document_release_records drr
             INNER JOIN document_requests dr ON dr.request_id = drr.request_id
             INNER JOIN user_accounts al ON al.user_id = dr.alumni_id
             INNER JOIN user_accounts st ON st.user_id = drr.authorized_staff_id
             ORDER BY drr.release_date DESC'
        );
        return $stmt->fetchAll();
    }
}
