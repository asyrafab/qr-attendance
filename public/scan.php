<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$sessionCode = strtoupper(trim($_GET['session_code'] ?? ''));

if ($sessionCode === '') {
    $pageTitle   = 'QR Tidak Sah';
    $isAdminPage = false;
    include __DIR__ . '/../includes/header.php';
    echo '<div class="public-card"><div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Kod sesi tidak ditemui dalam pautan ini.</div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$pdo     = getDB();
$session = getSessionByCode($pdo, $sessionCode);

if (!$session) {
    $pageTitle   = 'Sesi Tidak Dijumpai';
    $isAdminPage = false;
    include __DIR__ . '/../includes/header.php';
    echo '<div class="public-card"><div class="alert alert-danger"><i class="bi bi-x-circle me-2"></i>Sesi <strong>' . e($sessionCode) . '</strong> tidak dijumpai dalam sistem.</div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

if ($session['status'] !== 'ACTIVE') {
    $msg = $session['status'] === 'CANCELLED'
        ? 'Sesi ini telah dibatalkan.'
        : 'Sesi ini telah ditutup. Pendaftaran kehadiran tidak lagi diterima.';
    $pageTitle   = 'Sesi Tidak Aktif';
    $isAdminPage = false;
    include __DIR__ . '/../includes/header.php';
    echo '<div class="public-card"><div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>' . e($msg) . '</div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

// Store session code for this attendance flow
setCurrentSessionCode($sessionCode);

// If participant already identified, go directly to confirmation
if (isParticipantLoggedIn()) {
    redirect(BASE_URL . '/public/confirm_attendance.php');
}

redirect(BASE_URL . '/public/select_user_type.php');
