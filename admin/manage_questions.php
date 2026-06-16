<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

requireAdminLogin();
$pdo = getDB();

$sessionId = (int)($_GET['session_id'] ?? 0);
if ($sessionId <= 0) redirect(BASE_URL . '/admin/session_list.php');

$stmt = $pdo->prepare("SELECT * FROM sessions WHERE id = ?");
$stmt->execute([$sessionId]);
$session = $stmt->fetch();
if (!$session) redirect(BASE_URL . '/admin/session_list.php');

$errors  = [];
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? '')) {
        $errors[] = 'Permintaan tidak sah. Sila muat semula.';
    } elseif (($_POST['action'] ?? '') === 'delete') {
        $qid = (int)($_POST['question_id'] ?? 0);
        if ($qid > 0) {
            $pdo->prepare("DELETE FROM assessment_questions WHERE id = ? AND session_id = ?")
                ->execute([$qid, $sessionId]);
            $success = 'Soalan berjaya dipadam.';
        }
    } elseif (($_POST['action'] ?? '') === 'add') {
        $questionText = trim($_POST['question_text'] ?? '');
        $questionType = $_POST['question_type'] ?? 'rating';
        $isRequired   = isset($_POST['is_required']) ? 1 : 0;
        $rawOptions   = trim($_POST['options_raw'] ?? '');

        if ($questionText === '') {
            $errors[] = 'Teks soalan wajib diisi.';
        } elseif (!in_array($questionType, ['rating', 'text', 'radio', 'checkbox'], true)) {
            $errors[] = 'Jenis soalan tidak sah.';
        } else {
            $optionsJson = null;
            if (in_array($questionType, ['radio', 'checkbox'], true)) {
                $opts = array_values(array_filter(array_map('trim', explode("\n", $rawOptions))));
                if (count($opts) < 2) {
                    $errors[] = 'Masukkan sekurang-kurangnya 2 pilihan jawapan (satu per baris).';
                } else {
                    $optionsJson = json_encode($opts, JSON_UNESCAPED_UNICODE);
                }
            }

            if (empty($errors)) {
                $orderStmt = $pdo->prepare(
                    "SELECT COALESCE(MAX(question_order), 0) FROM assessment_questions WHERE session_id = ?"
                );
                $orderStmt->execute([$sessionId]);
                $nextOrder = (int)$orderStmt->fetchColumn() + 1;

                $pdo->prepare(
                    "INSERT INTO assessment_questions
                     (session_id, question_order, question_text, question_type, options_json, is_required)
                     VALUES (?, ?, ?, ?, ?, ?)"
                )->execute([$sessionId, $nextOrder, $questionText, $questionType, $optionsJson, $isRequired]);

                $success = 'Soalan berjaya ditambah.';
            }
        }
    }
}

$questions   = getAssessmentQuestions($pdo, $sessionId);
$csrfToken   = generateCsrfToken();
$pageTitle   = 'Urus Soalan — ' . $session['session_code'];
$isAdminPage = true;
include __DIR__ . '/../includes/header.php';

$typeLabels = [
    'rating'   => 'Penilaian 1–5',
    'text'     => 'Teks Bebas',
    'radio'    => 'Pilihan Tunggal',
    'checkbox' => 'Pilihan Berbilang',
];
?>

<div class="d-flex align-items-center gap-3 mb-4">
    <a href="<?= BASE_URL ?>/admin/session_detail.php?id=<?= $sessionId ?>"
       class="btn btn-outline-secondary btn-sm">
        <i class="bi bi-arrow-left me-1"></i>Kembali
    </a>
    <div>
        <h4 class="mb-0">Soalan Penilaian</h4>
        <p class="text-muted small mb-0">
            <?= e($session['title']) ?> &mdash;
            <code><?= e($session['session_code']) ?></code>
        </p>
    </div>
</div>

<?php if ($success): ?>
    <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle me-2"></i><?= e($success) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <?php foreach ($errors as $err): ?><div><?= e($err) ?></div><?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Current questions -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0 text-mbsp-blue">
            <i class="bi bi-list-ol me-2"></i>Soalan Semasa
            <span class="badge bg-secondary ms-1"><?= count($questions) ?></span>
        </h5>
        <?php if (!empty($questions)): ?>
        <a href="<?= BASE_URL ?>/admin/assessment_result.php?session_id=<?= $sessionId ?>"
           class="btn btn-sm btn-outline-primary">
            <i class="bi bi-bar-chart me-1"></i>Lihat Hasil
        </a>
        <?php endif; ?>
    </div>
    <div class="card-body p-0">
        <?php if (empty($questions)): ?>
            <p class="text-center text-muted py-4">Belum ada soalan. Tambah soalan menggunakan borang di bawah.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover table-mbsp mb-0">
                    <thead>
                        <tr>
                            <th width="50">#</th>
                            <th>Soalan</th>
                            <th width="140">Jenis</th>
                            <th width="90">Wajib</th>
                            <th width="80"></th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($questions as $q): ?>
                        <tr>
                            <td class="text-muted"><?= (int)$q['question_order'] ?></td>
                            <td>
                                <?= e($q['question_text']) ?>
                                <?php if (in_array($q['question_type'], ['radio','checkbox'])): ?>
                                    <?php $opts = json_decode($q['options_json'] ?? '[]', true) ?: []; ?>
                                    <div class="text-muted small mt-1">
                                        <?= implode(' &bull; ', array_map('e', $opts)) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    <?= e($typeLabels[$q['question_type']] ?? $q['question_type']) ?>
                                </span>
                            </td>
                            <td>
                                <?= $q['is_required']
                                    ? '<span class="badge bg-danger">Ya</span>'
                                    : '<span class="badge bg-light text-dark border">Tidak</span>' ?>
                            </td>
                            <td>
                                <form method="POST" onsubmit="return confirm('Padam soalan ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="question_id" value="<?= (int)$q['id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-outline-danger">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Add question form -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h5 class="mb-0 text-mbsp-blue"><i class="bi bi-plus-circle me-2"></i>Tambah Soalan Baru</h5>
    </div>
    <div class="card-body">
        <form method="POST" id="addQuestionForm">
            <input type="hidden" name="csrf_token" value="<?= e($csrfToken) ?>">
            <input type="hidden" name="action" value="add">

            <div class="mb-3">
                <label class="form-label fw-semibold">Teks Soalan <span class="text-danger">*</span></label>
                <textarea class="form-control" name="question_text" rows="2"
                          placeholder="Contoh: Adakah anda berpuas hati dengan program ini?"
                          required><?= e($_POST['question_text'] ?? '') ?></textarea>
            </div>

            <div class="row g-3 mb-3">
                <div class="col-sm-6">
                    <label class="form-label fw-semibold">Jenis Soalan</label>
                    <select class="form-select" name="question_type" id="questionType">
                        <option value="rating"   <?= ($_POST['question_type'] ?? 'rating') === 'rating'   ? 'selected' : '' ?>>Penilaian 1–5</option>
                        <option value="text"     <?= ($_POST['question_type'] ?? '') === 'text'     ? 'selected' : '' ?>>Teks Bebas</option>
                        <option value="radio"    <?= ($_POST['question_type'] ?? '') === 'radio'    ? 'selected' : '' ?>>Pilihan Tunggal (Radio)</option>
                        <option value="checkbox" <?= ($_POST['question_type'] ?? '') === 'checkbox' ? 'selected' : '' ?>>Pilihan Berbilang (Checkbox)</option>
                    </select>
                </div>
                <div class="col-sm-6 d-flex align-items-end">
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" name="is_required"
                               id="isRequired" role="switch"
                               <?= !isset($_POST['is_required']) || $_POST['is_required'] ? 'checked' : '' ?>>
                        <label class="form-check-label fw-semibold" for="isRequired">Jawapan Wajib</label>
                    </div>
                </div>
            </div>

            <div class="mb-3" id="optionsBlock" style="display:none;">
                <label class="form-label fw-semibold">
                    Pilihan Jawapan <span class="text-danger">*</span>
                    <span class="text-muted fw-normal">(satu per baris)</span>
                </label>
                <textarea class="form-control font-monospace" name="options_raw" rows="4"
                          placeholder="Pilihan A&#10;Pilihan B&#10;Pilihan C"><?= e($_POST['options_raw'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-plus-circle me-2"></i>Tambah Soalan
            </button>
        </form>
    </div>
</div>

<script>
(function () {
    var typeSelect   = document.getElementById('questionType');
    var optionsBlock = document.getElementById('optionsBlock');

    function toggleOptions() {
        var val = typeSelect.value;
        optionsBlock.style.display = (val === 'radio' || val === 'checkbox') ? '' : 'none';
    }

    typeSelect.addEventListener('change', toggleOptions);
    toggleOptions();
})();
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
