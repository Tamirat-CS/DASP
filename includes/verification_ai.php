<?php
/**
 * AI-Assisted Document & Database Reality Verification Engine
 * Proposal Compliance: Advisory pre-check ONLY (Sections Overview, 5.2, 7.7, 8.4).
 * Never auto-approves clearance or academic documents; all official decisions
 * remain exclusively with Authorized Registrar Staff.
 */

declare(strict_types=1);

/**
 * Decode a PDF hex string (<...>) into readable ASCII/UTF-8 text.
 */
function decodePdfHexString(string $hex): string
{
    $cleanHex = preg_replace('/\s+/', '', $hex);
    if ($cleanHex === '' || strlen($cleanHex) % 2 !== 0 || !ctype_xdigit($cleanHex)) {
        return '';
    }
    $bytes = @hex2bin($cleanHex);
    if ($bytes === false) {
        return '';
    }
    // Strip UTF-16BE BOM and convert pairs to ASCII when applicable
    if (strpos($bytes, "\xFE\xFF") === 0) {
        $bytes = substr($bytes, 2);
        $bytes = str_replace("\x00", '', $bytes);
    }
    return trim((string)preg_replace('/[^\x20-\x7E]/', ' ', $bytes));
}

/**
 * Extract readable text and structural metadata from a PDF file.
 * Supports uncompressed text, /FlateDecode streams, TJ arrays, hex strings, and Producer checks.
 */
function extractPdfTextAndMetadata(string $filePath): array
{
    $raw = @file_get_contents($filePath);
    if ($raw === false || strlen($raw) < 32) {
        return [
            'valid_pdf'       => false,
            'page_count'      => 0,
            'extracted_text'  => '',
            'is_scanned_only' => false,
            'producer'        => '',
            'suspect_editor'  => false,
            'note'            => 'Unable to read PDF bytes.',
        ];
    }

    $hasHeader = strpos($raw, '%PDF-') === 0;
    $hasEof = strpos($raw, '%%EOF') !== false;
    preg_match_all('/\/Type\s*\/Page\b(?!s)/', $raw, $pageMatches);
    $pageCount = max(1, count($pageMatches[0]));

    $producer = '';
    if (preg_match('/\/(?:Producer|Creator)\s*\(([^()]{1,120})\)/i', $raw, $prodMatch)) {
        $producer = trim((string)preg_replace('/[^\x20-\x7E]/', '', $prodMatch[1]));
    }
    $suspectEditor = $producer !== '' && preg_match('/photoshop|illustrator|gimp|canva|paint|pixlr/i', $producer) === 1;

    $textChunks = [];

    // 1. Decompress FlateDecode streams if zlib is available
    if (function_exists('gzuncompress') && preg_match_all('/stream\r?\n(.*?)\r?\nendstream/s', $raw, $streams)) {
        foreach ($streams[1] as $streamData) {
            $decoded = @gzuncompress($streamData);
            if ($decoded === false) {
                $decoded = @gzinflate($streamData);
            }
            $source = $decoded !== false ? $decoded : $streamData;

            if (preg_match_all('/\(([^()]{2,250})\)\s*(?:Tj|\')/s', $source, $tjMatches)) {
                foreach ($tjMatches[1] as $txt) {
                    $textChunks[] = preg_replace('/[^\x20-\x7E]/', ' ', $txt);
                }
            }
            if (preg_match_all('/\[(.*?)\]\s*TJ/s', $source, $tjArrayMatches)) {
                foreach ($tjArrayMatches[1] as $arrBody) {
                    $parts = [];
                    if (preg_match_all('/\(([^()]*)\)|<([0-9A-Fa-f\s]+)>/', $arrBody, $inner, PREG_SET_ORDER)) {
                        foreach ($inner as $m) {
                            if ($m[1] !== '') {
                                $parts[] = preg_replace('/[^\x20-\x7E]/', '', $m[1]);
                            } elseif (!empty($m[2])) {
                                $parts[] = decodePdfHexString($m[2]);
                            }
                        }
                    }
                    $joined = trim(implode('', $parts));
                    if (strlen($joined) >= 2) {
                        $textChunks[] = $joined;
                    }
                }
            }
        }
    }

    // 2. Fallback printable ASCII tokens and hex strings in PDF body
    if (empty($textChunks) && preg_match_all('/\(([^()]{3,200})\)/', $raw, $plainMatches)) {
        foreach ($plainMatches[1] as $txt) {
            $cleaned = trim(preg_replace('/[^\x20-\x7E]/', ' ', $txt));
            if ($cleaned !== '') {
                $textChunks[] = $cleaned;
            }
        }
    }

    $extracted = trim(preg_replace('/\s+/', ' ', implode(' ', $textChunks)));
    if (strlen($extracted) > 32768) {
        $extracted = substr($extracted, 0, 32768);
    }

    $isScannedOnly = $hasHeader && strlen($extracted) < 15;

    return [
        'valid_pdf'       => $hasHeader && $hasEof,
        'page_count'      => $pageCount,
        'extracted_text'  => $extracted,
        'is_scanned_only' => $isScannedOnly,
        'producer'        => $producer,
        'suspect_editor'  => $suspectEditor,
        'note'            => $hasHeader
            ? ($isScannedOnly ? 'Valid PDF structure (image-based scan; no embedded text layer).' : 'Valid PDF with searchable text extracted.')
            : 'Missing valid %PDF- signature.',
    ];
}

/**
 * Analyze a 3x4 passport photograph for dimensions, aspect ratio, EXIF, and SHA-256 hash.
 */
function analyze3x4Photo(PDO $pdo, string $filePath, ?int $excludeUserId = null): array
{
    $checks = [];
    $score = 0;

    $info = @getimagesize($filePath);
    if ($info === false) {
        return [
            'score'  => 0,
            'status' => 'Failed',
            'hash'   => null,
            'checks' => [['label' => 'Image Integrity', 'level' => 'error', 'detail' => 'File could not be decoded as a valid JPG/PNG image.']],
        ];
    }

    $width = (int)$info[0];
    $height = (int)$info[1];
    $mime = (string)($info['mime'] ?? '');
    $hash = hash_file('sha256', $filePath) ?: null;

    $checks[] = ['label' => 'Image Format & Resolution', 'level' => 'pass', 'detail' => "$mime ({$width}x{$height} px)"];
    $score += 30;

    // 3x4 portrait ratio check (ideal 0.75, acceptable 0.62 - 0.88)
    $ratio = $height > 0 ? round($width / $height, 2) : 0.0;
    if ($width >= 180 && $height >= 240 && $ratio >= 0.62 && $ratio <= 0.88) {
        $checks[] = ['label' => '3x4 Portrait Ratio', 'level' => 'pass', 'detail' => "Matches 3x4 portrait proportion (ratio {$ratio})."];
        $score += 35;
    } elseif ($height > $width && $width >= 120) {
        $checks[] = ['label' => '3x4 Portrait Ratio', 'level' => 'warn', 'detail' => "Portrait orientation ({$width}x{$height}, ratio {$ratio}), slightly outside standard 3:4 (0.75)."];
        $score += 20;
    } else {
        $checks[] = ['label' => '3x4 Portrait Ratio', 'level' => 'warn', 'detail' => "Image ({$width}x{$height}, ratio {$ratio}) does not match standard 3x4 portrait dimensions; staff should verify visually."];
        $score += 5;
    }

    // EXIF check for editing software / screenshot hints
    if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
        $exif = @exif_read_data($filePath);
        if (is_array($exif) && !empty($exif['Software'])) {
            $sw = (string)$exif['Software'];
            $isEditor = preg_match('/photoshop|gimp|canva|paint|screenshot/i', $sw) === 1;
            $checks[] = [
                'label'  => 'EXIF Metadata Check',
                'level'  => $isEditor ? 'warn' : 'pass',
                'detail' => $isEditor
                    ? "Editing software tag detected ($sw); verify photo authenticity."
                    : "Device/capture software metadata: $sw.",
            ];
            $score += $isEditor ? 10 : 20;
        } else {
            $checks[] = ['label' => 'EXIF Metadata Check', 'level' => 'info', 'detail' => 'No camera EXIF software header present (common for scanned/cropped 3x4 photos).'];
            $score += 15;
        }
    } else {
        $checks[] = ['label' => 'Image Metadata', 'level' => 'info', 'detail' => 'PNG/non-EXIF image format validated.'];
        $score += 15;
    }

    // Duplicate photo hash check across existing accounts
    if ($hash !== null) {
        $sql = 'SELECT user_id, username FROM user_accounts WHERE photo_file_hash = :h';
        $params = [':h' => $hash];
        if ($excludeUserId !== null) {
            $sql .= ' AND user_id != :uid';
            $params[':uid'] = $excludeUserId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $dup = $stmt->fetch();
        if ($dup) {
            $checks[] = ['label' => 'Duplicate Photo Check', 'level' => 'error', 'detail' => 'Identical photo file already exists on another account (' . $dup['username'] . ').'];
        } else {
            $checks[] = ['label' => 'Duplicate Photo Check', 'level' => 'pass', 'detail' => 'Unique photo fingerprint (SHA-256 verified).'];
            $score += 15;
        }
    }

    return [
        'score'  => min(100, $score),
        'status' => $score >= 75 ? 'Verified Signal' : ($score >= 45 ? 'Needs Visual Check' : 'Warning'),
        'hash'   => $hash,
        'checks' => $checks,
    ];
}

/**
 * Analyze National ID PDF and cross-check entered National ID number and Full Name.
 */
function analyzeNationalIdPdf(
    PDO $pdo,
    string $filePath,
    string $nationalIdNumber,
    string $fullName,
    ?int $excludeUserId = null
): array {
    $checks = [];
    $score = 0;

    $pdf = extractPdfTextAndMetadata($filePath);
    $hash = hash_file('sha256', $filePath) ?: null;

    if (!$pdf['valid_pdf']) {
        $checks[] = ['label' => 'PDF Structural Reality', 'level' => 'error', 'detail' => $pdf['note']];
    } else {
        $checks[] = ['label' => 'PDF Structural Reality', 'level' => 'pass', 'detail' => $pdf['note'] . " ({$pdf['page_count']} page(s))."];
        $score += 35;
    }

    if (!empty($pdf['suspect_editor'])) {
        $checks[] = ['label' => 'PDF Producer Metadata', 'level' => 'warn', 'detail' => 'Graphic editor metadata detected (' . $pdf['producer'] . '); staff should verify original scan authenticity.'];
    } elseif (!empty($pdf['producer'])) {
        $checks[] = ['label' => 'PDF Producer Metadata', 'level' => 'info', 'detail' => 'PDF generator: ' . $pdf['producer'] . '.'];
        $score += 5;
    } else {
        $score += 5;
    }

    // Cross-check extracted text against National ID & Full Name
    if (!$pdf['is_scanned_only'] && $pdf['extracted_text'] !== '') {
        $normText = strtoupper(preg_replace('/[\s\-]+/', '', $pdf['extracted_text']));
        $normNid = strtoupper(preg_replace('/[\s\-]+/', '', $nationalIdNumber));

        if ($normNid !== '' && strpos($normText, $normNid) !== false) {
            $checks[] = ['label' => 'National ID Text Match', 'level' => 'pass', 'detail' => 'Entered National ID number was detected inside the uploaded PDF text.'];
            $score += 30;
        } else {
            $checks[] = ['label' => 'National ID Text Match', 'level' => 'warn', 'detail' => 'Entered National ID number was not found in searchable PDF text; staff must inspect visually.'];
            $score += 10;
        }

        $nameTokens = array_filter(explode(' ', strtolower($fullName)), fn($t) => strlen($t) >= 3);
        $matchedTokens = 0;
        $lowerText = strtolower($pdf['extracted_text']);
        foreach ($nameTokens as $tok) {
            if (strpos($lowerText, $tok) !== false) {
                $matchedTokens++;
            }
        }
        if (!empty($nameTokens) && $matchedTokens >= 1) {
            $checks[] = ['label' => 'Name Consistency in PDF', 'level' => 'pass', 'detail' => "Matched {$matchedTokens}/" . count($nameTokens) . ' name token(s) in PDF text.'];
            $score += 15;
        } else {
            $checks[] = ['label' => 'Name Consistency in PDF', 'level' => 'warn', 'detail' => 'Name tokens not detected in PDF text layer; verify visually.'];
        }
    } else {
        $checks[] = ['label' => 'OCR / Visual Inspection', 'level' => 'info', 'detail' => 'Image-based scanned PDF detected; Authorized Registrar Staff must visually compare ID number and photo.'];
        $score += 25;
    }

    // Duplicate National ID PDF check
    if ($hash !== null) {
        $sql = 'SELECT user_id, username FROM user_accounts WHERE nid_file_hash = :h';
        $params = [':h' => $hash];
        if ($excludeUserId !== null) {
            $sql .= ' AND user_id != :uid';
            $params[':uid'] = $excludeUserId;
        }
        $stmt = $pdo->prepare($sql . ' LIMIT 1');
        $stmt->execute($params);
        $dup = $stmt->fetch();
        if ($dup) {
            $checks[] = ['label' => 'Duplicate Document Check', 'level' => 'error', 'detail' => 'Identical National ID PDF already submitted by another account (' . $dup['username'] . ').'];
            $score = max(0, $score - 30);
        } else {
            $checks[] = ['label' => 'Duplicate Document Check', 'level' => 'pass', 'detail' => 'Unique National ID PDF fingerprint (SHA-256 verified).'];
            $score += 15;
        }
    }

    return [
        'score'  => min(100, $score),
        'status' => $score >= 75 ? 'High Confidence' : ($score >= 45 ? 'Needs Visual Check' : 'Warning'),
        'hash'   => $hash,
        'checks' => $checks,
    ];
}

/**
 * Compare submitted alumni academic details & CGPA against Approved Graduate Record Reference in DB.
 */
function analyzeAcademicAndDatabaseMatch(PDO $pdo, array $submitted, ?int $excludeUserId = null): array
{
    $checks = [];
    $score = 0;

    $gradId = trim((string)($submitted['graduate_identifier'] ?? ''));
    $stmt = $pdo->prepare(
        'SELECT agr.*, ua.user_id AS claimed_by_user_id, ua.username AS claimed_by_username
         FROM approved_graduate_records agr
         LEFT JOIN user_accounts ua ON ua.approved_graduate_id = agr.approved_graduate_id
         WHERE UPPER(TRIM(agr.approved_graduate_id)) = UPPER(:gid)
         LIMIT 1'
    );
    $stmt->execute([':gid' => $gradId]);
    $record = $stmt->fetch();

    if (!$record) {
        $checks[] = [
            'label'  => 'Graduate ID Database Check',
            'level'  => 'warn',
            'detail' => "Graduate ID '$gradId' was not found in Approved Graduate Record Reference; queued for staff review.",
        ];
        return [
            'score'  => 15,
            'status' => 'Unmatched (Staff Review Required)',
            'checks' => $checks,
        ];
    }

    if (!empty($record['claimed_by_user_id']) && (int)$record['claimed_by_user_id'] !== (int)($excludeUserId ?? 0)) {
        $checks[] = [
            'label'  => 'Duplicate Graduate Claim Check',
            'level'  => 'error',
            'detail' => 'Official record ' . $record['approved_graduate_id'] . ' is already linked to another account (' . $record['claimed_by_username'] . ')!',
        ];
    } else {
        $checks[] = ['label' => 'Graduate ID Database Check', 'level' => 'pass', 'detail' => 'Matched unclaimed official record ' . $record['approved_graduate_id'] . ' (' . $record['gcr_reference'] . ').'];
        $score += 30;
    }

    // Name similarity
    similar_text(strtolower(trim((string)$submitted['full_name'])), strtolower(trim((string)$record['full_name'])), $namePct);
    $namePct = round($namePct, 1);
    if ($namePct >= 95.0) {
        $checks[] = ['label' => 'Full Name Comparison', 'level' => 'pass', 'detail' => "Exact/near-exact match ({$namePct}%)."];
        $score += 20;
    } else {
        $checks[] = ['label' => 'Full Name Comparison', 'level' => 'warn', 'detail' => "Submitted '{$submitted['full_name']}' vs Official '{$record['full_name']}' ({$namePct}% similarity)."];
        $score += 5;
    }

    // Program, Study Mode & Graduation Year
    $yearMatch = (int)$submitted['graduation_year'] === (int)$record['graduation_year'];
    $modeMatch = strcasecmp((string)$submitted['study_mode'], (string)$record['study_mode']) === 0;
    $deptMatch = stripos((string)$record['department'], (string)$submitted['department']) !== false
        || stripos((string)$submitted['department'], (string)$record['department']) !== false;

    if ($yearMatch && $modeMatch && $deptMatch) {
        $checks[] = ['label' => 'Program, Study Mode & Year', 'level' => 'pass', 'detail' => "{$record['department']} ({$record['study_mode']}, {$record['graduation_year']}) matches database."];
        $score += 25;
    } else {
        $checks[] = ['label' => 'Program, Study Mode & Year', 'level' => 'warn', 'detail' => "Partial difference vs official record: {$record['department']} ({$record['study_mode']}, {$record['graduation_year']})."];
        $score += 10;
    }

    // CGPA Cross-Check
    if ($record['cgpa'] !== null && isset($submitted['cgpa']) && $submitted['cgpa'] !== '') {
        $subCgpa = (float)$submitted['cgpa'];
        $offCgpa = (float)$record['cgpa'];
        $diff = abs($subCgpa - $offCgpa);
        if ($diff <= 0.01) {
            $checks[] = ['label' => 'CGPA Database Cross-Check', 'level' => 'pass', 'detail' => sprintf('Submitted CGPA %.2f matches official record %.2f.', $subCgpa, $offCgpa)];
            $score += 25;
        } else {
            $checks[] = ['label' => 'CGPA Database Cross-Check', 'level' => 'error', 'detail' => sprintf('Discrepancy: Submitted CGPA %.2f differs from official CGPA %.2f!', $subCgpa, $offCgpa)];
        }
    } else {
        $checks[] = ['label' => 'CGPA Database Cross-Check', 'level' => 'info', 'detail' => 'Official reference CGPA not stored for comparison; staff should verify transcript.'];
        $score += 15;
    }

    return [
        'score'  => min(100, $score),
        'status' => $score >= 85 ? 'Strong Database Match' : ($score >= 50 ? 'Partial Match — Staff Verify' : 'Discrepancy Detected'),
        'checks' => $checks,
    ];
}

/**
 * Analyze Clearance Proof / Cost-Sharing Payment Receipt upload & cross-check with request/alumnus.
 */
function analyzeClearanceOrCostSharingProof(
    PDO $pdo,
    ?string $filePath,
    string $proofCategory,
    string $referenceNumber,
    string $description,
    array $alumnus,
    int $requestId
): array {
    $checks = [];
    $score = 0;
    $hash = null;

    if (strlen(trim($description)) >= 10) {
        $checks[] = ['label' => 'Clearance / Receipt Description', 'level' => 'pass', 'detail' => "Category: {$proofCategory}."];
        $score += 15;
    }

    if ($referenceNumber !== '') {
        $refStmt = $pdo->prepare(
            'SELECT request_id FROM clearance_proofs
             WHERE UPPER(TRIM(reference_number)) = UPPER(TRIM(:ref)) AND request_id != :rid
             LIMIT 1'
        );
        $refStmt->execute([':ref' => $referenceNumber, ':rid' => $requestId]);
        $dupRef = $refStmt->fetch();
        if ($dupRef) {
            $checks[] = [
                'label'  => 'Duplicate Receipt Reference Check',
                'level'  => 'error',
                'detail' => "Reference '{$referenceNumber}' is already used on Request #" . (int)$dupRef['request_id'] . '!',
            ];
        } else {
            $checks[] = ['label' => 'Receipt / Clearance Reference', 'level' => 'pass', 'detail' => "Unique reference '{$referenceNumber}' logged for staff verification."];
            $score += 15;
        }
    } else {
        $checks[] = ['label' => 'Receipt / Clearance Reference', 'level' => 'warn', 'detail' => 'No receipt or clearance slip reference number entered.'];
    }

    if ($filePath !== null && is_file($filePath)) {
        $hash = hash_file('sha256', $filePath) ?: null;

        // Check duplicate proof file across OTHER requests
        if ($hash !== null) {
            $stmt = $pdo->prepare(
                'SELECT request_id FROM clearance_proofs WHERE file_hash = :h AND request_id != :rid LIMIT 1'
            );
            $stmt->execute([':h' => $hash, ':rid' => $requestId]);
            $dupReq = $stmt->fetch();
            if ($dupReq) {
                $checks[] = [
                    'label'  => 'Duplicate Receipt / Proof Check',
                    'level'  => 'error',
                    'detail' => 'Identical file was already uploaded on Request #' . (int)$dupReq['request_id'] . '!',
                ];
            } else {
                $checks[] = ['label' => 'Duplicate Receipt / Proof Check', 'level' => 'pass', 'detail' => 'Unique proof file fingerprint (SHA-256 verified).'];
                $score += 20;
            }
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($filePath) ?: '';

        if ($mime === 'application/pdf') {
            $pdf = extractPdfTextAndMetadata($filePath);
            if ($pdf['valid_pdf']) {
                $checks[] = ['label' => 'Document Reality Check (PDF)', 'level' => 'pass', 'detail' => $pdf['note']];
                $score += 25;

                if (!$pdf['is_scanned_only'] && $pdf['extracted_text'] !== '') {
                    $lower = strtolower($pdf['extracted_text']);
                    $matchedSignals = [];
                    if ($referenceNumber !== '' && stripos($pdf['extracted_text'], $referenceNumber) !== false) {
                        $matchedSignals[] = 'reference number';
                    }
                    if (!empty($alumnus['graduate_identifier']) && stripos($pdf['extracted_text'], (string)$alumnus['graduate_identifier']) !== false) {
                        $matchedSignals[] = 'graduate ID';
                    }
                    foreach (explode(' ', strtolower((string)$alumnus['full_name'])) as $tok) {
                        if (strlen($tok) >= 3 && strpos($lower, $tok) !== false) {
                            $matchedSignals[] = 'name';
                            break;
                        }
                    }
                    if (!empty($matchedSignals)) {
                        $checks[] = ['label' => 'Database Cross-Check in PDF', 'level' => 'pass', 'detail' => 'Detected ' . implode(', ', $matchedSignals) . ' inside uploaded document.'];
                        $score += 20;
                    } else {
                        $checks[] = ['label' => 'Database Cross-Check in PDF', 'level' => 'warn', 'detail' => 'Reference/graduate details not found in PDF text layer; staff visual review needed.'];
                        $score += 8;
                    }

                    $domainKeywords = ['clearance', 'cost', 'sharing', 'payment', 'receipt', 'library', 'dormitory', 'finance', 'birr', 'etb', 'wolkite', 'registrar', 'cleared'];
                    $foundKeywords = array_values(array_filter($domainKeywords, fn($kw) => strpos($lower, $kw) !== false));
                    if (!empty($foundKeywords)) {
                        $checks[] = ['label' => 'Document Relevance Signal', 'level' => 'pass', 'detail' => 'Detected official terms: ' . implode(', ', array_slice($foundKeywords, 0, 4)) . '.'];
                        $score += 5;
                    } else {
                        $checks[] = ['label' => 'Document Relevance Signal', 'level' => 'warn', 'detail' => 'Expected clearance/receipt terminology not found in PDF text; verify attachment relevance.'];
                    }
                } else {
                    $score += 15;
                }
            } else {
                $checks[] = ['label' => 'Document Reality Check (PDF)', 'level' => 'error', 'detail' => 'Invalid or corrupted PDF structure.'];
            }
        } elseif (in_array($mime, ['image/jpeg', 'image/png'], true)) {
            $img = @getimagesize($filePath);
            if ($img !== false && (int)$img[0] >= 250 && (int)$img[1] >= 250) {
                $checks[] = ['label' => 'Receipt / Scan Image Check', 'level' => 'pass', 'detail' => "Valid {$mime} scan ({$img[0]}x{$img[1]} px)."];
                $score += 40;
            } else {
                $checks[] = ['label' => 'Receipt / Scan Image Check', 'level' => 'warn', 'detail' => 'Low-resolution image scan; verify readability for registrar staff.'];
                $score += 15;
            }
        }
    } else {
        $checks[] = ['label' => 'Attachment Status', 'level' => 'warn', 'detail' => 'No scanned file attached (description-only submission; physical verification required).'];
        $score += 10;
    }

    return [
        'score'  => min(100, $score),
        'status' => $score >= 75 ? 'High Confidence Pre-Check' : ($score >= 45 ? 'Requires Staff Visual Verification' : 'Attention: Incomplete or Discrepancy'),
        'hash'   => $hash,
        'checks' => $checks,
    ];
}

/**
 * Render an AI verification report section as progress bar + color-coded check badges.
 * Supports both 'score'/'level' (verification_ai standard) and legacy keys gracefully.
 */
function renderAiReportBadges(?array $report): void
{
    if (empty($report) || !is_array($report)) {
        echo '<p style="color:#64748b;font-size:.82rem;">No AI pre-check report available for this record.</p>';
        return;
    }

    $score = $report['score'] ?? null;
    if ($score === null && isset($report['overall_confidence'])) {
        $score = (int)round((float)$report['overall_confidence'] * 100);
    }
    $statusLabel = (string)($report['status'] ?? '');

    if ($score !== null) {
        $pct = max(0, min(100, (int)$score));
        $col = $pct >= 75 ? '#166534' : ($pct >= 45 ? '#b45309' : '#991b1b');
        $bar = $pct >= 75 ? '#22c55e' : ($pct >= 45 ? '#eab308' : '#ef4444');
        echo '<div style="margin-bottom:10px;">';
        echo '<div style="display:flex;justify-content:space-between;align-items:center;gap:8px;flex-wrap:wrap;font-size:.86rem;">';
        echo '<strong style="color:' . $col . ';">AI Confidence Score: ' . $pct . '%</strong>';
        if ($statusLabel !== '') {
            echo '<span style="font-weight:600;color:' . $col . ';">' . htmlspecialchars($statusLabel, ENT_QUOTES, 'UTF-8') . '</span>';
        }
        echo '</div>';
        echo '<div style="background:#e2e8f0;border-radius:999px;height:8px;margin-top:5px;overflow:hidden;">';
        echo '<div style="background:' . $bar . ';height:100%;width:' . $pct . '%;border-radius:999px;"></div>';
        echo '</div></div>';
    }

    $checks = $report['checks'] ?? [];
    if (empty($checks)) {
        return;
    }

    $palette = [
        'pass'  => ['#ecfdf5', '#16a34a', '&#10003;', '#166534'],
        'warn'  => ['#fffbeb', '#d97706', '&#9888;',  '#92400e'],
        'error' => ['#fef2f2', '#dc2626', '&#10007;', '#991b1b'],
        'info'  => ['#eff6ff', '#2563eb', '&#8505;',  '#1e40af'],
    ];

    echo '<div style="display:flex;flex-direction:column;gap:6px;">';
    foreach ($checks as $ch) {
        $lvl = (string)($ch['level'] ?? $ch['status'] ?? 'info');
        [$bg, $bd, $ic, $tc] = $palette[$lvl] ?? $palette['info'];
        $lbl = htmlspecialchars((string)($ch['label'] ?? 'Check'), ENT_QUOTES, 'UTF-8');
        $dtl = htmlspecialchars((string)($ch['detail'] ?? ''), ENT_QUOTES, 'UTF-8');
        echo "<div style='background:{$bg};border-left:3px solid {$bd};border-radius:6px;padding:7px 10px;font-size:.81rem;line-height:1.45;'>";
        echo "<strong style='color:{$tc};'>{$ic} {$lbl}</strong>";
        if ($dtl !== '') {
            echo "<span style='color:#334155;margin-left:5px;'>&mdash; {$dtl}</span>";
        }
        echo '</div>';
    }
    echo '</div>';
}

/**
 * Compute an overall summary score & CSS level badge for a registration AI JSON string.
 */
function getAiVerificationSummary(?string $jsonReport): ?array
{
    if (empty($jsonReport)) {
        return null;
    }
    $decoded = @json_decode($jsonReport, true);
    if (!is_array($decoded)) {
        return null;
    }

    $scores = [];
    $hasError = false;
    foreach (['national_id_pdf_analysis', 'photo_analysis', 'academic_db_match'] as $sectionKey) {
        if (!empty($decoded[$sectionKey]) && is_array($decoded[$sectionKey])) {
            if (isset($decoded[$sectionKey]['score'])) {
                $scores[] = (int)$decoded[$sectionKey]['score'];
            }
            foreach (($decoded[$sectionKey]['checks'] ?? []) as $chk) {
                if (($chk['level'] ?? '') === 'error') {
                    $hasError = true;
                }
            }
        }
    }

    if (empty($scores)) {
        return null;
    }
    $avg = (int)round(array_sum($scores) / count($scores));
    $level = ($hasError || $avg < 45) ? 'rejected' : ($avg >= 75 ? 'verified' : 'pending-review');
    $label = $hasError ? "Alert ({$avg}%)" : ($avg >= 75 ? "AI OK ({$avg}%)" : "Check ({$avg}%)");

    return [
        'average_score' => $avg,
        'has_error'     => $hasError,
        'badge_class'   => $level,
        'label'         => $label,
        'decoded'       => $decoded,
    ];
}
