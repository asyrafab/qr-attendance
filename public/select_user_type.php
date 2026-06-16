<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$sessionCode = getCurrentSessionCode();
if (!$sessionCode) {
    redirect(BASE_URL . '/public/scan.php');
}

$pdo     = getDB();
$session = getSessionByCode($pdo, $sessionCode);
if (!$session || $session['status'] !== 'ACTIVE') {
    redirect(BASE_URL . '/public/scan.php');
}

$pageTitle   = 'Pilih Jenis Pengguna';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center mb-3">
    <i class="bi bi-qr-code text-mbsp-blue" style="font-size:3rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-2"><?= e($session['title']) ?></h5>
    <p class="text-muted small mb-0"><?= e(date('d/m/Y', strtotime($session['session_date']))) ?>
        &bull; <?= e(substr($session['start_time'],0,5)) ?>–<?= e(substr($session['end_time'],0,5)) ?>
    </p>
    <?php if ($session['venue']): ?>
        <p class="text-muted small"><i class="bi bi-geo-alt me-1"></i><?= e($session['venue']) ?></p>
    <?php endif; ?>
</div>

<div class="public-card">
    <p class="text-center text-muted mb-4">Sila pilih jenis pengguna anda:</p>

    <a href="<?= BASE_URL ?>/public/internal_login.php" class="user-type-btn btn-internal text-decoration-none">
        <i class="bi bi-building fs-4"></i>
        <span>Saya Staf MBSP</span>
    </a>

    <a href="<?= BASE_URL ?>/public/external_login.php" class="user-type-btn btn-external text-decoration-none">
        <i class="bi bi-person-badge fs-4"></i>
        <span>Saya Peserta Luar</span>
    </a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
