<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

// Filters (same as report.php)
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to']   ?? '');
$status   = trim($_GET['status']    ?? '');

$dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) ? $dateFrom : '';
$dateTo   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)   ? $dateTo   : '';
$status   = in_array($status, ['ACTIVE','CLOSED','CANCELLED']) ? $status : '';

$where  = [];
$params = [];
if ($dateFrom) { $where[] = 's.session_date >= ?'; $params[] = $dateFrom; }
if ($dateTo)   { $where[] = 's.session_date <= ?'; $params[] = $dateTo; }
if ($status)   { $where[] = 's.status = ?';        $params[] = $status; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$rows = $pdo->prepare(
    "SELECT s.session_code, s.title, s.session_type, s.session_date,
            s.start_time, s.end_time, s.venue, s.organizer, s.status,
            s.assessment_required,
            COUNT(a.id)                                AS total_attendance,
            SUM(a.assessment_status = 'SUBMITTED')     AS assess_submitted,
            SUM(a.assessment_status = 'PENDING')       AS assess_pending
     FROM sessions s
     LEFT JOIN attendance_records a ON a.session_id = s.id AND a.attendance_status = 'PRESENT'
     $whereSQL
     GROUP BY s.id
     ORDER BY s.session_date DESC, s.id DESC"
);
$rows->execute($params);
$data = $rows->fetchAll();

$filename = 'laporan_sesi_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Cache-Control: no-store, no-cache');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, [
    'Bil',
    'Kod Sesi',
    'Tajuk',
    'Jenis Sesi',
    'Tarikh',
    'Masa Mula',
    'Masa Tamat',
    'Tempat',
    'Penganjur',
    'Status',
    'Penilaian Diperlukan',
    'Jumlah Kehadiran',
    'Penilaian Dihantar',
    'Penilaian Tertunggak',
]);

foreach ($data as $i => $s) {
    fputcsv($out, [
        $i + 1,
        $s['session_code'],
        $s['title'],
        $s['session_type'] ?? '',
        date('d/m/Y', strtotime($s['session_date'])),
        substr($s['start_time'], 0, 5),
        substr($s['end_time'],   0, 5),
        $s['venue']     ?? '',
        $s['organizer'] ?? '',
        $s['status'],
        $s['assessment_required'] ? 'Ya' : 'Tidak',
        (int)$s['total_attendance'],
        (int)$s['assess_submitted'],
        (int)$s['assess_pending'],
    ]);
}

fclose($out);
exit;
