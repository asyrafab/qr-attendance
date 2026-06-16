<?php if (!isset($isAdminPage) || !$isAdminPage): ?>
</div><!-- /public-wrapper -->
<?php else: ?>
</div><!-- /container-fluid -->
<?php endif; ?>

<footer class="footer-bar text-center text-muted small py-3 mt-4">
    &copy; <?= date('Y') ?> Majlis Bandaraya Seberang Perai (MBSP). Sistem Kehadiran QR.
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/qrcodejs@1.0.0/qrcode.min.js"></script>
<script src="<?= BASE_URL ?>/assets/js/app.js"></script>
</body>
</html>
