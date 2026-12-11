<?php
/**
 * Activity Recording Helper
 * Proposal Section 7.7:
 * "important actions such as request review, status changes, and document release will be recorded."
 * Uses the Staff Decision and Document Release Record entities (Section 7.3).
 */

declare(strict_types=1);

/**
 * Record an authorized registrar staff review decision or status change action.
 */
function recordStaffDecision(PDO $pdo, int $staffId, int $requestId, string $decisionAction): bool
{
    $sql = 'INSERT INTO staff_decisions (staff_id, decision_action, related_request_id)
            VALUES (:staff_id, :decision_action, :request_id)';
    $stmt = $pdo->prepare($sql);
    return $stmt->execute([
        ':staff_id'        => $staffId,
        ':decision_action' => $decisionAction,
        ':request_id'      => $requestId,
    ]);
}

/**
 * Fetch the decision/review history for a given document request.
 */
function getRequestDecisionHistory(PDO $pdo, int $requestId): array
{
    $sql = 'SELECT sd.staff_id, sd.decision_action, sd.decision_date, ua.full_name AS staff_name
            FROM staff_decisions sd
            INNER JOIN user_accounts ua ON ua.user_id = sd.staff_id
            WHERE sd.related_request_id = :request_id
            ORDER BY sd.decision_date DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute([':request_id' => $requestId]);
    return $stmt->fetchAll();
}
