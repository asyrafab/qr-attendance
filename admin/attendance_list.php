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
    "SELECT a.*, p.full_name, p.user_type, p.staff_id, p.department, p.agency, p.phone, p.email
     FROM attendance_records a
     JOIN participants p ON p.id = a.participant_id
     WHERE a.session_id = ?
     ORDER BY a.attendance_time ASC"
);
$records->execute([$sessionId]);
$records = $records->fetchAll();

$pageTitle   = 'Senarai Kehadiran: ' . $session['session_code'];
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="text-mbsp-blue mb-0"><i class="bi bi-people me-2"></i>Senarai Kehadiran</h5>
        <small class="text-muted"><?= e($session['session_code']) ?> — <?= e($session['title']) ?></small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= BASE_URL ?>/admin/print_attendance.php?session_id=<?= $sessionId ?>"
           target="_blank" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-printer me-1"></i>Cetak PDF
        </a>
        <a href="<?= BASE_URL ?>/admin/export_attendance.php?session_id=<?= $sessionId ?>"
           class="btn btn-sm btn-success">
            <i class="bi bi-file-earmark-spreadsheet me-1"></i>Eksport CSV
        </a>
        <a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $sessionId ?>" class="btn btn-sm btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <div class="row text-center g-2">
            <div class="col-4">
                <div class="fw-bold text-mbsp-blue fs-5"><?= count($records) ?></div>
                <div class="text-muted small">Jumlah Hadir</div>
            </div>
            <div class="col-4">
                <?php $submitted = array_filter($records, fn($r) => $r['assessment_status'] === 'SUBMITTED'); ?>
                <div class="fw-bold text-success fs-5"><?= count($submitted) ?></div>
                <div class="text-muted small">Penilaian Dihantar</div>
            </div>
            <div class="col-4">
                <?php $pending = array_filter($records, fn($r) => $r['assessment_status'] === 'PENDING'); ?>
                <div class="fw-bold text-warning fs-5"><?= count($pending) ?></div>
                <div class="text-muted small">Penilaian Tertunggak</div>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($records)): ?>
            <p class="text-center text-muted py-5">Tiada rekod kehadiran lagi.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-mbsp mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama</th>
                            <th>Jenis</th>
                            <th>ID Staf / Agensi</th>
                            <th>Jabatan / Agensi</th>
                            <th>No. Tel</th>
                            <th>Email</th>
                            <th>Masa Hadir</th>
                            <th>Status Penilaian</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($records as $i => $r): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><?= e($r['full_name']) ?></td>
                            <td>
                                <?php if ($r['user_type'] === 'INTERNAL'): ?>
                                    <span class="badge badge-internal">MBSP</span>
                                <?php else: ?>
                                    <span class="badge badge-external">Luar</span>
                                <?php endif; ?>
                            </td>
                            <td><?= e($r['staff_id'] ?: '-') ?></td>
                            <td><?= e($r['department'] ?: $r['agency'] ?: '-') ?></td>
                            <td><?= e($r['phone'] ?: '-') ?></td>
                            <td><?= e($r['email'] ?: '-') ?></td>
                            <td><?= e(date('d/m/Y H:i', strtotime($r['attendance_time']))) ?></td>
                            <td>
                                <?php
                                $bClass = match($r['assessment_status']) {
                                    'SUBMITTED'    => 'badge-submitted',
                                    'PENDING'      => 'badge-pending',
                                    'NOT_REQUIRED' => 'badge-not-req',
                                    default        => 'bg-secondary'
                                };
                                $bLabel = match($r['assessment_status']) {
                                    'SUBMITTED'    => 'Dihantar',
                                    'PENDING'      => 'Tertunggak',
                                    'NOT_REQUIRED' => 'Tidak Perlu',
                                    default        => $r['assessment_status']
                                };
                                ?>
                                <span class="badge <?= $bClass ?>"><?= $bLabel ?></span>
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
