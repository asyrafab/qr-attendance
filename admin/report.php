<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

// Filters
$dateFrom = trim($_GET['date_from'] ?? '');
$dateTo   = trim($_GET['date_to']   ?? '');
$status   = trim($_GET['status']    ?? '');

// Validate dates
$dateFrom = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateFrom) ? $dateFrom : '';
$dateTo   = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateTo)   ? $dateTo   : '';
$status   = in_array($status, ['ACTIVE','CLOSED','CANCELLED']) ? $status : '';

// Build WHERE clause
$where  = [];
$params = [];
if ($dateFrom) { $where[] = 's.session_date >= ?'; $params[] = $dateFrom; }
if ($dateTo)   { $where[] = 's.session_date <= ?'; $params[] = $dateTo; }
if ($status)   { $where[] = 's.status = ?';        $params[] = $status; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Session rows with attendance & assessment counts
$sessions = $pdo->prepare(
    "SELECT s.id, s.session_code, s.title, s.session_type, s.session_date,
            s.start_time, s.end_time, s.venue, s.organizer,
            s.assessment_required, s.status,
            COUNT(a.id)                                               AS total_attendance,
            SUM(a.assessment_status = 'SUBMITTED')                   AS assess_submitted,
            SUM(a.assessment_status = 'PENDING')                     AS assess_pending
     FROM sessions s
     LEFT JOIN attendance_records a ON a.session_id = s.id AND a.attendance_status = 'PRESENT'
     $whereSQL
     GROUP BY s.id
     ORDER BY s.session_date DESC, s.id DESC"
);
$sessions->execute($params);
$sessions = $sessions->fetchAll();

// Overall summary totals using same filters
$summaryParams = $params;
$totalSessions   = count($sessions);
$totalAttendance = array_sum(array_column($sessions, 'total_attendance'));
$totalSubmitted  = array_sum(array_column($sessions, 'assess_submitted'));
$totalPending    = array_sum(array_column($sessions, 'assess_pending'));

// Unique participants in filtered range
$upSQL = "SELECT COUNT(DISTINCT a.participant_id)
          FROM attendance_records a
          JOIN sessions s ON s.id = a.session_id
          $whereSQL
          AND a.attendance_status = 'PRESENT'";
$totalUnique = (int)$pdo->prepare($upSQL)->execute($params) ? 0 : 0;
$upStmt = $pdo->prepare($upSQL);
$upStmt->execute($params);
$totalUnique = (int)$upStmt->fetchColumn();

$pageTitle   = 'Laporan & Eksport';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-mbsp-blue"><i class="bi bi-bar-chart-line me-2"></i>Laporan & Eksport</h4>
</div>

<!-- Filter form -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-sm-3">
                <label class="form-label small fw-semibold mb-1">Tarikh Dari</label>
                <input type="date" name="date_from" class="form-control form-control-sm"
                       value="<?= e($dateFrom) ?>">
            </div>
            <div class="col-sm-3">
                <label class="form-label small fw-semibold mb-1">Tarikh Hingga</label>
                <input type="date" name="date_to" class="form-control form-control-sm"
                       value="<?= e($dateTo) ?>">
            </div>
            <div class="col-sm-3">
                <label class="form-label small fw-semibold mb-1">Status Sesi</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">— Semua —</option>
                    <option value="ACTIVE"    <?= $status === 'ACTIVE'    ? 'selected' : '' ?>>ACTIVE</option>
                    <option value="CLOSED"    <?= $status === 'CLOSED'    ? 'selected' : '' ?>>CLOSED</option>
                    <option value="CANCELLED" <?= $status === 'CANCELLED' ? 'selected' : '' ?>>CANCELLED</option>
                </select>
            </div>
            <div class="col-sm-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Tapis
                </button>
                <a href="<?= BASE_URL ?>/admin/report.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Summary stats -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-blue"><i class="bi bi-calendar-event"></i></div>
            <div>
                <div class="stats-value"><?= $totalSessions ?></div>
                <div class="stats-label">Sesi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-green"><i class="bi bi-person-check"></i></div>
            <div>
                <div class="stats-value"><?= $totalAttendance ?></div>
                <div class="stats-label">Rekod Kehadiran</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-orange"><i class="bi bi-people"></i></div>
            <div>
                <div class="stats-value"><?= $totalUnique ?></div>
                <div class="stats-label">Peserta Unik</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-red"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stats-value"><?= $totalPending ?></div>
                <div class="stats-label">Penilaian Tertunggak</div>
            </div>
        </div>
    </div>
</div>

<!-- Sessions table -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-mbsp-blue"><i class="bi bi-table me-2"></i>Senarai Sesi</h5>
        <?php if (!empty($sessions)): ?>
        <?php
        // Build query string for export
        $exportParams = http_build_query(array_filter([
            'date_from' => $dateFrom,
            'date_to'   => $dateTo,
            'status'    => $status,
        ]));
        ?>
        <a href="<?= BASE_URL ?>/admin/export_all_sessions.php<?= $exportParams ? '?' . $exportParams : '' ?>"
           class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Eksport Semua (CSV)
        </a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($sessions)): ?>
            <p class="text-center text-muted py-5">Tiada sesi ditemui dengan penapis ini.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-mbsp mb-0">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Kod Sesi</th>
                        <th>Tajuk</th>
                        <th>Tarikh</th>
                        <th>Status</th>
                        <th class="text-center">Kehadiran</th>
                        <th class="text-center">Penilaian</th>
                        <th class="text-center">Eksport</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($sessions as $i => $s): ?>
                <tr>
                    <td class="text-muted small"><?= $i + 1 ?></td>
                    <td><a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $s['id'] ?>"
                           class="text-decoration-none"><code><?= e($s['session_code']) ?></code></a></td>
                    <td><?= e($s['title']) ?></td>
                    <td class="text-nowrap"><?= e(date('d/m/Y', strtotime($s['session_date']))) ?></td>
                    <td>
                        <?php
                        $bc = match($s['status']) {
                            'ACTIVE' => 'bg-success', 'CLOSED' => 'bg-secondary', 'CANCELLED' => 'bg-danger', default => 'bg-secondary'
                        };
                        ?>
                        <span class="badge <?= $bc ?>"><?= e($s['status']) ?></span>
                    </td>
                    <td class="text-center fw-semibold"><?= (int)$s['total_attendance'] ?></td>
                    <td class="text-center">
                        <?php if ($s['assessment_required']): ?>
                            <span class="text-success"><?= (int)$s['assess_submitted'] ?></span>
                            <span class="text-muted">/</span>
                            <span class="text-danger"><?= (int)$s['assess_pending'] ?> tertunggak</span>
                        <?php else: ?>
                            <span class="text-muted small">—</span>
                        <?php endif; ?>
                    </td>
                    <td class="text-center text-nowrap">
                        <a href="<?= BASE_URL ?>/admin/export_attendance.php?session_id=<?= $s['id'] ?>"
                           class="btn btn-xs btn-outline-primary me-1" title="Eksport kehadiran CSV">
                            <i class="bi bi-people"></i> Hadir
                        </a>
                        <?php if ($s['assessment_required'] && (int)$s['assess_submitted'] > 0): ?>
                        <a href="<?= BASE_URL ?>/admin/export_assessment.php?session_id=<?= $s['id'] ?>"
                           class="btn btn-xs btn-outline-success" title="Eksport penilaian CSV">
                            <i class="bi bi-card-checklist"></i> Penilaian
                        </a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
