<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    redirect(BASE_URL . '/admin/session_list.php');
}

$stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
$stmt->execute([$id]);
$session = $stmt->fetch();

if (!$session) {
    redirect(BASE_URL . '/admin/session_list.php');
}

$attendanceCount = getAttendanceCountForSession($pdo, $id);
$qrUrl           = buildQRUrl($session['session_code']);
$created         = !empty($_GET['created']);

$pageTitle   = 'Butiran Sesi: ' . $session['session_code'];
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<?php if ($created): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle-fill me-2"></i>
        Sesi <strong><?= e($session['session_code']) ?></strong> berjaya dicipta. QR kod telah dijana.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="row g-4">
    <!-- Session Info -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex justify-content-between">
                <h5 class="mb-0 text-mbsp-blue"><i class="bi bi-info-circle me-2"></i>Maklumat Sesi</h5>
                <span class="session-badge"><?= e($session['session_code']) ?></span>
            </div>
            <div class="card-body">
                <table class="table table-borderless mb-0">
                    <tbody>
                        <tr><th width="160">Tajuk</th><td><?= e($session['title']) ?></td></tr>
                        <tr><th>Jenis</th><td><?= e($session['session_type'] ?: '-') ?></td></tr>
                        <tr><th>Tarikh</th><td><?= e(date('d/m/Y', strtotime($session['session_date']))) ?></td></tr>
                        <tr><th>Masa</th><td><?= e(substr($session['start_time'],0,5)) ?> – <?= e(substr($session['end_time'],0,5)) ?></td></tr>
                        <tr><th>Tempat</th><td><?= e($session['venue'] ?: '-') ?></td></tr>
                        <tr><th>Penganjur</th><td><?= e($session['organizer'] ?: '-') ?></td></tr>
                        <tr><th>Penilaian</th>
                            <td><?= $session['assessment_required'] ? '<span class="badge bg-info text-dark">Diperlukan</span>' : '<span class="badge bg-light text-dark border">Tidak diperlukan</span>' ?></td>
                        </tr>
                        <tr><th>Status</th>
                            <td>
                            <?php
                            $bc = match($session['status']) {
                                'ACTIVE' => 'bg-success', 'CLOSED' => 'bg-secondary', 'CANCELLED' => 'bg-danger', default => 'bg-secondary'
                            };
                            ?>
                            <span class="badge <?= $bc ?>"><?= e($session['status']) ?></span>
                            </td>
                        </tr>
                        <?php if ($session['description']): ?>
                        <tr><th>Penerangan</th><td><?= nl2br(e($session['description'])) ?></td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>

                <hr>
                <div class="d-flex gap-2 flex-wrap">
                    <a href="<?= BASE_URL ?>/admin/attendance_list.php?session_id=<?= $id ?>"
                       class="btn btn-outline-primary">
                        <i class="bi bi-people me-1"></i>Senarai Kehadiran (<?= $attendanceCount ?>)
                    </a>
                    <?php if ($session['assessment_required']): ?>
                    <a href="<?= BASE_URL ?>/admin/manage_questions.php?session_id=<?= $id ?>"
                       class="btn btn-outline-info">
                        <i class="bi bi-list-ol me-1"></i>Urus Soalan
                    </a>
                    <a href="<?= BASE_URL ?>/admin/assessment_result.php?session_id=<?= $id ?>"
                       class="btn btn-outline-success">
                        <i class="bi bi-bar-chart me-1"></i>Hasil Penilaian
                    </a>
                    <?php endif; ?>
                    <a href="<?= BASE_URL ?>/admin/generate_qr.php?session_id=<?= $id ?>"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-clockwise me-1"></i>Jana Semula QR
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- QR Code -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm text-center">
            <div class="card-header bg-white">
                <h5 class="mb-0 text-mbsp-blue"><i class="bi bi-qr-code me-2"></i>QR Kod Kehadiran</h5>
            </div>
            <div class="card-body">
                <p class="text-muted small mb-3">Paparkan kod ini semasa sesi berlangsung.</p>

                <?php if ($session['qr_image_path'] && file_exists(dirname(__DIR__) . '/' . $session['qr_image_path'])): ?>
                    <!-- Saved PNG from phpqrcode -->
                    <img src="<?= BASE_URL ?>/<?= e($session['qr_image_path']) ?>"
                         alt="QR Code" class="img-fluid" style="max-width:240px;">
                <?php else: ?>
                    <!-- JS-rendered QR (always works, no library needed) -->
                    <div id="qrContainer" data-qr-url="<?= e($qrUrl) ?>" data-qr-size="240"
                         class="d-inline-block"></div>
                <?php endif; ?>

                <p class="mt-3 mb-1">
                    <code class="text-mbsp-blue fs-6"><?= e($session['session_code']) ?></code>
                </p>
                <p class="text-muted small text-break mb-3"><?= e($qrUrl) ?></p>

                <div class="d-flex justify-content-center gap-2">
                    <button id="btnPrintQR" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-printer me-1"></i>Cetak
                    </button>
                    <a href="<?= e($qrUrl) ?>" target="_blank" class="btn btn-outline-secondary btn-sm">
                        <i class="bi bi-box-arrow-up-right me-1"></i>Buka Pautan
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
