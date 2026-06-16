<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo    = getDB();
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak sah. Sila muat semula halaman.';
    } else {
        $title              = trim($_POST['title'] ?? '');
        $sessionType        = trim($_POST['session_type'] ?? '');
        $sessionDate        = $_POST['session_date'] ?? '';
        $startTime          = $_POST['start_time'] ?? '';
        $endTime            = $_POST['end_time'] ?? '';
        $venue              = trim($_POST['venue'] ?? '');
        $organizer          = trim($_POST['organizer'] ?? '');
        $description        = trim($_POST['description'] ?? '');
        $assessmentRequired = isset($_POST['assessment_required']) ? 1 : 0;

        if ($title === '') $errors[] = 'Tajuk sesi wajib diisi.';
        if ($sessionDate === '') $errors[] = 'Tarikh sesi wajib diisi.';
        if ($startTime === '') $errors[] = 'Masa mula wajib diisi.';
        if ($endTime === '') $errors[] = 'Masa tamat wajib diisi.';
        if ($startTime !== '' && $endTime !== '' && $endTime <= $startTime) {
            $errors[] = 'Masa tamat mesti selepas masa mula.';
        }

        if (empty($errors)) {
            $sessionCode = generateSessionCode($pdo);
            $qrUrl       = buildQRUrl($sessionCode);

            $stmt = $pdo->prepare(
                "INSERT INTO sessions
                 (session_code, title, session_type, session_date, start_time, end_time,
                  venue, organizer, description, assessment_required, status, created_by)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'ACTIVE', ?)"
            );
            $stmt->execute([
                $sessionCode, $title, $sessionType, $sessionDate, $startTime, $endTime,
                $venue, $organizer, $description, $assessmentRequired, $_SESSION['admin_id']
            ]);
            $sessionId = (int)$pdo->lastInsertId();

            // Try to generate QR PNG (requires phpqrcode library)
            $qrPath = generateQRCodeImage($sessionCode, $qrUrl);
            if ($qrPath) {
                $pdo->prepare("UPDATE sessions SET qr_image_path = ? WHERE id = ?")
                    ->execute([$qrPath, $sessionId]);
            }

            logAudit($pdo, 'session_created', "Sesi '{$sessionCode}' ({$title}) dicipta.", (int)$_SESSION['admin_id']);
            redirect(BASE_URL . '/admin/session_detail.php?id=' . $sessionId . '&created=1');
        }
    }
}

$csrfToken   = generateCsrfToken();
$pageTitle   = 'Cipta Sesi Baru';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0 text-mbsp-blue"><i class="bi bi-plus-circle me-2"></i>Cipta Sesi Baru</h5>
            </div>
            <div class="card-body">

                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $err): ?>
                            <li><?= e($err) ?></li>
                        <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="mb-3">
                        <label for="title" class="form-label">Tajuk Sesi <span class="text-danger">*</span></label>
                        <input type="text" class="form-control" id="title" name="title"
                               value="<?= e($_POST['title'] ?? '') ?>" required maxlength="255">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="session_type" class="form-label">Jenis Sesi</label>
                            <select class="form-select" id="session_type" name="session_type">
                                <option value="">-- Pilih --</option>
                                <?php foreach (['Mesyuarat', 'Taklimat', 'Kursus', 'Bengkel', 'Seminar', 'Lain-lain'] as $t): ?>
                                    <option value="<?= e($t) ?>" <?= (($_POST['session_type'] ?? '') === $t) ? 'selected' : '' ?>><?= e($t) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="session_date" class="form-label">Tarikh <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="session_date" name="session_date"
                                   value="<?= e($_POST['session_date'] ?? date('Y-m-d')) ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="start_time" class="form-label">Masa Mula <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="start_time" name="start_time"
                                   value="<?= e($_POST['start_time'] ?? '08:00') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label for="end_time" class="form-label">Masa Tamat <span class="text-danger">*</span></label>
                            <input type="time" class="form-control" id="end_time" name="end_time"
                                   value="<?= e($_POST['end_time'] ?? '17:00') ?>" required>
                        </div>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="venue" class="form-label">Tempat / Lokasi</label>
                            <input type="text" class="form-control" id="venue" name="venue"
                                   value="<?= e($_POST['venue'] ?? '') ?>" maxlength="255">
                        </div>
                        <div class="col-md-6">
                            <label for="organizer" class="form-label">Penganjur</label>
                            <input type="text" class="form-control" id="organizer" name="organizer"
                                   value="<?= e($_POST['organizer'] ?? '') ?>" maxlength="255">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label">Penerangan</label>
                        <textarea class="form-control" id="description" name="description" rows="3"><?= e($_POST['description'] ?? '') ?></textarea>
                    </div>

                    <div class="mb-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="assessment_required"
                                   name="assessment_required" value="1"
                                   <?= !empty($_POST['assessment_required']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="assessment_required">
                                <strong>Penilaian diperlukan</strong> selepas kehadiran
                            </label>
                        </div>
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary px-4">
                            <i class="bi bi-check-circle me-2"></i>Simpan &amp; Jana QR
                        </button>
                        <a href="<?= BASE_URL ?>/admin/session_list.php" class="btn btn-outline-secondary">
                            Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
