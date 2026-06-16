<?php
require_once __DIR__ . '/../config/database.php';

function e(string $str): string
{
    return htmlspecialchars($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

function redirect(string $url): void
{
    header('Location: ' . $url);
    exit;
}

function generateSessionCode(PDO $pdo): string
{
    $year = date('Y');
    $stmt = $pdo->prepare(
        "SELECT MAX(CAST(SUBSTRING(session_code, 7) AS UNSIGNED)) AS max_num
         FROM sessions
         WHERE session_code LIKE ?"
    );
    $stmt->execute(['QR' . $year . '%']);
    $row     = $stmt->fetch();
    $nextNum = (int)($row['max_num'] ?? 0) + 1;
    return 'QR' . $year . str_pad((string)$nextNum, 4, '0', STR_PAD_LEFT);
}

function getSessionByCode(PDO $pdo, string $code): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM sessions WHERE session_code = ?");
    $stmt->execute([strtoupper(trim($code))]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getParticipantById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM participants WHERE id = ? AND is_active = 1");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getParticipantByStaffId(PDO $pdo, string $staffId): ?array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM participants WHERE user_type = 'INTERNAL' AND staff_id = ? AND is_active = 1"
    );
    $stmt->execute([trim($staffId)]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function getParticipantByEmailOrPhone(PDO $pdo, string $value): ?array
{
    $value = trim($value);
    $stmt = $pdo->prepare(
        "SELECT * FROM participants
         WHERE user_type = 'EXTERNAL' AND is_active = 1
           AND (email = ? OR phone = ?)"
    );
    $stmt->execute([$value, $value]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function checkDuplicateAttendance(PDO $pdo, int $sessionId, int $participantId): bool
{
    $stmt = $pdo->prepare(
        "SELECT id FROM attendance_records WHERE session_id = ? AND participant_id = ?"
    );
    $stmt->execute([$sessionId, $participantId]);
    return (bool)$stmt->fetch();
}

function recordAttendance(PDO $pdo, int $sessionId, int $participantId, string $assessmentStatus): int
{
    $ip = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown';
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);

    $stmt = $pdo->prepare(
        "INSERT INTO attendance_records
         (session_id, participant_id, assessment_status, ip_address, user_agent, attendance_time)
         VALUES (?, ?, ?, ?, ?, NOW())"
    );
    $stmt->execute([$sessionId, $participantId, $assessmentStatus, $ip, $ua]);
    return (int)$pdo->lastInsertId();
}

function updateParticipantLastLogin(PDO $pdo, int $participantId): void
{
    $stmt = $pdo->prepare("UPDATE participants SET last_login_at = NOW() WHERE id = ?");
    $stmt->execute([$participantId]);
}

function getAttendanceCountForSession(PDO $pdo, int $sessionId): int
{
    $stmt = $pdo->prepare(
        "SELECT COUNT(*) FROM attendance_records WHERE session_id = ? AND attendance_status = 'PRESENT'"
    );
    $stmt->execute([$sessionId]);
    return (int)$stmt->fetchColumn();
}

/**
 * Generates a QR code PNG using phpqrcode library if installed.
 * Returns the relative web path on success, false if library is missing.
 * The browser always falls back to JS-rendered QR (qrcodejs).
 */
function generateQRCodeImage(string $sessionCode, string $url): string|false
{
    $libPath = dirname(__DIR__) . '/lib/phpqrcode/qrlib.php';
    if (!file_exists($libPath)) {
        return false;
    }
    require_once $libPath;

    if (!is_dir(QR_DIR)) {
        mkdir(QR_DIR, 0755, true);
    }

    $filename   = $sessionCode . '.png';
    $outputPath = QR_DIR . $filename;

    // QR_ECLEVEL_M = ~15% error correction; pixel size 8; margin 2
    QRcode::png($url, $outputPath, QR_ECLEVEL_M, 8, 2);

    return 'assets/qrcodes/' . $filename;
}

function buildQRUrl(string $sessionCode): string
{
    return BASE_URL . '/public/scan.php?session_code=' . urlencode($sessionCode);
}

function getAssessmentQuestions(PDO $pdo, int $sessionId): array
{
    $stmt = $pdo->prepare(
        "SELECT * FROM assessment_questions WHERE session_id = ? ORDER BY question_order ASC, id ASC"
    );
    $stmt->execute([$sessionId]);
    return $stmt->fetchAll();
}

function getAttendanceById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM attendance_records WHERE id = ?");
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function hasSubmittedAssessment(PDO $pdo, int $attendanceId): bool
{
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM assessment_responses WHERE attendance_id = ?");
    $stmt->execute([$attendanceId]);
    return (int)$stmt->fetchColumn() > 0;
}

// -------------------------------------------------------
// Email confirmation (Phase 8)
// Set MAIL_ENABLED = true in config/database.php to activate.
// -------------------------------------------------------

function sendAttendanceEmail(array $participant, array $session, string $attendanceTime): bool
{
    if (!defined('MAIL_ENABLED') || !MAIL_ENABLED) return false;
    if (empty($participant['email'])) return false;

    $name  = $participant['full_name'];
    $title = $session['title'];
    $code  = $session['session_code'];
    $date  = date('d/m/Y', strtotime($session['session_date']));
    $time  = date('H:i', strtotime($attendanceTime));

    $subject = "Pengesahan Kehadiran — {$title}";

    $body  = "Assalamualaikum {$name},\r\n\r\n";
    $body .= "Kehadiran anda untuk sesi berikut telah berjaya direkodkan:\r\n\r\n";
    $body .= "Sesi    : {$title}\r\n";
    $body .= "Kod     : {$code}\r\n";
    $body .= "Tarikh  : {$date}\r\n";
    $body .= "Masa    : {$time}\r\n\r\n";
    $body .= "Terima kasih atas kehadiran anda.\r\n\r\n";
    $body .= "--\r\nMajlis Bandaraya Seberang Perai (MBSP)\r\nSistem Kehadiran QR\r\n";

    $headers  = "From: " . MAIL_FROM_NAME . " <" . MAIL_FROM . ">\r\n";
    $headers .= "Reply-To: " . MAIL_FROM . "\r\n";
    $headers .= "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "X-Mailer: PHP/" . PHP_VERSION . "\r\n";

    try {
        return @mail($participant['email'], $subject, $body, $headers);
    } catch (Throwable) {
        return false;
    }
}

// -------------------------------------------------------
// Staff Directory helpers (Phase 7)
// -------------------------------------------------------

function getStaffDirectoryById(PDO $pdo, int $id): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM staff_directory WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch() ?: null;
}

function getStaffDirectoryByStaffId(PDO $pdo, string $staffId): ?array
{
    $stmt = $pdo->prepare("SELECT * FROM staff_directory WHERE staff_id = ? AND is_active = 1");
    $stmt->execute([trim($staffId)]);
    return $stmt->fetch() ?: null;
}

/**
 * Sync the official fields (name, dept, unit, position) from a directory entry
 * to an existing participants row. Personal fields (phone, email) are not touched.
 */
function syncParticipantFromDirectory(PDO $pdo, int $participantId, array $dir): void
{
    $pdo->prepare(
        "UPDATE participants
         SET full_name = ?, department = ?, unit = ?, position = ?, updated_at = NOW()
         WHERE id = ?"
    )->execute([
        $dir['full_name'],
        $dir['department'] ?? null,
        $dir['unit']       ?? null,
        $dir['position']   ?? null,
        $participantId,
    ]);
}

function logAudit(PDO $pdo, string $eventType, string $description, ?int $adminId = null, ?int $participantId = null): void
{
    $ip = substr($_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? 'unknown', 0, 100);
    try {
        $pdo->prepare(
            "INSERT INTO audit_log (event_type, description, admin_id, participant_id, ip_address)
             VALUES (?, ?, ?, ?, ?)"
        )->execute([$eventType, $description, $adminId, $participantId, $ip]);
    } catch (PDOException) {
        // Audit failure must never break the main flow
    }
}
