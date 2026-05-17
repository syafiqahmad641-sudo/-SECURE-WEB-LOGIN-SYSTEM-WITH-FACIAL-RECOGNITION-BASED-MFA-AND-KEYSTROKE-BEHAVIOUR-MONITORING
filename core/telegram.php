<?php

function sendTelegramAlert($message)
{
$token   = getenv('TELEGRAM_TOKEN') ?: "8631004234:AAHXOE_90-GmuEfjCdapw4ecgmAHP9UmgMM";
$chat_id = getenv('TELEGRAM_CHAT_ID') ?: "907801806";

    if (!$token || !$chat_id) {
        logTelegramError("Telegram config missing");
        return false;
    }

    $url = "https://api.telegram.org/bot{$token}/sendMessage";

    $fullMessage =
        "🚨 SECURITY ALERT\n\n" .
        $message .
        "\n\nTime: " . date("Y-m-d H:i:s");

    $data = [
        'chat_id' => $chat_id,
        'text'    => $fullMessage,
    ];

    return telegramRequest($url, $data);
}

// =====================================
// NEW ADAPTIVE VERIFICATION ALERT
// =====================================

function sendTelegramVerification($userId, $reason)
{
$token   = getenv('TELEGRAM_TOKEN') ?: "8631004234:AAHXOE_90-GmuEfjCdapw4ecgmAHP9UmgMM";
$chat_id = getenv('TELEGRAM_CHAT_ID') ?: "907801806";

    if (!$token || !$chat_id) {
        logTelegramError("Telegram config missing");
        return false;
    }

    $url = "https://api.telegram.org/bot{$token}/sendMessage";

    $message =
        "⚠ Suspicious Typing Behaviour Detected\n\n" .
        "User ID: {$userId}\n" .
        "Reason: {$reason}\n\n" .
        "Are you the legitimate user?";

    $keyboard = [
        'inline_keyboard' => [
            [
                [
                    'text' => '✅ YES',
                    'callback_data' => "LEGIT_{$userId}"
                ],
                [
                    'text' => '❌ NO',
                    'callback_data' => "NOTLEGIT_{$userId}"
                ]
            ]
        ]
    ];

    $data = [
        'chat_id'      => $chat_id,
        'text'         => $message,
        'reply_markup' => json_encode($keyboard)
    ];

    return telegramRequest($url, $data);
}

// =====================================
// TELEGRAM REQUEST
// =====================================

function telegramRequest($url, $data)
{
    $ch = curl_init();

    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => http_build_query($data),
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_TIMEOUT        => 5,
        CURLOPT_SSL_VERIFYPEER => true,
    ]);

    $result = curl_exec($ch);
    $error  = curl_error($ch);

    if ($result === false) {
        logTelegramError("CURL Error: " . $error);
        return false;
    }

    $response = json_decode($result, true);

    if (empty($response['ok'])) {
        logTelegramError("API Error: " . $result);
        return false;
    }

    return true;
}

// =====================================
// LOGGING
// =====================================

function logTelegramError($message)
{
    $logDir = __DIR__ . '/../logs';

    if (!is_dir($logDir)) {
        mkdir($logDir, 0777, true);
    }

    file_put_contents(
        $logDir . '/telegram.log',
        date("Y-m-d H:i:s") . " | " . $message . "\n",
        FILE_APPEND
    );
}