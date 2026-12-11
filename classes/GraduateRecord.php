<?php
/**
 * Entity Class: GraduateRecord (Approved Graduate Record Reference)
 * Proposal Section 6.2 (OOSAD) & Section 7.3
 */

declare(strict_types=1);

class GraduateRecord
{
    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    /**
     * Attempt automatic check of alumni details against approved graduate records.
     * Ensures an approved graduate record is not already claimed by another user (0..1 to 0..1).
     */
    public function findMatchingUnclaimedRecord(string $graduateIdentifier, string $fullName, ?int $graduationYear): ?array
    {
        if ($graduateIdentifier === '') {
            return null;
        }

        $sql = 'SELECT agr.*
                FROM approved_graduate_records agr
                LEFT JOIN user_accounts ua
                  ON ua.approved_graduate_id = agr.approved_graduate_id
                WHERE UPPER(TRIM(agr.approved_graduate_id)) = UPPER(TRIM(:grad_id))
                  AND LOWER(TRIM(agr.full_name)) = LOWER(TRIM(:full_name))
                  AND ua.user_id IS NULL';

        $params = [
            ':grad_id'   => $graduateIdentifier,
            ':full_name' => $fullName,
        ];

        if ($graduationYear !== null) {
            $sql .= ' AND agr.graduation_year = :grad_year';
            $params[':grad_year'] = $graduationYear;
        }

        $sql .= ' LIMIT 1';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(string $approvedGraduateId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT agr.*, ua.user_id AS linked_user_id, ua.username AS linked_username
             FROM approved_graduate_records agr
             LEFT JOIN user_accounts ua
               ON ua.approved_graduate_id = agr.approved_graduate_id
             WHERE agr.approved_graduate_id = :id
             LIMIT 1'
        );
        $stmt->execute([':id' => $approvedGraduateId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAllRecords(): array
    {
        $stmt = $this->pdo->query(
            'SELECT agr.*, ua.user_id AS linked_user_id, ua.full_name AS linked_account_name
             FROM approved_graduate_records agr
             LEFT JOIN user_accounts ua
               ON ua.approved_graduate_id = agr.approved_graduate_id
             ORDER BY agr.graduation_year DESC, agr.full_name ASC'
        );
        return $stmt->fetchAll();
    }

    public function getUnclaimedRecords(): array
    {
        $stmt = $this->pdo->query(
            'SELECT agr.*
             FROM approved_graduate_records agr
             LEFT JOIN user_accounts ua
               ON ua.approved_graduate_id = agr.approved_graduate_id
             WHERE ua.user_id IS NULL
             ORDER BY agr.graduation_year DESC, agr.full_name ASC'
        );
        return $stmt->fetchAll();
    }
}
