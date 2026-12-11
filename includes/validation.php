<?php
/**
 * Input Validation, File Signature Verification & Output Escaping Helpers
 * Proposal Section 7.6 (Input validation & secure uploads)
 */

declare(strict_types=1);

/**
 * Escape text safely for HTML output.
 */
function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Trim and normalize single-line text input.
 */
function cleanInput(?string $value): string
{
    return trim((string)$value);
}

/**
 * Validate non-empty string length within bounds.
 */
function isValidLength(string $value, int $min, int $max): bool
{
    $len = mb_strlen($value, 'UTF-8');
    return $len >= $min && $len <= $max;
}

/**
 * Validate personal full name (3-150 chars, at least first & last name, no numbers).
 */
function isValidFullName(string $name): bool
{
    if (!isValidLength($name, 3, 150)) {
        return false;
    }
    if (preg_match('/^[\p{L}][\p{L}\p{M}\s\'\.\-]{2,149}$/u', $name) !== 1) {
        return false;
    }
    return preg_match('/\S+\s+\S+/u', $name) === 1;
}

/**
 * Validate University / Graduate Identifier (e.g., WKU/CS/1004/16).
 */
function isValidGraduateId(string $gradId): bool
{
    return preg_match('/^[A-Za-z0-9\/\-_]{4,50}$/', $gradId) === 1;
}

/**
 * Validate email format.
 */
function isValidEmail(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/**
 * Validate username (letters, numbers, dots, underscores, hyphens; 4-50 chars).
 */
function isValidUsername(string $username): bool
{
    return preg_match('/^[a-zA-Z0-9._-]{4,50}$/', $username) === 1;
}

/**
 * Validate password strength (minimum 8 chars, at least 1 letter and 1 number).
 */
function isStrongPassword(string $password): bool
{
    return strlen($password) >= 8
        && preg_match('/[A-Za-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1;
}

/**
 * Validate graduation year within realistic range (2005 to current year + 1).
 */
function isValidGraduationYear(string $year): bool
{
    if (!ctype_digit($year)) {
        return false;
    }
    $y = (int)$year;
    $maxYear = (int)date('Y') + 1;
    return $y >= 2005 && $y <= $maxYear;
}

/**
 * Validate Ethiopian / international phone number (9 to 20 digits/symbols).
 */
function isValidPhone(string $phone): bool
{
    return preg_match('/^\+?[0-9][0-9\s\-]{7,18}[0-9]$/', $phone) === 1;
}

/**
 * Validate National ID number (alphanumeric, slashes, hyphens; 6 to 50 chars).
 */
function isValidNationalId(string $nationalId): bool
{
    return preg_match('/^[A-Za-z0-9\-\/]{6,50}$/', $nationalId) === 1;
}

/**
 * Validate Cumulative GPA on a 4.00 scale (0.00 to 4.00, up to 2 decimal places).
 */
function isValidCgpa(string $cgpa): bool
{
    if (!preg_match('/^\d(\.\d{1,2})?$/', $cgpa)) {
        return false;
    }
    $val = (float)$cgpa;
    return $val >= 0.0 && $val <= 4.0;
}

/**
 * Validate an uploaded file using PHP finfo MIME inspection, magic-byte/image
 * binary verification, and strict size limits.
 *
 * @return array{ok:bool, error:?string, ext:?string}
 */
function validateUploadedFile(
    array $file,
    array $allowedMimeMap,
    int $maxBytes,
    string $fieldLabel,
    bool $required = true
): array {
    if (!isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        if ($required) {
            return ['ok' => false, 'error' => $fieldLabel . ' is required.', 'ext' => null];
        }
        return ['ok' => true, 'error' => null, 'ext' => null];
    }

    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'error' => $fieldLabel . ' upload failed (error code ' . (int)$file['error'] . ').', 'ext' => null];
    }

    $size = (int)($file['size'] ?? 0);
    if ($size <= 0 || $size > $maxBytes) {
        $mb = round($maxBytes / (1024 * 1024), 1);
        return ['ok' => false, 'error' => $fieldLabel . ' must be between 1 byte and ' . $mb . ' MB.', 'ext' => null];
    }

    $tmpName = (string)($file['tmp_name'] ?? '');
    if ($tmpName === '' || !is_file($tmpName)) {
        return ['ok' => false, 'error' => $fieldLabel . ' temporary upload could not be read.', 'ext' => null];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($tmpName);
    if (!is_string($mime) || !isset($allowedMimeMap[$mime])) {
        return ['ok' => false, 'error' => $fieldLabel . ' has an unsupported file type.', 'ext' => null];
    }

    // Deep binary signature verification
    if ($mime === 'application/pdf') {
        $fh = @fopen($tmpName, 'rb');
        $head = $fh ? fread($fh, 64) : '';
        if ($fh) {
            fclose($fh);
        }
        if ($size < 64 || !is_string($head) || strpos($head, '%PDF-') === false) {
            return ['ok' => false, 'error' => $fieldLabel . ' is not a valid PDF document (missing PDF signature).', 'ext' => null];
        }
    } elseif (in_array($mime, ['image/jpeg', 'image/png'], true)) {
        $imgInfo = @getimagesize($tmpName);
        if ($imgInfo === false || (int)$imgInfo[0] < 50 || (int)$imgInfo[1] < 50 || ($imgInfo['mime'] ?? '') !== $mime) {
            return ['ok' => false, 'error' => $fieldLabel . ' is corrupted or too small (minimum 50x50 pixels required).', 'ext' => null];
        }
    }

    return ['ok' => true, 'error' => null, 'ext' => $allowedMimeMap[$mime]];
}

/**
 * Securely save a validated uploaded file into a protected directory.
 */
function storeProtectedUpload(array $file, string $destDir, string $prefix, string $ext): ?string
{
    if (!is_dir($destDir)) {
        mkdir($destDir, 0750, true);
    }
    $safeFilename = sprintf('%s_%s.%s', $prefix, bin2hex(random_bytes(8)), $ext);
    $destPath = $destDir . DIRECTORY_SEPARATOR . $safeFilename;

    if (!move_uploaded_file($file['tmp_name'], $destPath)) {
        return null;
    }
    return $safeFilename;
}

/**
 * Securely stream a protected file stored inside an upload directory.
 */
function streamProtectedFile(string $baseDir, string $fileReference, string $downloadName): void
{
    $safeName = basename($fileReference);
    $fullPath = $baseDir . DIRECTORY_SEPARATOR . $safeName;
    $realBase = realpath($baseDir);
    $realFile = realpath($fullPath);

    if ($realBase === false || $realFile === false || strpos($realFile, $realBase) !== 0 || !is_file($realFile)) {
        http_response_code(404);
        exit('Requested file is unavailable.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($realFile) ?: 'application/octet-stream';
    $cleanName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $downloadName);

    header('Content-Type: ' . $mime);
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="' . $cleanName . '"');
    header('Content-Length: ' . (string)filesize($realFile));
    readfile($realFile);
    exit;
}
