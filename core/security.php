<?php

require_once __DIR__ . '/../config/database.php';

/**
 * Log a security event to the database (with fallback to file log).
 */
function logSecurityEvent($user_id, $event, $details = null, $severity = 'MEDIUM')
{
    global $pdo;

    $ip    = $_SERVER['REMOTE_ADDR']     ?? 'UNKNOWN';
    $agent = $_SERVER['HTTP_USER_AGENT'] ?? 'UNKNOWN';
    $time  = date("Y-m-d H:i:s");

    if (empty($event)) {
        $event = 'UNKNOWN_EVENT';
    }

    $allowed = ['LOW', 'MEDIUM', 'HIGH'];
    if (!in_array($severity, $allowed)) {
        $severity = 'MEDIUM';
    }

    try {
        $stmt = $pdo->prepare("
            INSERT INTO security_logs
                (user_id, event, details, severity, ip_address, user_agent, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([$user_id, $event, $details, $severity, $ip, $agent, $time]);

    } catch (Exception $e) {
        $logDir = __DIR__ . '/../logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0777, true);
        }
        file_put_contents(
            $logDir . '/system.log',
            date("Y-m-d H:i:s") . " | LOG ERROR: " . $e->getMessage() . "\n",
            FILE_APPEND
        );
    }
}

/**
 * Force-terminate a user's session: marks all their DB sessions inactive
 * and destroys the current PHP session.
 * Called by behaviour.php when a keystroke anomaly is confirmed.
 */
function terminateSession($userId)
{
    global $pdo;

    try {
        $stmt = $pdo->prepare("UPDATE sessions SET is_active = 0 WHERE user_id = ?");
        $stmt->execute([$userId]);
    } catch (Exception $e) {
        error_log("terminateSession DB error: " . $e->getMessage());
    }

    $_SESSION = [];

    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            time() - 42000,
            $params["path"],
            $params["domain"],
            $params["secure"],
            $params["httponly"]
        );
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}
