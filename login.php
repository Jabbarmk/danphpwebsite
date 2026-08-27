<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

// Already logged in
if (isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'user') {
    header("Location: ./"); exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please enter your email and password.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'user' AND is_active = 1");
            $stmt->execute([$email]);
        } catch (PDOException $e) {
            // is_active column not yet migrated — query without it
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND role = 'user'");
            $stmt->execute([$email]);
        }
        $user = $stmt->fetch();

        if ($user && password_verify($password, $user['password'])) {
            $_SESSION['user_id']   = $user['id'];
            $_SESSION['user_name'] = ($user['full_name'] ?? '') ?: $user['username'];
            $_SESSION['role']      = 'user';
            $redirect = $_GET['redirect'] ?? './';
            // Only allow a same-site relative path here. Without this check, a link like
            // login?redirect=https://evil.example/x would send the user straight to a
            // phishing page right after they authenticate on the real site - an open redirect.
            if (strpos($redirect, ':') !== false || substr($redirect, 0, 2) === '//' || substr($redirect, 0, 1) === '/') {
                $redirect = './';
            }
            header("Location: " . $redirect); exit;
        } else {
            $error = "Invalid email or password.";
        }
    }
}

$page_title = 'Sign In';
include 'includes/header.php';
?>

<main class="max-w-md mx-auto px-6 py-16 min-h-screen">
    <div class="bg-white rounded-2xl shadow-lg border border-border-light p-8">
        <h1 class="text-2xl font-black uppercase text-primary mb-2">Sign In</h1>
        <p class="text-sm text-text-muted mb-8">Welcome back! Enter your credentials to continue.</p>

        <?php if ($error): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-200 flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-base">error</span><?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Email Address</label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Password</label>
                <input type="password" name="password" required
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <div class="flex justify-end">
                <a href="forgot_password" class="text-xs text-primary font-bold hover:underline">Forgot password?</a>
            </div>
            <button type="submit" class="w-full py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                Sign In
                <span class="material-symbols-outlined">login</span>
            </button>
        </form>

        <p class="text-center text-sm text-text-muted mt-6">
            Don't have an account? <a href="register" class="text-primary font-bold hover:underline">Create one</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
