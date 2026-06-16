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

$records = $pdo->prepare(
    "SELECT a.attendance_time, a.assessment_status, a.ip_address,
            p.full_name, p.user_type, p.staff_id, p.department, p.unit,
            p.agency, p.position, p.phone, p.email
     FROM attendance_records a
     JOIN participants p ON p.id = a.participant_id
     WHERE a.session_id = ? AND a.attendance_status = 'PRESENT'
     ORDER BY a.attendance_time ASC"
);
$records->execute([$sessionId]);
$rows = $records->fetchAll();

$filename = 'kehadiran_' . $session['session_code'] . '_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Cache-Control: no-store, no-cache');

$out = fopen('php://output', 'w');

// UTF-8 BOM so Excel opens Malay characters correctly
fwrite($out, "\xEF\xBB\xBF");

// Header row
fputcsv($out, [
    'Bil',
    'Nama Penuh',
    'Jenis',
    'No. Staf / Agensi',
    'Jabatan / Unit',
    'Jawatan',
    'No. Tel',
    'Email',
    'Masa Hadir',
    'Status Penilaian',
]);

$statusLabel = [
    'SUBMITTED'    => 'Dihantar',
    'PENDING'      => 'Tertunggak',
    'NOT_REQUIRED' => 'Tidak Diperlukan',
];

foreach ($rows as $i => $r) {
    fputcsv($out, [
        $i + 1,
        $r['full_name'],
        $r['user_type'] === 'INTERNAL' ? 'Dalaman (MBSP)' : 'Luar',
        $r['user_type'] === 'INTERNAL' ? ($r['staff_id'] ?? '') : ($r['agency'] ?? ''),
        $r['user_type'] === 'INTERNAL' ? trim(($r['department'] ?? '') . ($r['unit'] ? ' / ' . $r['unit'] : '')) : ($r['agency'] ?? ''),
        $r['position'] ?? '',
        $r['phone'] ?? '',
        $r['email'] ?? '',
        date('d/m/Y H:i:s', strtotime($r['attendance_time'])),
        $statusLabel[$r['assessment_status']] ?? $r['assessment_status'],
    ]);
}

fclose($out);
exit;
