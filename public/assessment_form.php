<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isParticipantLoggedIn()) {
    redirect(BASE_URL . '/public/scan.php');
}

$attendanceId = (int)($_SESSION['last_attendance_id'] ?? 0);
if ($attendanceId <= 0) {
    redirect(BASE_URL . '/public/scan.php');
}

$pdo         = getDB();
$attendance  = getAttendanceById($pdo, $attendanceId);
$participant = getParticipantFromSession();

if (!$attendance || !$participant || (int)$attendance['participant_id'] !== (int)$participant['id']) {
    redirect(BASE_URL . '/public/scan.php');
}

$stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
$stmt->execute([(int)$attendance['session_id']]);
$session = $stmt->fetch();

if (!$session || !$session['assessment_required']) {
    redirect(BASE_URL . '/public/attendance_success.php');
}

if (hasSubmittedAssessment($pdo, $attendanceId)) {
    redirect(BASE_URL . '/public/assessment_success.php?already=1');
}

$questions = getAssessmentQuestions($pdo, (int)$session['id']);

// Flash errors from a failed submit attempt
$flashErrors = $_SESSION['assessment_errors'] ?? [];
unset($_SESSION['assessment_errors']);

$csrfToken   = generateCsrfToken();
$pageTitle   = 'Borang Penilaian';
$isAdminPage = false;
include __DIR__ . '/../includes/header.php';
?>

<div class="text-center mb-3">
    <i class="bi bi-clipboard2-check text-mbsp-blue" style="font-size:2.5rem;"></i>
    <h5 class="fw-bold text-mbsp-blue mt-1">Borang Penilaian</h5>
    <p class="text-muted small"><?= e($session['title']) ?></p>
</div>

<?php if (!empty($flashErrors)): ?>
<div class="alert alert-danger">
    <?php foreach ($flashErrors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
</div>
<?php endif; ?>

<?php if (empty($questions)): ?>
<div class="public-card">
    <div class="alert alert-info mb-0">
        <i class="bi bi-info-circle me-2"></i>
        Tiada soalan penilaian ditetapkan untuk sesi ini. Terima kasih atas kehadiran anda.
    </div>
</div>

<?php else: ?>
<form method="POST" action="<?= BASE_URL ?>/public/submit_assessment.php" id="assessmentForm">
    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
    <input type="hidden" name="attendance_id" value="<?= $attendanceId ?>">

    <?php foreach ($questions as $i => $q): ?>
    <div class="public-card mb-3">
        <p class="fw-semibold mb-2">
            <?= ($i + 1) ?>. <?= e($q['question_text']) ?>
            <?php if ($q['is_required']): ?>
                <span class="text-danger ms-1">*</span>
            <?php endif; ?>
        </p>

        <?php if ($q['question_type'] === 'rating'): ?>
            <div class="d-flex gap-2 flex-wrap mt-1" role="group">
                <?php for ($r = 1; $r <= 5; $r++): ?>
                <label class="rating-option">
                    <input type="radio" name="q<?= $q['id'] ?>" value="<?= $r ?>"
                           class="d-none rating-radio"
                           <?= $q['is_required'] ? 'required' : '' ?>>
                    <span class="rating-btn"><?= $r ?></span>
                </label>
                <?php endfor; ?>
            </div>
            <div class="d-flex justify-content-between text-muted small mt-1 px-1" style="max-width:280px;">
                <span>Sangat Tidak Puas</span><span>Sangat Puas</span>
            </div>

        <?php elseif ($q['question_type'] === 'text'): ?>
            <textarea class="form-control" name="q<?= $q['id'] ?>" rows="3"
                      placeholder="Jawapan anda..."
                      <?= $q['is_required'] ? 'required' : '' ?>></textarea>

        <?php elseif ($q['question_type'] === 'radio'): ?>
            <?php $opts = json_decode($q['options_json'] ?? '[]', true) ?: []; ?>
            <?php foreach ($opts as $oi => $opt): ?>
            <div class="form-check mt-2">
                <input class="form-check-input" type="radio"
                       name="q<?= $q['id'] ?>" value="<?= e($opt) ?>"
                       id="q<?= $q['id'] ?>r<?= $oi ?>"
                       <?= $q['is_required'] ? 'required' : '' ?>>
                <label class="form-check-label" for="q<?= $q['id'] ?>r<?= $oi ?>">
                    <?= e($opt) ?>
                </label>
            </div>
            <?php endforeach; ?>

        <?php elseif ($q['question_type'] === 'checkbox'): ?>
            <?php $opts = json_decode($q['options_json'] ?? '[]', true) ?: []; ?>
            <?php foreach ($opts as $oi => $opt): ?>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox"
                       name="q<?= $q['id'] ?>[]" value="<?= e($opt) ?>"
                       id="q<?= $q['id'] ?>c<?= $oi ?>">
                <label class="form-check-label" for="q<?= $q['id'] ?>c<?= $oi ?>">
                    <?= e($opt) ?>
                </label>
            </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <div class="d-grid mb-4">
        <button type="submit" class="btn btn-success py-3 fw-bold" style="font-size:1.05rem;">
            <i class="bi bi-send-check me-2 fs-5"></i>Hantar Penilaian
        </button>
    </div>
</form>
<?php endif; ?>

<script>
document.querySelectorAll('.rating-radio').forEach(function(radio) {
    radio.addEventListener('change', function() {
        var name = this.name;
        document.querySelectorAll('input[name="' + name + '"]').forEach(function(r) {
            r.closest('.rating-option').querySelector('.rating-btn').classList.remove('active');
        });
        this.closest('.rating-option').querySelector('.rating-btn').classList.add('active');
    });
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
