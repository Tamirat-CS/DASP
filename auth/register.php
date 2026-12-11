<?php
/**
 * Alumni Registration & Initial Account Checking (4-Step Structured Wizard)
 * Proposal FR-01, FR-02, Section 7.4 Step 1-2, Section 7.6 & 7.7
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/includes/verification_ai.php';
require_once dirname(__DIR__) . '/classes/User.php';
require_once dirname(__DIR__) . '/classes/GraduateRecord.php';

redirectIfAuthenticated();

$errors = [];
$form = [
    'full_name'              => '',
    'gender'                 => '',
    'nationality'            => 'Ethiopian',
    'national_id_number'     => '',
    'email'                  => '',
    'phone'                  => '',
    'contact_address'        => '',
    'has_disability'         => 'No',
    'disability_description' => '',
    'graduate_identifier'    => '',
    'department'             => '',
    'program_details'        => '',
    'study_mode'             => 'Regular',
    'graduation_year'        => '',
    'cgpa'                   => '',
    'username'               => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors[] = 'Invalid security token. Please refresh and try again.';
    }

    foreach (array_keys($form) as $field) {
        $form[$field] = cleanInput($_POST[$field] ?? '');
    }
    $password = (string)($_POST['password'] ?? '');
    $confirmPassword = (string)($_POST['confirm_password'] ?? '');

    // Step 1 validations: Identity, Nationality, National ID & PDF, Photo
    if (!isValidFullName($form['full_name'])) {
        $errors[] = 'Step 1: Full name must contain first and last name (3-150 alphabetic characters, no numbers).';
    }
    if (!in_array($form['gender'], User::ALLOWED_GENDERS, true)) {
        $errors[] = 'Step 1: Please select your gender.';
    }
    if (!isValidLength($form['nationality'], 2, 80)) {
        $errors[] = 'Step 1: Please enter your nationality.';
    }
    if (!isValidNationalId($form['national_id_number'])) {
        $errors[] = 'Step 1: National ID number must be 6-50 characters (letters, digits, hyphens, or slashes).';
    }

    $nidPdfCheck = validateUploadedFile(
        $_FILES['national_id_pdf'] ?? [],
        ['application/pdf' => 'pdf'],
        5 * 1024 * 1024,
        'Step 1: National ID Document (PDF)',
        true
    );
    if (!$nidPdfCheck['ok']) {
        $errors[] = $nidPdfCheck['error'];
    }

    $photoCheck = validateUploadedFile(
        $_FILES['alumni_photo'] ?? [],
        ['image/jpeg' => 'jpg', 'image/png' => 'png'],
        3 * 1024 * 1024,
        'Step 1: Alumni Passport Photo (JPG/PNG)',
        true
    );
    if (!$photoCheck['ok']) {
        $errors[] = $photoCheck['error'];
    }

    // Step 2 validations: Contact & Disability
    if (!isValidEmail($form['email'])) {
        $errors[] = 'Step 2: Please enter a valid email address.';
    }
    if (!isValidPhone($form['phone'])) {
        $errors[] = 'Step 2: Please enter a valid phone number (e.g., +251911223344 or 0911223344).';
    }
    if (!isValidLength($form['contact_address'], 3, 255)) {
        $errors[] = 'Step 2: Please enter your current contact address (3-255 characters).';
    }
    if (!in_array($form['has_disability'], ['No', 'Yes'], true)) {
        $errors[] = 'Step 2: Please indicate disability status (Yes or No).';
    } elseif ($form['has_disability'] === 'Yes' && !isValidLength($form['disability_description'], 5, 500)) {
        $errors[] = 'Step 2: Since Disability is "Yes", please provide a short description (5-500 characters).';
    }

    // Step 3 validations: Academic & CGPA
    if (!isValidGraduateId($form['graduate_identifier'])) {
        $errors[] = 'Step 3: Please enter a valid Graduate / Student ID (4-50 chars, e.g., WKU/CS/1004/16).';
    }
    if (!isValidLength($form['department'], 2, 150)) {
        $errors[] = 'Step 3: Please enter your Department.';
    }
    if (!isValidLength($form['program_details'], 3, 200)) {
        $errors[] = 'Step 3: Please enter your Degree Program name.';
    }
    if (!in_array($form['study_mode'], User::ALLOWED_STUDY_MODES, true)) {
        $errors[] = 'Step 3: Please select your Study Mode (Regular, Distance, or Other).';
    }
    if (!isValidGraduationYear($form['graduation_year'])) {
        $errors[] = 'Step 3: Please enter a valid graduation year (2005-' . ((int)date('Y') + 1) . ').';
    }
    if (!isValidCgpa($form['cgpa'])) {
        $errors[] = 'Step 3: Please enter a valid Cumulative GPA (CGPA) between 0.00 and 4.00.';
    }

    // Step 4 validations: Credentials
    if (!isValidUsername($form['username'])) {
        $errors[] = 'Step 4: Username must be 4-50 characters (letters, numbers, dot, underscore, or hyphen).';
    }
    if (!isStrongPassword($password)) {
        $errors[] = 'Step 4: Password must be at least 8 characters and include both letters and numbers.';
    }
    if ($password !== $confirmPassword) {
        $errors[] = 'Step 4: Password and confirmation password do not match.';
    }
    if (empty($_POST['confirm_accuracy'])) {
        $errors[] = 'Step 4: Please confirm that all submitted identity and academic details are accurate.';
    }

    if (empty($errors)) {
        $pdo = getDbConnection();
        $userModel = new User($pdo);
        $gradModel = new GraduateRecord($pdo);

        if ($userModel->existsByUsernameOrEmail($form['username'], $form['email'])) {
            $errors[] = 'An account with that username or email already exists.';
        } elseif ($userModel->existsByNationalId($form['national_id_number'])) {
            $errors[] = 'An account with that National ID number is already registered.';
        } else {
            $nidFileName = storeProtectedUpload(
                $_FILES['national_id_pdf'],
                UPLOAD_PROFILE_DIR,
                'nid',
                (string)$nidPdfCheck['ext']
            );
            $photoFileName = storeProtectedUpload(
                $_FILES['alumni_photo'],
                UPLOAD_PROFILE_DIR,
                'photo',
                (string)$photoCheck['ext']
            );

            if ($nidFileName === null || $photoFileName === null) {
                $errors[] = 'Failed to store uploaded identity files securely. Please try again.';
            } else {
                $matchedRecord = $gradModel->findMatchingUnclaimedRecord(
                    $form['graduate_identifier'],
                    $form['full_name'],
                    (int)$form['graduation_year']
                );
                $matchedId = $matchedRecord ? $matchedRecord['approved_graduate_id'] : null;

                // ── AI Advisory Verification (never auto-approves) ──────────
                $nidFullPath   = UPLOAD_PROFILE_DIR . DIRECTORY_SEPARATOR . $nidFileName;
                $photoFullPath = UPLOAD_PROFILE_DIR . DIRECTORY_SEPARATOR . $photoFileName;

                $aiNid   = analyzeNationalIdPdf($pdo, $nidFullPath, $form['national_id_number'], $form['full_name']);
                $aiPhoto = analyze3x4Photo($pdo, $photoFullPath);
                $aiAcad  = analyzeAcademicAndDatabaseMatch($pdo, $form);

                $aiReport = json_encode([
                    'generated_at'             => date('Y-m-d H:i:s'),
                    'national_id_pdf_analysis' => $aiNid,
                    'photo_analysis'           => $aiPhoto,
                    'academic_db_match'        => $aiAcad,
                    'advisory_note'            => 'AI engine is advisory only. Final verification is by Authorized Registrar Staff.',
                ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);

                $form['national_id_pdf']        = $nidFileName;
                $form['nid_file_hash']          = $aiNid['hash'] ?? null;
                $form['photo_reference']        = $photoFileName;
                $form['photo_file_hash']        = $aiPhoto['hash'] ?? null;
                $form['ai_verification_report'] = $aiReport;
                $form['password']               = $password;

                $newUserId   = $userModel->registerAlumnus($form, $matchedId);
                $createdUser = $userModel->findById($newUserId);

                startAuthenticatedSession($createdUser);

                if ($matchedId !== null) {
                    setFlashMessage('success',
                        'Registration successful! Your details matched Approved Graduate Record (' . $matchedId . '). AI document checks are logged for staff review.'
                    );
                } else {
                    setFlashMessage('warning',
                        'Registration successful. Your National ID, photo, and academic details have been submitted for Authorized Registrar Staff verification. AI pre-checks are attached to your record.'
                    );
                }

                header('Location: ' . BASE_URL . '/alumni/account_status.php');
                exit;
            }
        }
    }
}

$pageTitle = 'Alumni Registration - DASP';
require_once dirname(__DIR__) . '/includes/header.php';
?>

<div class="card wizard-container" style="max-width: 880px; margin: 0 auto; padding: 0; overflow: hidden;">
    <!-- WKU Brand Banner featuring Wolkite University Gate -->
    <div class="wizard-header-banner">
        <img src="<?= BASE_URL ?>/assets/img/wku-logo.png" alt="Wolkite University Seal">
        <h2>Alumni Account Registration</h2>
        <p>Complete the 4 structured steps below to create your verified Wolkite University alumni account (FR-01, FR-02)</p>
    </div>

    <div style="padding: 26px 30px 26px;">
    <div class="wizard-steps" aria-label="Registration Steps">
        <div class="wizard-step active" data-step-indicator="1">
            <span class="step-num">1</span>
            <span class="step-label">Identity &amp; Documents</span>
        </div>
        <div class="wizard-step" data-step-indicator="2">
            <span class="step-num">2</span>
            <span class="step-label">Contact &amp; Accessibility</span>
        </div>
        <div class="wizard-step" data-step-indicator="3">
            <span class="step-num">3</span>
            <span class="step-label">Academic &amp; CGPA</span>
        </div>
        <div class="wizard-step" data-step-indicator="4">
            <span class="step-num">4</span>
            <span class="step-label">Account Credentials</span>
        </div>
    </div>

    <?php if (!empty($errors)): ?>
        <div class="alert alert-error">
            <strong>Please review the following validation issues:</strong>
            <ul style="margin-top: 6px; padding-left: 18px;">
                <?php foreach ($errors as $error): ?>
                    <li><?= e($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form id="registerForm" method="post" action="" enctype="multipart/form-data">
        <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

        <!-- STEP 1: Identity, Nationality, National ID & Photo -->
        <fieldset class="wizard-panel active" data-step-panel="1">
            <legend class="panel-title">Step 1 of 4: Personal Identity &amp; Required Documents</legend>
            <p class="panel-subtitle">Provide your legal identity details, National ID scan in PDF, and a recent passport-size photo.</p>

            <div class="grid-2">
                <div class="form-group">
                    <label for="full_name">Full Name (as on Academic Record) <span class="required">*</span></label>
                    <input type="text" id="full_name" name="full_name" class="form-control"
                           placeholder="e.g., Mulugeta Tesfaye" value="<?= e($form['full_name']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="gender">Gender <span class="required">*</span></label>
                    <select id="gender" name="gender" class="form-control" required>
                        <option value="">-- Select Gender --</option>
                        <?php foreach (User::ALLOWED_GENDERS as $g): ?>
                            <option value="<?= e($g) ?>" <?= $form['gender'] === $g ? 'selected' : '' ?>><?= e($g) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="nationality">Nationality <span class="required">*</span></label>
                    <input type="text" id="nationality" name="nationality" class="form-control"
                           list="nationalityOptions" value="<?= e($form['nationality']) ?>" required>
                    <datalist id="nationalityOptions">
                        <option value="Ethiopian">
                        <option value="Eritrean">
                        <option value="Kenyan">
                        <option value="Sudanese">
                        <option value="Djiboutian">
                        <option value="Somali">
                    </datalist>
                </div>

                <div class="form-group">
                    <label for="national_id_number">National ID Number (Fayda / Kebele / Passport ID) <span class="required">*</span></label>
                    <input type="text" id="national_id_number" name="national_id_number" class="form-control"
                           placeholder="e.g., ETH-NID-1234567890" value="<?= e($form['national_id_number']) ?>" required>
                    <span class="form-hint">6-50 characters (letters, digits, hyphens, or slashes).</span>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="national_id_pdf">National ID Scan (PDF only, Max 5 MB) <span class="required">*</span></label>
                    <input type="file" id="national_id_pdf" name="national_id_pdf" class="form-control"
                           accept=".pdf,application/pdf" required>
                    <span class="form-hint">Clear front &amp; back scan of your National ID combined in a single PDF.</span>
                    <div id="nidPreviewBox" class="upload-preview-box"></div>
                </div>

                <div class="form-group">
                    <label for="alumni_photo">Alumni 3x4 Passport Photo (JPG or PNG, Max 3 MB) <span class="required">*</span></label>
                    <input type="file" id="alumni_photo" name="alumni_photo" class="form-control"
                           accept=".jpg,.jpeg,.png,image/jpeg,image/png" required>
                    <span class="form-hint">Recent clear 3x4 portrait photograph for AI ratio/duplicate check &amp; staff verification.</span>
                    <div id="photoPreviewBox" class="upload-preview-box"></div>
                </div>
            </div>

            <div class="wizard-actions">
                <a href="<?= BASE_URL ?>/auth/login.php" class="btn btn-secondary">Already Registered? Sign In</a>
                <button type="button" class="btn btn-primary" onclick="wizardNext(1)">Next: Contact &amp; Accessibility &rarr;</button>
            </div>
        </fieldset>

        <!-- STEP 2: Contact & Disability -->
        <fieldset class="wizard-panel" data-step-panel="2">
            <legend class="panel-title">Step 2 of 4: Contact &amp; Accessibility Details</legend>
            <p class="panel-subtitle">Provide accurate contact channels and accessibility information.</p>

            <div class="grid-2">
                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" id="email" name="email" class="form-control"
                           placeholder="name@example.com" value="<?= e($form['email']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" id="phone" name="phone" class="form-control"
                           placeholder="+251911223344 or 0911223344" value="<?= e($form['phone']) ?>" required>
                    <span class="form-hint">Include country code (+251...) or local mobile format.</span>
                </div>
            </div>

            <div class="form-group">
                <label for="contact_address">Current Contact Address <span class="required">*</span></label>
                <input type="text" id="contact_address" name="contact_address" class="form-control"
                       placeholder="City / Sub-city / Woreda" value="<?= e($form['contact_address']) ?>" required>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="has_disability">Do you have any disability? <span class="required">*</span></label>
                    <select id="has_disability" name="has_disability" class="form-control" onchange="toggleDisabilityField()" required>
                        <option value="No" <?= $form['has_disability'] === 'No' ? 'selected' : '' ?>>No</option>
                        <option value="Yes" <?= $form['has_disability'] === 'Yes' ? 'selected' : '' ?>>Yes (describe below)</option>
                    </select>
                </div>

                <div class="form-group" id="disabilityDescriptionGroup" style="<?= $form['has_disability'] === 'Yes' ? '' : 'display:none;' ?>">
                    <label for="disability_description">Short Description of Disability <span class="required">*</span></label>
                    <textarea id="disability_description" name="disability_description" rows="2" class="form-control"
                              maxlength="500" placeholder="Briefly describe disability / support need (max 500 chars)..."><?= e($form['disability_description']) ?></textarea>
                </div>
            </div>

            <div class="wizard-actions">
                <button type="button" class="btn btn-secondary" onclick="wizardPrev(2)">&larr; Back</button>
                <button type="button" class="btn btn-primary" onclick="wizardNext(2)">Next: Academic Details &rarr;</button>
            </div>
        </fieldset>

        <!-- STEP 3: Academic & CGPA -->
        <fieldset class="wizard-panel" data-step-panel="3">
            <legend class="panel-title">Step 3 of 4: Academic &amp; Graduation Details</legend>
            <p class="panel-subtitle">Used to check your registration against Wolkite University approved graduate records (FR-02).</p>

            <div class="grid-2">
                <div class="form-group">
                    <label for="graduate_identifier">University / Graduate ID Number <span class="required">*</span></label>
                    <input type="text" id="graduate_identifier" name="graduate_identifier" class="form-control"
                           placeholder="e.g., WKU/CS/1004/16" value="<?= e($form['graduate_identifier']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="department">Department <span class="required">*</span></label>
                    <input type="text" id="department" name="department" class="form-control"
                           placeholder="e.g., Computer Science" value="<?= e($form['department']) ?>" required>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="program_details">Degree Program Name <span class="required">*</span></label>
                    <input type="text" id="program_details" name="program_details" class="form-control"
                           placeholder="e.g., BSc in Computer Science" value="<?= e($form['program_details']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="study_mode">Study Mode <span class="required">*</span></label>
                    <select id="study_mode" name="study_mode" class="form-control" required>
                        <?php foreach (User::ALLOWED_STUDY_MODES as $mode): ?>
                            <option value="<?= e($mode) ?>" <?= $form['study_mode'] === $mode ? 'selected' : '' ?>>
                                <?= e($mode) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <div class="grid-2">
                <div class="form-group">
                    <label for="graduation_year">Graduation Year <span class="required">*</span></label>
                    <input type="number" id="graduation_year" name="graduation_year" class="form-control"
                           min="2005" max="<?= date('Y') + 1 ?>" placeholder="e.g., 2024"
                           value="<?= e($form['graduation_year']) ?>" required>
                </div>

                <div class="form-group">
                    <label for="cgpa">Cumulative GPA (CGPA, 0.00 &ndash; 4.00) <span class="required">*</span></label>
                    <input type="number" id="cgpa" name="cgpa" class="form-control"
                           min="0" max="4" step="0.01" placeholder="e.g., 3.65"
                           value="<?= e($form['cgpa']) ?>" required>
                </div>
            </div>

            <div class="wizard-actions">
                <button type="button" class="btn btn-secondary" onclick="wizardPrev(3)">&larr; Back</button>
                <button type="button" class="btn btn-primary" onclick="wizardNext(3)">Next: Login Credentials &rarr;</button>
            </div>
        </fieldset>

        <!-- STEP 4: Portal Credentials & Declaration -->
        <fieldset class="wizard-panel" data-step-panel="4">
            <legend class="panel-title">Step 4 of 4: Portal Credentials &amp; Verification Notice</legend>
            <p class="panel-subtitle">Choose your portal username and a strong password.</p>

            <div class="grid-3">
                <div class="form-group">
                    <label for="username">Username <span class="required">*</span></label>
                    <input type="text" id="username" name="username" class="form-control"
                           placeholder="e.g., mulugeta.t" value="<?= e($form['username']) ?>" required>
                    <span class="form-hint">4-50 chars (letters, numbers, ., _, -).</span>
                </div>

                <div class="form-group">
                    <label for="password">Password <span class="required">*</span></label>
                    <input type="password" id="password" name="password" class="form-control" required>
                    <div class="pw-meter"><div id="passwordStrengthBar" class="pw-meter-fill"></div></div>
                    <span id="passwordStrengthText" class="form-hint">Min 8 chars with letters &amp; numbers.</span>
                </div>

                <div class="form-group">
                    <label for="confirm_password">Confirm Password <span class="required">*</span></label>
                    <input type="password" id="confirm_password" name="confirm_password" class="form-control" required>
                    <span id="passwordMatchText" class="form-hint"></span>
                </div>
            </div>

            <div class="alert alert-info">
                <strong>Important Verification Notice:</strong> Your uploaded National ID PDF and photograph are stored
                privately and accessible only to you and Authorized Registrar Staff. Creating an account does not itself
                prove graduation; unmatched accounts are reviewed by registrar staff before document requests are enabled.
            </div>

            <div class="form-group">
                <label style="display: flex; align-items: flex-start; gap: 10px; font-weight: 500; cursor: pointer;">
                    <input type="checkbox" id="confirm_accuracy" name="confirm_accuracy" value="1" required style="margin-top: 4px;">
                    <span>I confirm that my National ID number, PDF scan, photograph, CGPA, and academic details submitted above are true and belong to me.</span>
                </label>
            </div>

            <div class="wizard-actions">
                <button type="button" class="btn btn-secondary" onclick="wizardPrev(4)">&larr; Back</button>
                <button type="submit" class="btn btn-gold">Complete Registration &amp; Check Record</button>
            </div>
        </fieldset>
    </form>
    </div>
</div>

<?php require_once dirname(__DIR__) . '/includes/footer.php'; ?>
