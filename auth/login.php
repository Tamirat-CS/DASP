<?php
/**
 * Portal Sign-In Page — WKU Main Gate Professional Interface
 * Proposal FR-01, Section 7.6 (Protected passwords, controlled sessions)
 */

declare(strict_types=1);

require_once dirname(__DIR__) . '/includes/auth.php';
require_once dirname(__DIR__) . '/classes/User.php';

redirectIfAuthenticated();

$error = '';
$loginIdentifier = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Invalid security token. Please refresh and try again.';
    } else {
        $loginIdentifier = cleanInput($_POST['identifier'] ?? '');
        $password = (string)($_POST['password'] ?? '');

        if ($loginIdentifier === '' || $password === '') {
            $error = 'Please enter both your username/email and password.';
        } else {
            $pdo = getDbConnection();
            $userModel = new User($pdo);
            $user = $userModel->findByLoginIdentifier($loginIdentifier);

            if (!$user || !password_verify($password, $user['password_hash'])) {
                $error = 'Invalid username/email or password.';
            } elseif ($user['account_status'] === 'Suspended') {
                $error = 'Your account is suspended. Please contact the System Administrator.';
            } else {
                startAuthenticatedSession($user);
                setFlashMessage('success', 'Welcome back, ' . $user['full_name'] . '.');
                header('Location: ' . dashboardUrlForRole($user['role']));
                exit;
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign In &mdash; DASP | Wolkite University</title>
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        html, body {
            margin: 0;
            padding: 0;
            min-height: 100%;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Arial, sans-serif;
        }

        .login-viewport {
            min-height: 100vh;
            background: url('<?= BASE_URL ?>/assets/img/wku-campus-bg.jpg') center center / cover no-repeat fixed;
            position: relative;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            padding: 28px 24px 18px;
        }

        .login-viewport::before {
            content: '';
            position: fixed;
            inset: 0;
            background: linear-gradient(
                115deg,
                rgba(13, 37, 64, 0.52) 0%,
                rgba(20, 54, 93, 0.24) 48%,
                rgba(13, 37, 64, 0.72) 100%
            );
            pointer-events: none;
            z-index: 0;
        }

        .login-shell {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 1180px;
            margin: auto;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 36px;
        }

        /* Left campus identity showcase floating cleanly beside the WKU gate */
        .campus-showcase {
            flex: 1 1 auto;
            max-width: 470px;
            align-self: flex-end;
            margin-bottom: 16px;
            background: rgba(13, 37, 64, 0.78);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-left: 5px solid #c99700;
            border-radius: 14px;
            padding: 24px 26px;
            color: #ffffff;
            box-shadow: 0 18px 42px rgba(7, 20, 38, 0.42);
        }

        .showcase-badge {
            display: inline-block;
            background: rgba(201, 151, 0, 0.22);
            border: 1px solid rgba(201, 151, 0, 0.55);
            color: #fde68a;
            font-size: 0.74rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 999px;
            margin-bottom: 10px;
        }

        .campus-showcase h1 {
            font-size: 1.5rem;
            line-height: 1.28;
            margin: 0 0 8px;
            color: #ffffff;
        }

        .campus-showcase p {
            font-size: 0.9rem;
            color: #dce8f5;
            margin: 0 0 14px;
            line-height: 1.55;
        }

        .showcase-highlights {
            list-style: none;
            padding: 0;
            margin: 0 0 16px;
            display: grid;
            gap: 6px;
            font-size: 0.84rem;
            color: #e6eff8;
        }

        .showcase-highlights li::before {
            content: '\2713';
            color: #facc15;
            font-weight: 800;
            margin-right: 8px;
        }

        .showcase-home-link {
            display: inline-block;
            color: #fde68a;
            font-size: 0.86rem;
            font-weight: 600;
            text-decoration: none;
        }

        .showcase-home-link:hover {
            text-decoration: underline;
        }

        /* Right frosted-glass sign-in card */
        .login-card {
            width: 100%;
            max-width: 425px;
            flex-shrink: 0;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-radius: 16px;
            border-top: 5px solid #c99700;
            box-shadow: 0 24px 64px rgba(10, 26, 48, 0.48), 0 2px 10px rgba(0, 0, 0, 0.16);
            padding: 32px 34px 28px;
            text-align: center;
        }

        .login-logo {
            display: block;
            width: 96px;
            height: 96px;
            object-fit: contain;
            margin: 0 auto 12px;
            border-radius: 50%;
            box-shadow: 0 4px 16px rgba(20, 54, 93, 0.18);
            border: 3px solid #e2ecf6;
            background: #ffffff;
        }

        .login-title {
            font-size: 1.15rem;
            font-weight: 800;
            color: #14365d;
            margin: 0 0 3px;
        }

        .login-subtitle {
            font-size: 0.82rem;
            color: #55667a;
            margin: 0 0 20px;
        }

        .login-card .form-group {
            text-align: left;
            margin-bottom: 14px;
        }

        .login-card label {
            display: block;
            font-size: 0.85rem;
            font-weight: 600;
            color: #14365d;
            margin-bottom: 5px;
        }

        .input-wrap {
            position: relative;
        }

        .login-card .form-control {
            width: 100%;
            box-sizing: border-box;
            border: 1.5px solid #c8d7e6;
            border-radius: 8px;
            padding: 10px 13px;
            font-size: 0.95rem;
            outline: none;
            transition: border-color 0.2s, box-shadow 0.2s;
            background: #ffffff;
        }

        .login-card .form-control:focus {
            border-color: #1e5b94;
            box-shadow: 0 0 0 3px rgba(30, 91, 148, 0.14);
        }

        .toggle-pw {
            position: absolute;
            right: 10px;
            top: 50%;
            transform: translateY(-50%);
            background: transparent;
            border: none;
            color: #5b6675;
            font-size: 0.78rem;
            font-weight: 600;
            cursor: pointer;
            padding: 4px 6px;
        }

        .login-card .btn-signin {
            width: 100%;
            padding: 12px;
            background: linear-gradient(90deg, #1e5b94, #14365d);
            color: #ffffff;
            border: none;
            border-radius: 8px;
            font-size: 0.98rem;
            font-weight: 700;
            cursor: pointer;
            margin-top: 6px;
            letter-spacing: 0.02em;
            transition: opacity 0.2s, transform 0.15s;
        }

        .login-card .btn-signin:hover {
            opacity: 0.93;
            transform: translateY(-1px);
        }

        .login-card .btn-register {
            display: block;
            width: 100%;
            padding: 10px;
            border: 2px solid #c99700;
            color: #9a7000;
            background: rgba(201, 151, 0, 0.06);
            border-radius: 8px;
            font-size: 0.92rem;
            font-weight: 700;
            margin-top: 10px;
            text-decoration: none;
            transition: background 0.2s, color 0.2s;
        }

        .login-card .btn-register:hover {
            background: #c99700;
            color: #ffffff;
        }

        .login-error {
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #fecaca;
            border-radius: 8px;
            padding: 10px 13px;
            font-size: 0.86rem;
            margin-bottom: 14px;
            text-align: left;
        }

        .login-divider {
            margin: 18px 0 12px;
            border: none;
            border-top: 1px solid #e2e8f0;
        }

        .test-accounts {
            background: #f1f6fc;
            border: 1px solid #d6e4f3;
            border-radius: 10px;
            padding: 11px 14px;
            text-align: left;
            font-size: 0.79rem;
            color: #334155;
        }

        .test-accounts strong {
            color: #14365d;
        }

        .test-accounts code {
            background: #dde8f5;
            border-radius: 4px;
            padding: 1px 5px;
            color: #0d2540;
        }

        .test-accounts p {
            margin: 0 0 6px;
            font-weight: 700;
            color: #14365d;
        }

        .test-accounts ul {
            margin: 0;
            padding-left: 16px;
            line-height: 1.5;
        }

        .campus-footer-bar {
            position: relative;
            z-index: 2;
            text-align: center;
            color: rgba(255, 255, 255, 0.88);
            font-size: 0.78rem;
            margin-top: 16px;
            text-shadow: 0 1px 3px rgba(0, 0, 0, 0.5);
        }

        @media (max-width: 920px) {
            .login-shell {
                flex-direction: column-reverse;
                justify-content: center;
                gap: 20px;
            }
            .campus-showcase {
                max-width: 425px;
                align-self: center;
                margin-bottom: 0;
            }
        }

        @media (max-width: 480px) {
            .login-viewport {
                padding: 16px 12px;
            }
            .login-card {
                padding: 24px 20px;
            }
        }
    </style>
</head>
<body>
<div class="login-viewport">
    <div class="login-shell">
        <aside class="campus-showcase">
            <span class="showcase-badge">Wolkite University &bull; Main Campus</span>
            <h1>Web-Based Digital Alumni Services Portal</h1>
            <p>
                Official alumni portal for the Office of the University Registrar and the College of Computing
                and Informatics &mdash; We Strive for Wisdom!
            </p>
            <ul class="showcase-highlights">
                <li>Verified alumni graduate-record &amp; National ID check</li>
                <li>AI-assisted pre-check for CGPA, 3x4 photo &amp; clearance proofs</li>
                <li>Online Degree &amp; Official Transcript request tracking</li>
                <li>Alumni employment updates, workshops &amp; mentorship</li>
            </ul>
            <a href="<?= BASE_URL ?>/index.php" class="showcase-home-link">&larr; Return to Portal Home</a>
        </aside>

        <section class="login-card" aria-label="Portal Sign In Form">
            <img src="<?= BASE_URL ?>/assets/img/wku-logo.png" alt="Wolkite University Seal" class="login-logo">
            <p class="login-title">Digital Alumni Services Portal</p>
            <p class="login-subtitle">Sign in as Alumnus, Registrar Staff, or System Administrator</p>

            <?php if ($error !== ''): ?>
                <div class="login-error" role="alert"><?= e($error) ?></div>
            <?php endif; ?>

            <form method="post" action="">
                <input type="hidden" name="csrf_token" value="<?= e(getCsrfToken()) ?>">

                <div class="form-group">
                    <label for="identifier">Username or Email</label>
                    <input type="text" id="identifier" name="identifier" class="form-control"
                           placeholder="Enter username or email"
                           value="<?= e($loginIdentifier) ?>" required autofocus autocomplete="username">
                </div>

                <div class="form-group">
                    <label for="password">Password</label>
                    <div class="input-wrap">
                        <input type="password" id="password" name="password" class="form-control"
                               placeholder="Enter your password" required autocomplete="current-password"
                               style="padding-right: 58px;">
                        <button type="button" class="toggle-pw" onclick="togglePasswordVisibility(this)">Show</button>
                    </div>
                </div>

                <button type="submit" class="btn-signin">Sign In to DASP</button>
                <a href="<?= BASE_URL ?>/auth/register.php" class="btn-register">New Alumnus? 4-Step Registration</a>
            </form>

            <hr class="login-divider">

            <div class="test-accounts">
                <p>Sample Testing Accounts (Password: <code>Dasp@2026</code>)</p>
                <ul>
                    <li><strong>Matched Alumnus:</strong> <code>abebe.bikila</code></li>
                    <li><strong>Unmatched Alumnus:</strong> <code>hana.tadesse</code></li>
                    <li><strong>Registrar Staff:</strong> <code>registrar.staff</code></li>
                    <li><strong>System Admin:</strong> <code>sys.admin</code></li>
                </ul>
            </div>
        </section>
    </div>

    <div class="campus-footer-bar">
        <strong>Wolkite University</strong> &mdash; College of Computing and Informatics | Department of Computer Science &bull; Official academic decisions remain with Authorized Registrar Staff.
    </div>
</div>

<script>
function togglePasswordVisibility(btn) {
    var input = document.getElementById('password');
    if (!input) return;
    if (input.type === 'password') {
        input.type = 'text';
        btn.textContent = 'Hide';
    } else {
        input.type = 'password';
        btn.textContent = 'Show';
    }
}
</script>
</body>
</html>
