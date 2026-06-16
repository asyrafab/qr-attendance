<?php
/**
 * MBSP QR Attendance — Installer
 *
 * Run ONCE to initialise the database and create the first admin user.
 * The installer locks itself by writing a .installed file when done.
 * DELETE this file from the server after installation is confirmed.
 */

define('DB_HOST',    'localhost');
define('DB_NAME',    'qr_attendance');
define('DB_USER',    'root');
define('DB_PASS',    '');
define('DB_CHARSET', 'utf8mb4');
define('BASE_URL',   'http://localhost/qr-attendance');
define('APP_ENV',    'development');

$lockFile = __DIR__ . '/.installed';

// -------------------------------------------------------
// Already installed?
// -------------------------------------------------------
if (file_exists($lockFile)) {
?><!DOCTYPE html>
<html lang="ms"><head><meta charset="UTF-8"><title>Pemasangan Selesai</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
</head><body class="bg-light d-flex align-items-center justify-content-center" style="min-height:100vh;">
<div class="card shadow border-0 p-4 text-center" style="max-width:480px;width:100%;">
    <i class="bi bi-check-circle-fill text-success" style="font-size:3rem;"></i>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <h4 class="mt-3">Sistem telah dipasang</h4>
    <p class="text-muted">Fail <code>.installed</code> wujud. Pemasang ini tidak boleh dijalankan semula.</p>
    <a href="<?= BASE_URL ?>/admin/login.php" class="btn btn-primary mt-2">Pergi ke Log Masuk</a>
    <p class="text-danger small mt-3"><strong>Penting:</strong> Padamkan <code>setup.php</code> daripada pelayan!</p>
</div></body></html>
<?php
    exit;
}

// -------------------------------------------------------
// Helper: run a SQL file statement by statement
// -------------------------------------------------------
function runSqlFile(PDO $pdo, string $path): array
{
    $errors = [];
    if (!file_exists($path)) {
        return ["Fail SQL tidak ditemui: $path"];
    }

    $raw = file_get_contents($path);
    // Strip single-line comments
    $raw = preg_replace('/--[^\n]*/', '', $raw);
    // Strip block comments
    $raw = preg_replace('/\/\*.*?\*\//s', '', $raw);

    foreach (array_filter(array_map('trim', explode(';', $raw))) as $stmt) {
        try {
            $pdo->exec($stmt);
        } catch (PDOException $e) {
            // Ignore "already exists" errors (1050 = table exists, 1007 = db exists)
            if (!in_array($e->errorInfo[1] ?? 0, [1007, 1050])) {
                $errors[] = $e->getMessage();
            }
        }
    }

    return $errors;
}

// -------------------------------------------------------
// Pre-flight checks (always computed)
// -------------------------------------------------------
$checks = [];

// PHP version
$phpOk = version_compare(PHP_VERSION, '8.0.0', '>=');
$checks[] = ['label' => 'PHP 8.0+', 'ok' => $phpOk, 'detail' => PHP_VERSION];

// PDO extension
$pdoOk = extension_loaded('PDO');
$checks[] = ['label' => 'Sambungan PDO', 'ok' => $pdoOk, 'detail' => $pdoOk ? 'Dimuatkan' : 'Tidak ditemui'];

// PDO MySQL driver
$mysqlOk = extension_loaded('pdo_mysql');
$checks[] = ['label' => 'PDO MySQL', 'ok' => $mysqlOk, 'detail' => $mysqlOk ? 'Dimuatkan' : 'Tidak ditemui'];

// mbstring
$mbOk = extension_loaded('mbstring');
$checks[] = ['label' => 'mbstring', 'ok' => $mbOk, 'detail' => $mbOk ? 'Dimuatkan' : 'Tidak ditemui'];

// JSON
$jsonOk = extension_loaded('json');
$checks[] = ['label' => 'JSON', 'ok' => $jsonOk, 'detail' => $jsonOk ? 'Dimuatkan' : 'Tidak ditemui'];

// qrcodes directory writable
$qrDir  = __DIR__ . '/assets/qrcodes';
if (!is_dir($qrDir)) {
    @mkdir($qrDir, 0755, true);
}
$qrOk  = is_writable($qrDir);
$checks[] = ['label' => 'assets/qrcodes/ boleh ditulis', 'ok' => $qrOk, 'detail' => $qrOk ? 'OK' : 'Tidak boleh ditulis'];

// DB connection
$dbOk  = false;
$dbPdo = null;
$dbErr = '';
if ($pdoOk && $mysqlOk) {
    try {
        $dsn   = sprintf('mysql:host=%s;dbname=%s;charset=%s', DB_HOST, DB_NAME, DB_CHARSET);
        $dbPdo = new PDO($dsn, DB_USER, DB_PASS, [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => true,
        ]);
        $dbOk = true;
    } catch (PDOException $e) {
        $dbErr = $e->getMessage();
    }
}
$checks[] = ['label' => 'Sambungan pangkalan data', 'ok' => $dbOk, 'detail' => $dbOk ? 'Berjaya' : "Gagal: $dbErr"];

$canInstall = $phpOk && $pdoOk && $mysqlOk && $dbOk;

// -------------------------------------------------------
// POST: perform installation
// -------------------------------------------------------
$installErrors  = [];
$installSuccess = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $canInstall) {
    $adminUsername = trim($_POST['username'] ?? '');
    $adminFullName = trim($_POST['full_name'] ?? '');
    $adminPassword = $_POST['password'] ?? '';
    $adminConfirm  = $_POST['password_confirm'] ?? '';

    if ($adminUsername === '') $installErrors[] = 'Nama pengguna wajib diisi.';
    if ($adminFullName === '') $installErrors[] = 'Nama penuh wajib diisi.';
    if (strlen($adminPassword) < 8) $installErrors[] = 'Kata laluan mestilah sekurang-kurangnya 8 aksara.';
    if ($adminPassword !== $adminConfirm) $installErrors[] = 'Kata laluan tidak sepadan.';

    if (empty($installErrors)) {
        // Run all SQL migration files in order
        $sqlFiles = [
            'schema.sql',
            'phase2_update.sql',
            'phase3_update.sql',
            'phase5_update.sql',
            'phase7_update.sql',
        ];

        foreach ($sqlFiles as $file) {
            $errs = runSqlFile($dbPdo, __DIR__ . '/database/' . $file);
            foreach ($errs as $err) {
                $installErrors[] = "[$file] $err";
            }
        }

        if (empty($installErrors)) {
            // Create admin user (skip if username already exists)
            $exists = $dbPdo->prepare("SELECT id FROM admin_users WHERE username = ?");
            $exists->execute([$adminUsername]);
            if ($exists->fetch()) {
                $installErrors[] = "Nama pengguna '$adminUsername' sudah wujud. Pilih nama lain.";
            } else {
                $hash = password_hash($adminPassword, PASSWORD_DEFAULT);
                $dbPdo->prepare(
                    "INSERT INTO admin_users (username, password_hash, full_name) VALUES (?, ?, ?)"
                )->execute([$adminUsername, $hash, $adminFullName]);

                // Write lock file
                file_put_contents($lockFile, date('Y-m-d H:i:s') . "\n");
                $installSuccess = true;
            }
        }
    }
}

?><!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pemasangan Sistem — MBSP QR Attendance</title>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css">
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
<style>
body { background:#f0f4f8; }
.setup-card { max-width:680px; margin:2rem auto; }
.check-row { display:flex; align-items:center; gap:.75rem; padding:.4rem 0; border-bottom:1px solid #eee; }
.check-row:last-child { border:none; }
</style>
</head>
<body>
<div class="setup-card">

<?php if ($installSuccess): ?>
<!-- ===================== SUCCESS ===================== -->
<div class="card border-0 shadow-sm">
    <div class="card-body text-center py-5">
        <i class="bi bi-check-circle-fill text-success" style="font-size:3.5rem;"></i>
        <h3 class="mt-3 mb-1">Pemasangan Berjaya!</h3>
        <p class="text-muted">Pangkalan data dan akaun admin telah disiapkan.</p>
        <hr>
        <p class="text-danger fw-semibold">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            Penting: Padamkan fail <code>setup.php</code> daripada pelayan sebelum menggunakan sistem!
        </p>
        <a href="<?= BASE_URL ?>/admin/login.php" class="btn btn-primary btn-lg mt-2">
            <i class="bi bi-box-arrow-in-right me-2"></i>Pergi ke Log Masuk Admin
        </a>
    </div>
</div>

<?php else: ?>
<!-- ===================== INSTALLER ===================== -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white py-3">
        <div class="d-flex align-items-center gap-3">
            <div class="rounded-circle d-flex align-items-center justify-content-center bg-primary text-white"
                 style="width:48px;height:48px;flex-shrink:0;">
                <i class="bi bi-qr-code fs-4"></i>
            </div>
            <div>
                <h4 class="mb-0">Pemasangan MBSP QR Attendance</h4>
                <p class="text-muted small mb-0">Wizard pemasangan satu-kali</p>
            </div>
        </div>
    </div>
    <div class="card-body">

        <!-- Pre-flight checks -->
        <h6 class="fw-bold mb-3"><i class="bi bi-clipboard-check me-2 text-primary"></i>Semakan Prasyarat</h6>
        <?php foreach ($checks as $c): ?>
        <div class="check-row">
            <i class="bi <?= $c['ok'] ? 'bi-check-circle-fill text-success' : 'bi-x-circle-fill text-danger' ?> fs-5"></i>
            <span class="fw-semibold" style="min-width:240px;"><?= htmlspecialchars($c['label']) ?></span>
            <span class="text-muted small"><?= htmlspecialchars($c['detail']) ?></span>
        </div>
        <?php endforeach; ?>

        <?php if (!$canInstall): ?>
        <div class="alert alert-danger mt-3">
            <i class="bi bi-exclamation-triangle me-2"></i>
            Satu atau lebih prasyarat gagal. Sila betulkan sebelum meneruskan.
        </div>
        <?php else: ?>

        <hr class="my-4">

        <!-- Errors -->
        <?php if (!empty($installErrors)): ?>
        <div class="alert alert-danger">
            <strong>Ralat pemasangan:</strong>
            <ul class="mb-0 mt-2 ps-3">
                <?php foreach ($installErrors as $err): ?>
                <li><?= htmlspecialchars($err) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>

        <!-- Admin credentials form -->
        <h6 class="fw-bold mb-3"><i class="bi bi-person-gear me-2 text-primary"></i>Tetapkan Akaun Admin Pertama</h6>
        <form method="POST" action="">
            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Pengguna <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="username"
                       value="<?= htmlspecialchars($_POST['username'] ?? 'admin') ?>"
                       required autocomplete="off">
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Penuh <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="full_name"
                       value="<?= htmlspecialchars($_POST['full_name'] ?? 'System Administrator') ?>"
                       required>
            </div>
            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Kata Laluan <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" name="password"
                           minlength="8" required autocomplete="new-password"
                           placeholder="Min. 8 aksara">
                </div>
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Sahkan Kata Laluan <span class="text-danger">*</span></label>
                    <input type="password" class="form-control" name="password_confirm"
                           required autocomplete="new-password">
                </div>
            </div>

            <div class="alert alert-warning py-2 small">
                <i class="bi bi-info-circle me-1"></i>
                Tindakan ini akan mencipta pangkalan data dan semua jadual secara automatik.
                Proses ini hanya boleh dijalankan sekali.
            </div>

            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold" <?= $canInstall ? '' : 'disabled' ?>>
                <i class="bi bi-rocket-takeoff me-2"></i>Pasang Sekarang
            </button>
        </form>
        <?php endif; ?>

    </div>
</div>
<?php endif; ?>

<p class="text-center text-muted small">&copy; <?= date('Y') ?> Majlis Bandaraya Seberang Perai</p>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
