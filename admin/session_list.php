<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$sessions = $pdo->query(
    "SELECT s.*, COUNT(a.id) AS attendance_count
     FROM sessions s
     LEFT JOIN attendance_records a ON a.session_id = s.id
     GROUP BY s.id
     ORDER BY s.session_date DESC, s.start_time DESC"
)->fetchAll();

$pageTitle   = 'Senarai Sesi';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="text-mbsp-blue mb-0"><i class="bi bi-calendar-event me-2"></i>Senarai Sesi</h5>
    <a href="<?= BASE_URL ?>/admin/create_session.php" class="btn btn-primary btn-sm">
        <i class="bi bi-plus-circle me-1"></i>Sesi Baru
    </a>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <?php if (empty($sessions)): ?>
            <p class="text-center text-muted py-5">
                Tiada sesi lagi. <a href="<?= BASE_URL ?>/admin/create_session.php">Cipta sesi pertama</a>.
            </p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-mbsp mb-0">
                    <thead>
                        <tr>
                            <th>Kod Sesi</th>
                            <th>Tajuk</th>
                            <th>Jenis</th>
                            <th>Tarikh</th>
                            <th>Masa</th>
                            <th>Status</th>
                            <th>Kehadiran</th>
                            <th>Penilaian</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <tr>
                            <td><code class="text-mbsp-blue"><?= e($s['session_code']) ?></code></td>
                            <td><?= e($s['title']) ?></td>
                            <td class="text-muted small"><?= e($s['session_type'] ?: '-') ?></td>
                            <td><?= e(date('d/m/Y', strtotime($s['session_date']))) ?></td>
                            <td class="small"><?= e(substr($s['start_time'],0,5)) ?>–<?= e(substr($s['end_time'],0,5)) ?></td>
                            <td>
                                <?php
                                $bc = match($s['status']) {
                                    'ACTIVE'    => 'bg-success',
                                    'CLOSED'    => 'bg-secondary',
                                    'CANCELLED' => 'bg-danger',
                                    default     => 'bg-secondary'
                                };
                                ?>
                                <span class="badge <?= $bc ?>"><?= e($s['status']) ?></span>
                            </td>
                            <td><?= (int)$s['attendance_count'] ?></td>
                            <td>
                                <?php if ($s['assessment_required']): ?>
                                    <span class="badge bg-info text-dark">Ya</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark border">Tidak</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $s['id'] ?>"
                                   class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> Lihat
                                </a>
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
