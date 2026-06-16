<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$sessionCode = getCurrentSessionCode();
if (!$sessionCode) {
    redirect(BASE_URL . '/public/scan.php');
}

if (!isParticipantLoggedIn()) {
    redirect(BASE_URL . '/public/select_user_type.php');
}

$pdo         = getDB();
$session     = getSessionByCode($pdo, $sessionCode);
$participant = getParticipantFromSession();

if (!$session || $session['status'] !== 'ACTIVE' || !$participant) {
    redirect(BASE_URL . '/public/scan.php');
}

// Check if already attended
$isDuplicate = checkDuplicateAttendance($pdo, (int)$session['id'], (int)$participant['id']);

$csrfToken   = generateCsrfToken();
$pageTitle   = 'Sahkan Kehadiran';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center mb-3">
    <i class="bi bi-person-check text-mbsp-blue" style="font-size:2.5rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-1">Pengesahan Kehadiran</h5>
</div>

<?php if ($isDuplicate): ?>
    <div class="alert alert-warning">
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>Kehadiran sudah direkodkan.</strong><br>
        Anda telah mendaftar kehadiran untuk sesi ini sebelum ini.
    </div>
    <div class="public-card text-center">
        <i class="bi bi-check-circle-fill text-success" style="font-size:2.5rem;"></i>
        <p class="mt-2 mb-0">Terima kasih, <strong><?= e($participant['full_name']) ?></strong>!</p>
    </div>
<?php else: ?>

<div class="public-card">
    <p class="text-muted small text-uppercase fw-semibold mb-2">Maklumat Anda</p>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Nama</span>
        <span><?= e($participant['full_name']) ?></span>
    </div>
    <?php if ($participant['user_type'] === 'INTERNAL' && $participant['staff_id']): ?>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">ID Staf</span>
        <span><?= e($participant['staff_id']) ?></span>
    </div>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Jabatan</span>
        <span><?= e($participant['department'] ?: '-') ?></span>
    </div>
    <?php else: ?>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Agensi</span>
        <span><?= e($participant['agency'] ?: '-') ?></span>
    </div>
    <?php endif; ?>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">No. Tel</span>
        <span><?= e($participant['phone'] ?: '-') ?></span>
    </div>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Email</span>
        <span><?= e($participant['email'] ?: '-') ?></span>
    </div>
</div>

<div class="public-card mt-3">
    <p class="text-muted small text-uppercase fw-semibold mb-2">Maklumat Sesi</p>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Sesi</span>
        <span><span class="session-badge"><?= e($session['session_code']) ?></span></span>
    </div>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Tajuk</span>
        <span><?= e($session['title']) ?></span>
    </div>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Tarikh</span>
        <span><?= e(date('d/m/Y', strtotime($session['session_date']))) ?></span>
    </div>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Masa</span>
        <span><?= e(substr($session['start_time'],0,5)) ?> – <?= e(substr($session['end_time'],0,5)) ?></span>
    </div>
    <?php if ($session['venue']): ?>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Tempat</span>
        <span><?= e($session['venue']) ?></span>
    </div>
    <?php endif; ?>
</div>

<form method="POST" action="<?= BASE_URL ?>/public/submit_attendance.php">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <!-- Hidden GPS fields — filled by app.js -->
    <input type="hidden" name="gps_latitude"  id="gps_latitude">
    <input type="hidden" name="gps_longitude" id="gps_longitude">

    <button type="submit" class="btn btn-success w-100 py-3 fw-bold mt-3" style="font-size:1.1rem;">
        <i class="bi bi-check2-circle me-2 fs-5"></i>Sahkan Kehadiran
    </button>
</form>

<div id="gpsStatus" class="text-center mt-2" style="font-size:.8rem;min-height:1.2rem;"></div>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
