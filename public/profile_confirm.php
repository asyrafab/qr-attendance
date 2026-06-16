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

// Log this profile lookup (Phase 2 — optional logging)
try {
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $pdo->prepare(
        "INSERT IGNORE INTO participant_login_logs (participant_id, session_code, ip_address)
         VALUES (?, ?, ?)"
    )->execute([$participant['id'], $sessionCode, $ip]);
} catch (PDOException $e) {
    // Table may not exist if phase2_update.sql was not run — silently ignore
}

$isInternal      = $participant['user_type'] === 'INTERNAL';
$fromDirectory   = !empty($_SESSION['staff_from_directory']);
if ($fromDirectory) unset($_SESSION['staff_from_directory']);

$pageTitle   = 'Sahkan Profil Anda';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<?php if ($fromDirectory): ?>
<div class="alert alert-info py-2 small mb-3">
    <i class="bi bi-building me-2"></i>
    Profil anda telah dicipta secara automatik daripada <strong>Direktori Staf MBSP</strong>.
    Sila semak dan tambah no. telefon atau email jika perlu.
</div>
<?php endif; ?>

<div class="text-center mb-3">
    <i class="bi bi-person-circle text-mbsp-blue" style="font-size:2.5rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-1">Profil Anda Dijumpai</h5>
    <p class="text-muted small">Sila semak maklumat anda sebelum meneruskan.</p>
</div>

<div class="public-card">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <span class="fw-semibold text-mbsp-blue">
            <i class="bi bi-person-badge me-1"></i>
            <?= $isInternal ? 'Staf MBSP' : 'Peserta Luar' ?>
        </span>
        <?php if ($isInternal): ?>
            <span class="badge badge-internal">INTERNAL</span>
        <?php else: ?>
            <span class="badge badge-external">EXTERNAL</span>
        <?php endif; ?>
    </div>

    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Nama Penuh</span>
        <span class="fw-semibold"><?= e($participant['full_name']) ?></span>
    </div>

    <?php if ($isInternal): ?>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">ID Staf</span>
            <span><?= e($participant['staff_id'] ?: '—') ?></span>
        </div>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Jabatan</span>
            <span><?= e($participant['department'] ?: '—') ?></span>
        </div>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Unit</span>
            <span><?= e($participant['unit'] ?: '—') ?></span>
        </div>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Jawatan</span>
            <span><?= e($participant['position'] ?: '—') ?></span>
        </div>
    <?php else: ?>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Agensi / Syarikat</span>
            <span><?= e($participant['agency'] ?: '—') ?></span>
        </div>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Jawatan</span>
            <span><?= e($participant['position'] ?: '—') ?></span>
        </div>
    <?php endif; ?>

    <div class="confirm-detail-row">
        <span class="confirm-detail-label">No. Telefon</span>
        <span>
            <?= e($participant['phone'] ?: '—') ?>
            <?php if (!$participant['phone']): ?>
                <span class="badge bg-warning text-dark ms-1">Tiada</span>
            <?php endif; ?>
        </span>
    </div>
    <div class="confirm-detail-row">
        <span class="confirm-detail-label">Email</span>
        <span>
            <?= e($participant['email'] ?: '—') ?>
            <?php if (!$participant['email']): ?>
                <span class="badge bg-warning text-dark ms-1">Tiada</span>
            <?php endif; ?>
        </span>
    </div>
</div>

<!-- Action buttons -->
<div class="d-grid gap-2 mt-2">
    <a href="<?= BASE_URL ?>/public/confirm_attendance.php"
       class="btn btn-success py-3 fw-bold" style="font-size:1.05rem;">
        <i class="bi bi-check2-circle me-2 fs-5"></i>Maklumat Betul, Teruskan
    </a>

    <a href="<?= BASE_URL ?>/public/profile_update.php"
       class="btn btn-outline-primary py-2">
        <i class="bi bi-pencil-square me-2"></i>Kemaskini Maklumat Profil
    </a>
</div>

<div class="text-center mt-3">
    <a href="<?= BASE_URL ?>/public/select_user_type.php" class="btn btn-link text-muted small">
        <i class="bi bi-arrow-left me-1"></i>Bukan saya? Log masuk semula
    </a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
