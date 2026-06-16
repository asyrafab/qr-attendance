<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$sessionId = (int)($_GET['session_id'] ?? 0);
if ($sessionId <= 0) {
    redirect(BASE_URL . '/admin/session_list.php');
}

$stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
$stmt->execute([$sessionId]);
$session = $stmt->fetch();
if (!$session) {
    redirect(BASE_URL . '/admin/session_list.php');
}

$qrUrl    = buildQRUrl($session['session_code']);
$qrPath   = generateQRCodeImage($session['session_code'], $qrUrl);
$libMissing = ($qrPath === false);

if ($qrPath) {
    $pdo->prepare("UPDATE sessions SET qr_image_path = ? WHERE id = ?")
        ->execute([$qrPath, $sessionId]);
}

$pageTitle   = 'Jana QR: ' . $session['session_code'];
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
    <div class="col-lg-6 text-center">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h5 class="mb-0 text-mbsp-blue">
                    <i class="bi bi-qr-code me-2"></i>QR Kod — <?= e($session['session_code']) ?>
                </h5>
            </div>
            <div class="card-body">

                <?php if ($libMissing): ?>
                    <div class="alert alert-warning text-start">
                        <i class="bi bi-exclamation-triangle me-2"></i>
                        <strong>phpqrcode tidak dipasang.</strong><br>
                        QR kod dipaparkan menggunakan JavaScript (tidak disimpan sebagai fail PNG).<br>
                        Untuk simpan PNG, muat turun
                        <a href="https://phpqrcode.sourceforge.net/" target="_blank">phpqrcode</a>
                        dan letakkan <code>qrlib.php</code> dalam folder <code>lib/phpqrcode/</code>.
                    </div>
                <?php else: ?>
                    <div class="alert alert-success text-start">
                        <i class="bi bi-check-circle me-2"></i>QR kod PNG berjaya disimpan.
                    </div>
                <?php endif; ?>

                <!-- JS-rendered QR (always displayed) -->
                <div id="qrContainer" data-qr-url="<?= e($qrUrl) ?>" data-qr-size="280"
                     class="d-inline-block mb-3"></div>

                <p><code class="text-mbsp-blue fs-5"><?= e($session['session_code']) ?></code></p>
                <p class="text-muted small text-break"><?= e($qrUrl) ?></p>

                <div class="d-flex justify-content-center gap-2 flex-wrap">
                    <button id="btnPrintQR" class="btn btn-primary">
                        <i class="bi bi-printer me-1"></i>Cetak QR
                    </button>
                    <a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $sessionId ?>"
                       class="btn btn-outline-secondary">
                        <i class="bi bi-arrow-left me-1"></i>Kembali
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
