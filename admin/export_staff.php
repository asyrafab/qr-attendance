<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$filterActive = $_GET['active'] ?? '';
$where  = [];
$params = [];
if ($filterActive === '1') { $where[] = 'is_active = 1'; $params[] = 1; }
if ($filterActive === '0') { $where[] = 'is_active = 0'; $params[] = 0; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$stmt = $pdo->prepare(
    "SELECT staff_id, full_name, department, unit, position, phone, email, is_active, created_at, updated_at
     FROM staff_directory $whereSQL
     ORDER BY department ASC, full_name ASC"
);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'direktori_staf_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Cache-Control: no-store, no-cache');

$out = fopen('php://output', 'w');
fwrite($out, "\xEF\xBB\xBF");

fputcsv($out, ['staff_id', 'full_name', 'department', 'unit', 'position', 'phone', 'email', 'is_active', 'created_at', 'updated_at']);

foreach ($rows as $r) {
    fputcsv($out, [
        $r['staff_id'],
        $r['full_name'],
        $r['department'] ?? '',
        $r['unit']       ?? '',
        $r['position']   ?? '',
        $r['phone']      ?? '',
        $r['email']      ?? '',
        $r['is_active'] ? 'Ya' : 'Tidak',
        $r['created_at'],
        $r['updated_at'],
    ]);
}

fclose($out);
exit;
