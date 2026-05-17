<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../core/security.php';

/**
 * Authenticate a user with brute-force lockout protection.
 * Returns ['status' => 'SUCCESS' | 'FAILED' | 'LOCKED']
 */
function loginUser($userId, $password)
{
    global $pdo;

    $maxAttempts = 5;
    $lockMinutes = 10;

    // 1. Fetch user by their student/login user_id
    $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        return ['status' => 'FAILED'];
    }

    // 2. Check account lockout
    if (!empty($user['lock_until']) && strtotime($user['lock_until']) > time()) {

        logSecurityEvent($user['id'], "ACCOUNT_LOCKED_ATTEMPT", "Login blocked — account locked", "HIGH");

        return ['status' => 'LOCKED'];
    }

    // 3. Verify password
    if (!password_verify($password, $user['password'])) {

        $failed = $user['failed_attempts'] + 1;

        if ($failed >= $maxAttempts) {

            $lockUntil = date("Y-m-d H:i:s", strtotime("+$lockMinutes minutes"));

            $stmt = $pdo->prepare("
                UPDATE users
                SET failed_attempts = ?, lock_until = ?
                WHERE id = ?
            ");
            $stmt->execute([$failed, $lockUntil, $user['id']]);

            logSecurityEvent($user['id'], "ACCOUNT_LOCKED", "Max attempts reached — locked for $lockMinutes minutes", "HIGH");

        } else {

            $stmt = $pdo->prepare("
                UPDATE users
                SET failed_attempts = ?
                WHERE id = ?
            ");
            $stmt->execute([$failed, $user['id']]);

            logSecurityEvent($user['id'], "FAILED_LOGIN", "Attempt $failed of $maxAttempts", "MEDIUM");
        }

        return ['status' => 'FAILED'];
    }

    // 4. Success — reset lockout counters
    $stmt = $pdo->prepare("
        UPDATE users
        SET failed_attempts = 0, 
            lock_until = NULL,
            verification_status = NULL
        WHERE id = ?
    ");
    $stmt->execute([$user['id']]);

    // 5. Regenerate session ID to prevent session fixation
    session_regenerate_id(true);

    // Store both identifiers:
    //   user_id  = auto-increment PK (used for DB foreign keys)
    //   face_id  = student/login ID (used to locate face dataset folder)
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['face_id'] = $user['user_id'];

    // 6. Deactivate any previous active sessions for this user
    $stmt = $pdo->prepare("UPDATE sessions SET is_active = 0 WHERE user_id = ?");
    $stmt->execute([$user['id']]);

    // 7. Create new session record
    $stmt = $pdo->prepare("
        INSERT INTO sessions (user_id, session_id, is_active)
        VALUES (?, ?, 1)
    ");
    $stmt->execute([$user['id'], session_id()]);

    // 8. Log success
    logSecurityEvent($user['id'], "SUCCESS_LOGIN", "Login successful", "LOW");

    return ['status' => 'SUCCESS'];
}