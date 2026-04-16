<?php
declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function load_dotenv_if_present(string $path): void
{
    if (!is_file($path) || !is_readable($path)) {
        return;
    }

    $lines = @file($path, FILE_IGNORE_NEW_LINES);
    if (!is_array($lines)) {
        return;
    }

    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#') || str_starts_with($line, ';')) {
            continue;
        }
        $pos = strpos($line, '=');
        if ($pos === false) {
            continue;
        }
        $key = trim(substr($line, 0, $pos));
        $val = trim(substr($line, $pos + 1));
        if ($key === '') {
            continue;
        }
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        // Do not override existing environment variables
        if (getenv($key) !== false) {
            continue;
        }
        putenv($key . '=' . $val);
        $_ENV[$key] = $val;
        $_SERVER[$key] = $val;
    }
}

function env_string(string $key, ?string $default = null): ?string
{
    $val = getenv($key);
    if ($val === false) {
        return $default;
    }
    $val = trim((string)$val);
    return $val === '' ? $default : $val;
}

function env_int(string $key, int $default): int
{
    $val = env_string($key, null);
    if ($val === null) {
        return $default;
    }
    return is_numeric($val) ? (int)$val : $default;
}

function env_bool(string $key, bool $default = false): bool
{
    $val = env_string($key, null);
    if ($val === null) {
        return $default;
    }
    $val = strtolower($val);
    return in_array($val, ['1', 'true', 'yes', 'y', 'on'], true);
}

function app_debug(): bool
{
    return env_bool('APP_DEBUG', false);
}

function app_base_url(): string
{
    $configured = env_string('APP_BASE_URL', null);
    if ($configured) {
        return rtrim($configured, '/');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? '') === '443');
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    // Best-effort: derive the project folder from current script path.
    $scriptName = $_SERVER['SCRIPT_NAME'] ?? '/Betty/index.php';
    $dir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
    if ($dir === '' || $dir === '.') {
        $dir = '/Betty';
    }
    return $scheme . '://' . $host . $dir;
}

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return (string)$_SESSION['_csrf'];
}

function csrf_field(): string
{
    $t = htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8');
    return '<input type="hidden" name="_csrf" value="' . $t . '">';
}

function require_csrf(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }
    $sent = $_POST['_csrf'] ?? '';
    $sess = $_SESSION['_csrf'] ?? '';
    if (!is_string($sent) || !is_string($sess) || $sent === '' || $sess === '' || !hash_equals($sess, $sent)) {
        http_response_code(419);
        exit('Invalid CSRF token.');
    }
}

// Optional local .env file (useful on XAMPP/Apache)
load_dotenv_if_present(dirname(__DIR__) . DIRECTORY_SEPARATOR . '.env');

// Configuration
$DB_HOST = env_string('DB_HOST', '127.0.0.1');
$DB_NAME = env_string('DB_NAME', 'betty_store');
$DB_USER = env_string('DB_USER', 'root');
$DB_PASS = env_string('DB_PASS', '');
$CHAPA_SECRET_KEY = env_string('CHAPA_SECRET_KEY', ''); // set in environment

if (!defined('APP_BASE_URL')) {
    define('APP_BASE_URL', app_base_url());
}
if (!defined('CHAPA_SECRET_KEY')) {
    define('CHAPA_SECRET_KEY', $CHAPA_SECRET_KEY);
}

// Database connection (PDO)
try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $e) {
    http_response_code(500);
    exit('Database Connection failed.');
}

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (!isset($_SESSION['favorites']) || !is_array($_SESSION['favorites'])) {
    $_SESSION['favorites'] = [];
}

