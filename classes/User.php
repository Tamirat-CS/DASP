<?php
/**
 * Entity Class: User (Alumni / User Account)
 * Proposal Section 6.2 (OOSAD) & Section 7.3
 */

declare(strict_types=1);

class User
{
    public const ALLOWED_GENDERS = ['Male', 'Female', 'Other'];
    public const ALLOWED_STUDY_MODES = ['Regular', 'Distance', 'Other'];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function findById(int $userId): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT u.*, agr.program_name AS matched_program, agr.study_mode AS matched_study_mode,
                    agr.department AS matched_department, agr.graduation_year AS matched_year,
                    agr.cgpa AS matched_cgpa, agr.gcr_reference, agr.record_source
             FROM user_accounts u
             LEFT JOIN approved_graduate_records agr
               ON agr.approved_graduate_id = u.approved_graduate_id
             WHERE u.user_id = :user_id
             LIMIT 1'
        );
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByLoginIdentifier(string $identifier): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT * FROM user_accounts WHERE username = :username OR email = :email LIMIT 1'
        );
        $stmt->execute([
            ':username' => $identifier,
            ':email'    => $identifier,
        ]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function existsByUsernameOrEmail(string $username, string $email): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM user_accounts WHERE username = :username OR email = :email'
        );
        $stmt->execute([
            ':username' => $username,
            ':email'    => $email,
        ]);
        return (int)$stmt->fetchColumn() > 0;
    }

    public function existsByNationalId(string $nationalId): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM user_accounts WHERE national_id_number = :nid'
        );
        $stmt->execute([':nid' => $nationalId]);
        return (int)$stmt->fetchColumn() > 0;
    }

    /**
     * Register a new alumnus account with complete profile/identity details
     * and link to an approved graduate record if matched.
     */
    public function registerAlumnus(array $data, ?string $matchedApprovedGraduateId): int
    {
        $accountStatus = $matchedApprovedGraduateId !== null ? 'Matched' : 'Unmatched';

        $sql = 'INSERT INTO user_accounts (
                    full_name, gender, nationality, national_id_number, national_id_pdf, nid_file_hash,
                    photo_reference, photo_file_hash,
                    graduate_identifier, department, program_details, study_mode, graduation_year, cgpa,
                    phone, email, contact_address, has_disability, disability_description,
                    ai_verification_report,
                    username, password_hash, role, account_status, approved_graduate_id
                ) VALUES (
                    :full_name, :gender, :nationality, :national_id_number, :national_id_pdf, :nid_file_hash,
                    :photo_reference, :photo_file_hash,
                    :graduate_identifier, :department, :program_details, :study_mode, :graduation_year, :cgpa,
                    :phone, :email, :contact_address, :has_disability, :disability_description,
                    :ai_verification_report,
                    :username, :password_hash, "Alumnus", :account_status, :approved_graduate_id
                )';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([
            ':full_name'              => $data['full_name'],
            ':gender'                 => ($data['gender'] ?? '') !== '' ? $data['gender'] : null,
            ':nationality'            => ($data['nationality'] ?? '') !== '' ? $data['nationality'] : 'Ethiopian',
            ':national_id_number'     => ($data['national_id_number'] ?? '') !== '' ? $data['national_id_number'] : null,
            ':national_id_pdf'        => $data['national_id_pdf'] ?? null,
            ':nid_file_hash'          => $data['nid_file_hash'] ?? null,
            ':photo_reference'        => $data['photo_reference'] ?? null,
            ':photo_file_hash'        => $data['photo_file_hash'] ?? null,
            ':graduate_identifier'    => ($data['graduate_identifier'] ?? '') !== '' ? $data['graduate_identifier'] : null,
            ':department'             => ($data['department'] ?? '') !== '' ? $data['department'] : null,
            ':program_details'        => ($data['program_details'] ?? '') !== '' ? $data['program_details'] : null,
            ':study_mode'             => ($data['study_mode'] ?? '') !== '' ? $data['study_mode'] : 'Regular',
            ':graduation_year'        => ($data['graduation_year'] ?? '') !== '' ? (int)$data['graduation_year'] : null,
            ':cgpa'                   => isset($data['cgpa']) && $data['cgpa'] !== '' ? number_format((float)$data['cgpa'], 2, '.', '') : null,
            ':phone'                  => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            ':email'                  => $data['email'],
            ':contact_address'        => ($data['contact_address'] ?? '') !== '' ? $data['contact_address'] : null,
            ':has_disability'         => ($data['has_disability'] ?? 'No') === 'Yes' ? 'Yes' : 'No',
            ':disability_description' => (($data['has_disability'] ?? 'No') === 'Yes' && ($data['disability_description'] ?? '') !== '')
                ? $data['disability_description']
                : null,
            ':ai_verification_report' => $data['ai_verification_report'] ?? null,
            ':username'               => $data['username'],
            ':password_hash'          => password_hash($data['password'], PASSWORD_DEFAULT),
            ':account_status'         => $accountStatus,
            ':approved_graduate_id'   => $matchedApprovedGraduateId,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function getUnmatchedAlumni(): array
    {
        $stmt = $this->pdo->query(
            'SELECT user_id, full_name, graduate_identifier, department, program_details, study_mode,
                    graduation_year, cgpa, national_id_number, email, phone, nationality,
                    has_disability, account_status, created_at
             FROM user_accounts
             WHERE role = "Alumnus" AND account_status = "Unmatched"
             ORDER BY created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function getAllAlumniWithRecords(): array
    {
        $stmt = $this->pdo->query(
            'SELECT u.user_id, u.full_name, u.gender, u.nationality, u.national_id_number,
                    u.national_id_pdf, u.photo_reference, u.graduate_identifier, u.department,
                    u.program_details, u.study_mode, u.graduation_year, u.cgpa,
                    u.email, u.phone, u.contact_address, u.has_disability, u.disability_description,
                    u.ai_verification_report, u.account_status, u.approved_graduate_id, u.created_at,
                    agr.gcr_reference, agr.record_source, agr.cgpa AS official_cgpa
             FROM user_accounts u
             LEFT JOIN approved_graduate_records agr
               ON agr.approved_graduate_id = u.approved_graduate_id
             WHERE u.role = "Alumnus"
             ORDER BY u.account_status = "Unmatched" DESC, u.created_at DESC'
        );
        return $stmt->fetchAll();
    }

    /**
     * Link an alumnus account to an approved graduate record (staff verification).
     */
    public function linkToApprovedRecord(int $userId, string $approvedGraduateId): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE user_accounts
             SET approved_graduate_id = :agr_id,
                 account_status = "Matched"
             WHERE user_id = :user_id AND role = "Alumnus"'
        );
        return $stmt->execute([
            ':agr_id'  => $approvedGraduateId,
            ':user_id' => $userId,
        ]);
    }

    public function updateAccountStatus(int $userId, string $status): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE user_accounts SET account_status = :status WHERE user_id = :user_id'
        );
        return $stmt->execute([
            ':status'  => $status,
            ':user_id' => $userId,
        ]);
    }

    public function getAllUsers(): array
    {
        $stmt = $this->pdo->query(
            'SELECT user_id, full_name, username, email, role, account_status, approved_graduate_id, created_at
             FROM user_accounts
             ORDER BY FIELD(role, "System Administrator", "Authorized Registrar Staff", "Alumnus"), created_at DESC'
        );
        return $stmt->fetchAll();
    }

    public function createStaffOrAdmin(array $data): int
    {
        if (!in_array($data['role'], ['Authorized Registrar Staff', 'System Administrator'], true)) {
            throw new InvalidArgumentException('Admin may only provision technical/staff accounts here.');
        }

        $stmt = $this->pdo->prepare(
            'INSERT INTO user_accounts (
                 full_name, department, program_details, phone, email, contact_address,
                 username, password_hash, role, account_status
             ) VALUES (
                 :full_name, :department, :program_details, :phone, :email, :contact_address,
                 :username, :password_hash, :role, "Active"
             )'
        );
        $stmt->execute([
            ':full_name'       => $data['full_name'],
            ':department'      => ($data['department_or_office'] ?? '') !== '' ? $data['department_or_office'] : null,
            ':program_details' => ($data['department_or_office'] ?? '') !== '' ? $data['department_or_office'] : null,
            ':phone'           => ($data['phone'] ?? '') !== '' ? $data['phone'] : null,
            ':email'           => $data['email'],
            ':contact_address' => ($data['contact_address'] ?? '') !== '' ? $data['contact_address'] : null,
            ':username'        => $data['username'],
            ':password_hash'   => password_hash($data['password'], PASSWORD_DEFAULT),
            ':role'            => $data['role'],
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    public function resetPassword(int $userId, string $newPassword): bool
    {
        $stmt = $this->pdo->prepare(
            'UPDATE user_accounts SET password_hash = :hash WHERE user_id = :user_id'
        );
        return $stmt->execute([
            ':hash'    => password_hash($newPassword, PASSWORD_DEFAULT),
            ':user_id' => $userId,
        ]);
    }
}
