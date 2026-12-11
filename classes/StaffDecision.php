<?php
/**
 * Entity Class: StaffDecision (Staff Decision)
 * Proposal Section 6.2 (OOSAD), Section 7.3, FR-07, Section 7.7
 */

declare(strict_types=1);

class StaffDecision
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function record(int $staffId, int $requestId, string $decisionAction): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO staff_decisions (staff_id, decision_action, related_request_id)
             VALUES (:staff_id, :decision_action, :request_id)'
        );
        return $stmt->execute([
            ':staff_id'        => $staffId,
            ':decision_action' => $decisionAction,
            ':request_id'      => $requestId,
        ]);
    }

    public function getByRequestId(int $requestId): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT sd.staff_id, sd.decision_action, sd.decision_date, sd.related_request_id,
                    u.full_name AS staff_name
             FROM staff_decisions sd
             INNER JOIN user_accounts u ON u.user_id = sd.staff_id
             WHERE sd.related_request_id = :request_id
             ORDER BY sd.decision_date DESC'
        );
        $stmt->execute([':request_id' => $requestId]);
        return $stmt->fetchAll();
    }

    public function getRecentDecisions(int $limit = 30): array
    {
        $stmt = $this->pdo->prepare(
            'SELECT sd.staff_id, sd.decision_action, sd.decision_date, sd.related_request_id,
                    u.full_name AS staff_name, dr.requested_document_type
             FROM staff_decisions sd
             INNER JOIN user_accounts u ON u.user_id = sd.staff_id
             INNER JOIN document_requests dr ON dr.request_id = sd.related_request_id
             ORDER BY sd.decision_date DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
