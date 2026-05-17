<?php
/**
 * face_scan.php — AJAX endpoint
 * Receives a base64 webcam frame from the browser,
 * saves it to a temp file, runs Python face recognition,
 * and returns JSON {result: "OK"} or {result: "FAIL", message: "..."}.
 */

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";

// ── auth guard ────────────────────────────────────────────────────────────────
if (!isset($_SESSION['user_id']) || !isset($_SESSION['face_id'])) {
    http_response_code(401);
    echo json_encode(["result" => "FAIL", "message" => "Not authenticated"]);
    exit;
}

$faceId = (int) $_SESSION['face_id'];

// ── receive JSON body ─────────────────────────────────────────────────────────
$body      = json_decode(file_get_contents("php://input"), true);
$imageData = $body['image'] ?? '';

if (empty($imageData)) {
    echo json_encode(["result" => "FAIL", "message" => "No image received"]);
    exit;
}

// ── decode base64 image ───────────────────────────────────────────────────────
// Strip the data:image/jpeg;base64, prefix if present
if (strpos($imageData, ',') !== false) {
    $imageData = explode(',', $imageData, 2)[1];
}

$imageBytes = base64_decode($imageData, true);

if ($imageBytes === false || strlen($imageBytes) < 100) {
    echo json_encode(["result" => "FAIL", "message" => "Invalid image data"]);
    exit;
}

// ── save to temp file ─────────────────────────────────────────────────────────
$tmpFile = tempnam(sys_get_temp_dir(), 'face_') . '.jpg';
file_put_contents($tmpFile, $imageBytes);

// ── locate Python and the script ──────────────────────────────────────────────
$projectRoot = dirname(__DIR__);
$script      = $projectRoot . DIRECTORY_SEPARATOR . "python" . DIRECTORY_SEPARATOR . "recognize_face.py";

$pythonCandidates = [
    "/Users/user/.venvs/ai-security/bin/python3",
    "python3", "python", "py"
];

$python = null;
foreach ($pythonCandidates as $candidate) {
    if (file_exists($candidate)) {
        $python = $candidate;
        break;
    }
    $which = (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN')
        ? "where $candidate 2>NUL"
        : "which $candidate 2>/dev/null";
    $found = trim((string) shell_exec($which));
    if ($found !== '') {
        $python = $found;
        break;
    }
}

if ($python === null || !file_exists($script)) {
    @unlink($tmpFile);
    echo json_encode(["result" => "FAIL", "message" => "Server config error: Python not found"]);
    exit;
}

// ── run Python ────────────────────────────────────────────────────────────────
// Both paths are controlled by server — no user input injected into the command
$command = "\"$python\" \"$script\" $faceId \"$tmpFile\" 2>&1";
$output  = (string) shell_exec($command);

@unlink($tmpFile);  // always clean up the temp file

// ── parse output ──────────────────────────────────────────────────────────────
if (strpos($output, "RESULT=OK") !== false) {

    $_SESSION['face_verified']  = true;
    $_SESSION['face_attempts']  = 0;

    echo json_encode(["result" => "OK"]);

} elseif (strpos($output, "RESULT=FAIL") !== false) {

    $_SESSION['face_attempts'] = ($_SESSION['face_attempts'] ?? 0) + 1;
    $attempt = $_SESSION['face_attempts'];

    $message = "Face not matched";
    if (preg_match('/ERROR:\s*(.+)/i', $output, $matches)) {
        $message = trim($matches[1]);
    }

    require_once "../core/telegram.php";
    sendTelegramAlert("Face verification failed for user_id={$_SESSION['user_id']} (attempt $attempt/3)");

    if ($attempt >= 3) {
        session_destroy();
        echo json_encode(["result" => "LOCKED", "message" => "Too many failed attempts"]);
    } else {
        echo json_encode(["result" => "FAIL", "message" => $message, "attempt" => $attempt]);
    }

} else {
    echo json_encode(["result" => "FAIL", "message" => "Face scan error — check server logs"]);
}
