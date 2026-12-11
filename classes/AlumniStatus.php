<?php
/**
 * Entity Class: AlumniStatus (Alumni Status)
 * Proposal Section 6.2 (OOSAD), Section 7.3, FR-10
 */

declare(strict_types=1);

class AlumniStatus
{
    public const ALLOWED_CATEGORIES = [
        'Employed',
        'Unemployed',
        'Self-Employed',
        'Continuing Education',
        'Looking for Job Opportunities',
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findByAlumniId(int $alumniId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM alumni_statuses WHERE alumni_id = :alumni_id LIMIT 1'
        );
        $stmt->execute([':alumni_id' => $alumniId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function upsertStatus(int $alumniId, string $category, string $optionalDetails = ''): bool
    {
        if (!in_array($category, self::ALLOWED_CATEGORIES, true)) {
            throw new InvalidArgumentException('Invalid alumni status category.');
        }

        $sql = 'INSERT INTO alumni_statuses (alumni_id, status_category, optional_details, last_updated_date)
                VALUES (:alumni_id, :category, :details, CURRENT_TIMESTAMP)
                ON DUPLICATE KEY UPDATE
                    status_category = VALUES(status_category),
                    optional_details = VALUES(optional_details),
                    last_updated_date = CURRENT_TIMESTAMP';

        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([
            ':alumni_id' => $alumniId,
            ':category'  => $category,
            ':details'   => $optionalDetails !== '' ? $optionalDetails : null,
        ]);
    }

    public function getAllStatuses(?string $categoryFilter = null): array
    {
        $sql = 'SELECT ast.*, u.full_name, u.graduate_identifier, u.program_details, u.graduation_year, u.email
                FROM alumni_statuses ast
                INNER JOIN user_accounts u ON u.user_id = ast.alumni_id';
        $params = [];
        if ($categoryFilter !== null && in_array($categoryFilter, self::ALLOWED_CATEGORIES, true)) {
            $sql .= ' WHERE ast.status_category = :category';
            $params[':category'] = $categoryFilter;
        }
        $sql .= ' ORDER BY ast.last_updated_date DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function getCategoryCounts(): array
    {
        $stmt = $this->pdo->query(
            'SELECT status_category, COUNT(*) AS total
             FROM alumni_statuses
             GROUP BY status_category'
        );
        $counts = array_fill_keys(self::ALLOWED_CATEGORIES, 0);
        foreach ($stmt->fetchAll() as $row) {
            $counts[$row['status_category']] = (int)$row['total'];
        }
        return $counts;
    }
}
