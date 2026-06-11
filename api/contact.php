<?php
/** Contact form endpoint. */

require_once __DIR__ . '/../includes/helpers.php';

require_post();
check_honeypot();

$name    = field('name', 100);
$email   = field('email', 150);
$phone   = field('phone', 20);
$message = field('message', 2000);

$errors = [];
if ($name === '')                          $errors['name']    = 'Please tell us your name.';
if (!valid_email($email))                  $errors['email']   = 'Please enter a valid email address.';
if ($phone !== '' && !valid_phone($phone)) $errors['phone']   = 'Please enter a valid 10-digit mobile number.';
if (mb_strlen($message) < 5)               $errors['message'] = 'Please tell us a little about how we can help.';

if ($errors) {
    json_out(422, ['ok' => false, 'errors' => $errors]);
}

try {
    check_rate_limit();

    db()->prepare('INSERT INTO inquiries (name, email, phone, message) VALUES (?, ?, ?, ?)')
        ->execute([$name, $email, $phone ?: null, $message]);

    log_submission();

    notify('New inquiry from ' . $name, [
        'Name'    => $name,
        'Email'   => $email,
        'Phone'   => $phone ?: '—',
        'Message' => $message,
    ]);

    json_out(200, [
        'ok'      => true,
        'message' => "Thank you, we've received your message. We usually reply within a few hours.",
    ]);
} catch (PDOException $e) {
    error_log('contact.php: ' . $e->getMessage());
    json_out(500, ['ok' => false, 'error' => 'Something went wrong on our side. Please WhatsApp us instead.']);
}
