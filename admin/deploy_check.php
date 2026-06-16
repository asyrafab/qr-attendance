<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

// -------------------------------------------------------
// Collect all checks
// -------------------------------------------------------
$sections = [];

// --- PHP & Extensions ---
$ext = [];
foreach (['PDO', 'pdo_mysql', 'mbstring', 'json', 'openssl'] as $e) {
    $ok = extension_loaded($e);
    $ext[] = ['label' => $e, 'ok' => $ok, 'detail' => $ok ? 'Dimuatkan' : 'TIDAK ditemui'];
}
$phpVersionOk = version_compare(PHP_VERSION, '8.0.0', '>=');
array_unshift($ext, ['label' => 'PHP 8.0+', 'ok' => $phpVersionOk, 'detail' => PHP_VERSION]);
$sections[] = ['title' => 'PHP & Sambungan', 'icon' => 'bi-cpu', 'checks' => $ext];

// --- Filesystem ---
$qrDir    = dirname(__DIR__) . '/assets/qrcodes';
$qrExists = is_dir($qrDir);
$qrWrite  = $qrExists && is_writable($qrDir);

$sesPath  = session_save_path() ?: sys_get_temp_dir();
$sesWrite = is_writable($sesPath);

$fs = [
    ['label' => 'assets/qrcodes/ wujud',         'ok' => $qrExists, 'detail' => $qrExists ? realpath($qrDir) : 'Direktori tidak wujud'],
    ['label' => 'assets/qrcodes/ boleh ditulis',  'ok' => $qrWrite,  'detail' => $qrWrite  ? 'OK' : 'Tiada kebenaran tulis'],
    ['label' => 'Direktori sesi boleh ditulis',   'ok' => $sesWrite, 'detail' => $sesPath],
];
$sections[] = ['title' => 'Sistem Fail', 'icon' => 'bi-folder2-open', 'checks' => $fs];

// --- Security ---
$setupGone    = !file_exists(dirname(__DIR__) . '/setup.php');
$installedOk  = file_exists(dirname(__DIR__) . '/.installed');
$errDisplay   = ini_get('display_errors');
$errDisplayOk = ($errDisplay == '0' || strtolower((string)$errDisplay) === 'off');
$isProduction = defined('APP_ENV') && APP_ENV === 'production';
$baseUrlLocal = stripos(BASE_URL, 'localhost') !== false || stripos(BASE_URL, '127.0.0.1') !== false;

$sec = [
    ['label' => 'setup.php dipadamkan',             'ok' => $setupGone,   'detail' => $setupGone   ? 'Tiada' : 'MASIH ADA — padamkan segera!', 'warn' => true],
    ['label' => '.installed wujud (kunci pemasang)', 'ok' => $installedOk, 'detail' => $installedOk ? 'OK' : 'Tiada — jalankan setup.php dahulu'],
    ['label' => 'display_errors = Off',              'ok' => $errDisplayOk,'detail' => $errDisplayOk ? 'Off' : 'HIDUP — matikan untuk produksi', 'warn' => !$isProduction],
    ['label' => "APP_ENV = 'production'",            'ok' => $isProduction,'detail' => defined('APP_ENV') ? APP_ENV : 'tidak ditakrifkan', 'warn' => true],
    ['label' => 'BASE_URL bukan localhost',          'ok' => !$baseUrlLocal,'detail' => BASE_URL, 'warn' => true],
];
$sections[] = ['title' => 'Keselamatan & Persediaan', 'icon' => 'bi-shield-check', 'checks' => $sec];

// --- Database tables ---
$expectedTables = [
    'admin_users', 'participants', 'sessions', 'attendance_records',
    'participant_login_logs', 'assessment_questions', 'assessment_responses',
    'audit_log', 'staff_directory',
];
$existingTables = $pdo->query("SHOW TABLES")->fetchAll(PDO::FETCH_COLUMN);
$dbChecks = [];
foreach ($expectedTables as $t) {
    $ok = in_array($t, $existingTables, true);
    $dbChecks[] = ['label' => $t, 'ok' => $ok, 'detail' => $ok ? 'Wujud' : 'TIADA — jalankan migration SQL'];
}

// Admin user count
$adminCount = (int)$pdo->query("SELECT COUNT(*) FROM admin_users WHERE is_active = 1")->fetchColumn();
$dbChecks[] = ['label' => 'Admin aktif', 'ok' => $adminCount > 0, 'detail' => "$adminCount akaun"];

$sections[] = ['title' => 'Jadual Pangkalan Data', 'icon' => 'bi-database', 'checks' => $dbChecks];

// --- Overall status ---
$allOk = true;
foreach ($sections as $sec2) {
    foreach ($sec2['checks'] as $c) {
        if (!$c['ok'] && empty($c['warn'])) {
            $allOk = false;
            break 2;
        }
    }
}

$pageTitle   = 'Semakan Sistem';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-mbsp-blue"><i class="bi bi-activity me-2"></i>Semakan Sistem</h4>
    <a href="?<?= time() ?>" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-arrow-clockwise me-1"></i>Muat Semula
    </a>
</div>

<!-- Overall banner -->
<?php if ($allOk): ?>
<div class="alert alert-success d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div><strong>Semua semakan kritikal lulus.</strong> Sistem bersedia untuk digunakan.</div>
</div>
<?php else: ?>
<div class="alert alert-danger d-flex align-items-center gap-2 mb-4">
    <i class="bi bi-x-circle-fill fs-5"></i>
    <div><strong>Terdapat semakan yang gagal.</strong> Sila semak butiran di bawah dan betulkan sebelum menggunakan sistem secara langsung.</div>
</div>
<?php endif; ?>

<div class="row g-4">
<?php foreach ($sections as $section): ?>
<div class="col-lg-6">
    <div class="card border-0 shadow-sm h-100">
        <div class="card-header bg-white">
            <h6 class="mb-0 text-mbsp-blue">
                <i class="bi <?= $section['icon'] ?> me-2"></i><?= htmlspecialchars($section['title']) ?>
            </h6>
        </div>
        <div class="card-body p-0">
            <table class="table table-sm mb-0" style="font-size:.875rem;">
                <tbody>
                <?php foreach ($section['checks'] as $c):
                    $isWarn = !$c['ok'] && !empty($c['warn']);
                    $icon   = $c['ok'] ? 'bi-check-circle-fill text-success'
                            : ($isWarn ? 'bi-exclamation-triangle-fill text-warning'
                                       : 'bi-x-circle-fill text-danger');
                ?>
                <tr>
                    <td style="width:36px;" class="text-center ps-3">
                        <i class="bi <?= $icon ?>"></i>
                    </td>
                    <td class="fw-semibold"><?= htmlspecialchars($c['label']) ?></td>
                    <td class="text-muted text-end pe-3 small"><?= htmlspecialchars($c['detail']) ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endforeach; ?>
</div>

<!-- Server info -->
<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white">
        <h6 class="mb-0 text-mbsp-blue"><i class="bi bi-info-circle me-2"></i>Maklumat Pelayan</h6>
    </div>
    <div class="card-body p-0">
        <table class="table table-sm mb-0" style="font-size:.875rem;">
            <tbody>
                <tr><td class="ps-3 fw-semibold" style="width:200px;">PHP</td><td class="text-muted"><?= PHP_VERSION ?></td></tr>
                <tr><td class="ps-3 fw-semibold">Pelayan Web</td><td class="text-muted"><?= htmlspecialchars($_SERVER['SERVER_SOFTWARE'] ?? 'Tidak diketahui') ?></td></tr>
                <tr><td class="ps-3 fw-semibold">Sistem Operasi</td><td class="text-muted"><?= PHP_OS_FAMILY ?></td></tr>
                <tr><td class="ps-3 fw-semibold">BASE_URL</td><td class="text-muted"><?= htmlspecialchars(BASE_URL) ?></td></tr>
                <tr><td class="ps-3 fw-semibold">APP_ENV</td><td class="text-muted"><?= htmlspecialchars(defined('APP_ENV') ? APP_ENV : '—') ?></td></tr>
                <tr><td class="ps-3 fw-semibold">Versi MySQL</td>
                    <td class="text-muted">
                        <?php
                        try { echo htmlspecialchars($pdo->query("SELECT VERSION()")->fetchColumn()); }
                        catch (Exception) { echo '—'; }
                        ?>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div class="text-muted small mt-3">
    <i class="bi bi-clock me-1"></i>
    Semakan dijalankan pada <?= date('d/m/Y H:i:s') ?>.
    Semakan bertanda <i class="bi bi-exclamation-triangle-fill text-warning"></i> adalah amaran pilihan (penting untuk persekitaran produksi).
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
