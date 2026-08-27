<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';
require_once 'includes/mailer.php';

$step    = $_SESSION['fp_step'] ?? 'email'; // email | otp | reset
$error   = '';
$success = '';

// --- Step 1: Enter email, send OTP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_otp'])) {
    $email = trim($_POST['email'] ?? '');
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Enter a valid email address.";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND role = 'user'");
        $stmt->execute([$email]);
        if (!$stmt->fetch()) {
            $error = "No account found with that email.";
        } else {
            // Delete old OTPs for this email
            $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
            $otp = str_pad(random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $pdo->prepare("INSERT INTO password_resets (email, otp, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))")->execute([$email, $otp]);

            $subject = "Your Password Reset OTP — " . SITE_TITLE;
            $body = "<div style='font-family:sans-serif;max-width:480px;margin:0 auto;'>
                <h2 style='color:#1e3a8a;'>Password Reset</h2>
                <p>Your one-time password (OTP) is:</p>
                <div style='font-size:36px;font-weight:900;letter-spacing:12px;color:#1e3a8a;padding:16px 0;'>{$otp}</div>
                <p style='color:#888;font-size:13px;'>This code expires in 15 minutes. Do not share it with anyone.</p>
            </div>";

            send_email($email, $email, $subject, $body);
            $_SESSION['fp_email'] = $email;
            $_SESSION['fp_step']  = 'otp';
            $step = 'otp';
            $success = "OTP sent to your email address.";
        }
    }
}

// --- Step 2: Verify OTP ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_otp'])) {
    $otp   = trim($_POST['otp'] ?? '');
    $email = $_SESSION['fp_email'] ?? '';
    $stmt  = $pdo->prepare("SELECT * FROM password_resets WHERE email = ? AND otp = ? AND expires_at > NOW()");
    $stmt->execute([$email, $otp]);
    if (!$stmt->fetch()) {
        $error = "Invalid or expired OTP. Try again.";
        $step  = 'otp';
    } else {
        $_SESSION['fp_step']         = 'reset';
        $_SESSION['fp_otp_verified'] = true;
        $step = 'reset';
    }
}

// --- Step 3: Set new password ---
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset_password'])) {
    $email    = $_SESSION['fp_email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm  = $_POST['confirm_password'] ?? '';

    if (!($SESSION['fp_otp_verified'] ?? false) && !($_SESSION['fp_otp_verified'] ?? false)) {
        $error = "Session expired. Please start over.";
        $step  = 'email';
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
        $step  = 'reset';
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
        $step  = 'reset';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $pdo->prepare("UPDATE users SET password = ? WHERE email = ?")->execute([$hash, $email]);
        $pdo->prepare("DELETE FROM password_resets WHERE email = ?")->execute([$email]);
        unset($_SESSION['fp_step'], $_SESSION['fp_email'], $_SESSION['fp_otp_verified']);
        $step    = 'done';
        $success = "Password updated successfully!";
    }
}

$page_title = 'Forgot Password';
include 'includes/header.php';
?>

<main class="max-w-md mx-auto px-6 py-16 min-h-screen">
    <div class="bg-white rounded-2xl shadow-lg border border-border-light p-8">
        <h1 class="text-2xl font-black uppercase text-primary mb-2">Forgot Password</h1>
        <p class="text-sm text-text-muted mb-8">We'll send a 6-digit code to your email.</p>

        <?php if ($error): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-200 flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-base">error</span><?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="bg-green-50 text-green-700 p-4 rounded-lg mb-6 border border-green-200 flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-base">check_circle</span><?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>

        <?php if ($step === 'email'): ?>
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Your Email Address</label>
                <input type="email" name="email" required
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <button type="submit" name="send_otp" class="w-full py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                Send OTP <span class="material-symbols-outlined">send</span>
            </button>
        </form>

        <?php elseif ($step === 'otp'): ?>
        <p class="text-sm text-text-muted mb-6">Code sent to <strong><?php echo htmlspecialchars($_SESSION['fp_email'] ?? ''); ?></strong></p>
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Enter 6-Digit OTP</label>
                <input type="text" name="otp" required maxlength="6" pattern="\d{6}" autocomplete="one-time-code"
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main text-center text-2xl tracking-widest font-black focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <button type="submit" name="verify_otp" class="w-full py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all">
                Verify OTP
            </button>
        </form>
        <form method="POST" class="mt-3">
            <button type="submit" name="send_otp" class="text-sm text-primary font-bold hover:underline w-full text-center">
                Resend OTP
            </button>
            <input type="hidden" name="email" value="<?php echo htmlspecialchars($_SESSION['fp_email'] ?? ''); ?>">
        </form>

        <?php elseif ($step === 'reset'): ?>
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">New Password</label>
                <input type="password" name="password" required minlength="6"
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Confirm New Password</label>
                <input type="password" name="confirm_password" required
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <button type="submit" name="reset_password" class="w-full py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all">
                Update Password
            </button>
        </form>

        <?php elseif ($step === 'done'): ?>
        <div class="text-center py-4">
            <span class="material-symbols-outlined text-5xl text-secondary">check_circle</span>
            <p class="mt-4 font-bold text-text-main">Your password has been updated.</p>
            <a href="login" class="inline-block mt-6 px-8 py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg transition-all">Sign In</a>
        </div>
        <?php endif; ?>

        <p class="text-center text-sm text-text-muted mt-6">
            <a href="login" class="text-primary font-bold hover:underline">Back to Sign In</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
