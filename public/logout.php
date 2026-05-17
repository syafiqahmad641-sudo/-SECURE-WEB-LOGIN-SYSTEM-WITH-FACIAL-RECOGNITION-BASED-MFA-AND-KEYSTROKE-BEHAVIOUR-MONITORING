<?php

// 🔐 Start session safely
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../core/security.php";
// database.php is already required by security.php — $pdo is available

// 🔥 Log logout event
if (isset($_SESSION['user_id'])) {

    logSecurityEvent(
        $_SESSION['user_id'],
        "LOGOUT",
        "User logged out",
        "LOW"
    );

    // 🔥 Deactivate session in DB
    $stmt = $pdo->prepare("
        UPDATE sessions 
        SET is_active = 0 
        WHERE session_id = ?
    ");
    $stmt->execute([session_id()]);
}

// 🔥 Clear session
$_SESSION = [];

// 🔥 Destroy session cookie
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

// 🔥 Destroy session
session_destroy();

// 🔥 Prevent caching
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

// 🔥 Redirect
header("Location: login.php");
exit;