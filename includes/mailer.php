<?php
require_once __DIR__ . '/bootstrap.php';

function mailer_config(): array
{
    return [
        'host' => env_string('SMTP_HOST', ''),
        'port' => env_int('SMTP_PORT', 587),
        'user' => env_string('SMTP_USER', ''),
        'pass' => env_string('SMTP_PASS', ''),
        'secure' => env_string('SMTP_SECURE', 'tls'), // tls | none
        'from' => env_string('SMTP_FROM', 'no-reply@Betty.local'),
        'from_name' => env_string('SMTP_FROM_NAME', 'Betty Support'),
    ];
}

function send_email(string $to, string $subject, string $body, ?string &$error = null, bool $is_html = false): bool
{
    $cfg = mailer_config();

    // If SMTP not configured, fall back to PHP mail()
    if (trim($cfg['host']) === '' || trim($cfg['from']) === '') {
        $headers  = "MIME-Version: 1.0\r\n";
        $headers .= $is_html
            ? "Content-Type: text/html; charset=UTF-8\r\n"
            : "Content-Type: text/plain; charset=UTF-8\r\n";
        $headers .= "From: {$cfg['from_name']} <{$cfg['from']}>\r\n";
        $ok = @mail($to, $subject, $body, $headers);
        if (!$ok) {
            $error = 'mail() failed. Configure SMTP_* env vars for reliable delivery.';
        }
        return $ok;
    }

    return smtp_send($cfg, $to, $subject, $body, $error, $is_html);
}

function smtp_send(array $cfg, string $to, string $subject, string $body, ?string &$error = null, bool $is_html = false): bool
{
    $host = (string)$cfg['host'];
    $port = (int)$cfg['port'];
    $secure = strtolower((string)$cfg['secure']);

    $transport = ($secure === 'tls') ? 'tcp' : 'tcp';
    $remote = $transport . '://' . $host . ':' . $port;

    $fp = @stream_socket_client($remote, $errno, $errstr, 15, STREAM_CLIENT_CONNECT);
    if (!$fp) {
        $error = "SMTP connect failed: $errstr ($errno)";
        return false;
    }
    stream_set_timeout($fp, 15);

    $read = function () use ($fp): string {
        $data = '';
        while (!feof($fp)) {
            $line = fgets($fp, 515);
            if ($line === false) break;
            $data .= $line;
            // Multi-line replies end with space after status code
            if (preg_match('/^\d{3} /', $line)) break;
        }
        return $data;
    };
    $write = function (string $line) use ($fp): void {
        fwrite($fp, $line . "\r\n");
    };
    $expect2xx3xx = function (string $resp, string $step) use (&$error): bool {
        if (!preg_match('/^([23]\d\d)/', $resp)) {
            $error = "SMTP error at $step: " . trim($resp);
            return false;
        }
        return true;
    };

    $banner = $read();
    if (!$expect2xx3xx($banner, 'BANNER')) {
        fclose($fp);
        return false;
    }

    $write('EHLO localhost');
    $ehlo = $read();
    if (!$expect2xx3xx($ehlo, 'EHLO')) {
        $write('HELO localhost');
        $helo = $read();
        if (!$expect2xx3xx($helo, 'HELO')) {
            fclose($fp);
            return false;
        }
        $ehlo = $helo;
    }

    if ($secure === 'tls' && stripos($ehlo, 'STARTTLS') !== false) {
        $write('STARTTLS');
        $start = $read();
        if (!$expect2xx3xx($start, 'STARTTLS')) {
            fclose($fp);
            return false;
        }
        if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
            $error = 'Failed to enable TLS for SMTP.';
            fclose($fp);
            return false;
        }
        $write('EHLO localhost');
        $ehlo = $read();
        if (!$expect2xx3xx($ehlo, 'EHLO-TLS')) {
            fclose($fp);
            return false;
        }
    }

    $user = (string)($cfg['user'] ?? '');
    $pass = (string)($cfg['pass'] ?? '');
    if ($user !== '' && $pass !== '' && stripos($ehlo, 'AUTH') !== false) {
        $write('AUTH LOGIN');
        $r = $read();
        if (!preg_match('/^334/', $r)) {
            $error = 'SMTP AUTH not accepted: ' . trim($r);
            fclose($fp);
            return false;
        }
        $write(base64_encode($user));
        $r = $read();
        if (!preg_match('/^334/', $r)) {
            $error = 'SMTP username rejected: ' . trim($r);
            fclose($fp);
            return false;
        }
        $write(base64_encode($pass));
        $r = $read();
        if (!preg_match('/^235/', $r)) {
            $error = 'SMTP password rejected: ' . trim($r);
            fclose($fp);
            return false;
        }
    }

    $from = (string)$cfg['from'];
    $write('MAIL FROM:<' . $from . '>');
    $r = $read();
    if (!$expect2xx3xx($r, 'MAIL FROM')) {
        fclose($fp);
        return false;
    }

    $write('RCPT TO:<' . $to . '>');
    $r = $read();
    if (!$expect2xx3xx($r, 'RCPT TO')) {
        fclose($fp);
        return false;
    }

    $write('DATA');
    $r = $read();
    if (!preg_match('/^354/', $r)) {
        $error = 'SMTP DATA not accepted: ' . trim($r);
        fclose($fp);
        return false;
    }

    $fromName = (string)($cfg['from_name'] ?? 'Betty Support');
    $headers = '';
    $headers .= 'From: ' . $fromName . ' <' . $from . ">\r\n";
    $headers .= 'To: <' . $to . ">\r\n";
    $headers .= 'Subject: ' . $subject . "\r\n";
    $headers .= "MIME-Version: 1.0\r\n";
    $headers .= $is_html
        ? "Content-Type: text/html; charset=UTF-8\r\n"
        : "Content-Type: text/plain; charset=UTF-8\r\n";
    $headers .= "Content-Transfer-Encoding: 8bit\r\n";

    $data = $headers . "\r\n" . $body;
    // Dot-stuffing
    $data = preg_replace('/\r?\n\./', "\r\n..", $data);
    $write($data . "\r\n.");
    $r = $read();
    if (!$expect2xx3xx($r, 'DATA END')) {
        fclose($fp);
        return false;
    }

    $write('QUIT');
    fclose($fp);
    return true;
}

