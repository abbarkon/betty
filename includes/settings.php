<?php
declare(strict_types=1);

/**
 * Get a setting value from the DB, with a fallback default.
 */
function get_setting(PDO $pdo, string $key, string $default = ''): string
{
    try {
        $stmt = $pdo->prepare("SELECT value FROM settings WHERE `key` = ?");
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string)$val : $default;
    } catch (Exception $e) {
        return $default;
    }
}

/**
 * Returns tax rate as a decimal (e.g. 0.15 for 15%).
 */
function get_tax_rate(PDO $pdo): float
{
    if ((int)get_setting($pdo, 'tax_enabled', '1') === 0) {
        return 0.0;
    }
    return (float)get_setting($pdo, 'tax_rate', '15') / 100;
}

/**
 * Returns tax label e.g. "VAT (15%)" or "Tax (15%)"
 */
function get_tax_label(PDO $pdo): string
{
    $enabled = (int)get_setting($pdo, 'tax_enabled', '1');
    if (!$enabled) return 'Tax (0%)';
    $label = get_setting($pdo, 'tax_label', 'VAT');
    $rate  = get_setting($pdo, 'tax_rate', '15');
    return "{$label} ({$rate}%)";
}
