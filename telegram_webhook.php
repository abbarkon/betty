<?php
/**
 * Telegram Webhook Handler
 * Receives updates from Telegram and notifies admin by email.
 *
 * Register this URL with Telegram:
 * https://yourdomain.com/Tesfa/telegram_webhook.php
 */

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/mailer.php';
require_once __DIR__ . '/includes/email_templates.php';

// Only accept POST from Telegram
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method Not Allowed');
}

$input  = file_get_contents('php://input');
$update = json_decode($input, true);

if (!$update) {
    http_response_code(400);
    exit('Bad Request');
}

// We only care about messages (replies or regular messages from group members)
$message = $update['message'] ?? $update['channel_post'] ?? null;
if (!$message) {
    http_response_code(200);
    exit('OK');
}

$chat_id    = (string)($message['chat']['id'] ?? '');
$our_chat   = env_string('TELEGRAM_CHAT_ID', '');
$bot_id     = explode(':', env_string('TELEGRAM_BOT_TOKEN', '0:x'))[0];

// Only process messages from our configured group
if ($chat_id !== $our_chat) {
    http_response_code(200);
    exit('OK');
}

// Ignore messages sent by the bot itself
$from_id = (string)($message['from']['id'] ?? '');
if ($from_id === $bot_id) {
    http_response_code(200);
    exit('OK');
}

// Extract message details
$from_name   = trim(($message['from']['first_name'] ?? '') . ' ' . ($message['from']['last_name'] ?? ''));
$username    = $message['from']['username'] ?? null;
$text        = $message['text'] ?? $message['caption'] ?? '[media message]';
$is_reply    = isset($message['reply_to_message']);
$replied_to  = $is_reply ? ($message['reply_to_message']['text'] ?? $message['reply_to_message']['caption'] ?? '[media]') : null;
$msg_date    = date('M d, Y H:i', $message['date'] ?? time());
$tg_username = $username ? "@{$username}" : "ID: {$from_id}";

// Build admin notification email
$admin_email = env_string('ADMIN_EMAIL', 'abbarkon@gmail.com');
$subject     = "💬 New Telegram Reply from {$from_name}";

$replied_section = '';
if ($is_reply && $replied_to) {
    $replied_html = nl2br(htmlspecialchars(mb_substr($replied_to, 0, 300)));
    $replied_section = <<<HTML
    <div style="margin-bottom:20px;">
      <p style="margin:0 0 8px;font-weight:600;color:#0f172a;font-size:14px;">Replying to:</p>
      <div style="background:#f8fafc;border-left:4px solid #e2e8f0;border-radius:0 8px 8px 0;padding:12px 16px;color:#64748b;font-size:13px;line-height:1.6;">
        {$replied_html}
      </div>
    </div>
HTML;
}

$message_html = nl2br(htmlspecialchars($text));
$content = <<<HTML
    <div style="text-align:center;margin-bottom:24px;">
      <div style="font-size:40px;margin-bottom:10px;">💬</div>
      <h2 style="margin:0 0 6px;color:#0f172a;font-size:20px;font-weight:700;">New Message in Telegram Group</h2>
      <p style="margin:0;color:#64748b;font-size:14px;">{$msg_date}</p>
    </div>

    <div style="background:#f8fafc;border-radius:12px;padding:16px 20px;margin-bottom:20px;">
      <p style="margin:0 0 4px;color:#94a3b8;font-size:11px;text-transform:uppercase;letter-spacing:1px;">From</p>
      <p style="margin:0;font-weight:700;color:#0f172a;font-size:15px;">{$from_name} <span style="color:#0088cc;font-weight:400;font-size:13px;">{$tg_username}</span></p>
    </div>

    {$replied_section}

    <div style="margin-bottom:24px;">
      <p style="margin:0 0 8px;font-weight:600;color:#0f172a;font-size:14px;">Message:</p>
      <div style="background:#fff;border:1px solid #e2e8f0;border-left:4px solid #0088cc;border-radius:0 10px 10px 0;padding:16px 18px;color:#334155;font-size:14px;line-height:1.8;">
        {$message_html}
      </div>
    </div>

    <div style="text-align:center;">
      <a href="https://t.me/c/<?php echo ltrim($our_chat, '-100'); ?>" style="display:inline-block;background:linear-gradient(135deg,#0088cc,#006fa8);color:#fff;text-decoration:none;padding:12px 28px;border-radius:50px;font-weight:600;font-size:14px;">
        Open in Telegram →
      </a>
    </div>
HTML;

// Replace the PHP tag issue — build the link properly
$tg_link_id = ltrim($our_chat, '-');
if (str_starts_with($our_chat, '-100')) {
    $tg_link_id = substr($our_chat, 4); // strip -100 prefix for t.me/c/ links
}

$content = str_replace(
    'https://t.me/c/<?php echo ltrim($our_chat, \'-100\'); ?>',
    "https://t.me/c/{$tg_link_id}",
    $content
);

$html = email_layout("New Telegram Reply — Betty Store", $content);

// Send email to admin
send_email($admin_email, $subject, $html, $err, true);

// Also send a Telegram notification back to the group (optional — comment out if noisy)
// telegram_post("📬 Admin notified about message from {$from_name}");

// Log to DB for admin panel visibility
try {
    // Create table if not exists (first run)
    $pdo->exec("CREATE TABLE IF NOT EXISTS `telegram_messages` (
        `id` int(11) NOT NULL AUTO_INCREMENT,
        `from_name` varchar(255) NOT NULL,
        `username` varchar(100) DEFAULT NULL,
        `message` text NOT NULL,
        `is_reply` tinyint(1) DEFAULT 0,
        `replied_to` text DEFAULT NULL,
        `received_at` timestamp DEFAULT current_timestamp(),
        PRIMARY KEY (`id`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $pdo->prepare("INSERT INTO telegram_messages (from_name, username, message, is_reply, replied_to) VALUES (?, ?, ?, ?, ?)")
        ->execute([$from_name, $username, $text, $is_reply ? 1 : 0, $replied_to]);
} catch (Exception $e) {
    error_log("Telegram webhook DB error: " . $e->getMessage());
}

http_response_code(200);
echo 'OK';
