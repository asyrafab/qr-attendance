<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'domain'   => '',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    ini_set('session.use_strict_mode',  '1');
    ini_set('session.use_only_cookies', '1');
    session_start();
}

define('ADMIN_SESSION_TIMEOUT', 30 * 60); // 30 minutes

// ---- Admin session ----

function isAdminLoggedIn(): bool
{
    return !empty($_SESSION['admin_id']);
}

function requireAdminLogin(): void
{
    if (!isAdminLoggedIn()) {
        header('Location: ' . BASE_URL . '/admin/login.php');
        exit;
    }

    // Inactivity timeout
    if (isset($_SESSION['admin_last_active'])
        && (time() - (int)$_SESSION['admin_last_active']) > ADMIN_SESSION_TIMEOUT) {
        clearAdminSession();
        header('Location: ' . BASE_URL . '/admin/login.php?timeout=1');
        exit;
    }

    $_SESSION['admin_last_active'] = time();
}

function setAdminSession(array $admin): void
{
    session_regenerate_id(true);
    $_SESSION['admin_id']          = (int) $admin['id'];
    $_SESSION['admin_name']        = $admin['full_name'];
    $_SESSION['admin_last_active'] = time();
}

function clearAdminSession(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
    }
    session_destroy();
}

// ---- Participant session ----

function isParticipantLoggedIn(): bool
{
    return !empty($_SESSION['participant_id']);
}

function setParticipantSession(array $participant): void
{
    $_SESSION['participant_id']   = (int) $participant['id'];
    $_SESSION['participant_data'] = $participant;
}

function getParticipantFromSession(): ?array
{
    if (empty($_SESSION['participant_id'])) {
        return null;
    }
    return $_SESSION['participant_data'] ?? null;
}

function clearParticipantSession(): void
{
    unset($_SESSION['participant_id'], $_SESSION['participant_data']);
}

// ---- Current QR session being attended ----

function setCurrentSessionCode(string $code): void
{
    $_SESSION['current_session_code'] = $code;
}

function getCurrentSessionCode(): ?string
{
    return $_SESSION['current_session_code'] ?? null;
}

// ---- CSRF ----

function generateCsrfToken(): string
{
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool
{
    return !empty($_SESSION['csrf_token']) && hash_equals($_SESSION['csrf_token'], $token);
}
