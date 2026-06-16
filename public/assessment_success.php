<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$participant = getParticipantFromSession();
if (!$participant) {
    redirect(BASE_URL . '/public/scan.php');
}

$already     = !empty($_GET['already']);
$pageTitle   = 'Penilaian Berjaya';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="public-card text-center">
    <div class="mb-3">
        <i class="bi bi-clipboard2-check-fill text-success" style="font-size:4rem;"></i>
    </div>

    <?php if ($already): ?>
        <h4 class="fw-bold text-mbsp-blue">Penilaian Telah Dihantar</h4>
        <p class="text-muted mt-2 mb-0">Anda telah menghantar penilaian untuk sesi ini.</p>
    <?php else: ?>
        <h4 class="fw-bold text-success">Penilaian Berjaya Dihantar!</h4>
        <p class="text-muted mt-2 mb-0">
            Terima kasih, <strong><?= e($participant['full_name']) ?></strong>.
        </p>
        <p class="text-muted small mt-1">Maklum balas anda amat dihargai dan akan membantu penambahbaikan program akan datang.</p>
    <?php endif; ?>

    <hr>
    <div class="text-muted small">
        <i class="bi bi-info-circle me-1"></i>
        Anda boleh tutup halaman ini.
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
