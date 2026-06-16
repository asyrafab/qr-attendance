<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Only accept POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/public/scan.php');
}

$sessionCode = getCurrentSessionCode();
if (!$sessionCode) {
    redirect(BASE_URL . '/public/scan.php');
}

if (!isParticipantLoggedIn()) {
    redirect(BASE_URL . '/public/select_user_type.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirect(BASE_URL . '/public/confirm_attendance.php');
}

$pdo         = getDB();
$session     = getSessionByCode($pdo, $sessionCode);
$participant = getParticipantFromSession();

if (!$session || !$participant) {
    redirect(BASE_URL . '/public/scan.php');
}

if ($session['status'] !== 'ACTIVE') {
    $pageTitle   = 'Sesi Tidak Aktif';
    $isAdminPage = false;
    include __DIR__ . '/../includes/header.php';
    echo '<div class="public-card"><div class="alert alert-warning">Sesi ini sudah ditutup. Kehadiran tidak dapat direkodkan.</div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$sessionId     = (int)$session['id'];
$participantId = (int)$participant['id'];

if (checkDuplicateAttendance($pdo, $sessionId, $participantId)) {
    $pageTitle   = 'Kehadiran Sedia Ada';
    $isAdminPage = false;
    include __DIR__ . '/../includes/header.php';
    echo '<div class="public-card"><div class="alert alert-warning"><i class="bi bi-exclamation-triangle me-2"></i>Kehadiran sudah direkodkan untuk sesi ini.</div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$assessmentStatus = $session['assessment_required'] ? 'PENDING' : 'NOT_REQUIRED';
$ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);

$stmt = $pdo->prepare(
    "INSERT INTO attendance_records
     (session_id, participant_id, assessment_status, ip_address, user_agent, attendance_time)
     VALUES (?, ?, ?, ?, ?, NOW())"
);

try {
    $stmt->execute([$sessionId, $participantId, $assessmentStatus, $ip, $ua]);
} catch (PDOException $e) {
    // Unique constraint violation = duplicate
    $pageTitle   = 'Kehadiran Sedia Ada';
    $isAdminPage = false;
    include __DIR__ . '/../includes/header.php';
    echo '<div class="public-card"><div class="alert alert-warning">Kehadiran sudah direkodkan untuk sesi ini.</div></div>';
    include __DIR__ . '/../includes/footer.php';
    exit;
}

$attendanceId = (int)$pdo->lastInsertId();

logAudit($pdo, 'attendance_recorded',
    "Kehadiran '{$participant['full_name']}' direkodkan untuk sesi {$session['session_code']}.",
    null, $participantId);

// Update GPS if provided
$lat = $_POST['gps_latitude']  ?? '';
$lng = $_POST['gps_longitude'] ?? '';
if ($lat !== '' && $lng !== '') {
    $pdo->prepare("UPDATE attendance_records SET gps_latitude = ?, gps_longitude = ? WHERE id = ?")
        ->execute([$lat, $lng, $attendanceId]);
}

// Store for attendance_success and assessment_form
$_SESSION['last_attendance_id']       = $attendanceId;
$_SESSION['last_assessment_required'] = (bool)$session['assessment_required'];
$_SESSION['last_session_title']       = $session['title'];
$_SESSION['last_session_code']        = $session['session_code'];
$_SESSION['last_session_date']        = $session['session_date'];
$_SESSION['last_attendance_time']     = date('Y-m-d H:i:s');

// Send email confirmation (non-blocking — failure does not affect attendance)
sendAttendanceEmail($participant, $session, $_SESSION['last_attendance_time']);

// Clear current session code after successful recording
unset($_SESSION['current_session_code']);

redirect(BASE_URL . '/public/attendance_success.php');
