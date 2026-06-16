<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$sessionId = (int)($_GET['session_id'] ?? 0);
if ($sessionId <= 0) {
    redirect(BASE_URL . '/admin/session_list.php');
}

$stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
$stmt->execute([$sessionId]);
$session = $stmt->fetch();
if (!$session) {
    redirect(BASE_URL . '/admin/session_list.php');
}

$questions = getAssessmentQuestions($pdo, $sessionId);

// Fetch all submitted attendance records
$attStmt = $pdo->prepare(
    "SELECT a.id AS attendance_id, a.attendance_time,
            p.full_name, p.user_type, p.staff_id, p.department, p.unit, p.agency, p.position, p.phone, p.email
     FROM attendance_records a
     JOIN participants p ON p.id = a.participant_id
     WHERE a.session_id = ? AND a.assessment_status = 'SUBMITTED'
     ORDER BY a.attendance_time ASC"
);
$attStmt->execute([$sessionId]);
$attendees = $attStmt->fetchAll();

// Build a map: attendance_id → [question_id => response_text]
$respStmt = $pdo->prepare(
    "SELECT ar.attendance_id, ar.question_id, ar.response_text
     FROM assessment_responses ar
     JOIN attendance_records att ON att.id = ar.attendance_id
     WHERE att.session_id = ?"
);
$respStmt->execute([$sessionId]);
$responsesMap = [];
foreach ($respStmt->fetchAll() as $resp) {
    $responsesMap[$resp['attendance_id']][$resp['question_id']] = $resp['response_text'];
}

$filename = 'penilaian_' . $session['session_code'] . '_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Cache-Control: no-store, no-cache');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

// Build header: fixed columns + one per question
$header = ['Bil', 'Nama Penuh', 'Jenis', 'No. Staf / Agensi', 'Jabatan', 'Jawatan', 'No. Tel', 'Email', 'Masa Hadir'];
foreach ($questions as $i => $q) {
    $header[] = ($i + 1) . '. ' . $q['question_text'];
}
fputcsv($out, $header);

foreach ($attendees as $idx => $att) {
    $row = [
        $idx + 1,
        $att['full_name'],
        $att['user_type'] === 'INTERNAL' ? 'Dalaman (MBSP)' : 'Luar',
        $att['user_type'] === 'INTERNAL' ? ($att['staff_id'] ?? '') : ($att['agency'] ?? ''),
        $att['user_type'] === 'INTERNAL'
            ? trim(($att['department'] ?? '') . ($att['unit'] ? ' / ' . $att['unit'] : ''))
            : ($att['agency'] ?? ''),
        $att['position'] ?? '',
        $att['phone'] ?? '',
        $att['email'] ?? '',
        date('d/m/Y H:i:s', strtotime($att['attendance_time'])),
    ];

    foreach ($questions as $q) {
        $row[] = $responsesMap[$att['attendance_id']][$q['id']] ?? '';
    }

    fputcsv($out, $row);
}

fclose($out);
exit;
