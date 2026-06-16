<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

// Filters
$filterEvent = trim($_GET['event_type'] ?? '');
$filterDate  = trim($_GET['date']       ?? '');
$filterDate  = preg_match('/^\d{4}-\d{2}-\d{2}$/', $filterDate) ? $filterDate : '';

// Pagination
$perPage = 50;
$page    = max(1, (int)($_GET['page'] ?? 1));
$offset  = ($page - 1) * $perPage;

$where  = [];
$params = [];
if ($filterEvent !== '') { $where[] = 'event_type = ?'; $params[] = $filterEvent; }
if ($filterDate  !== '') { $where[] = 'DATE(created_at) = ?'; $params[] = $filterDate; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM audit_log $whereSQL");
$countStmt->execute($params);
$totalRows  = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $perPage));

$rowsStmt = $pdo->prepare(
    "SELECT al.id, al.event_type, al.description, al.ip_address, al.created_at,
            a.username AS admin_username,
            p.full_name AS participant_name, p.user_type AS participant_type
     FROM audit_log al
     LEFT JOIN admin_users a ON a.id = al.admin_id
     LEFT JOIN participants p ON p.id = al.participant_id
     $whereSQL
     ORDER BY al.created_at DESC
     LIMIT $perPage OFFSET $offset"
);
$rowsStmt->execute($params);
$rows = $rowsStmt->fetchAll();

// Distinct event types for filter dropdown
$eventTypes = $pdo->query("SELECT DISTINCT event_type FROM audit_log ORDER BY event_type")->fetchAll(PDO::FETCH_COLUMN);

$pageTitle   = 'Log Audit';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';

$eventLabels = [
    'admin_login'          => ['label' => 'Log Masuk Admin',      'badge' => 'bg-primary'],
    'admin_logout'         => ['label' => 'Log Keluar Admin',     'badge' => 'bg-secondary'],
    'session_created'      => ['label' => 'Sesi Dicipta',         'badge' => 'bg-success'],
    'attendance_recorded'  => ['label' => 'Kehadiran Direkodkan', 'badge' => 'bg-info text-dark'],
    'assessment_submitted' => ['label' => 'Penilaian Dihantar',   'badge' => 'bg-warning text-dark'],
    'participant_registered' => ['label' => 'Peserta Didaftar',   'badge' => 'bg-success'],
    'participant_updated'  => ['label' => 'Profil Dikemaskini',   'badge' => 'bg-light text-dark border'],
];
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-mbsp-blue"><i class="bi bi-journal-text me-2"></i>Log Audit</h4>
    <span class="text-muted small"><?= $totalRows ?> rekod</span>
</div>

<!-- Filters -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-sm-4">
                <label class="form-label small fw-semibold mb-1">Jenis Peristiwa</label>
                <select name="event_type" class="form-select form-select-sm">
                    <option value="">— Semua —</option>
                    <?php foreach ($eventTypes as $et): ?>
                    <option value="<?= e($et) ?>" <?= $filterEvent === $et ? 'selected' : '' ?>>
                        <?= e($eventLabels[$et]['label'] ?? $et) ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-3">
                <label class="form-label small fw-semibold mb-1">Tarikh</label>
                <input type="date" name="date" class="form-control form-control-sm" value="<?= e($filterDate) ?>">
            </div>
            <div class="col-sm-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-funnel me-1"></i>Tapis
                </button>
                <a href="<?= BASE_URL ?>/admin/audit_log.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($rows)): ?>
            <p class="text-center text-muted py-5">Tiada rekod ditemui.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-mbsp mb-0" style="font-size:.875rem;">
                <thead>
                    <tr>
                        <th style="width:150px;">Masa</th>
                        <th style="width:160px;">Peristiwa</th>
                        <th>Penerangan</th>
                        <th style="width:130px;">IP</th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($rows as $r): ?>
                <tr>
                    <td class="text-muted text-nowrap">
                        <?= e(date('d/m/Y H:i:s', strtotime($r['created_at']))) ?>
                    </td>
                    <td>
                        <?php
                        $meta = $eventLabels[$r['event_type']] ?? ['label' => $r['event_type'], 'badge' => 'bg-secondary'];
                        ?>
                        <span class="badge <?= $meta['badge'] ?>"><?= e($meta['label']) ?></span>
                    </td>
                    <td>
                        <?= e($r['description']) ?>
                        <?php if ($r['admin_username']): ?>
                            <span class="badge badge-internal ms-1"><?= e($r['admin_username']) ?></span>
                        <?php endif; ?>
                        <?php if ($r['participant_name']): ?>
                            <?php $pb = $r['participant_type'] === 'INTERNAL' ? 'badge-internal' : 'badge-external'; ?>
                            <span class="badge <?= $pb ?> ms-1"><?= e($r['participant_name']) ?></span>
                        <?php endif; ?>
                    </td>
                    <td class="text-muted small font-monospace"><?= e($r['ip_address'] ?? '—') ?></td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
            <span class="text-muted small">
                Halaman <?= $page ?> daripada <?= $totalPages ?>
            </span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">
                            &laquo;
                        </a>
                    </li>
                    <?php endif; ?>
                    <?php
                    $start = max(1, $page - 2);
                    $end   = min($totalPages, $page + 2);
                    for ($p = $start; $p <= $end; $p++):
                    ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>">
                            <?= $p ?>
                        </a>
                    </li>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">
                            &raquo;
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
