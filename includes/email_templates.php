<?php
declare(strict_types=1);

/**
 * Wraps any email content in a beautiful branded HTML layout.
 */
function email_layout(string $title, string $content): string
{
    $year = date('Y');
    return <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>{$title}</title>
</head>
<body style="margin:0;padding:0;background:#f1f5f9;font-family:'Segoe UI',Arial,sans-serif;">
<table width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:40px 0;">
  <tr><td align="center">
    <table width="600" cellpadding="0" cellspacing="0" style="max-width:600px;width:100%;">

      <!-- Header -->
      <tr>
        <td style="background:linear-gradient(135deg,#4f46e5,#7c3aed);border-radius:16px 16px 0 0;padding:36px 40px;text-align:center;">
          <h1 style="margin:0;color:#fff;font-size:28px;font-weight:700;letter-spacing:-0.5px;">
            Bet<span style="color:#c4b5fd;">ty</span>.
          </h1>
          <p style="margin:6px 0 0;color:rgba(255,255,255,0.75);font-size:13px;">Premium Online Store</p>
        </td>
      </tr>

      <!-- Body -->
      <tr>
        <td style="background:#ffffff;padding:40px;border-left:1px solid #e2e8f0;border-right:1px solid #e2e8f0;">
          {$content}
        </td>
      </tr>

      <!-- Footer -->
      <tr>
        <td style="background:#f8fafc;border:1px solid #e2e8f0;border-top:none;border-radius:0 0 16px 16px;padding:24px 40px;text-align:center;">
          <p style="margin:0 0 8px;color:#94a3b8;font-size:12px;">
            &copy; {$year} Betty Store. All rights reserved.
          </p>
          <p style="margin:0;color:#cbd5e1;font-size:11px;">
            You received this email because you placed an order or subscribed at Betty Store.
          </p>
        </td>
      </tr>

    </table>
  </td></tr>
</table>
</body>
</html>
HTML;
}

/**
 * Order confirmation email HTML.
 */
function email_order_confirmation(string $name, int $order_id, float $total, string $payment_method, array $items, string $base_url): string
{
    $method_label = ucwords(str_replace('_', ' ', $payment_method));
    $items_html   = '';
    foreach ($items as $item) {
        $line = number_format($item['price'] * $item['quantity'], 2);
        $items_html .= <<<ROW
        <tr>
          <td style="padding:12px 0;border-bottom:1px solid #f1f5f9;color:#334155;font-size:14px;">
            {$item['title']} <span style="color:#94a3b8;">×{$item['quantity']}</span>
          </td>
          <td style="padding:12px 0;border-bottom:1px solid #f1f5f9;text-align:right;font-weight:600;color:#0f172a;font-size:14px;">
            ETB {$line}
          </td>
        </tr>
ROW;
    }

    $total_fmt = number_format($total, 2);
    $track_url = $base_url . '/track_order.php';

    $content = <<<HTML
    <div style="text-align:center;margin-bottom:32px;">
      <div style="display:inline-block;background:#f0fdf4;border-radius:50%;width:72px;height:72px;line-height:72px;font-size:36px;margin-bottom:16px;">✅</div>
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px;font-weight:700;">Order Confirmed!</h2>
      <p style="margin:0;color:#64748b;font-size:15px;">Hi <strong>{$name}</strong>, thank you for your order.</p>
    </div>

    <!-- Order Info -->
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border-radius:12px;margin-bottom:28px;">
      <tr>
        <td style="padding:20px 24px;">
          <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td style="color:#64748b;font-size:13px;padding-bottom:8px;">Order Number</td>
              <td style="text-align:right;font-weight:700;color:#4f46e5;font-size:15px;padding-bottom:8px;">#${order_id}</td>
            </tr>
            <tr>
              <td style="color:#64748b;font-size:13px;">Payment Method</td>
              <td style="text-align:right;font-weight:600;color:#334155;font-size:13px;">{$method_label}</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <!-- Items -->
    <h3 style="margin:0 0 12px;color:#0f172a;font-size:15px;font-weight:600;">Order Summary</h3>
    <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom:16px;">
      {$items_html}
      <tr>
        <td style="padding:16px 0 0;font-weight:700;color:#0f172a;font-size:16px;">Total</td>
        <td style="padding:16px 0 0;text-align:right;font-weight:700;color:#4f46e5;font-size:18px;">ETB {$total_fmt}</td>
      </tr>
    </table>

    <!-- CTA -->
    <div style="text-align:center;margin-top:32px;">
      <a href="{$track_url}" style="display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:14px 36px;border-radius:50px;font-weight:600;font-size:15px;">
        Track My Order →
      </a>
    </div>

    <p style="margin:28px 0 0;color:#94a3b8;font-size:13px;text-align:center;line-height:1.6;">
      Questions? Reply to this email or visit our <a href="{$base_url}/contact.php" style="color:#4f46e5;text-decoration:none;">support page</a>.
    </p>
HTML;

    return email_layout("Order Confirmation #{$order_id} - Betty Store", $content);
}

/**
 * Order status update email HTML.
 */
function email_order_status(string $name, int $order_id, string $status, string $message, string $base_url): string
{
    $status_colors = [
        'Processing' => ['bg' => '#dbeafe', 'color' => '#1e40af', 'icon' => '⚙️'],
        'Shipped'    => ['bg' => '#e0e7ff', 'color' => '#3730a3', 'icon' => '🚚'],
        'Delivered'  => ['bg' => '#dcfce7', 'color' => '#166534', 'icon' => '📦'],
        'Cancelled'  => ['bg' => '#fee2e2', 'color' => '#991b1b', 'icon' => '❌'],
        'Pending'    => ['bg' => '#fef9c3', 'color' => '#854d0e', 'icon' => '⏳'],
    ];
    $sc    = $status_colors[$status] ?? ['bg' => '#f1f5f9', 'color' => '#334155', 'icon' => '📋'];
    $track = $base_url . '/track_order.php';

    $content = <<<HTML
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:48px;margin-bottom:12px;">{$sc['icon']}</div>
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px;font-weight:700;">Order Update</h2>
      <p style="margin:0;color:#64748b;font-size:15px;">Hi <strong>{$name}</strong>, here's an update on your order.</p>
    </div>

    <!-- Status Badge -->
    <div style="text-align:center;margin-bottom:28px;">
      <span style="display:inline-block;background:{$sc['bg']};color:{$sc['color']};padding:10px 28px;border-radius:50px;font-weight:700;font-size:16px;">
        {$status}
      </span>
    </div>

    <!-- Order Info -->
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border-radius:12px;margin-bottom:24px;">
      <tr>
        <td style="padding:20px 24px;">
          <p style="margin:0 0 4px;color:#64748b;font-size:13px;">Order Number</p>
          <p style="margin:0;font-weight:700;color:#4f46e5;font-size:18px;">#${order_id}</p>
        </td>
      </tr>
    </table>

    <!-- Message -->
    <div style="background:#f8fafc;border-left:4px solid #4f46e5;border-radius:0 8px 8px 0;padding:16px 20px;margin-bottom:28px;">
      <p style="margin:0;color:#334155;font-size:14px;line-height:1.7;">{$message}</p>
    </div>

    <!-- CTA -->
    <div style="text-align:center;">
      <a href="{$track}" style="display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:14px 36px;border-radius:50px;font-weight:600;font-size:15px;">
        Track My Order →
      </a>
    </div>
HTML;

    return email_layout("Order #{$order_id} Status: {$status}", $content);
}

/**
 * Back-in-stock notification email HTML.
 */
function email_back_in_stock(string $product_title, int $product_id, string $base_url): string
{
    $url = $base_url . '/product.php?id=' . $product_id;

    $content = <<<HTML
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:48px;margin-bottom:12px;">🎉</div>
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px;font-weight:700;">It's Back in Stock!</h2>
      <p style="margin:0;color:#64748b;font-size:15px;">Good news — the item you were waiting for is available again.</p>
    </div>

    <div style="background:#f8fafc;border-radius:12px;padding:24px;text-align:center;margin-bottom:28px;">
      <p style="margin:0 0 4px;color:#94a3b8;font-size:12px;text-transform:uppercase;letter-spacing:1px;">Product</p>
      <p style="margin:0;font-weight:700;color:#0f172a;font-size:18px;">{$product_title}</p>
    </div>

    <div style="background:#fef9c3;border-radius:10px;padding:14px 20px;margin-bottom:28px;text-align:center;">
      <p style="margin:0;color:#854d0e;font-size:13px;font-weight:600;">⚡ Hurry — stock is limited and may sell out fast!</p>
    </div>

    <div style="text-align:center;">
      <a href="{$url}" style="display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:14px 36px;border-radius:50px;font-weight:600;font-size:15px;">
        Shop Now →
      </a>
    </div>
HTML;

    return email_layout("Back in Stock: {$product_title}", $content);
}

/**
 * Support reply email HTML.
 */
function email_support_reply(string $customer_name, string $subject, string $original_message, string $reply_text, string $base_url): string
{
    $reply_html    = nl2br(htmlspecialchars($reply_text));
    $original_html = nl2br(htmlspecialchars($original_message));
    $contact_url   = $base_url . '/contact.php';

    $content = <<<HTML
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:48px;margin-bottom:12px;">💬</div>
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px;font-weight:700;">We've Replied to Your Message</h2>
      <p style="margin:0;color:#64748b;font-size:15px;">Hi <strong>{$customer_name}</strong>, here's our response to your inquiry.</p>
    </div>

    <!-- Subject -->
    <div style="background:#f8fafc;border-radius:10px;padding:14px 20px;margin-bottom:24px;">
      <p style="margin:0 0 2px;color:#94a3b8;font-size:11px;text-transform:uppercase;letter-spacing:1px;">Subject</p>
      <p style="margin:0;font-weight:600;color:#0f172a;font-size:15px;">{$subject}</p>
    </div>

    <!-- Reply -->
    <div style="margin-bottom:24px;">
      <p style="margin:0 0 10px;font-weight:600;color:#0f172a;font-size:14px;">Our Reply</p>
      <div style="background:#eef2ff;border-left:4px solid #4f46e5;border-radius:0 10px 10px 0;padding:18px 20px;color:#1e1b4b;font-size:14px;line-height:1.8;">
        {$reply_html}
      </div>
    </div>

    <!-- Original Message -->
    <div style="margin-bottom:28px;">
      <p style="margin:0 0 10px;font-weight:600;color:#94a3b8;font-size:13px;">Your Original Message</p>
      <div style="background:#f8fafc;border-left:4px solid #e2e8f0;border-radius:0 10px 10px 0;padding:16px 20px;color:#64748b;font-size:13px;line-height:1.7;">
        {$original_html}
      </div>
    </div>

    <!-- CTA -->
    <div style="text-align:center;margin-top:8px;">
      <a href="{$contact_url}" style="display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:13px 32px;border-radius:50px;font-weight:600;font-size:14px;">
        Send Another Message →
      </a>
    </div>

    <p style="margin:24px 0 0;color:#94a3b8;font-size:12px;text-align:center;line-height:1.6;">
      If you have further questions, simply reply to this email or visit our <a href="{$contact_url}" style="color:#4f46e5;text-decoration:none;">support page</a>.
    </p>
HTML;

    return email_layout("Support Reply: {$subject}", $content);
}

/**
 * Admin notification email when a customer sends a contact message.
 */
function email_contact_notification(string $customer_name, string $customer_email, string $subject, string $message, string $admin_url): string
{
    $message_html = nl2br(htmlspecialchars($message));
    $date         = date('M d, Y \a\t H:i');

    $content = <<<HTML
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:48px;margin-bottom:12px;">📩</div>
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px;font-weight:700;">New Customer Message</h2>
      <p style="margin:0;color:#64748b;font-size:14px;">Received on {$date}</p>
    </div>

    <!-- Sender Info -->
    <table width="100%" cellpadding="0" cellspacing="0" style="background:#f8fafc;border-radius:12px;margin-bottom:24px;">
      <tr>
        <td style="padding:20px 24px;">
          <table width="100%" cellpadding="0" cellspacing="0">
            <tr>
              <td style="color:#94a3b8;font-size:12px;text-transform:uppercase;letter-spacing:1px;padding-bottom:6px;" colspan="2">Sender</td>
            </tr>
            <tr>
              <td style="color:#64748b;font-size:13px;padding-bottom:10px;width:100px;">Name</td>
              <td style="font-weight:600;color:#0f172a;font-size:14px;padding-bottom:10px;">{$customer_name}</td>
            </tr>
            <tr>
              <td style="color:#64748b;font-size:13px;padding-bottom:10px;">Email</td>
              <td style="padding-bottom:10px;">
                <a href="mailto:{$customer_email}" style="color:#4f46e5;font-size:14px;text-decoration:none;font-weight:500;">{$customer_email}</a>
              </td>
            </tr>
            <tr>
              <td style="color:#64748b;font-size:13px;">Subject</td>
              <td style="font-weight:600;color:#0f172a;font-size:14px;">{$subject}</td>
            </tr>
          </table>
        </td>
      </tr>
    </table>

    <!-- Message -->
    <div style="margin-bottom:28px;">
      <p style="margin:0 0 10px;font-weight:600;color:#0f172a;font-size:14px;">Message</p>
      <div style="background:#fff;border:1px solid #e2e8f0;border-left:4px solid #4f46e5;border-radius:0 10px 10px 0;padding:18px 20px;color:#334155;font-size:14px;line-height:1.8;">
        {$message_html}
      </div>
    </div>

    <!-- CTA -->
    <div style="text-align:center;">
      <a href="{$admin_url}" style="display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:13px 32px;border-radius:50px;font-weight:600;font-size:14px;">
        Reply in Admin Panel →
      </a>
    </div>
HTML;

    return email_layout("New Message: {$subject}", $content);
}

/**
 * Low stock admin alert email.
 */
function email_low_stock_alert(array $low_items, string $admin_url): string
{
    $rows = '';
    foreach ($low_items as $item) {
        $stock = (int)$item['stock'];
        $color = $stock === 0 ? '#ef4444' : '#f59e0b';
        $label = $stock === 0 ? 'Out of Stock' : $stock . ' left';
        $rows .= <<<ROW
        <tr>
          <td style="padding:10px 12px;border-bottom:1px solid #f1f5f9;font-size:14px;color:#334155;">{$item['title']}</td>
          <td style="padding:10px 12px;border-bottom:1px solid #f1f5f9;font-size:14px;color:#64748b;text-transform:capitalize;">{$item['category']}</td>
          <td style="padding:10px 12px;border-bottom:1px solid #f1f5f9;text-align:center;">
            <span style="background:{$color}22;color:{$color};padding:3px 10px;border-radius:999px;font-size:12px;font-weight:700;">{$label}</span>
          </td>
        </tr>
ROW;
    }

    $count   = count($low_items);
    $content = <<<HTML
    <div style="text-align:center;margin-bottom:28px;">
      <div style="font-size:48px;margin-bottom:12px;">⚠️</div>
      <h2 style="margin:0 0 8px;color:#0f172a;font-size:22px;font-weight:700;">Low Stock Alert</h2>
      <p style="margin:0;color:#64748b;font-size:15px;">{$count} product(s) need your attention.</p>
    </div>

    <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;margin-bottom:24px;border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;">
      <thead>
        <tr style="background:#f8fafc;">
          <th style="padding:10px 12px;text-align:left;font-size:12px;color:#64748b;font-weight:500;text-transform:uppercase;letter-spacing:1px;">Product</th>
          <th style="padding:10px 12px;text-align:left;font-size:12px;color:#64748b;font-weight:500;text-transform:uppercase;letter-spacing:1px;">Category</th>
          <th style="padding:10px 12px;text-align:center;font-size:12px;color:#64748b;font-weight:500;text-transform:uppercase;letter-spacing:1px;">Stock</th>
        </tr>
      </thead>
      <tbody>{$rows}</tbody>
    </table>

    <div style="text-align:center;">
      <a href="{$admin_url}" style="display:inline-block;background:linear-gradient(135deg,#4f46e5,#7c3aed);color:#fff;text-decoration:none;padding:13px 32px;border-radius:50px;font-weight:600;font-size:14px;">
        Manage Products →
      </a>
    </div>
HTML;

    return email_layout('Low Stock Alert - Betty Store', $content);
}
