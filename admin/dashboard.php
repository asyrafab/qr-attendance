<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

// Summary counts
$totalSessions     = (int)$pdo->query("SELECT COUNT(*) FROM sessions")->fetchColumn();
$totalParticipants = (int)$pdo->query("SELECT COUNT(*) FROM participants")->fetchColumn();
$attendanceToday   = (int)$pdo->query("SELECT COUNT(*) FROM attendance_records WHERE DATE(attendance_time) = CURDATE()")->fetchColumn();
$pendingAssessment = (int)$pdo->query("SELECT COUNT(*) FROM attendance_records WHERE assessment_status = 'PENDING'")->fetchColumn();

// Recent sessions
$recentSessions = $pdo->query(
    "SELECT s.*, COUNT(a.id) AS attendance_count
     FROM sessions s
     LEFT JOIN attendance_records a ON a.session_id = s.id
     GROUP BY s.id
     ORDER BY s.created_at DESC
     LIMIT 5"
)->fetchAll();

$pageTitle   = 'Dashboard';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-blue"><i class="bi bi-calendar-event"></i></div>
            <div>
                <div class="stats-value"><?= $totalSessions ?></div>
                <div class="stats-label">Jumlah Sesi</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-green"><i class="bi bi-people"></i></div>
            <div>
                <div class="stats-value"><?= $totalParticipants ?></div>
                <div class="stats-label">Peserta Berdaftar</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-orange"><i class="bi bi-person-check"></i></div>
            <div>
                <div class="stats-value"><?= $attendanceToday ?></div>
                <div class="stats-label">Kehadiran Hari Ini</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-red"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stats-value"><?= $pendingAssessment ?></div>
                <div class="stats-label">Penilaian Tertunggak</div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h5 class="mb-0 text-mbsp-blue"><i class="bi bi-clock-history me-2"></i>Sesi Terkini</h5>
                <div class="d-flex gap-2">
                    <a href="<?= BASE_URL ?>/admin/deploy_check.php" class="btn btn-sm btn-outline-secondary">
                        <i class="bi bi-activity me-1"></i>Semak Sistem
                    </a>
                    <a href="<?= BASE_URL ?>/admin/create_session.php" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-circle me-1"></i>Sesi Baru
                    </a>
                </div>
            </div>
            <div class="card-body p-0">
                <?php if (empty($recentSessions)): ?>
                    <p class="text-center text-muted py-4">Tiada sesi lagi. <a href="<?= BASE_URL ?>/admin/create_session.php">Cipta sesi pertama</a>.</p>
                <?php else: ?>
                    <div class="table-responsive">
                        <table class="table table-hover table-mbsp mb-0">
                            <thead>
                                <tr>
                                    <th>Kod Sesi</th>
                                    <th>Tajuk</th>
                                    <th>Tarikh</th>
                                    <th>Status</th>
                                    <th>Kehadiran</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach ($recentSessions as $s): ?>
                                <tr>
                                    <td><code><?= e($s['session_code']) ?></code></td>
                                    <td><?= e($s['title']) ?></td>
                                    <td><?= e(date('d/m/Y', strtotime($s['session_date']))) ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = match($s['status']) {
                                            'ACTIVE'    => 'bg-success',
                                            'CLOSED'    => 'bg-secondary',
                                            'CANCELLED' => 'bg-danger',
                                            default     => 'bg-secondary'
                                        };
                                        ?>
                                        <span class="badge <?= $badgeClass ?>"><?= e($s['status']) ?></span>
                                    </td>
                                    <td><?= (int)$s['attendance_count'] ?></td>
                                    <td>
                                        <a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $s['id'] ?>"
                                           class="btn btn-sm btn-outline-primary">Lihat</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
