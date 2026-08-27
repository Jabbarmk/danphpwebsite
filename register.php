<?php
if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'config.php';

if (isset($_SESSION['user_id'], $_SESSION['role']) && $_SESSION['role'] === 'user') {
    header("Location: ./"); exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name = trim($_POST['full_name'] ?? '');
    $email     = trim($_POST['email'] ?? '');
    $password  = $_POST['password'] ?? '';
    $confirm   = $_POST['confirm_password'] ?? '';

    if (empty($full_name) || empty($email) || empty($password)) {
        $error = "All fields are required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Please enter a valid email address.";
    } elseif (strlen($password) < 6) {
        $error = "Password must be at least 6 characters.";
    } elseif ($password !== $confirm) {
        $error = "Passwords do not match.";
    } else {
        // Check duplicate email
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $error = "This email is already registered. <a href='login.php' class='underline font-bold'>Sign in</a>";
        } else {
            $username = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $full_name)) . rand(100,999);
            $hash = password_hash($password, PASSWORD_DEFAULT);
            try {
                $stmt = $pdo->prepare("INSERT INTO users (username, email, full_name, password, role, is_active) VALUES (?,?,?,?,'user',1)");
                $stmt->execute([$username, $email, $full_name, $hash]);
            } catch (PDOException $e) {
                // Fallback: columns not migrated yet — insert without full_name/is_active
                $stmt = $pdo->prepare("INSERT INTO users (username, email, password, role) VALUES (?,?,?,'user')");
                $stmt->execute([$username, $email, $hash]);
            }
            $success = "Account created! You can now sign in.";
        }
    }
}

$page_title = 'Create Account';
include 'includes/header.php';
?>

<main class="max-w-md mx-auto px-6 py-16 min-h-screen">
    <div class="bg-white rounded-2xl shadow-lg border border-border-light p-8">
        <h1 class="text-2xl font-black uppercase text-primary mb-2">Create Account</h1>
        <p class="text-sm text-text-muted mb-8">Join us and start ordering today.</p>

        <?php if ($error): ?>
        <div class="bg-red-50 text-red-600 p-4 rounded-lg mb-6 border border-red-200 flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-base">error</span><?php echo $error; ?>
        </div>
        <?php endif; ?>
        <?php if ($success): ?>
        <div class="bg-green-50 text-green-700 p-4 rounded-lg mb-6 border border-green-200 flex items-center gap-2 text-sm">
            <span class="material-symbols-outlined text-base">check_circle</span><?php echo $success; ?>
            <a href="login" class="ml-2 font-bold underline">Sign in now</a>
        </div>
        <?php endif; ?>

        <?php if (!$success): ?>
        <form method="POST" class="space-y-5">
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Full Name</label>
                <input type="text" name="full_name" required value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Email Address</label>
                <input type="email" name="email" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Password</label>
                <input type="password" name="password" required minlength="6"
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <div>
                <label class="block text-sm font-bold text-text-muted mb-2">Confirm Password</label>
                <input type="password" name="confirm_password" required
                    class="w-full bg-surface-dark border border-border-light rounded-lg px-4 py-3 text-text-main focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-all">
            </div>
            <button type="submit" class="w-full py-3 bg-primary text-white font-black uppercase rounded-full hover:shadow-lg hover:-translate-y-0.5 transition-all flex items-center justify-center gap-2">
                Create Account
                <span class="material-symbols-outlined">person_add</span>
            </button>
        </form>
        <?php endif; ?>

        <p class="text-center text-sm text-text-muted mt-6">
            Already have an account? <a href="login" class="text-primary font-bold hover:underline">Sign in</a>
        </p>
    </div>
</main>

<?php include 'includes/footer.php'; ?>
