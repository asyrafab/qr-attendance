<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

// Filters
$search     = trim($_GET['q']          ?? '');
$filterDept = trim($_GET['department'] ?? '');
$filterActive = $_GET['active'] ?? '';

$where  = [];
$params = [];
if ($search !== '') {
    $like = '%' . $search . '%';
    $where[] = '(staff_id LIKE ? OR full_name LIKE ? OR email LIKE ?)';
    $params  = array_merge($params, [$like, $like, $like]);
}
if ($filterDept !== '') {
    $where[]  = 'department = ?';
    $params[] = $filterDept;
}
if ($filterActive === '1') { $where[] = 'is_active = 1'; }
if ($filterActive === '0') { $where[] = 'is_active = 0'; }
$whereSQL = $where ? 'WHERE ' . implode(' AND ', $where) : '';

// Pagination
$perPage    = 30;
$page       = max(1, (int)($_GET['page'] ?? 1));
$offset     = ($page - 1) * $perPage;

$countStmt = $pdo->prepare("SELECT COUNT(*) FROM staff_directory $whereSQL");
$countStmt->execute($params);
$total      = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $perPage));

$rows = $pdo->prepare(
    "SELECT * FROM staff_directory $whereSQL
     ORDER BY department ASC, full_name ASC
     LIMIT $perPage OFFSET $offset"
);
$rows->execute($params);
$staff = $rows->fetchAll();

// Summary counts
$totalCount    = (int)$pdo->query("SELECT COUNT(*) FROM staff_directory")->fetchColumn();
$activeCount   = (int)$pdo->query("SELECT COUNT(*) FROM staff_directory WHERE is_active = 1")->fetchColumn();
$inactiveCount = $totalCount - $activeCount;

// Distinct departments for filter
$depts = $pdo->query(
    "SELECT DISTINCT department FROM staff_directory WHERE department IS NOT NULL ORDER BY department"
)->fetchAll(PDO::FETCH_COLUMN);

$pageTitle   = 'Direktori Staf MBSP';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<?php if (!empty($_GET['saved'])): ?>
<div class="alert alert-success alert-dismissible fade show">
    <i class="bi bi-check-circle me-2"></i>Rekod staf berjaya disimpan.
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
</div>
<?php endif; ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h4 class="mb-0 text-mbsp-blue"><i class="bi bi-building me-2"></i>Direktori Staf MBSP</h4>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/import_staff.php" class="btn btn-sm btn-outline-primary">
            <i class="bi bi-upload me-1"></i>Import CSV
        </a>
        <a href="<?= BASE_URL ?>/admin/export_staff.php" class="btn btn-sm btn-outline-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Export CSV
        </a>
        <a href="<?= BASE_URL ?>/admin/edit_staff.php" class="btn btn-sm btn-primary">
            <i class="bi bi-person-plus me-1"></i>Tambah Staf
        </a>
    </div>
</div>

<!-- Stats -->
<div class="row g-3 mb-4">
    <div class="col-4">
        <div class="stats-card">
            <div class="stats-icon stats-icon-blue"><i class="bi bi-people"></i></div>
            <div><div class="stats-value"><?= $totalCount ?></div><div class="stats-label">Jumlah Staf</div></div>
        </div>
    </div>
    <div class="col-4">
        <div class="stats-card">
            <div class="stats-icon stats-icon-green"><i class="bi bi-person-check"></i></div>
            <div><div class="stats-value"><?= $activeCount ?></div><div class="stats-label">Aktif</div></div>
        </div>
    </div>
    <div class="col-4">
        <div class="stats-card">
            <div class="stats-icon stats-icon-red"><i class="bi bi-person-dash"></i></div>
            <div><div class="stats-value"><?= $inactiveCount ?></div><div class="stats-label">Tidak Aktif</div></div>
        </div>
    </div>
</div>

<!-- Filter -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-3">
        <form method="get" class="row g-2 align-items-end">
            <div class="col-sm-4">
                <input type="text" name="q" class="form-control form-control-sm"
                       placeholder="Cari ID, nama, atau email…" value="<?= e($search) ?>">
            </div>
            <div class="col-sm-3">
                <select name="department" class="form-select form-select-sm">
                    <option value="">— Semua Jabatan —</option>
                    <?php foreach ($depts as $d): ?>
                    <option value="<?= e($d) ?>" <?= $filterDept === $d ? 'selected' : '' ?>><?= e($d) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-sm-2">
                <select name="active" class="form-select form-select-sm">
                    <option value="">— Semua Status —</option>
                    <option value="1" <?= $filterActive === '1' ? 'selected' : '' ?>>Aktif</option>
                    <option value="0" <?= $filterActive === '0' ? 'selected' : '' ?>>Tidak Aktif</option>
                </select>
            </div>
            <div class="col-sm-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm flex-grow-1">
                    <i class="bi bi-search me-1"></i>Cari
                </button>
                <a href="<?= BASE_URL ?>/admin/staff_directory.php" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-x-circle"></i>
                </a>
            </div>
        </form>
    </div>
</div>

<!-- Table -->
<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($staff)): ?>
            <p class="text-center text-muted py-5">Tiada rekod ditemui.</p>
        <?php else: ?>
        <div class="table-responsive">
            <table class="table table-hover table-mbsp mb-0" style="font-size:.875rem;">
                <thead>
                    <tr>
                        <th>ID Staf</th>
                        <th>Nama Penuh</th>
                        <th>Jabatan / Unit</th>
                        <th>Jawatan</th>
                        <th>No. Tel</th>
                        <th>Email</th>
                        <th class="text-center">Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                <?php foreach ($staff as $s): ?>
                <tr class="<?= $s['is_active'] ? '' : 'text-muted' ?>">
                    <td class="font-monospace fw-semibold"><?= e($s['staff_id']) ?></td>
                    <td><?= e($s['full_name']) ?></td>
                    <td>
                        <?= e($s['department'] ?? '—') ?>
                        <?php if ($s['unit']): ?>
                            <div class="text-muted small"><?= e($s['unit']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= e($s['position'] ?? '—') ?></td>
                    <td><?= e($s['phone'] ?? '—') ?></td>
                    <td><?= e($s['email'] ?? '—') ?></td>
                    <td class="text-center">
                        <?= $s['is_active']
                            ? '<span class="badge bg-success">Aktif</span>'
                            : '<span class="badge bg-secondary">Tidak Aktif</span>' ?>
                    </td>
                    <td>
                        <a href="<?= BASE_URL ?>/admin/edit_staff.php?id=<?= $s['id'] ?>"
                           class="btn btn-xs btn-outline-primary">
                            <i class="bi bi-pencil"></i>
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
        <div class="d-flex justify-content-between align-items-center px-3 py-2 border-top">
            <span class="text-muted small">Menunjukkan <?= count($staff) ?> daripada <?= $total ?> rekod</span>
            <nav>
                <ul class="pagination pagination-sm mb-0">
                    <?php if ($page > 1): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page - 1])) ?>">&laquo;</a>
                    </li>
                    <?php endif; ?>
                    <?php for ($p = max(1, $page-2); $p <= min($totalPages, $page+2); $p++): ?>
                    <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $p])) ?>"><?= $p ?></a>
                    </li>
                    <?php endfor; ?>
                    <?php if ($page < $totalPages): ?>
                    <li class="page-item">
                        <a class="page-link" href="?<?= http_build_query(array_merge($_GET, ['page' => $page + 1])) ?>">&raquo;</a>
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
