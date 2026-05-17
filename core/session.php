<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/security.php';

$timeout = 900;

// ============================
// LOGIN CHECK
// ============================

if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// ============================
// ADAPTIVE VERIFICATION CHECK
// ============================

if (
    isset($_SESSION['verification_pending']) &&
    $_SESSION['verification_pending'] === true
) {

    $stmt = $pdo->prepare("
        SELECT verification_status
        FROM users
        WHERE id = ?
    ");

    $stmt->execute([$_SESSION['user_id']]);

    $status = $stmt->fetchColumn();

    // ============================
    // APPROVED
    // ============================

    if ($status === 'APPROVED') {

        $_SESSION['verification_pending'] = false;

        unset($_SESSION['verification_start']);

        $stmtReset = $pdo->prepare("
            UPDATE users
            SET verification_status = NULL
            WHERE id = ?
        ");

        $stmtReset->execute([$_SESSION['user_id']]);
    }

    // ============================
    // DENIED
    // ============================

    elseif ($status === 'DENIED') {

        terminateSession($_SESSION['user_id']);

        header("Location: login.php?verification=denied");
        exit;
    }

    // ============================
    // TIMEOUT
    // ============================

    if (
        isset($_SESSION['verification_start']) &&
        (time() - $_SESSION['verification_start']) > 60
    ) {

        logSecurityEvent(
            $_SESSION['user_id'],
            "VERIFICATION_TIMEOUT",
            "No Telegram response",
            "HIGH"
        );

        terminateSession($_SESSION['user_id']);

        header("Location: login.php?verification=timeout");
        exit;
    }
}

// ============================
// SESSION TIMEOUT
// ============================

if (isset($_SESSION['last_activity']) && time() - $_SESSION['last_activity'] > $timeout) {

    logSecurityEvent($_SESSION['user_id'], "SESSION_TIMEOUT", "User inactive", "MEDIUM");

    $stmt = $pdo->prepare("UPDATE sessions SET is_active = 0 WHERE session_id = ?");
    $stmt->execute([session_id()]);

    session_unset();
    session_destroy();

    header("Location: login.php?timeout=1");
    exit;
}

$_SESSION['last_activity'] = time();

// ============================
// SESSION FINGERPRINT
// ============================

$current_fingerprint =
    ($_SERVER['REMOTE_ADDR'] ?? '') .
    ($_SERVER['HTTP_USER_AGENT'] ?? '');

if (!isset($_SESSION['fingerprint'])) {

    $_SESSION['fingerprint'] = $current_fingerprint;

} elseif ($_SESSION['fingerprint'] !== $current_fingerprint) {

    logSecurityEvent(
        $_SESSION['user_id'],
        "SESSION_HIJACK_DETECTED",
        "Fingerprint mismatch",
        "HIGH"
    );

    $stmt = $pdo->prepare("
        UPDATE sessions
        SET is_active = 0
        WHERE session_id = ?
    ");

    $stmt->execute([session_id()]);

    session_unset();
    session_destroy();

    header("Location: login.php?security=1");
    exit;
}

// ============================
// FACE VERIFICATION
// ============================

if (
    !isset($_SESSION['face_verified']) ||
    $_SESSION['face_verified'] !== true
) {
    header("Location: face_verify.php");
    exit;
}

// ============================
// TYPING VERIFICATION
// ============================

if (
    !isset($_SESSION['typing_verified']) ||
    $_SESSION['typing_verified'] !== true
) {
    header("Location: typing_verify.php");
    exit;
}