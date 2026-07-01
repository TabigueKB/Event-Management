<?php
require_once 'config.php';

$error = "";

// Hardcoded "Local Admin" credentials as required by the test's login instruction
$LOCAL_ADMIN_USER = "admin";
$LOCAL_ADMIN_PASS = "admin123";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username === $LOCAL_ADMIN_USER && $password === $LOCAL_ADMIN_PASS) {
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_name'] = "Local Admin";
        header("Location: index.php");
        exit();
    } else {
        $error = "Invalid username or password.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Login - Events Registration System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body class="login-bg d-flex align-items-center justify-content-center">
    <div class="card login-card shadow">
        <div class="card-body p-5">
            <h3 class="text-center mb-1 navy-text fw-bold">Events Registration System</h3>
            <p class="text-center text-muted mb-4">Please sign in as Local Admin</p>

            <?php if ($error): ?>
                <div class="alert alert-danger py-2"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="mb-3">
                    <label class="form-label">Username</label>
                    <input type="text" name="username" class="form-control" required autofocus>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <button type="submit" class="btn btn-navy w-100">Login</button>
            </form>
            <p class="text-center text-muted mt-3 small">
                Default credentials: <strong>admin</strong> / <strong>admin123</strong>
            </p>
        </div>
    </div>
</body>
</html>
