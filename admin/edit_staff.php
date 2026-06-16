<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$id      = (int)($_GET['id'] ?? 0);
$isEdit  = $id > 0;
$record  = null;
$errors  = [];
$success = '';

if ($isEdit) {
    $record = getStaffDirectoryById($pdo, $id);
    if (!$record) {
        redirect(BASE_URL . '/admin/staff_directory.php');
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak sah. Sila muat semula halaman.';
    } else {
        $staffId    = strtoupper(trim($_POST['staff_id']   ?? ''));
        $fullName   = trim($_POST['full_name']   ?? '');
        $department = trim($_POST['department']  ?? '');
        $unit       = trim($_POST['unit']        ?? '');
        $position   = trim($_POST['position']    ?? '');
        $phone      = trim($_POST['phone']       ?? '');
        $email      = trim($_POST['email']       ?? '');
        $isActive   = isset($_POST['is_active']) ? 1 : 0;

        if ($staffId  === '') $errors[] = 'ID Staf wajib diisi.';
        if ($fullName === '') $errors[] = 'Nama penuh wajib diisi.';
        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Alamat email tidak sah.';
        }

        if (empty($errors)) {
            if ($isEdit) {
                // Check duplicate staff_id against other records
                $dup = $pdo->prepare("SELECT id FROM staff_directory WHERE staff_id = ? AND id != ?");
                $dup->execute([$staffId, $id]);
                if ($dup->fetch()) {
                    $errors[] = "ID Staf '$staffId' sudah digunakan oleh rekod lain.";
                } else {
                    $pdo->prepare(
                        "UPDATE staff_directory
                         SET staff_id = ?, full_name = ?, department = ?, unit = ?,
                             position = ?, phone = ?, email = ?, is_active = ?, updated_at = NOW()
                         WHERE id = ?"
                    )->execute([$staffId, $fullName, $department ?: null, $unit ?: null,
                                $position ?: null, $phone ?: null, $email ?: null, $isActive, $id]);

                    logAudit($pdo, 'staff_directory_updated',
                        "Rekod direktori '{$fullName}' (ID: {$staffId}) dikemaskini.",
                        (int)$_SESSION['admin_id']);

                    redirect(BASE_URL . '/admin/staff_directory.php?saved=1');
                }
            } else {
                // New record — check duplicate
                $dup = $pdo->prepare("SELECT id FROM staff_directory WHERE staff_id = ?");
                $dup->execute([$staffId]);
                if ($dup->fetch()) {
                    $errors[] = "ID Staf '$staffId' sudah wujud dalam direktori.";
                } else {
                    $pdo->prepare(
                        "INSERT INTO staff_directory
                         (staff_id, full_name, department, unit, position, phone, email, is_active)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    )->execute([$staffId, $fullName, $department ?: null, $unit ?: null,
                                $position ?: null, $phone ?: null, $email ?: null, $isActive]);

                    logAudit($pdo, 'staff_directory_added',
                        "Staf '{$fullName}' (ID: {$staffId}) ditambah ke direktori.",
                        (int)$_SESSION['admin_id']);

                    redirect(BASE_URL . '/admin/staff_directory.php?saved=1');
                }
            }
        }

        // Re-populate form fields on error
        $record = compact('staffId','fullName','department','unit','position','phone','email','isActive');
        $record = array_combine(
            ['staff_id','full_name','department','unit','position','phone','email','is_active'],
            array_values($record)
        );
    }
}

// Field values: prefer POST on error, then existing record, then defaults
$v = $record ?? [];
$get = fn(string $k, string $d = '') => e($v[$k] ?? $d);

$csrfToken   = generateCsrfToken();
$pageTitle   = $isEdit ? 'Edit Rekod Staf' : 'Tambah Staf Baru';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= BASE_URL ?>/admin/staff_directory.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
    <h4 class="mb-0"><?= $isEdit ? 'Edit Rekod Staf' : 'Tambah Staf Baru' ?></h4>
</div>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row justify-content-center">
<div class="col-lg-7">
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <form method="POST" action="">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

            <div class="mb-3">
                <label class="form-label fw-semibold">ID Staf <span class="text-danger">*</span></label>
                <input type="text" class="form-control <?= $isEdit ? 'bg-light' : '' ?>"
                       name="staff_id" value="<?= $get('staff_id') ?>"
                       <?= $isEdit ? 'readonly' : 'required' ?> autocomplete="off"
                       placeholder="Contoh: MBSP001">
                <?php if ($isEdit): ?>
                <div class="form-text">ID Staf tidak boleh diubah selepas disimpan.</div>
                <?php endif; ?>
            </div>

            <div class="mb-3">
                <label class="form-label fw-semibold">Nama Penuh <span class="text-danger">*</span></label>
                <input type="text" class="form-control" name="full_name"
                       value="<?= $get('full_name') ?>" required>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label">Jabatan</label>
                    <input type="text" class="form-control" name="department"
                           value="<?= $get('department') ?>">
                </div>
                <div class="col-sm-6">
                    <label class="form-label">Unit</label>
                    <input type="text" class="form-control" name="unit"
                           value="<?= $get('unit') ?>">
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Jawatan</label>
                <input type="text" class="form-control" name="position"
                       value="<?= $get('position') ?>">
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label">No. Telefon</label>
                    <input type="tel" class="form-control" name="phone"
                           value="<?= $get('phone') ?>">
                </div>
                <div class="col-sm-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" name="email"
                           value="<?= $get('email') ?>">
                </div>
            </div>

            <div class="mb-4">
                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" name="is_active" id="isActive"
                           value="1" <?= ($v['is_active'] ?? 1) ? 'checked' : '' ?>>
                    <label class="form-check-label" for="isActive">Aktif</label>
                </div>
                <div class="form-text">Staf tidak aktif tidak akan diiktiraf semasa imbasan QR.</div>
            </div>

            <div class="d-flex gap-2">
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-check-circle me-2"></i>Simpan
                </button>
                <a href="<?= BASE_URL ?>/admin/staff_directory.php" class="btn btn-outline-secondary">
                    Batal
                </a>
            </div>
        </form>
    </div>
</div>
</div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
