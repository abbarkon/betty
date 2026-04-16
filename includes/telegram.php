<?php
declare(strict_types=1);

/**
 * Send a message to a Telegram chat/group via Bot API.
 * Supports both public image URLs and local file paths.
 */
function telegram_post(string $text, string $photo = ''): bool
{
    $bot_token = env_string('TELEGRAM_BOT_TOKEN', '');
    $chat_id   = env_string('TELEGRAM_CHAT_ID', '');

    if (!$bot_token || !$chat_id) {
        return false;
    }

    $base = "https://api.telegram.org/bot{$bot_token}";

    // Resolve local path
    $local_path = '';
    if ($photo && !str_starts_with($photo, 'http')) {
        // Could be "assets/images/file.jpg" — resolve to absolute path
        $local_path = dirname(__DIR__) . DIRECTORY_SEPARATOR . ltrim(str_replace('/', DIRECTORY_SEPARATOR, $photo), DIRECTORY_SEPARATOR);
        if (!is_file($local_path)) {
            $local_path = '';
        }
    }

    if ($local_path) {
        // Send local file via multipart upload
        $endpoint = "{$base}/sendPhoto";
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => [
                'chat_id'    => $chat_id,
                'photo'      => new CURLFile($local_path),
                'caption'    => $text,
                'parse_mode' => 'HTML',
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
    } elseif ($photo && str_starts_with($photo, 'http')) {
        // Public URL — use sendPhoto with JSON
        $endpoint = "{$base}/sendPhoto";
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'chat_id'    => $chat_id,
                'photo'      => $photo,
                'caption'    => $text,
                'parse_mode' => 'HTML',
            ]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
    } else {
        // Text only
        $endpoint = "{$base}/sendMessage";
        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => json_encode([
                'chat_id'    => $chat_id,
                'text'       => $text,
                'parse_mode' => 'HTML',
            ]),
            CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_SSL_VERIFYPEER => true,
        ]);
    }

    $response = curl_exec($ch);
    $err      = curl_error($ch);
    curl_close($ch);

    if ($err) {
        error_log("Telegram curl error: {$err}");
        return false;
    }

    $data = json_decode($response, true);
    if (!($data['ok'] ?? false)) {
        error_log("Telegram API error: " . ($data['description'] ?? $response));
    }
    return (bool)($data['ok'] ?? false);
}

/**
 * Build the product announcement message.
 */
function telegram_product_message(array $product, string $base_url): string
{
    $title    = htmlspecialchars($product['title'], ENT_QUOTES);
    $price    = number_format((float)$product['price'], 2);
    $category = ucfirst(htmlspecialchars($product['category'], ENT_QUOTES));
    $desc     = htmlspecialchars(mb_substr((string)($product['description'] ?? ''), 0, 200), ENT_QUOTES);
    $desc     = $desc ? "\n\n📝 {$desc}" . (mb_strlen((string)$product['description']) > 200 ? '…' : '') : '';
    $badge    = $product['badge'] ? "\n🏷 <b>{$product['badge']}</b>" : '';
    $old      = $product['old_price'] ? "\n<s>ETB " . number_format((float)$product['old_price'], 2) . "</s>" : '';
    $url      = rtrim($base_url, '/') . '/product.php?id=' . (int)$product['id'];

    return <<<MSG
🛍 <b>New Arrival at Betty Store!</b>

<b>{$title}</b>
📂 {$category}{$badge}

💰 <b>ETB {$price}</b>{$old}{$desc}

🔗 <a href="{$url}">View Product</a>

#BettyStore #NewArrival #{$category}
MSG;
}
