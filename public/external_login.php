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

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $error = 'Permintaan tidak sah. Sila muat semula.';
    } else {
        $value = trim($_POST['email_or_phone'] ?? '');

        if ($value === '') {
            $error = 'Sila masukkan email atau nombor telefon anda.';
        } else {
            $participant = getParticipantByEmailOrPhone($pdo, $value);
            if ($participant) {
                setParticipantSession($participant);
                updateParticipantLastLogin($pdo, $participant['id']);
                // Phase 2: returning user sees profile confirmation before attendance
                redirect(BASE_URL . '/public/profile_confirm.php');
            } else {
                // Not found — redirect to registration, carry the input
                $_SESSION['ext_prefill'] = $value;
                redirect(BASE_URL . '/public/external_register.php');
            }
        }
    }
}

$csrfToken   = generateCsrfToken();
$pageTitle   = 'Log Masuk Peserta Luar';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center mb-3">
    <i class="bi bi-person-badge text-mbsp-blue" style="font-size:2.5rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-1">Peserta Luar</h5>
    <p class="text-muted small"><?= e($session['title']) ?></p>
</div>

<?php if ($error): ?>
    <div class="alert alert-danger"><?= e($error) ?></div>
<?php endif; ?>

<div class="public-card">
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
            <label for="email_or_phone" class="form-label fw-semibold">Email atau No. Telefon</label>
            <input type="text" class="form-control form-control-lg"
                   id="email_or_phone" name="email_or_phone"
                   placeholder="Contoh: 0123456789"
                   value="<?= e($_POST['email_or_phone'] ?? '') ?>"
                   required autofocus autocomplete="off">
            <div class="form-text">Digunakan untuk mencari profil anda yang sedia ada.</div>
        </div>

        <button type="submit" class="btn w-100 py-2 fw-semibold btn-external">
            <i class="bi bi-search me-2"></i>Cari Profil
        </button>
    </form>
    <hr>
    <a href="<?= BASE_URL ?>/public/select_user_type.php" class="btn btn-link text-muted w-100">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
