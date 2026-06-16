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

$errors      = [];
$showRegForm = false;
$prefill     = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak sah. Sila muat semula.';
    } elseif (isset($_POST['action']) && $_POST['action'] === 'register') {
        // --- New internal staff registration ---
        $staffId    = trim($_POST['staff_id'] ?? '');
        $fullName   = trim($_POST['full_name'] ?? '');
        $department = trim($_POST['department'] ?? '');
        $unit       = trim($_POST['unit'] ?? '');
        $position   = trim($_POST['position'] ?? '');
        $phone      = trim($_POST['phone'] ?? '');
        $email      = trim($_POST['email'] ?? '');

        if ($staffId === '')  $errors[] = 'ID Staf wajib diisi.';
        if ($fullName === '') $errors[] = 'Nama penuh wajib diisi.';
        if ($department === '') $errors[] = 'Jabatan wajib diisi.';

        if (empty($errors)) {
            // Make sure staff_id not already taken
            $existing = getParticipantByStaffId($pdo, $staffId);
            if ($existing) {
                // Already registered — send through profile confirmation
                setParticipantSession($existing);
                updateParticipantLastLogin($pdo, $existing['id']);
                redirect(BASE_URL . '/public/profile_confirm.php');
            }

            $stmt = $pdo->prepare(
                "INSERT INTO participants (user_type, staff_id, full_name, department, unit, position, phone, email)
                 VALUES ('INTERNAL', ?, ?, ?, ?, ?, ?, ?)"
            );
            $stmt->execute([$staffId, $fullName, $department, $unit, $position, $phone, $email]);
            $participantId = (int)$pdo->lastInsertId();

            $participant = getParticipantById($pdo, $participantId);
            setParticipantSession($participant);
            logAudit($pdo, 'participant_registered',
                "Staf MBSP '{$fullName}' (ID: {$staffId}) didaftar.",
                null, $participantId);
            redirect(BASE_URL . '/public/confirm_attendance.php');
        }

        // Keep form values on error
        $showRegForm = true;
        $prefill = compact('staffId','fullName','department','unit','position','phone','email');

    } else {
        // --- Staff ID lookup ---
        $staffId = trim($_POST['staff_id'] ?? '');

        if ($staffId === '') {
            $errors[] = 'Sila masukkan ID Staf anda.';
        } else {
            // Phase 7: check staff_directory first (authoritative source)
            $dirEntry = getStaffDirectoryByStaffId($pdo, $staffId);

            if ($dirEntry) {
                // Found in directory — auto-create or sync participant record
                $participant = getParticipantByStaffId($pdo, $staffId);

                if ($participant) {
                    // Sync official fields from directory (name, dept, unit, position)
                    syncParticipantFromDirectory($pdo, (int)$participant['id'], $dirEntry);
                    $participant = getParticipantById($pdo, (int)$participant['id']);
                } else {
                    // First-time scan — auto-create from directory
                    $stmt = $pdo->prepare(
                        "INSERT INTO participants
                         (user_type, staff_id, full_name, department, unit, position, phone, email)
                         VALUES ('INTERNAL', ?, ?, ?, ?, ?, ?, ?)"
                    );
                    $stmt->execute([
                        $dirEntry['staff_id'],
                        $dirEntry['full_name'],
                        $dirEntry['department'] ?? null,
                        $dirEntry['unit']       ?? null,
                        $dirEntry['position']   ?? null,
                        $dirEntry['phone']      ?? null,
                        $dirEntry['email']      ?? null,
                    ]);
                    $participantId = (int)$pdo->lastInsertId();
                    $participant   = getParticipantById($pdo, $participantId);
                    logAudit($pdo, 'participant_registered',
                        "Staf MBSP '{$dirEntry['full_name']}' (ID: {$staffId}) auto-didaftar dari direktori.",
                        null, $participantId);
                    $_SESSION['staff_from_directory'] = true;
                }

                setParticipantSession($participant);
                updateParticipantLastLogin($pdo, (int)$participant['id']);
                redirect(BASE_URL . '/public/profile_confirm.php');

            } else {
                // Not in directory — fall back to original flow
                $participant = getParticipantByStaffId($pdo, $staffId);
                if ($participant) {
                    setParticipantSession($participant);
                    updateParticipantLastLogin($pdo, $participant['id']);
                    redirect(BASE_URL . '/public/profile_confirm.php');
                } else {
                    // Show manual registration form
                    $showRegForm = true;
                    $prefill = ['staffId' => $staffId];
                }
            }
        }
    }
}

$csrfToken   = generateCsrfToken();
$pageTitle   = 'Log Masuk Staf MBSP';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center mb-3">
    <i class="bi bi-building text-mbsp-blue" style="font-size:2.5rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-1">Log Masuk Staf MBSP</h5>
    <p class="text-muted small"><?= e($session['title']) ?></p>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<?php if (!$showRegForm): ?>
<!-- Step 1: Enter Staff ID -->
<div class="public-card">
    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

        <div class="mb-3">
            <label for="staff_id" class="form-label fw-semibold">ID Staf MBSP</label>
            <input type="text" class="form-control form-control-lg" id="staff_id" name="staff_id"
                   placeholder="Contoh: MBSP001"
                   value="<?= e($_POST['staff_id'] ?? '') ?>"
                   required autofocus autocomplete="off">
            <div class="form-text">Masukkan ID staf anda untuk mencari profil.</div>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-search me-2"></i>Cari Profil
        </button>
    </form>
    <hr>
    <a href="<?= BASE_URL ?>/public/select_user_type.php" class="btn btn-link text-muted w-100">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
</div>

<?php else: ?>
<!-- Step 2: Register new internal staff -->
<div class="public-card">
    <div class="alert alert-info py-2 small">
        <i class="bi bi-info-circle me-1"></i>
        ID Staf <strong><?= e($prefill['staffId'] ?? '') ?></strong> belum didaftar. Sila lengkapkan profil anda.
    </div>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
        <input type="hidden" name="action" value="register">

        <div class="mb-3">
            <label class="form-label">ID Staf <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="staff_id"
                   value="<?= e($prefill['staffId'] ?? '') ?>" required readonly>
        </div>
        <div class="mb-3">
            <label class="form-label">Nama Penuh <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="full_name"
                   value="<?= e($prefill['fullName'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Jabatan <span class="text-danger">*</span></label>
            <input type="text" class="form-control" name="department"
                   value="<?= e($prefill['department'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label class="form-label">Unit</label>
            <input type="text" class="form-control" name="unit"
                   value="<?= e($prefill['unit'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Jawatan</label>
            <input type="text" class="form-control" name="position"
                   value="<?= e($prefill['position'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">No. Telefon</label>
            <input type="tel" class="form-control" name="phone"
                   value="<?= e($prefill['phone'] ?? '') ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" class="form-control" name="email"
                   value="<?= e($prefill['email'] ?? '') ?>">
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
            <i class="bi bi-person-plus me-2"></i>Daftar &amp; Teruskan
        </button>
    </form>
</div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
