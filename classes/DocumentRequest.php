<?php
/**
 * Entity Class: DocumentRequest (Document Request)
 * Proposal Section 6.2 (OOSAD), Section 7.3, FR-03, FR-04, FR-08
 */

declare(strict_types=1);

class DocumentRequest
{
    public const ALLOWED_TYPES = [
        'Original Degree Document',
        'Official Transcript',
    ];

    public const ALLOWED_STATUSES = [
        'Pending',
        'Under Review',
        'Approved',
        'Rejected',
        'Ready for Collection',
        'Released',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function create(int $alumniId, string $documentType, string $notes = ''): int
    {
        if (!in_array($documentType, self::ALLOWED_TYPES, true)) {
            throw new InvalidArgumentException('Invalid document type requested.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO document_requests (alumni_id, requested_document_type, current_status, request_notes)
             VALUES (:alumni_id, :doc_type, "Pending", :notes)'
        );
        $stmt->execute([
            ':alumni_id' => $alumniId,
            ':doc_type'  => $documentType,
            ':notes'     => $notes !== '' ? $notes : null,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    /**
     * Fetch requests belonging ONLY to a specific alumnus (Privacy: Sec. 7.6, FR-08).
     */
    public function getByAlumniId(int $alumniId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT dr.*,
                    cp.review_result AS proof_review_result,
                    cp.submission_date AS proof_submitted_at,
                    drr.release_status,
                    drr.release_date
             FROM document_requests dr
             LEFT JOIN clearance_proofs cp ON cp.request_id = dr.request_id
             LEFT JOIN document_release_records drr ON drr.request_id = dr.request_id
             WHERE dr.alumni_id = :alumni_id
             ORDER BY dr.submission_date DESC'
        );
        $stmt->execute([':alumni_id' => $alumniId]);
        return $stmt->fetchAll();
    }

    public function findByIdForAlumni(int $requestId, int $alumniId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT dr.*, cp.proof_category, cp.reference_number, cp.proof_description,
                    cp.file_reference, cp.original_filename, cp.file_hash, cp.ai_analysis_report,
                    cp.review_result, drr.release_status, drr.release_date
             FROM document_requests dr
             LEFT JOIN clearance_proofs cp ON cp.request_id = dr.request_id
             LEFT JOIN document_release_records drr ON drr.request_id = dr.request_id
             WHERE dr.request_id = :request_id AND dr.alumni_id = :alumni_id
             LIMIT 1'
        );
        $stmt->execute([
            ':request_id' => $requestId,
            ':alumni_id'  => $alumniId,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $requestId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT dr.*, u.full_name, u.graduate_identifier, u.email, u.approved_graduate_id, u.account_status
             FROM document_requests dr
             INNER JOIN user_accounts u ON u.user_id = dr.alumni_id
             WHERE dr.request_id = :request_id
             LIMIT 1'
        );
        $stmt->execute([':request_id' => $requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAllRequests(?string $statusFilter = null): array
    {
        $sql = 'SELECT dr.*, u.full_name, u.graduate_identifier, u.account_status,
                       cp.review_result AS proof_review_result,
                       drr.release_status
                FROM document_requests dr
                INNER JOIN user_accounts u ON u.user_id = dr.alumni_id
                LEFT JOIN clearance_proofs cp ON cp.request_id = dr.request_id
                LEFT JOIN document_release_records drr ON drr.request_id = dr.request_id';
        $params = [];
        if ($statusFilter !== null && in_array($statusFilter, self::ALLOWED_STATUSES, true)) {
            $sql .= ' WHERE dr.current_status = :status';
            $params[':status'] = $statusFilter;
        }
        $sql .= ' ORDER BY dr.submission_date DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $requestId, string $newStatus): bool
    {
        if (!in_array($newStatus, self::ALLOWED_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid request status.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE document_requests SET current_status = :status WHERE request_id = :request_id'
        );
        return $stmt->execute([
            ':status'     => $newStatus,
            ':request_id' => $requestId,
        ]);
    }
}
