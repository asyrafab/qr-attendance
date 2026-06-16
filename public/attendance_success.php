<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$participant = getParticipantFromSession();
if (!$participant) {
    redirect(BASE_URL . '/public/scan.php');
}

$assessmentRequired = !empty($_SESSION['last_assessment_required']);
$attendanceId       = (int)($_SESSION['last_attendance_id'] ?? 0);
$sessionTitle       = $_SESSION['last_session_title']   ?? '';
$sessionCode        = $_SESSION['last_session_code']    ?? '';
$sessionDate        = $_SESSION['last_session_date']    ?? '';
$attendanceTime     = $_SESSION['last_attendance_time'] ?? date('Y-m-d H:i:s');

unset($_SESSION['last_assessment_required'],
      $_SESSION['last_session_title'],
      $_SESSION['last_session_code'],
      $_SESSION['last_session_date'],
      $_SESSION['last_attendance_time']);
// Note: last_attendance_id stays until assessment_form.php uses it

// Build WhatsApp share message
$waDate = $sessionDate ? date('d/m/Y', strtotime($sessionDate)) : date('d/m/Y');
$waTime = date('H:i', strtotime($attendanceTime));
$waMsg  = "Saya telah mendaftar kehadiran untuk:\n\n"
        . ($sessionTitle ? "📋 *{$sessionTitle}*\n" : '')
        . ($sessionCode  ? "🔖 Kod: {$sessionCode}\n" : '')
        . "📅 Tarikh: {$waDate}\n"
        . "⏰ Masa: {$waTime}\n\n"
        . "✅ Disahkan melalui MBSP QR Attendance";
$waUrl  = 'https://wa.me/?text=' . rawurlencode($waMsg);

$pageTitle   = 'Kehadiran Berjaya';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="public-card text-center">
    <div class="mb-3">
        <i class="bi bi-check-circle-fill text-success" style="font-size:4rem;"></i>
    </div>
    <h4 class="fw-bold text-success">Kehadiran Berjaya Direkodkan!</h4>
    <p class="text-muted mt-2 mb-0">
        Terima kasih, <strong><?= e($participant['full_name']) ?></strong>.
    </p>
    <p class="text-muted small">Kehadiran anda telah disahkan dan direkodkan dalam sistem.</p>

    <hr>

    <div class="text-start small">
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Nama</span>
            <span><?= e($participant['full_name']) ?></span>
        </div>
        <?php if ($participant['user_type'] === 'INTERNAL'): ?>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">ID Staf</span>
            <span><?= e($participant['staff_id'] ?: '—') ?></span>
        </div>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Jabatan</span>
            <span><?= e($participant['department'] ?: '—') ?></span>
        </div>
        <?php else: ?>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Agensi</span>
            <span><?= e($participant['agency'] ?: '—') ?></span>
        </div>
        <?php endif; ?>
        <?php if ($sessionTitle): ?>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Sesi</span>
            <span><?= e($sessionTitle) ?></span>
        </div>
        <?php endif; ?>
        <div class="confirm-detail-row">
            <span class="confirm-detail-label">Masa Daftar</span>
            <span><?= e(date('d/m/Y H:i', strtotime($attendanceTime))) ?></span>
        </div>
    </div>

    <?php if ($assessmentRequired && $attendanceId > 0): ?>
    <hr class="my-3">
    <a href="<?= BASE_URL ?>/public/assessment_form.php"
       class="btn btn-primary w-100 py-3 fw-bold" style="font-size:1.05rem;">
        <i class="bi bi-clipboard2-check me-2 fs-5"></i>Isi Borang Penilaian
    </a>
    <p class="text-muted small mt-2 mb-3 text-center">Sila luangkan masa untuk mengisi borang penilaian program ini.</p>
    <?php else: ?>
    <div class="mt-3 mb-3 text-muted small">
        <i class="bi bi-info-circle me-1"></i>Anda boleh tutup halaman ini.
    </div>
    <?php endif; ?>

    <!-- WhatsApp share -->
    <a href="<?= e($waUrl) ?>" target="_blank" rel="noopener"
       class="btn btn-outline-success w-100">
        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" fill="currentColor"
             class="me-2" viewBox="0 0 16 16" style="vertical-align:-.2em;">
            <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
        </svg>
        Kongsi via WhatsApp
    </a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
