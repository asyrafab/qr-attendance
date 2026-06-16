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
    "SELECT a.attendance_time, a.assessment_status,
            p.full_name, p.user_type, p.staff_id, p.department, p.unit, p.agency, p.position, p.phone, p.email
     FROM attendance_records a
     JOIN participants p ON p.id = a.participant_id
     WHERE a.session_id = ? AND a.attendance_status = 'PRESENT'
     ORDER BY a.attendance_time ASC"
);
$records->execute([$sessionId]);
$rows = $records->fetchAll();

$printedAt = date('d/m/Y H:i');
$adminName = $_SESSION['admin_name'] ?? '';
?><!DOCTYPE html>
<html lang="ms">
<head>
<meta charset="UTF-8">
<title>Senarai Kehadiran — <?= e($session['session_code']) ?></title>
<style>
* { box-sizing: border-box; margin: 0; padding: 0; }
body { font-family: Arial, sans-serif; font-size: 11pt; color: #000; background: #fff; }
.page { width: 100%; max-width: 900px; margin: 0 auto; padding: 1.5cm 1cm; }

/* Header */
.header { display: flex; justify-content: space-between; align-items: flex-start; border-bottom: 2px solid #003580; padding-bottom: .5rem; margin-bottom: 1rem; }
.org-name { font-size: 14pt; font-weight: bold; color: #003580; }
.org-sub  { font-size: 9pt; color: #555; margin-top: 2px; }
.doc-title { text-align: right; }
.doc-title h2 { font-size: 13pt; color: #003580; }
.doc-title .code { font-size: 10pt; color: #555; }

/* Session info grid */
.info-grid { display: grid; grid-template-columns: 1fr 1fr; gap: .2rem .5rem; margin-bottom: 1rem; font-size: 10pt; }
.info-row { display: flex; gap: .5rem; }
.info-label { color: #555; min-width: 90px; }

/* Summary */
.summary { display: flex; gap: 1rem; margin-bottom: 1rem; font-size: 10pt; }
.summary-item { border: 1px solid #ddd; border-radius: 4px; padding: .3rem .6rem; }
.summary-item strong { display: block; font-size: 14pt; color: #003580; }

/* Table */
table { width: 100%; border-collapse: collapse; font-size: 9pt; }
thead th { background: #003580; color: #fff; padding: .4rem .3rem; text-align: left; white-space: nowrap; }
tbody tr:nth-child(even) { background: #f5f5f5; }
tbody td { padding: .35rem .3rem; border-bottom: 1px solid #eee; vertical-align: top; }
.badge-int { background:#003580; color:#fff; border-radius:3px; padding:1px 4px; font-size:8pt; }
.badge-ext { background:#6c757d; color:#fff; border-radius:3px; padding:1px 4px; font-size:8pt; }

/* Footer */
.print-footer { margin-top: 1.5rem; border-top: 1px solid #ddd; padding-top: .5rem; display: flex; justify-content: space-between; font-size: 8.5pt; color: #777; }

/* Print toolbar — hidden when printing */
.toolbar { background: #f8f9fa; padding: .75rem 1rem; border-bottom: 1px solid #dee2e6; display: flex; gap: .5rem; align-items: center; }
.toolbar button, .toolbar a { padding: .35rem .75rem; font-size: .875rem; border-radius: .25rem; border: 1px solid #dee2e6; background: #fff; cursor: pointer; text-decoration: none; color: #333; }
.toolbar button.primary { background: #003580; color: #fff; border-color: #003580; }

@media print {
    .toolbar { display: none; }
    .page    { padding: 0; }
    @page    { margin: 1.5cm 1cm; }
}
</style>
</head>
<body>

<div class="toolbar">
    <button class="primary" onclick="window.print()">&#128438; Cetak / Simpan PDF</button>
    <a href="<?= BASE_URL ?>/admin/attendance_list.php?session_id=<?= $sessionId ?>">&#8592; Kembali</a>
    <a href="<?= BASE_URL ?>/admin/export_attendance.php?session_id=<?= $sessionId ?>">&#8595; Export CSV</a>
    <span style="margin-left:auto;color:#777;font-size:.8rem;">Dicetak: <?= $printedAt ?> &bull; <?= e($adminName) ?></span>
</div>

<div class="page">
    <!-- Header -->
    <div class="header">
        <div>
            <div class="org-name">Majlis Bandaraya Seberang Perai</div>
            <div class="org-sub">Sistem Kehadiran QR</div>
        </div>
        <div class="doc-title">
            <h2>Senarai Kehadiran</h2>
            <div class="code"><?= e($session['session_code']) ?></div>
        </div>
    </div>

    <!-- Session info -->
    <div class="info-grid">
        <div class="info-row"><span class="info-label">Program:</span><span><strong><?= e($session['title']) ?></strong></span></div>
        <div class="info-row"><span class="info-label">Tarikh:</span><span><?= e(date('d/m/Y', strtotime($session['session_date']))) ?></span></div>
        <?php if ($session['session_type']): ?>
        <div class="info-row"><span class="info-label">Jenis:</span><span><?= e($session['session_type']) ?></span></div>
        <?php endif; ?>
        <div class="info-row"><span class="info-label">Masa:</span><span><?= e(substr($session['start_time'],0,5)) ?> – <?= e(substr($session['end_time'],0,5)) ?></span></div>
        <?php if ($session['venue']): ?>
        <div class="info-row"><span class="info-label">Tempat:</span><span><?= e($session['venue']) ?></span></div>
        <?php endif; ?>
        <?php if ($session['organizer']): ?>
        <div class="info-row"><span class="info-label">Penganjur:</span><span><?= e($session['organizer']) ?></span></div>
        <?php endif; ?>
    </div>

    <!-- Summary counts -->
    <div class="summary">
        <?php
        $internal = array_filter($rows, fn($r) => $r['user_type'] === 'INTERNAL');
        $external = array_filter($rows, fn($r) => $r['user_type'] === 'EXTERNAL');
        $submitted = array_filter($rows, fn($r) => $r['assessment_status'] === 'SUBMITTED');
        ?>
        <div class="summary-item"><strong><?= count($rows) ?></strong>Jumlah Hadir</div>
        <div class="summary-item"><strong><?= count($internal) ?></strong>Staf MBSP</div>
        <div class="summary-item"><strong><?= count($external) ?></strong>Peserta Luar</div>
        <?php if ($session['assessment_required']): ?>
        <div class="summary-item"><strong><?= count($submitted) ?></strong>Penilaian Dihantar</div>
        <?php endif; ?>
    </div>

    <!-- Attendance table -->
    <?php if (empty($rows)): ?>
        <p style="text-align:center;color:#999;padding:2rem;">Tiada rekod kehadiran.</p>
    <?php else: ?>
    <table>
        <thead>
            <tr>
                <th style="width:30px;">#</th>
                <th style="width:50px;">Jenis</th>
                <th>Nama Penuh</th>
                <th>ID / Agensi</th>
                <th>Jabatan</th>
                <th>Jawatan</th>
                <th style="width:90px;">Masa Hadir</th>
                <?php if ($session['assessment_required']): ?>
                <th style="width:60px;">Penilaian</th>
                <?php endif; ?>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $i => $r): ?>
        <tr>
            <td><?= $i + 1 ?></td>
            <td>
                <?php if ($r['user_type'] === 'INTERNAL'): ?>
                    <span class="badge-int">MBSP</span>
                <?php else: ?>
                    <span class="badge-ext">Luar</span>
                <?php endif; ?>
            </td>
            <td><?= e($r['full_name']) ?></td>
            <td><?= e($r['user_type'] === 'INTERNAL' ? ($r['staff_id'] ?? '—') : ($r['agency'] ?? '—')) ?></td>
            <td><?= e($r['user_type'] === 'INTERNAL' ? ($r['department'] ?? '—') : ($r['agency'] ?? '—')) ?></td>
            <td><?= e($r['position'] ?? '—') ?></td>
            <td><?= e(date('H:i', strtotime($r['attendance_time']))) ?></td>
            <?php if ($session['assessment_required']): ?>
            <td>
                <?php
                $al = match($r['assessment_status']) {
                    'SUBMITTED'    => '✓',
                    'PENDING'      => '–',
                    'NOT_REQUIRED' => '—',
                    default        => '—'
                };
                echo $al;
                ?>
            </td>
            <?php endif; ?>
        </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

    <!-- Footer -->
    <div class="print-footer">
        <span>Dicetak oleh: <?= e($adminName) ?> &bull; <?= $printedAt ?></span>
        <span><?= e(BASE_URL) ?></span>
    </div>
</div>
</body>
</html>
