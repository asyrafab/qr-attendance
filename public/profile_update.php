<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$sessionCode = getCurrentSessionCode();
if (!$sessionCode) {
    redirect(BASE_URL . '/public/scan.php');
}

if (!isParticipantLoggedIn()) {
    redirect(BASE_URL . '/public/select_user_type.php');
}

$pdo         = getDB();
$participant = getParticipantFromSession();
if (!$participant) {
    redirect(BASE_URL . '/public/scan.php');
}

$isInternal = $participant['user_type'] === 'INTERNAL';
$errors     = [];
$success    = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak sah. Sila muat semula halaman.';
    } else {
        $fullName = trim($_POST['full_name'] ?? '');
        $phone    = trim($_POST['phone'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $position = trim($_POST['position'] ?? '');

        if ($fullName === '') $errors[] = 'Nama penuh wajib diisi.';
        if ($phone === '' && $email === '') $errors[] = 'Nombor telefon atau email wajib diisi.';

        if ($isInternal) {
            $department = trim($_POST['department'] ?? '');
            $unit       = trim($_POST['unit'] ?? '');
            if ($department === '') $errors[] = 'Jabatan wajib diisi.';
        } else {
            $agency = trim($_POST['agency'] ?? '');
            if ($agency === '') $errors[] = 'Agensi / syarikat wajib diisi.';
        }

        if (empty($errors)) {
            if ($isInternal) {
                $stmt = $pdo->prepare(
                    "UPDATE participants
                     SET full_name = ?, department = ?, unit = ?, position = ?, phone = ?, email = ?, updated_at = NOW()
                     WHERE id = ?"
                );
                $stmt->execute([$fullName, $department, $unit, $position, $phone, $email, $participant['id']]);
            } else {
                $stmt = $pdo->prepare(
                    "UPDATE participants
                     SET full_name = ?, agency = ?, position = ?, phone = ?, email = ?, updated_at = NOW()
                     WHERE id = ?"
                );
                $stmt->execute([$fullName, $agency, $position, $phone, $email, $participant['id']]);
            }

            // Refresh session with updated data
            $updated = getParticipantById($pdo, (int)$participant['id']);
            setParticipantSession($updated);

            logAudit($pdo, 'participant_updated',
                "Profil '{$fullName}' dikemaskini.",
                null, (int)$participant['id']);
            redirect(BASE_URL . '/public/confirm_attendance.php');
        }
    }
}

$csrfToken   = generateCsrfToken();
$p           = $participant; // shorthand
$pageTitle   = 'Kemaskini Profil';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center mb-3">
    <i class="bi bi-pencil-square text-mbsp-blue" style="font-size:2.5rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-1">Kemaskini Profil</h5>
    <p class="text-muted small">Kemaskini maklumat yang tidak lengkap atau tidak tepat.</p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<div class="public-card">
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
            <label class="form-label fw-semibold">Nama Penuh <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="full_name"
                   value="<?= e($_POST['full_name'] ?? $p['full_name']) ?>" required>
        </div>

        <?php if ($isInternal): ?>
            <div class="mb-3">
                <label class="form-label">ID Staf</label>
                <input type="text" class="form-control bg-light" value="<?= e($p['staff_id'] ?? '') ?>" readonly>
                <div class="form-text">ID Staf tidak boleh diubah.</div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Jabatan <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="department"
                       value="<?= e($_POST['department'] ?? $p['department']) ?>" required>
            </div>
            <div class="mb-3">
                <label class="form-label">Unit</label>
                <input type="text" class="form-control" name="unit"
                       value="<?= e($_POST['unit'] ?? $p['unit']) ?>">
            </div>
        <?php else: ?>
            <div class="mb-3">
                <label class="form-label fw-semibold">Agensi / Syarikat <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="agency"
                       value="<?= e($_POST['agency'] ?? $p['agency']) ?>" required>
            </div>
        <?php endif; ?>

        <div class="mb-3">
            <label class="form-label">Jawatan</label>
            <input type="text" class="form-control" name="position"
                   value="<?= e($_POST['position'] ?? $p['position']) ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">No. Telefon</label>
            <input type="tel" class="form-control" name="phone"
                   value="<?= e($_POST['phone'] ?? $p['phone']) ?>">
        </div>

        <div class="mb-4">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" name="email"
                   value="<?= e($_POST['email'] ?? $p['email']) ?>">
        </div>

        <p class="text-muted small mb-3">
            <i class="bi bi-info-circle me-1"></i>
            Nombor telefon <strong>atau</strong> email diperlukan untuk log masuk pada sesi akan datang.
        </p>

        <div class="d-grid gap-2">
            <button type="submit" class="btn btn-primary py-2 fw-semibold">
                <i class="bi bi-save me-2"></i>Simpan &amp; Teruskan
            </button>
            <a href="<?= BASE_URL ?>/public/profile_confirm.php" class="btn btn-outline-secondary">
                Batal
            </a>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
