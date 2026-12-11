<?php
/**
 * Entity Class: ClearanceProof (Clearance Proof)
 * Proposal Section 6.2 (OOSAD), Section 7.3, FR-05, FR-06, Section 7.6
 */

declare(strict_types=1);

class ClearanceProof
{
    public const ALLOWED_REVIEW_RESULTS = [
        'Pending Review',
        'Verified',
        'Needs Resubmission',
        'Rejected',
    ];

    public const ALLOWED_MIME_TYPES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
    ];

    public const MAX_FILE_BYTES = 5 * 1024 * 1024; // 5 MB

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByRequestId(int $requestId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT cp.*, u.full_name AS reviewing_staff_name
             FROM clearance_proofs cp
             LEFT JOIN user_accounts u ON u.user_id = cp.reviewing_staff_id
             WHERE cp.request_id = :request_id
             LIMIT 1'
        );
        $stmt->execute([':request_id' => $requestId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    /**
     * Insert or update clearance proof submitted by an alumnus for their request.
     * Resets review_result to 'Pending Review' on submission/resubmission.
     */
    public function submitProof(
        int $requestId,
        string $proofDescription,
        ?string $fileReference,
        ?string $originalFilename,
        ?string $proofCategory    = 'Combined Clearance & Cost-Sharing Proof',
        ?string $referenceNumber  = null,
        ?string $fileHash         = null,
        ?string $aiAnalysisReport = null
    ): bool {
        $existing = $this->findByRequestId($requestId);
        $defaultCategory = 'Combined Clearance & Cost-Sharing Proof';

        if ($existing) {
            $finalFileRef  = $fileReference    ?? $existing['file_reference'];
            $finalOrigName = $originalFilename ?? $existing['original_filename'];
            $finalHash     = $fileHash         ?? $existing['file_hash'];
            $finalAI       = $aiAnalysisReport ?? $existing['ai_analysis_report'];
            $finalCat      = ($proofCategory !== null && $proofCategory !== '')
                ? $proofCategory
                : ($existing['proof_category'] ?: $defaultCategory);
            $finalRef      = $referenceNumber  ?? $existing['reference_number'];

            $stmt = $this->pdo->prepare(
                'UPDATE clearance_proofs
                 SET proof_description  = :description,
                     proof_category     = :category,
                     reference_number   = :ref_number,
                     file_reference     = :file_ref,
                     original_filename  = :orig_name,
                     file_hash          = :file_hash,
                     ai_analysis_report = :ai_report,
                     submission_date    = CURRENT_TIMESTAMP,
                     review_result      = "Pending Review",
                     reviewing_staff_id = NULL,
                     reviewed_at        = NULL
                 WHERE request_id = :request_id'
            );
            return $stmt->execute([
                ':description' => $proofDescription,
                ':category'    => $finalCat,
                ':ref_number'  => $finalRef,
                ':file_ref'    => $finalFileRef,
                ':orig_name'   => $finalOrigName,
                ':file_hash'   => $finalHash,
                ':ai_report'   => $finalAI,
                ':request_id'  => $requestId,
            ]);
        }

        $finalCat = ($proofCategory !== null && $proofCategory !== '') ? $proofCategory : $defaultCategory;

        $stmt = $this->pdo->prepare(
            'INSERT INTO clearance_proofs (
                 request_id, proof_description, proof_category, reference_number,
                 file_reference, original_filename, file_hash, ai_analysis_report, review_result
             ) VALUES (
                 :request_id, :description, :category, :ref_number,
                 :file_ref, :orig_name, :file_hash, :ai_report, "Pending Review"
             )'
        );
        return $stmt->execute([
            ':request_id'  => $requestId,
            ':description' => $proofDescription,
            ':category'    => $finalCat,
            ':ref_number'  => $referenceNumber,
            ':file_ref'    => $fileReference,
            ':orig_name'   => $originalFilename,
            ':file_hash'   => $fileHash,
            ':ai_report'   => $aiAnalysisReport,
        ]);
    }

    /**
     * Record authorized registrar staff review result on a submitted clearance proof.
     */
    public function recordReview(int $requestId, string $reviewResult, int $staffId): bool
    {
        if (!in_array($reviewResult, self::ALLOWED_REVIEW_RESULTS, true)) {
            throw new InvalidArgumentException('Invalid clearance proof review result.');
        }

        $stmt = $this->pdo->prepare(
            'UPDATE clearance_proofs
             SET review_result = :result,
                 reviewing_staff_id = :staff_id,
                 reviewed_at = CURRENT_TIMESTAMP
             WHERE request_id = :request_id'
        );
        return $stmt->execute([
            ':result'     => $reviewResult,
            ':staff_id'   => $staffId,
            ':request_id' => $requestId,
        ]);
    }

    public function getAllWithRequestDetails(): array
    {
        $stmt = $this->pdo->query(
            'SELECT cp.*, dr.requested_document_type, dr.current_status, dr.alumni_id,
                    u.full_name AS alumnus_name, u.graduate_identifier,
                    rs.full_name AS reviewing_staff_name
             FROM clearance_proofs cp
             INNER JOIN document_requests dr ON dr.request_id = cp.request_id
             INNER JOIN user_accounts u ON u.user_id = dr.alumni_id
             LEFT JOIN user_accounts rs ON rs.user_id = cp.reviewing_staff_id
             ORDER BY cp.review_result = "Pending Review" DESC, cp.submission_date DESC'
        );
        return $stmt->fetchAll();
    }
}
