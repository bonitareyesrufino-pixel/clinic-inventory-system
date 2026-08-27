<?php
session_start();
// Disable browser caching so updates appear immediately
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");
header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");

require_once('config.php');

$error = '';
$reg_error = '';
$reg_success = '';
$show_register_modal = false;
$prefilled_username = '';

if (!$conn && !empty($DB_CONN_ERROR)) {
    $error = 'MySQL Warning: ' . $DB_CONN_ERROR . ' (Please ensure MySQL is Started in XAMPP Control Panel)';
}

// Check if secret registration is triggered via URL parameter (e.g. login.php?register=true)
if (isset($_GET['register']) || (isset($_GET['action']) && $_GET['action'] === 'register')) {
    $show_register_modal = true;
}

// List of secret username trigger keywords that open the registration modal
$secret_triggers = [
    'clinic-admin-2026',
    'register',
    'newadmin',
    'createadmin',
    '/register',
    'admin:register',
    'registeradmin',
    'signup',
    '1234',
    'secret'
];

// 1. Process Admin Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    if (!$conn) {
        $error = 'Database connection failed. Please contact your administrator.';
    } else {
        $username = sanitize($_POST['username'] ?? '', $conn);
        $password = sanitize($_POST['password'] ?? '', $conn);
        
        $lowered_username = strtolower(trim($username));

        // Check if the user typed a secret trigger keyword into the Administrator Username field
        if (in_array($lowered_username, $secret_triggers)) {
            $show_register_modal = true;
            $prefilled_username = '';
        } else {
            if (empty($username) || empty($password)) {
                $error = "Please enter both Username and Password!";
            } else {
                $query = executeQuery("SELECT * FROM admin WHERE username='$username' AND password='$password'", $conn);
                if ($query && mysqli_num_rows($query) > 0) {
                    $_SESSION['admin'] = $username;
                    header("Location: index.php");
                    exit();
                } else {
                    $error = "Invalid Username or Password!";
                    $prefilled_username = $username;
                }
            }
        }
    }
}

// 2. Process Secret Admin Registration
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['register_admin'])) {
    $show_register_modal = true;
    if (!$conn) {
        $reg_error = 'Database connection failed. Please check your database connection.';
    } else {
        $fullname = sanitize($_POST['reg_fullname'] ?? '', $conn);
        $username = sanitize($_POST['reg_username'] ?? '', $conn);
        $password = sanitize($_POST['reg_password'] ?? '', $conn);
        $confirm_password = sanitize($_POST['reg_confirm_password'] ?? '', $conn);
        $secret_code = trim($_POST['reg_secret_code'] ?? '');

        // Fetch stored secret authorization code & settings pin from database
        $stored_code = 'CLINIC-ADMIN-2026';
        $stored_pin = '1234';
        try {
            $sRes = executeQuery("SELECT setting_key, setting_value FROM system_settings WHERE setting_key IN ('admin_secret_code', 'settings_pin')", $conn);
            if ($sRes) {
                while ($sRow = mysqli_fetch_assoc($sRes)) {
                    if ($sRow['setting_key'] === 'admin_secret_code' && !empty($sRow['setting_value'])) {
                        $stored_code = $sRow['setting_value'];
                    }
                    if ($sRow['setting_key'] === 'settings_pin' && !empty($sRow['setting_value'])) {
                        $stored_pin = $sRow['setting_value'];
                    }
                }
            }
        } catch (Exception $e) {}

        // Validation Checks
        if (empty($fullname) || empty($username) || empty($password) || empty($secret_code)) {
            $reg_error = 'All fields including the Secret Passcode are required.';
        } elseif (strlen($password) < 4) {
            $reg_error = 'Password must be at least 4 characters long.';
        } elseif ($password !== $confirm_password) {
            $reg_error = 'Password and Confirmation Password do not match!';
        } elseif ($secret_code !== $stored_code && $secret_code !== $stored_pin) {
            $reg_error = 'Invalid Secret Passcode! You are not authorized to create an admin account.';
        } else {
            // Check if username is already taken
            $chkUser = executeQuery("SELECT id FROM admin WHERE username='$username' LIMIT 1", $conn);
            if (mysqli_num_rows($chkUser) > 0) {
                $reg_error = "The username '{$username}' is already taken. Please choose a different username.";
            } else {
                // Insert new admin account
                try {
                    $insertSql = "INSERT INTO admin (username, password, fullname) VALUES ('$username', '$password', '$fullname')";
                    executeQuery($insertSql, $conn);
                    $reg_success = "Admin account created successfully! You can now log in using your new credentials.";
                    $show_register_modal = false;
                    $prefilled_username = $username;
                } catch (Exception $e) {
                    $reg_error = 'Registration failed: ' . $e->getMessage();
                }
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
    <title>Login - CIMS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', -apple-system, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 24px 20px;
            position: relative;
            overflow-x: hidden;
        }

        body::before {
            content: '';
            position: absolute;
            width: 550px;
            height: 550px;
            background: radial-gradient(circle, rgba(2, 132, 199, 0.18) 0%, rgba(0,0,0,0) 70%);
            top: -120px;
            right: -120px;
            pointer-events: none;
        }

        .login-card {
            background: #ffffff;
            padding: 44px 40px;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
            width: 100%;
            max-width: 440px;
            text-align: center;
            position: relative;
            z-index: 10;
        }

        .logo-badge {
            width: 72px;
            height: 72px;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: #ffffff;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
            margin-bottom: 20px;
            box-shadow: 0 8px 24px rgba(2, 132, 199, 0.35);
            cursor: pointer;
            transition: transform 0.2s, box-shadow 0.2s;
            user-select: none;
        }

        .logo-badge:hover {
            transform: scale(1.05);
            box-shadow: 0 12px 28px rgba(2, 132, 199, 0.45);
        }

        .title-container {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            margin-bottom: 6px;
        }

        .title-text {
            font-size: 24px;
            font-weight: 800;
            color: #0f172a;
            letter-spacing: -0.4px;
        }

        .hospital-emoji-btn {
            background: #e0f2fe;
            border: 1px solid #bae6fd;
            font-size: 20px;
            padding: 4px 8px;
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            box-shadow: 0 2px 6px rgba(2, 132, 199, 0.15);
            user-select: none;
        }

        .hospital-emoji-btn:hover {
            background: #bae6fd;
            transform: scale(1.15);
            box-shadow: 0 4px 12px rgba(2, 132, 199, 0.3);
        }

        .hospital-emoji-btn:active {
            transform: scale(0.95);
        }

        .login-card p {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 24px;
        }

        .alert {
            padding: 12px 16px;
            border-radius: 12px;
            margin-bottom: 20px;
            font-size: 13.5px;
            font-weight: 600;
            display: flex;
            align-items: center;
            gap: 10px;
            text-align: left;
        }

        .alert-danger {
            background: #fee2e2;
            color: #b91c1c;
            border: 1px solid #fca5a5;
        }

        .alert-success {
            background: #dcfce7;
            color: #15803d;
            border: 1px solid #bbf7d0;
        }

        .form-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .form-group label {
            display: block;
            font-weight: 700;
            margin-bottom: 6px;
            color: #334155;
            font-size: 13px;
        }

        .input-wrapper {
            position: relative;
        }

        .input-wrapper i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 16px;
        }

        .input-wrapper input {
            width: 100%;
            padding: 12px 14px 12px 42px;
            border: 1.5px solid #cbd5e1;
            border-radius: 12px;
            font-size: 14px;
            transition: all 0.2s;
            color: #0f172a;
            background: #f8fafc;
        }

        .input-wrapper input:focus {
            outline: none;
            border-color: #0284c7;
            background: #ffffff;
            box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.15);
        }

        .btn-submit {
            width: 100%;
            background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
            color: white;
            border: none;
            padding: 14px;
            border-radius: 12px;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 14px rgba(2, 132, 199, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }

        .btn-submit:hover {
            background: linear-gradient(135deg, #0369a1 0%, #075985 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 18px rgba(2, 132, 199, 0.4);
        }

        /* Discreet trigger link footer */
        .discreet-footer {
            margin-top: 24px;
            font-size: 12px;
            color: #94a3b8;
        }

        .discreet-link {
            color: #94a3b8;
            text-decoration: none;
            cursor: pointer;
            transition: color 0.2s;
        }

        .discreet-link:hover {
            color: #0284c7;
            text-decoration: underline;
        }

        /* ========================================================= */
        /* MODAL OVERLAY STYLES                                       */
        /* ========================================================= */
        .modal-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.85);
            backdrop-filter: blur(8px);
            z-index: 99999;
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 20px;
            animation: fadeIn 0.25s ease-out;
        }

        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        .modal-card {
            background: #ffffff;
            width: 100%;
            max-width: 480px;
            border-radius: 24px;
            box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);
            position: relative;
            overflow: hidden;
            border: 1px solid rgba(255, 255, 255, 0.3);
            animation: slideUp 0.3s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes slideUp {
            from { opacity: 0; transform: translateY(20px) scale(0.96); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        .modal-header-bar {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            color: white;
            padding: 24px 28px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .modal-header-bar h3 {
            font-size: 18px;
            font-weight: 800;
            display: flex;
            align-items: center;
            gap: 10px;
            margin: 0;
        }

        .modal-close-btn {
            background: rgba(255, 255, 255, 0.2);
            border: none;
            color: white;
            width: 32px;
            height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 18px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: background 0.2s;
        }

        .modal-close-btn:hover {
            background: rgba(255, 255, 255, 0.35);
        }

        .modal-body {
            padding: 28px;
        }

        .secret-badge {
            background: #fefce8;
            border: 1px solid #fef08a;
            color: #854d0e;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 12.5px;
            font-weight: 700;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .btn-register-submit {
            background: linear-gradient(135deg, #059669 0%, #047857 100%);
            box-shadow: 0 4px 14px rgba(5, 150, 105, 0.3);
        }

        .btn-register-submit:hover {
            background: linear-gradient(135deg, #047857 0%, #065f46 100%);
            box-shadow: 0 6px 18px rgba(5, 150, 105, 0.4);
        }
    </style>
</head>
<body>

<!-- MAIN LOGIN CARD -->
<div class="login-card">
    <div class="logo-badge" id="secretLogoTrigger" onclick="openRegisterModal()" title="Click to Register Admin Account">
        <i class="fa-solid fa-hospital-user"></i>
    </div>
    
    <div class="title-container">
        <h2 class="title-text" id="secretTitleTrigger" onclick="openRegisterModal()" style="cursor: pointer; transition: color 0.2s;" title="Click to Register Admin Account">CIMS</h2>
        <button type="button" class="hospital-emoji-btn" id="secretEmojiTrigger" onclick="openRegisterModal()" title="Click to Register Admin Account">
            🏥
        </button>
    </div>
    <p>Sign in to access your administration portal</p>

    <?php if(!empty($reg_success)): ?>
        <div class="alert alert-success">
            <i class="fa-solid fa-circle-check fa-lg"></i>
            <div><?php echo htmlspecialchars($reg_success); ?></div>
        </div>
    <?php endif; ?>

    <?php if(!empty($error)): ?>
        <div class="alert alert-danger">
            <i class="fa-solid fa-circle-exclamation fa-lg"></i>
            <div><?php echo htmlspecialchars($error); ?></div>
        </div>
    <?php endif; ?>

    <form id="loginForm" method="POST" action="login.php" novalidate>
        <div class="form-group">
            <label for="username">Administrator Username</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-user"></i>
                <input type="text" id="username" name="username" value="<?php echo htmlspecialchars($prefilled_username); ?>" placeholder="Enter username" autofocus autocomplete="off">
            </div>
        </div>

        <div class="form-group">
            <label for="password">Password</label>
            <div class="input-wrapper">
                <i class="fa-solid fa-lock"></i>
                <input type="password" id="password" name="password" placeholder="Enter password">
            </div>
        </div>

        <button type="submit" name="login" class="btn-submit">
            <i class="fa-solid fa-right-to-bracket"></i> Login to Portal
        </button>

        <div class="discreet-footer">
            <span>&copy; <?php echo date('Y'); ?> School Health & Wellness Clinic</span> &bull; 
            <span class="discreet-link" onclick="openRegisterModal()" title="Secret Admin Registration Portal">Authorized Access</span>
        </div>
    </form>
</div>

<!-- ========================================================= -->
<!-- POPUP MODAL: SECRET ADMIN REGISTRATION FORM               -->
<!-- ========================================================= -->
<div id="adminRegModal" class="modal-overlay" style="display: <?php echo $show_register_modal ? 'flex' : 'none'; ?>;">
    <div class="modal-card">
        <div class="modal-header-bar">
            <h3><i class="fa-solid fa-user-shield"></i> Secret Admin Registration</h3>
            <button type="button" class="modal-close-btn" onclick="closeRegisterModal()">&times;</button>
        </div>

        <div class="modal-body">
            <div class="secret-badge">
                <i class="fa-solid fa-shield-halved" style="color:#ca8a04; font-size:18px;"></i>
                <div>
                    <strong>Master Authorization Required</strong><br>
                    <span style="font-weight:500; font-size:11.5px; opacity:0.9;">Enter the secret admin passcode to register a new administrator account.</span>
                </div>
            </div>

            <?php if(!empty($reg_error)): ?>
                <div class="alert alert-danger">
                    <i class="fa-solid fa-triangle-exclamation fa-lg"></i>
                    <div><?php echo htmlspecialchars($reg_error); ?></div>
                </div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="form-group">
                    <label for="reg_fullname">Full Name / Nurse Title *</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-id-card"></i>
                        <input type="text" id="reg_fullname" name="reg_fullname" placeholder="e.g. Nurse Maria Santos" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="reg_username">New Admin Username *</label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-user-plus"></i>
                        <input type="text" id="reg_username" name="reg_username" placeholder="Choose a username" required autocomplete="off">
                    </div>
                </div>

                <div style="display:grid; grid-template-columns:1fr 1fr; gap:12px;">
                    <div class="form-group">
                        <label for="reg_password">Password *</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-lock"></i>
                            <input type="password" id="reg_password" name="reg_password" placeholder="Min 4 chars" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="reg_confirm_password">Confirm Password *</label>
                        <div class="input-wrapper">
                            <i class="fa-solid fa-check-double"></i>
                            <input type="password" id="reg_confirm_password" name="reg_confirm_password" placeholder="Re-type" required>
                        </div>
                    </div>
                </div>

                <div class="form-group" style="margin-bottom:24px;">
                    <label for="reg_secret_code" style="color:#854d0e;">
                        <i class="fa-solid fa-key" style="color:#ca8a04;"></i> Secret Admin Passcode *
                    </label>
                    <div class="input-wrapper">
                        <i class="fa-solid fa-fingerprint" style="color:#ca8a04;"></i>
                        <input type="password" id="reg_secret_code" name="reg_secret_code" placeholder="Enter Secret Code (e.g. CLINIC-ADMIN-2026)" required autocomplete="off" style="border-color:#facc15; background:#fefce8; font-weight:700; letter-spacing:1px;">
                    </div>
                    <small style="color:#64748b; font-size:11.5px; margin-top:4px; display:block;">
                        🔑 <em>Default Passcode: <code>CLINIC-ADMIN-2026</code> (or system PIN: <code>1234</code>)</em>
                    </small>
                </div>

                <div style="display:flex; gap:10px;">
                    <button type="submit" name="register_admin" class="btn-submit btn-register-submit" style="flex:2;">
                        <i class="fa-solid fa-user-check"></i> Register Admin Account
                    </button>
                    <button type="button" class="btn-submit" onclick="closeRegisterModal()" style="flex:1; background:#64748b; box-shadow:none;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
// Secret Triggers List
const secretTriggers = ['clinic-admin-2026', 'register', 'newadmin', 'createadmin', '/register', 'admin:register', 'registeradmin', 'signup', '1234', 'secret'];

function openRegisterModal() {
    const modal = document.getElementById('adminRegModal');
    if (modal) {
        modal.style.display = 'flex';
        const fullnameInput = document.getElementById('reg_fullname');
        if (fullnameInput) fullnameInput.focus();
    }
}

function closeRegisterModal() {
    const modal = document.getElementById('adminRegModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

// -------------------------------------------------------------
// Secret Trigger Method 1: Typing Secret Keywords in Username Box
// -------------------------------------------------------------
const usernameInput = document.getElementById('username');
const loginForm = document.getElementById('loginForm');

function checkAndOpenModal() {
    if (!usernameInput) return false;
    const val = usernameInput.value.trim().toLowerCase();
    if (secretTriggers.includes(val)) {
        usernameInput.value = '';
        openRegisterModal();
        return true;
    }
    return false;
}

if (usernameInput) {
    usernameInput.addEventListener('input', checkAndOpenModal);
    usernameInput.addEventListener('change', checkAndOpenModal);
}

if (loginForm) {
    loginForm.addEventListener('submit', function(e) {
        if (checkAndOpenModal()) {
            e.preventDefault();
            return false;
        }
    });
}

// -------------------------------------------------------------
// Secret Trigger Method 2: Click Clinic Badge, Title, or Emoji
// -------------------------------------------------------------
const logoTrigger = document.getElementById('secretLogoTrigger');
const emojiTrigger = document.getElementById('secretEmojiTrigger');
const titleTrigger = document.getElementById('secretTitleTrigger');

if (logoTrigger) logoTrigger.addEventListener('click', openRegisterModal);
if (emojiTrigger) emojiTrigger.addEventListener('click', openRegisterModal);
if (titleTrigger) titleTrigger.addEventListener('click', openRegisterModal);

// -------------------------------------------------------------
// Secret Trigger Method 3: Keyboard Shortcut (Ctrl + Shift + A)
// -------------------------------------------------------------
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeRegisterModal();
    }
    if (e.ctrlKey && e.shiftKey && (e.key === 'A' || e.key === 'a')) {
        e.preventDefault();
        openRegisterModal();
    }
});

// Close modal when clicking dark backdrop outside the card
window.addEventListener('click', function(e) {
    const modal = document.getElementById('adminRegModal');
    if (e.target === modal) {
        closeRegisterModal();
    }
});
</script>

</body>
</html>
