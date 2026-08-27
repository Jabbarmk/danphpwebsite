<?php
session_start();
require_once __DIR__ . '/../config.php';

if (isset($_SESSION['user_id']) && ($_SESSION['role'] ?? '') === 'admin') {
    header("Location: ./");
    exit;
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['role'] === 'admin') {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            header("Location: ./");
            exit;
        } else {
            $error = "Access denied. Admins only.";
        }
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en" class="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login - AutoAccessory</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>body { font-family: 'Manrope', sans-serif; }</style>
    <script>
        tailwind.config = {
            darkMode: 'class',
            theme: {
                extend: {
                    colors: {
                        "primary": "#f2f20d",
                        "background-dark": "#0a0a05",
                        "surface-dark": "#181811",
                        "border-dark": "#393928",
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-background-dark text-white flex items-center justify-center min-h-screen p-4">

    <div class="bg-surface-dark border border-border-dark p-8 rounded-xl w-full max-w-md shadow-2xl">
        <div class="text-center mb-8">
            <h1 class="text-3xl font-black uppercase italic tracking-tight mb-2">Admin <span class="text-primary">Panel</span></h1>
            <p class="text-slate-400 text-sm">Sign in to manage your store</p>
        </div>

        <?php if ($error): ?>
            <div class="bg-red-500/20 text-red-500 p-3 rounded-lg mb-6 text-sm font-bold text-center border border-red-500/50">
                <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <form method="POST" class="space-y-6">
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Username</label>
                <input type="text" name="username" required class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
            </div>
            <div>
                <label class="block text-sm font-bold text-slate-400 mb-2">Password</label>
                <input type="password" name="password" required class="w-full bg-background-dark border border-border-dark rounded-lg px-4 py-3 text-white focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition-colors">
            </div>
            <button type="submit" class="w-full h-12 bg-primary text-background-dark font-black uppercase tracking-wider rounded-lg hover:brightness-110 transition-all shadow-lg shadow-primary/20">
                Sign In
            </button>
        </form>
        <div class="mt-6 text-center">
            <a href="../" class="text-sm text-slate-500 hover:text-white transition-colors">Back to Website</a>
        </div>
    </div>

</body>
</html>
