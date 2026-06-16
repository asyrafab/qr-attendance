<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect(BASE_URL . '/public/scan.php');
}

if (!isParticipantLoggedIn()) {
    redirect(BASE_URL . '/public/scan.php');
}

if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
    redirect(BASE_URL . '/public/assessment_form.php');
}

$attendanceId = (int)($_POST['attendance_id'] ?? 0);
if ($attendanceId <= 0) {
    redirect(BASE_URL . '/public/scan.php');
}

$pdo         = getDB();
$attendance  = getAttendanceById($pdo, $attendanceId);
$participant = getParticipantFromSession();

if (!$attendance || !$participant || (int)$attendance['participant_id'] !== (int)$participant['id']) {
    redirect(BASE_URL . '/public/scan.php');
}

// Idempotent — already submitted
if (hasSubmittedAssessment($pdo, $attendanceId)) {
    unset($_SESSION['last_attendance_id']);
    redirect(BASE_URL . '/public/assessment_success.php?already=1');
}

$questions = getAssessmentQuestions($pdo, (int)$attendance['session_id']);

// Validate required questions
$errors = [];
foreach ($questions as $q) {
    if (!$q['is_required']) continue;
    $fieldName = 'q' . $q['id'];
    if ($q['question_type'] === 'checkbox') {
        $val = $_POST[$fieldName] ?? [];
        if (empty($val)) {
            $errors[] = 'Soalan ' . $q['question_order'] . ' mesti dijawab.';
        }
    } else {
        $val = trim($_POST[$fieldName] ?? '');
        if ($val === '') {
            $errors[] = 'Soalan ' . $q['question_order'] . ' mesti dijawab.';
        }
    }
}

if (!empty($errors)) {
    $_SESSION['assessment_errors']   = $errors;
    $_SESSION['last_attendance_id']  = $attendanceId;
    redirect(BASE_URL . '/public/assessment_form.php');
}

// Insert responses
$insertStmt = $pdo->prepare(
    "INSERT IGNORE INTO assessment_responses (attendance_id, question_id, response_text) VALUES (?, ?, ?)"
);

foreach ($questions as $q) {
    $fieldName = 'q' . $q['id'];
    if ($q['question_type'] === 'checkbox') {
        $vals = $_POST[$fieldName] ?? [];
        $responseText = is_array($vals) ? implode(', ', array_map('trim', $vals)) : '';
    } else {
        $responseText = trim($_POST[$fieldName] ?? '');
    }
    if ($responseText !== '') {
        $insertStmt->execute([$attendanceId, $q['id'], $responseText]);
    }
}

// Mark assessment as submitted
$pdo->prepare("UPDATE attendance_records SET assessment_status = 'SUBMITTED' WHERE id = ?")
    ->execute([$attendanceId]);

$sessionForAudit = $pdo->prepare("SELECT session_code FROM sessions WHERE id = ?");
$sessionForAudit->execute([$attendance['session_id']]);
$codeForAudit = $sessionForAudit->fetchColumn() ?? '';
logAudit($pdo, 'assessment_submitted',
    "Penilaian dihantar oleh '{$participant['full_name']}' untuk sesi {$codeForAudit}.",
    null, (int)$participant['id']);

unset($_SESSION['last_attendance_id'], $_SESSION['last_assessment_required']);

redirect(BASE_URL . '/public/assessment_success.php');
