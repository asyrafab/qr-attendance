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

$questions = getAssessmentQuestions($pdo, $sessionId);

$cntStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND assessment_status = 'SUBMITTED'"
);
$cntStmt->execute([$sessionId]);
$submittedCount = (int)$cntStmt->fetchColumn();

$pendingStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND assessment_status = 'PENDING'"
);
$pendingStmt->execute([$sessionId]);
$pendingCount = (int)$pendingStmt->fetchColumn();

// Build per-question response data
$questionData = [];
foreach ($questions as $q) {
    $qid = (int)$q['id'];

    if ($q['question_type'] === 'rating') {
        $rStmt = $pdo->prepare(
            "SELECT response_text, COUNT(*) AS cnt
             FROM assessment_responses WHERE question_id = ?
             GROUP BY response_text ORDER BY response_text ASC"
        );
        $rStmt->execute([$qid]);
        $rows = $rStmt->fetchAll();

        $dist  = array_fill(1, 5, 0);
        $total = 0;
        $sum   = 0;
        foreach ($rows as $row) {
            $val = (int)$row['response_text'];
            if ($val >= 1 && $val <= 5) {
                $dist[$val] = (int)$row['cnt'];
                $total += (int)$row['cnt'];
                $sum   += $val * (int)$row['cnt'];
            }
        }
        $avg = $total > 0 ? round($sum / $total, 2) : null;
        $questionData[$qid] = compact('dist', 'total', 'avg');

    } elseif ($q['question_type'] === 'text') {
        $rStmt = $pdo->prepare(
            "SELECT ar.response_text, p.full_name, p.user_type
             FROM assessment_responses ar
             JOIN attendance_records att ON att.id = ar.attendance_id
             JOIN participants p ON p.id = att.participant_id
             WHERE ar.question_id = ? AND ar.response_text != ''
             ORDER BY ar.created_at DESC"
        );
        $rStmt->execute([$qid]);
        $questionData[$qid] = ['responses' => $rStmt->fetchAll()];

    } elseif (in_array($q['question_type'], ['radio', 'checkbox'])) {
        $opts = json_decode($q['options_json'] ?? '[]', true) ?: [];
        $rStmt = $pdo->prepare(
            "SELECT response_text, COUNT(*) AS cnt
             FROM assessment_responses WHERE question_id = ? AND response_text != ''
             GROUP BY response_text ORDER BY cnt DESC"
        );
        $rStmt->execute([$qid]);
        $rows  = $rStmt->fetchAll();
        $total = 0;
        $counts = [];
        foreach ($rows as $row) {
            // checkbox stores comma-separated values — count each part
            $parts = array_map('trim', explode(',', $row['response_text']));
            foreach ($parts as $part) {
                if ($part !== '') {
                    $counts[$part] = ($counts[$part] ?? 0) + (int)$row['cnt'];
                    $total += (int)$row['cnt'];
                }
            }
        }
        arsort($counts);
        $questionData[$qid] = compact('counts', 'total', 'opts');
    }
}

// Individual responses table
$indivStmt = $pdo->prepare(
    "SELECT p.full_name, p.user_type, p.staff_id, p.department, p.agency,
            att.attendance_time, att.assessment_status, att.id AS attendance_id
     FROM attendance_records att
     JOIN participants p ON p.id = att.participant_id
     WHERE att.session_id = ? AND att.assessment_status = 'SUBMITTED'
     ORDER BY att.attendance_time DESC"
);
$indivStmt->execute([$sessionId]);
$individuals = $indivStmt->fetchAll();

$pageTitle   = 'Hasil Penilaian — ' . $session['session_code'];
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
    <div class="flex-grow-1">
        <h4 class="mb-0">Hasil Penilaian</h4>
        <p class="text-muted small mb-0">
            <?= e($session['title']) ?> &mdash; <code><?= e($session['session_code']) ?></code>
        </p>
    </div>
    <button onclick="window.print()" class="btn btn-sm btn-outline-secondary">
        <i class="bi bi-printer me-1"></i>Cetak PDF
    </button>
    <?php if ($submittedCount > 0): ?>
    <a href="<?= BASE_URL ?>/admin/export_assessment.php?session_id=<?= $sessionId ?>"
       class="btn btn-sm btn-success">
        <i class="bi bi-file-earmark-spreadsheet me-1"></i>Eksport CSV
    </a>
    <?php endif; ?>
</div>

<!-- Summary row -->
<div class="row g-3 mb-4">
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-green"><i class="bi bi-check2-circle"></i></div>
            <div>
                <div class="stats-value"><?= $submittedCount ?></div>
                <div class="stats-label">Telah Hantar</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-red"><i class="bi bi-hourglass-split"></i></div>
            <div>
                <div class="stats-value"><?= $pendingCount ?></div>
                <div class="stats-label">Belum Hantar</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-blue"><i class="bi bi-list-ol"></i></div>
            <div>
                <div class="stats-value"><?= count($questions) ?></div>
                <div class="stats-label">Soalan</div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stats-card">
            <div class="stats-icon stats-icon-orange"><i class="bi bi-people"></i></div>
            <div>
                <div class="stats-value"><?= $submittedCount + $pendingCount ?></div>
                <div class="stats-label">Jumlah Peserta</div>
            </div>
        </div>
    </div>
</div>

<?php if (empty($questions)): ?>
    <div class="alert alert-info">Tiada soalan penilaian untuk sesi ini.</div>

<?php elseif ($submittedCount === 0): ?>
    <div class="alert alert-warning">
        <i class="bi bi-hourglass me-2"></i>Belum ada respons diterima setakat ini.
    </div>

<?php else: ?>
    <!-- Per-question results -->
    <?php foreach ($questions as $i => $q): ?>
    <?php $qid = (int)$q['id']; $data = $questionData[$qid] ?? []; ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white">
            <div class="d-flex justify-content-between align-items-start">
                <h6 class="mb-0 fw-bold">
                    <?= ($i + 1) ?>. <?= e($q['question_text']) ?>
                </h6>
                <span class="badge bg-light text-dark border ms-2 flex-shrink-0">
                    <?= e($typeLabels[$q['question_type']] ?? $q['question_type']) ?>
                </span>
            </div>
        </div>
        <div class="card-body">

            <?php if ($q['question_type'] === 'rating'): ?>
                <?php
                $avg   = $data['avg'] ?? null;
                $total = $data['total'] ?? 0;
                $dist  = $data['dist'] ?? array_fill(1, 5, 0);
                $maxBar = max(1, max($dist));
                ?>
                <div class="mb-3 d-flex align-items-center gap-3">
                    <div class="display-6 fw-bold text-mbsp-blue"><?= $avg !== null ? number_format($avg, 1) : '—' ?></div>
                    <div>
                        <div class="text-muted small">Purata daripada 5.0</div>
                        <div class="text-muted small"><?= $total ?> respons</div>
                    </div>
                </div>
                <?php for ($r = 5; $r >= 1; $r--): ?>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="text-muted small" style="width:16px;"><?= $r ?></span>
                    <div class="flex-grow-1 bg-light rounded" style="height:18px;overflow:hidden;">
                        <div class="rounded" style="height:100%;width:<?= $total > 0 ? round($dist[$r]/$total*100) : 0 ?>%;background:var(--mbsp-blue);transition:width .3s;"></div>
                    </div>
                    <span class="text-muted small" style="width:30px;text-align:right;"><?= $dist[$r] ?></span>
                </div>
                <?php endfor; ?>

            <?php elseif ($q['question_type'] === 'text'): ?>
                <?php $responses = $data['responses'] ?? []; ?>
                <?php if (empty($responses)): ?>
                    <p class="text-muted small mb-0">Tiada respons teks.</p>
                <?php else: ?>
                    <div style="max-height:300px;overflow-y:auto;">
                        <?php foreach ($responses as $resp): ?>
                        <div class="border-start border-3 ps-3 mb-2" style="border-color:var(--mbsp-blue)!important;">
                            <div class="small"><?= nl2br(e($resp['response_text'])) ?></div>
                            <div class="text-muted" style="font-size:.75rem;">
                                <?= e($resp['full_name']) ?>
                                <?= $resp['user_type'] === 'INTERNAL'
                                    ? '<span class="badge badge-internal ms-1">INTERNAL</span>'
                                    : '<span class="badge badge-external ms-1">EXTERNAL</span>' ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

            <?php elseif (in_array($q['question_type'], ['radio', 'checkbox'])): ?>
                <?php
                $counts = $data['counts'] ?? [];
                $total  = $data['total']  ?? 0;
                ?>
                <?php if (empty($counts)): ?>
                    <p class="text-muted small mb-0">Tiada respons.</p>
                <?php else: ?>
                    <?php foreach ($counts as $opt => $cnt): ?>
                    <div class="d-flex align-items-center gap-2 mb-2">
                        <span class="small" style="min-width:160px;"><?= e($opt) ?></span>
                        <div class="flex-grow-1 bg-light rounded" style="height:20px;overflow:hidden;">
                            <div class="rounded" style="height:100%;width:<?= $total > 0 ? round($cnt/$total*100) : 0 ?>%;background:var(--mbsp-blue);"></div>
                        </div>
                        <span class="text-muted small" style="width:50px;text-align:right;">
                            <?= $cnt ?> (<?= $total > 0 ? round($cnt/$total*100) : 0 ?>%)
                        </span>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            <?php endif; ?>

        </div>
    </div>
    <?php endforeach; ?>

    <!-- Individual submissions -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white d-flex justify-content-between align-items-center">
            <h5 class="mb-0 text-mbsp-blue"><i class="bi bi-table me-2"></i>Senarai Penyerah</h5>
            <a href="<?= BASE_URL ?>/admin/pending_assessment.php?session_id=<?= $sessionId ?>"
               class="btn btn-sm btn-outline-warning">
                <i class="bi bi-hourglass me-1"></i>Lihat Tertunggak (<?= $pendingCount ?>)
            </a>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-mbsp mb-0">
                    <thead>
                        <tr>
                            <th>Nama</th>
                            <th>Jenis</th>
                            <th>ID Staf / Agensi</th>
                            <th>Masa Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($individuals as $ind): ?>
                        <tr>
                            <td><?= e($ind['full_name']) ?></td>
                            <td>
                                <?= $ind['user_type'] === 'INTERNAL'
                                    ? '<span class="badge badge-internal">INTERNAL</span>'
                                    : '<span class="badge badge-external">EXTERNAL</span>' ?>
                            </td>
                            <td class="text-muted small">
                                <?= e($ind['user_type'] === 'INTERNAL' ? ($ind['staff_id'] ?: '—') : ($ind['agency'] ?: '—')) ?>
                            </td>
                            <td class="text-muted small">
                                <?= e(date('d/m/Y H:i', strtotime($ind['attendance_time']))) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
