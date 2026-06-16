<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Already logged in
if (isAdminLoggedIn()) {
    redirect(BASE_URL . '/admin/dashboard.php');
}

$error = '';
if (!empty($_GET['timeout'])) {
    $error = 'Sesi anda telah tamat disebabkan tidak aktif. Sila log masuk semula.';
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak sah. Sila muat semula halaman.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === '' || $password === '') {
            $error = 'Sila masukkan nama pengguna dan kata laluan.';
        } else {
            $pdo  = getDB();
            $stmt = $pdo->prepare("SELECT * FROM admin_users WHERE username = ? AND is_active = 1");
            $stmt->execute([$username]);
            $admin = $stmt->fetch();

            if ($admin && password_verify($password, $admin['password_hash'])) {
                setAdminSession($admin);
                logAudit($pdo, 'admin_login', "Admin '{$admin['username']}' log masuk.", (int)$admin['id']);
                redirect(BASE_URL . '/admin/dashboard.php');
            } else {
                $ip = substr($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '', 0, 100);
                error_log("Failed admin login attempt for username '$username' from $ip");
                $error = 'Nama pengguna atau kata laluan tidak betul.';
            }
        }
    }
}

$csrfToken  = generateCsrfToken();
$pageTitle  = 'Log Masuk Admin';
$isAdminPage = false;
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Masuk Admin | MBSP QR Attendance</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
    <style>
        body { display: flex; align-items: center; justify-content: center; min-height: 100vh; }
        .login-card { width: 100%; max-width: 420px; }
    </style>
</head>
<body class="bg-mbsp-blue">
<div class="login-card">
    <div class="card shadow-lg border-0 rounded-3 p-4">
        <div class="text-center mb-4">
            <div class="bg-mbsp-blue rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                 style="width:64px;height:64px;">
                <i class="bi bi-qr-code text-white fs-2"></i>
            </div>
            <h4 class="fw-bold text-mbsp-blue mb-0">MBSP QR Attendance</h4>
            <p class="text-muted small">Panel Pentadbir</p>
        </div>

        <?php if ($error): ?>
            <div class="alert <?= !empty($_GET['timeout']) ? 'alert-warning' : 'alert-danger' ?> py-2">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label for="username" class="form-label">Nama Pengguna</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-person"></i></span>
                    <input type="text" class="form-control" id="username" name="username"
                           value="<?= e($_POST['username'] ?? '') ?>"
                           required autofocus autocomplete="username">
                </div>
            </div>

            <div class="mb-4">
                <label for="password" class="form-label">Kata Laluan</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-lock"></i></span>
                    <input type="password" class="form-control" id="password" name="password"
                           required autocomplete="current-password">
                </div>
            </div>

            <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold" style="background:var(--mbsp-blue);border-color:var(--mbsp-blue);">
                <i class="bi bi-box-arrow-in-right me-2"></i>Log Masuk
            </button>
        </form>
    </div>
    <p class="text-center text-white-50 small mt-3">
        &copy; <?= date('Y') ?> Majlis Bandaraya Seberang Perai
    </p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
