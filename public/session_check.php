<?php

session_start();

require_once "../config/database.php";

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {

    echo json_encode([
        "logout" => true,
        "message" => "Session expired."
    ]);

    exit;
}

$stmt = $pdo->prepare("
    SELECT verification_status
    FROM users
    WHERE id = ?
");

$stmt->execute([$_SESSION['user_id']]);

$status = $stmt->fetchColumn();

if ($status === 'DENIED') {

    session_unset();

    session_destroy();

    echo json_encode([
        "logout" => true,
        "message" => "Unauthorized access detected. Session terminated."
    ]);

    exit;
}

echo json_encode([
    "logout" => false
]);