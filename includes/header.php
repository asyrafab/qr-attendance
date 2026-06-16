<?php
// Variables to set before including:
//   $pageTitle  (string)  - page title
//   $isAdminPage (bool)   - true = show admin nav, false = minimal public header
if (!isset($pageTitle))   { $pageTitle   = 'MBSP QR Attendance'; }
if (!isset($isAdminPage)) { $isAdminPage = false; }
?>
<!DOCTYPE html>
<html lang="ms">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?> | MBSP</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?= BASE_URL ?>/assets/css/style.css">
</head>
<body>

<?php if ($isAdminPage): ?>
<nav class="navbar navbar-expand-lg navbar-dark bg-mbsp-blue">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold" href="<?= BASE_URL ?>/admin/dashboard.php">
            <i class="bi bi-qr-code me-2"></i>MBSP QR Attendance
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="adminNav">
            <ul class="navbar-nav me-auto">
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/admin/dashboard.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/admin/session_list.php">
                        <i class="bi bi-calendar-event me-1"></i>Sesi
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/admin/create_session.php">
                        <i class="bi bi-plus-circle me-1"></i>Sesi Baru
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/admin/staff_directory.php">
                        <i class="bi bi-building me-1"></i>Direktori Staf
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/admin/report.php">
                        <i class="bi bi-bar-chart-line me-1"></i>Laporan
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/admin/audit_log.php">
                        <i class="bi bi-journal-text me-1"></i>Log Audit
                    </a>
                </li>
            </ul>
            <ul class="navbar-nav ms-auto">
                <li class="nav-item">
                    <span class="navbar-text text-light me-3">
                        <i class="bi bi-person-circle me-1"></i>
                        <?= e($_SESSION['admin_name'] ?? 'Admin') ?>
                    </span>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="<?= BASE_URL ?>/admin/logout.php">
                        <i class="bi bi-box-arrow-right me-1"></i>Log Keluar
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>
<div class="container-fluid mt-4">
<?php else: ?>
<div class="public-wrapper">
<?php endif; ?>
