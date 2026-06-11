<?php
/** Join-the-team application endpoint. */

require_once __DIR__ . '/../includes/helpers.php';

require_post();
check_honeypot();

$name          = field('name', 100);
$phone         = field('phone', 20);
$email         = field('email', 150);
$qualification = field('qualification', 200);

$errors = [];
if ($name === '')                          $errors['name']  = 'Please tell us your name.';
if (!valid_phone($phone))                  $errors['phone'] = 'Please enter a valid 10-digit mobile number.';
if ($email !== '' && !valid_email($email)) $errors['email'] = 'Please enter a valid email address.';

if ($errors) {
    json_out(422, ['ok' => false, 'errors' => $errors]);
}

try {
    check_rate_limit();

    db()->prepare('INSERT INTO applications (name, phone, email, qualification) VALUES (?, ?, ?, ?)')
        ->execute([$name, $phone, $email ?: null, $qualification ?: null]);

    log_submission();

    notify('New team application from ' . $name, [
        'Name'          => $name,
        'Phone'         => $phone,
        'Email'         => $email ?: '—',
        'Qualification' => $qualification ?: '—',
    ]);

    json_out(200, [
        'ok'      => true,
        'message' => 'Application received! Please email your certificates to firstfeedin@gmail.com and we will get back to you.',
    ]);
} catch (PDOException $e) {
    error_log('join.php: ' . $e->getMessage());
    json_out(500, ['ok' => false, 'error' => 'Something went wrong on our side. Please email us at firstfeedin@gmail.com.']);
}
