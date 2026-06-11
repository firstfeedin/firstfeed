<?php
/**
 * Shared helpers for the public API endpoints.
 */

require_once __DIR__ . '/db.php';

/** Send a JSON response and stop. */
function json_out(int $status, array $payload): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($payload);
    exit;
}

/** Reject anything that is not a POST request. */
function require_post(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        json_out(405, ['ok' => false, 'error' => 'Method not allowed.']);
    }
}

/** Trimmed POST field, length-capped. */
function field(string $key, int $maxLen = 500): string
{
    $value = trim((string) ($_POST[$key] ?? ''));
    return mb_substr($value, 0, $maxLen);
}

/** Honeypot: hidden "website" field must stay empty. Bots fill it in. */
function check_honeypot(): void
{
    if (field('website') !== '') {
        // Pretend success so bots don't adapt.
        json_out(200, ['ok' => true]);
    }
}

function client_ip(): string
{
    return mb_substr((string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 45);
}

/** Throttle submissions per IP. */
function check_rate_limit(): void
{
    $config = require __DIR__ . '/config.php';
    $max    = $config['rate_limit']['max'];
    $window = $config['rate_limit']['window_seconds'];

    $stmt = db()->prepare(
        'SELECT COUNT(*) AS c FROM submission_log
         WHERE ip = ? AND created_at > (NOW() - INTERVAL ? SECOND)'
    );
    $stmt->execute([client_ip(), $window]);

    if ((int) $stmt->fetch()['c'] >= $max) {
        json_out(429, [
            'ok'    => false,
            'error' => 'Too many submissions. Please try again later or WhatsApp us directly.',
        ]);
    }
}

function log_submission(): void
{
    db()->prepare('INSERT INTO submission_log (ip) VALUES (?)')->execute([client_ip()]);

    // Light housekeeping: clear entries older than a day (1-in-20 chance per request).
    if (random_int(1, 20) === 1) {
        db()->exec('DELETE FROM submission_log WHERE created_at < (NOW() - INTERVAL 1 DAY)');
    }
}

/** Accepts Indian mobile formats: optional +91/0 prefix, 10 digits starting 6-9. */
function valid_phone(string $phone): bool
{
    $digits = preg_replace('/[\s\-()]/', '', $phone);
    return (bool) preg_match('/^(\+91|0)?[6-9]\d{9}$/', $digits);
}

function valid_email(string $email): bool
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

/** Email notification to the site owner. Failure here never fails the request. */
function notify(string $subject, array $lines): void
{
    $config = require __DIR__ . '/config.php';

    $body = '';
    foreach ($lines as $label => $value) {
        $body .= $label . ': ' . $value . "\r\n";
    }
    $body .= "\r\n— Sent automatically by the FirstFeed website";

    $headers = 'From: FirstFeed Website <' . $config['from_email'] . ">\r\n"
             . "Content-Type: text/plain; charset=utf-8\r\n";

    // Suppress errors: notification failure shouldn't break the submission.
    @mail($config['notify_email'], $subject, $body, $headers);
}
