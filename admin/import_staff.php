<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$results = null;
$errors  = [];

// Download blank template
if (isset($_GET['template'])) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="template_direktori_staf.csv"');
    $out = fopen('php://output', 'w');
    fwrite($out, "\xEF\xBB\xBF");
    fputcsv($out, ['staff_id', 'full_name', 'department', 'unit', 'position', 'phone', 'email']);
    fputcsv($out, ['MBSP001', 'Nama Penuh Contoh', 'Jabatan Teknologi Maklumat', 'Unit Pembangunan', 'Pegawai IT', '0112345678', 'contoh@mbsp.gov.my']);
    fclose($out);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak sah. Sila muat semula halaman.';
    } elseif (empty($_FILES['csv_file']['tmp_name'])) {
        $errors[] = 'Sila pilih fail CSV untuk dimuat naik.';
    } else {
        $tmpPath = $_FILES['csv_file']['tmp_name'];
        $mime    = mime_content_type($tmpPath);
        $ext     = strtolower(pathinfo($_FILES['csv_file']['name'], PATHINFO_EXTENSION));

        if (!in_array($ext, ['csv', 'txt'])) {
            $errors[] = 'Fail mesti berformat CSV (.csv).';
        } else {
            $handle = fopen($tmpPath, 'r');
            // Skip UTF-8 BOM if present
            $bom = fread($handle, 3);
            if ($bom !== "\xEF\xBB\xBF") rewind($handle);

            $header    = fgetcsv($handle); // skip header row
            $inserted  = 0;
            $updated   = 0;
            $skipped   = 0;
            $rowErrors = [];
            $rowNum    = 1;

            $upsertStmt = $pdo->prepare(
                "INSERT INTO staff_directory
                   (staff_id, full_name, department, unit, position, phone, email)
                 VALUES (?, ?, ?, ?, ?, ?, ?)
                 ON DUPLICATE KEY UPDATE
                   full_name  = VALUES(full_name),
                   department = VALUES(department),
                   unit       = VALUES(unit),
                   position   = VALUES(position),
                   phone      = VALUES(phone),
                   email      = VALUES(email),
                   updated_at = NOW()"
            );

            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;
                if (count($row) < 2) { $skipped++; continue; }

                $staffId  = strtoupper(trim($row[0] ?? ''));
                $fullName = trim($row[1] ?? '');
                $dept     = trim($row[2] ?? '') ?: null;
                $unit     = trim($row[3] ?? '') ?: null;
                $position = trim($row[4] ?? '') ?: null;
                $phone    = trim($row[5] ?? '') ?: null;
                $email    = trim($row[6] ?? '') ?: null;

                if ($staffId === '' || $fullName === '') {
                    $rowErrors[] = "Baris $rowNum: staff_id atau full_name kosong — dilangkau.";
                    $skipped++;
                    continue;
                }
                if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $rowErrors[] = "Baris $rowNum ($staffId): email tidak sah — dilangkau.";
                    $skipped++;
                    continue;
                }

                // Check if exists to count insert vs update
                $chk = $pdo->prepare("SELECT id FROM staff_directory WHERE staff_id = ?");
                $chk->execute([$staffId]);
                $wasExisting = (bool)$chk->fetch();

                try {
                    $upsertStmt->execute([$staffId, $fullName, $dept, $unit, $position, $phone, $email]);
                    if ($wasExisting) $updated++; else $inserted++;
                } catch (PDOException $e) {
                    $rowErrors[] = "Baris $rowNum ($staffId): " . $e->getMessage();
                    $skipped++;
                }
            }

            fclose($handle);

            logAudit($pdo, 'staff_directory_import',
                "Import CSV: {$inserted} tambah, {$updated} kemaskini, {$skipped} dilangkau.",
                (int)$_SESSION['admin_id']);

            $results = compact('inserted', 'updated', 'skipped', 'rowErrors');
        }
    }
}

$csrfToken   = generateCsrfToken();
$pageTitle   = 'Import Direktori Staf';
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= BASE_URL ?>/admin/staff_directory.php" class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
    <h4 class="mb-0">Import Direktori Staf</h4>
</div>

<?php if ($results !== null): ?>
<!-- Results -->
<div class="alert <?= $results['skipped'] === 0 ? 'alert-success' : 'alert-warning' ?> mb-4">
    <h6 class="fw-bold mb-2"><i class="bi bi-check2-circle me-2"></i>Import selesai</h6>
    <div class="row g-2">
        <div class="col-auto"><span class="badge bg-success"><?= $results['inserted'] ?> rekod baru</span></div>
        <div class="col-auto"><span class="badge bg-primary"><?= $results['updated'] ?> dikemaskini</span></div>
        <div class="col-auto"><span class="badge bg-secondary"><?= $results['skipped'] ?> dilangkau</span></div>
    </div>
    <?php if (!empty($results['rowErrors'])): ?>
    <ul class="mt-2 mb-0 ps-3 small">
        <?php foreach ($results['rowErrors'] as $re): ?>
        <li><?= e($re) ?></li>
        <?php endforeach; ?>
    </ul>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
<div class="alert alert-danger mb-3">
    <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<div class="row g-4">
    <!-- Upload form -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0 text-mbsp-blue"><i class="bi bi-upload me-2"></i>Muat Naik Fail CSV</h6>
            </div>
            <div class="card-body">
                <form method="POST" action="" enctype="multipart/form-data">
                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Pilih Fail CSV <span class="text-danger">*</span></label>
                        <input type="file" class="form-control" name="csv_file" accept=".csv,.txt" required>
                        <div class="form-text">
                            Saiz maksimum: <?= ini_get('upload_max_filesize') ?>.
                            Muat turun <a href="?template=1">templat CSV</a> untuk format yang betul.
                        </div>
                    </div>

                    <div class="alert alert-info py-2 small">
                        <i class="bi bi-info-circle me-1"></i>
                        Rekod sedia ada (berdasarkan <code>staff_id</code>) akan <strong>dikemaskini</strong>,
                        bukan digantikan. Rekod baharu akan ditambah.
                    </div>

                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-cloud-upload me-2"></i>Import Sekarang
                    </button>
                </form>
            </div>
        </div>
    </div>

    <!-- Format guide -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0 text-mbsp-blue"><i class="bi bi-file-earmark-text me-2"></i>Format CSV</h6>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0" style="font-size:.8rem;">
                    <thead class="table-light">
                        <tr><th>Lajur</th><th>Nama</th><th>Wajib</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>A</td><td><code>staff_id</code></td><td><span class="badge bg-danger">Ya</span></td></tr>
                        <tr><td>B</td><td><code>full_name</code></td><td><span class="badge bg-danger">Ya</span></td></tr>
                        <tr><td>C</td><td><code>department</code></td><td><span class="badge bg-light text-dark border">Tidak</span></td></tr>
                        <tr><td>D</td><td><code>unit</code></td><td><span class="badge bg-light text-dark border">Tidak</span></td></tr>
                        <tr><td>E</td><td><code>position</code></td><td><span class="badge bg-light text-dark border">Tidak</span></td></tr>
                        <tr><td>F</td><td><code>phone</code></td><td><span class="badge bg-light text-dark border">Tidak</span></td></tr>
                        <tr><td>G</td><td><code>email</code></td><td><span class="badge bg-light text-dark border">Tidak</span></td></tr>
                    </tbody>
                </table>
                <div class="p-3 border-top">
                    <p class="text-muted small mb-2">Baris pertama mesti mengandungi nama lajur (header).</p>
                    <a href="?template=1" class="btn btn-sm btn-outline-secondary w-100">
                        <i class="bi bi-download me-1"></i>Muat Turun Templat CSV
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
