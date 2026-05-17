<?php

ini_set('display_errors', '0');
error_reporting(E_ALL & ~E_DEPRECATED & ~E_NOTICE & ~E_WARNING);

header('Content-Type: application/json');

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../config/database.php";
require_once "../core/telegram.php";
require_once "../core/security.php";

// ============================
// HELPERS
// ============================

function avg($arr)
{
    return count($arr) ? array_sum($arr) / count($arr) : 0;
}

function stddev($arr)
{
    if (count($arr) === 0) return 0;

    $mean = avg($arr);
    $sum  = 0;

    foreach ($arr as $v) {
        $sum += pow($v - $mean, 2);
    }

    return sqrt($sum / count($arr));
}

function deviationScore($value, $min, $max)
{
    if ($value >= $min && $value <= $max) {
        return 1.0;
    }

    $range = $max - $min;

    if ($range <= 0) {
        return 0.5;
    }

    if ($value < $min) {
        return max(0, 1 - ($min - $value) / ($range * 1.5));
    }

    return max(0, 1 - ($value - $max) / ($range * 1.5));
}

// ============================
// INPUT
// ============================

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    echo json_encode(["error" => "INVALID_INPUT"]);
    exit;
}

$dwell       = $data['dwell'] ?? [];
$flight      = $data['flight'] ?? [];
$errors      = (int) ($data['errors'] ?? 0);
$totalTime   = (float) ($data['totalTime'] ?? 0);
$totalKeys   = (int) ($data['totalKeys'] ?? count($dwell));
$typingSpeed = (float) ($data['speed'] ?? ($totalTime > 0 ? $totalKeys / $totalTime : 0));

// ============================
// TRAINING MODE
// ============================

if (isset($_GET['train'])) {

    $userId = $_SESSION['user_id'] ?? 0;

    if ($userId == 0 || count($dwell) < 15) {
        echo json_encode(["error" => "TRAIN_FAILED"]);
        exit;
    }

    $avgDwell  = avg($dwell);
    $avgFlight = avg($flight);

    $stmtOld = $pdo->prepare("
        SELECT dwell_min, dwell_max,
               flight_min, flight_max,
               speed_min, speed_max
        FROM users
        WHERE id = ?
    ");

    $stmtOld->execute([$userId]);
    $old = $stmtOld->fetch();

    if ($old && $old['dwell_min'] !== null) {

        $oldAvgDwell  = ($old['dwell_min'] + $old['dwell_max']) / 2;
        $oldAvgFlight = ($old['flight_min'] + $old['flight_max']) / 2;
        $oldAvgSpeed  = ($old['speed_min'] + $old['speed_max']) / 2;

        $avgDwell     = ($avgDwell + $oldAvgDwell) / 2;
        $avgFlight    = ($avgFlight + $oldAvgFlight) / 2;
        $typingSpeed  = ($typingSpeed + $oldAvgSpeed) / 2;
    }

    $dwell_min  = $avgDwell  - 20;
    $dwell_max  = $avgDwell  + 20;

    $flight_min = $avgFlight - 20;
    $flight_max = $avgFlight + 20;

    $speed_min  = $typingSpeed - 1;
    $speed_max  = $typingSpeed + 1;

    $stmt = $pdo->prepare("
        UPDATE users SET
            dwell_min  = ?, dwell_max  = ?,
            flight_min = ?, flight_max = ?,
            speed_min  = ?, speed_max  = ?,
            behaviour_trained = 1,
            last_trained_at   = NOW()
        WHERE id = ?
    ");

    $stmt->execute([
        $dwell_min,
        $dwell_max,
        $flight_min,
        $flight_max,
        $speed_min,
        $speed_max,
        $userId
    ]);

    echo json_encode([
        "status" => "TRAINED",
        "dwell"  => [$dwell_min, $dwell_max],
        "flight" => [$flight_min, $flight_max],
        "speed"  => [$speed_min, $speed_max]
    ]);

    exit;
}

// ============================
// DETECTION MODE
// ============================

$userId = $_SESSION['user_id'] ?? 0;

if ($userId == 0 || count($dwell) < 10) {
    echo json_encode(["error" => "NO_DATA"]);
    exit;
}

$avgDwell  = avg($dwell);
$avgFlight = avg($flight);

$stdDwell  = stddev($dwell);
$stdFlight = stddev($flight);

$errorRate = $totalKeys > 0 ? $errors / $totalKeys : 0;

$stmt = $pdo->prepare("
    SELECT dwell_min, dwell_max,
           flight_min, flight_max,
           speed_min, speed_max
    FROM users
    WHERE id = ?
");

$stmt->execute([$userId]);
$user = $stmt->fetch();

if (!$user || $user['dwell_min'] === null) {
    echo json_encode(["error" => "NOT_TRAINED"]);
    exit;
}

$dwellScore  = deviationScore($avgDwell, $user['dwell_min'], $user['dwell_max']);
$flightScore = deviationScore($avgFlight, $user['flight_min'], $user['flight_max']);
$speedScore  = deviationScore($typingSpeed, $user['speed_min'], $user['speed_max']);

$score =
    ($dwellScore * 0.35) +
    ($flightScore * 0.35) +
    ($speedScore * 0.30);

if ($stdDwell > 60) {
    $score -= 0.1;
}

if ($stdFlight > 80) {
    $score -= 0.1;
}

if ($errorRate > 0.2) {
    $score -= 0.1;
}

$score = max(0, min(1, $score));

$reasons = [];

if ($dwellScore < 0.6) {
    $reasons[] = "DWELL_OUT";
}

if ($flightScore < 0.6) {
    $reasons[] = "FLIGHT_OUT";
}

if ($speedScore < 0.6) {
    $reasons[] = "SPEED_OUT";
}

if ($stdDwell > 60) {
    $reasons[] = "INCONSISTENT_DWELL";
}

if ($stdFlight > 80) {
    $reasons[] = "INCONSISTENT_FLIGHT";
}

if ($errorRate > 0.2) {
    $reasons[] = "HIGH_ERROR_RATE";
}

$isAnomaly = ($score < 0.6) ? 1 : 0;

if ($errorRate > 0.4) {

    $isAnomaly = 1;

    if (!in_array("HIGH_ERROR_RATE", $reasons)) {
        $reasons[] = "HIGH_ERROR_RATE";
    }
}

$reason = empty($reasons)
    ? "NORMAL"
    : implode(", ", $reasons);

$stmt = $pdo->prepare("
    INSERT INTO behaviour_logs
    (
        user_id,
        typing_speed,
        avg_flight_time,
        avg_dwell_time,
        error_rate,
        is_anomaly,
        mode,
        reason,
        created_at
    )
    VALUES (?, ?, ?, ?, ?, ?, 'DETECT', ?, NOW())
");

$stmt->execute([
    $userId,
    $typingSpeed,
    $avgFlight,
    $avgDwell,
    $errorRate,
    $isAnomaly,
    $reason
]);

// ============================
// ANOMALY RESPONSE
// ============================

if (
    $isAnomaly == 1 &&
    (
        !isset($_SESSION['verification_pending']) ||
        $_SESSION['verification_pending'] !== true
    )
) {

    logSecurityEvent(
        $userId,
        "KEYSTROKE_ANOMALY",
        $reason,
        "HIGH"
    );

    $stmt = $pdo->prepare("
        INSERT INTO alerts
        (user_id, alert_type, message, sent_at)
        VALUES (?, 'ANOMALY', ?, NOW())
    ");

    $stmt->execute([
        $userId,
        "Adaptive verification triggered"
    ]);

    // ============================
    // VERIFICATION STATUS
    // ============================

    $stmtVerify = $pdo->prepare("
        UPDATE users
        SET verification_status = 'PENDING'
        WHERE id = ?
    ");

    $stmtVerify->execute([$userId]);

    // ============================
    // TELEGRAM VERIFICATION
    // ============================

    $telegramSent = sendTelegramVerification($userId, $reason);

if (!$telegramSent) {

    logSecurityEvent(
        $userId,
        "TELEGRAM_FAILED",
        "Adaptive verification could not be sent",
        "HIGH"
    );
}

    $_SESSION['verification_pending'] = true;
    $_SESSION['verification_start'] = time();
}

echo json_encode([
    "avgDwell"    => round($avgDwell, 2),
    "avgFlight"   => round($avgFlight, 2),
    "typingSpeed" => round($typingSpeed, 4),
    "errorRate"   => round($errorRate, 4),
    "score"       => round($score * 100, 2),
    "isAnomaly"   => $isAnomaly,
    "reason"      => $reason
]);