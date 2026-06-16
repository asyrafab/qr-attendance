<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$sessionId = (int)($_GET['session_id'] ?? 0);
if ($sessionId <= 0) redirect(BASE_URL . '/admin/session_list.php');

$stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
$stmt->execute([$sessionId]);
$session = $stmt->fetch();
if (!$session) redirect(BASE_URL . '/admin/session_list.php');

$pending = $pdo->prepare(
    "SELECT p.full_name, p.user_type, p.staff_id, p.department, p.agency, p.phone, p.email,
            att.attendance_time
     FROM attendance_records att
     JOIN participants p ON p.id = att.participant_id
     WHERE att.session_id = ? AND att.assessment_status = 'PENDING'
     ORDER BY att.attendance_time ASC"
);
$pending->execute([$sessionId]);
$pendingList = $pending->fetchAll();

$pageTitle   = 'Penilaian Tertunggak — ' . $session['session_code'];
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= BASE_URL ?>/admin/assessment_result.php?session_id=<?= $sessionId ?>"
       class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Hasil
    </a>
    <div>
        <h4 class="mb-0">Penilaian Tertunggak</h4>
        <p class="text-muted small mb-0">
            <?= e($session['title']) ?> &mdash; <code><?= e($session['session_code']) ?></code>
        </p>
    </div>
</div>

<?php if (empty($pendingList)): ?>
    <div class="alert alert-success">
        <i class="bi bi-check-circle me-2"></i>
        Tiada penilaian tertunggak. Semua peserta telah menghantar penilaian.
    </div>
<?php else: ?>
    <div class="alert alert-warning d-flex align-items-center gap-2">
        <i class="bi bi-hourglass-split fs-5"></i>
        <span><?= count($pendingList) ?> peserta belum menghantar borang penilaian.</span>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-mbsp mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Nama</th>
                            <th>Jenis</th>
                            <th>ID Staf / Agensi</th>
                            <th>Jabatan / Unit</th>
                            <th>No. Tel</th>
                            <th>Email</th>
                            <th>Masa Hadir</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($pendingList as $idx => $p): ?>
                        <tr>
                            <td class="text-muted"><?= $idx + 1 ?></td>
                            <td class="fw-semibold"><?= e($p['full_name']) ?></td>
                            <td>
                                <?= $p['user_type'] === 'INTERNAL'
                                    ? '<span class="badge badge-internal">INTERNAL</span>'
                                    : '<span class="badge badge-external">EXTERNAL</span>' ?>
                            </td>
                            <td class="text-muted small">
                                <?= e($p['user_type'] === 'INTERNAL' ? ($p['staff_id'] ?: '—') : ($p['agency'] ?: '—')) ?>
                            </td>
                            <td class="text-muted small"><?= e($p['department'] ?: '—') ?></td>
                            <td class="text-muted small"><?= e($p['phone'] ?: '—') ?></td>
                            <td class="text-muted small"><?= e($p['email'] ?: '—') ?></td>
                            <td class="text-muted small">
                                <?= e(date('d/m/Y H:i', strtotime($p['attendance_time']))) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
