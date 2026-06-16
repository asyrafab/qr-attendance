<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$sessionCode = getCurrentSessionCode();
if (!$sessionCode) {
    redirect(BASE_URL . '/public/scan.php');
}

$pdo     = getDB();
$session = getSessionByCode($pdo, $sessionCode);
if (!$session || $session['status'] !== 'ACTIVE') {
    redirect(BASE_URL . '/public/scan.php');
}

$errors  = [];
$prefill = $_SESSION['ext_prefill'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak sah. Sila muat semula.';
    } else {
        $fullName   = trim($_POST['full_name'] ?? '');
        $agency     = trim($_POST['agency'] ?? '');
        $position   = trim($_POST['position'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $email      = trim($_POST['email'] ?? '');

        if ($fullName === '') $errors[] = 'Nama penuh wajib diisi.';
        if ($agency === '')   $errors[] = 'Agensi / syarikat wajib diisi.';
        if ($phone === '' && $email === '') $errors[] = 'Nombor telefon atau email wajib diisi.';

        if (empty($errors)) {
            $stmt = $pdo->prepare(
                "INSERT INTO participants (user_type, agency, full_name, position, phone, email)
                 VALUES ('EXTERNAL', ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$agency, $fullName, $position, $phone, $email]);
            $participantId = (int)$pdo->lastInsertId();

            $participant = getParticipantById($pdo, $participantId);
            setParticipantSession($participant);

            logAudit($pdo, 'participant_registered',
                "Peserta luar '{$fullName}' dari '{$agency}' didaftar.",
                null, $participantId);
            unset($_SESSION['ext_prefill']);
            redirect(BASE_URL . '/public/confirm_attendance.php');
        }
    }
}

// Pre-fill phone/email from previous step
$preFillPhone = '';
$preFillEmail = '';
if ($prefill !== '') {
    if (filter_var($prefill, FILTER_VALIDATE_EMAIL)) {
        $preFillEmail = $prefill;
    } else {
        $preFillPhone = $prefill;
    }
}

$csrfToken   = generateCsrfToken();
$pageTitle   = 'Pendaftaran Peserta Luar';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center mb-3">
    <i class="bi bi-person-plus text-mbsp-blue" style="font-size:2.5rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-1">Daftar Profil Baru</h5>
    <p class="text-muted small">Maklumat ini akan disimpan untuk kegunaan sesi akan datang.</p>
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
                   value="<?= e($_POST['full_name'] ?? '') ?>" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold">Agensi / Syarikat <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="agency"
                   value="<?= e($_POST['agency'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Jawatan / Designation</label>
            <input type="text" class="form-control" name="position"
                   value="<?= e($_POST['position'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label class="form-label">No. Telefon</label>
            <input type="tel" class="form-control" name="phone"
                   value="<?= e($_POST['phone'] ?? $preFillPhone) ?>">
        </div>

        <div class="mb-4">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" name="email"
                   value="<?= e($_POST['email'] ?? $preFillEmail) ?>">
        </div>

        <p class="text-muted small mb-3">
            <i class="bi bi-shield-check me-1"></i>Nombor telefon <strong>atau</strong> email diperlukan untuk pengesahan sesi akan datang.
        </p>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-check-circle me-2"></i>Daftar &amp; Teruskan
        </button>
    </form>
    <hr>
    <a href="<?= BASE_URL ?>/public/external_login.php" class="btn btn-link text-muted w-100">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
