<?php
/** Home-visit / consultation booking endpoint. */

require_once __DIR__ . '/../includes/helpers.php';

require_post();
check_honeypot();

$name  = field('name', 100);
$phone = field('phone', 20);
$email = field('email', 150);
$area  = field('area', 100);
$notes = field('notes', 1000);

$allowedServices = ['home-visit', 'virtual-consult', 'prenatal-class', 'back-to-work'];
$allowedSlots    = ['morning', 'afternoon', 'evening'];

$service = field('service', 50);
$slot    = field('slot', 30);
$date    = field('date', 10);

$errors = [];
if ($name === '')                          $errors['name']    = 'Please tell us your name.';
if (!valid_phone($phone))                  $errors['phone']   = 'Please enter a valid 10-digit mobile number.';
if ($email !== '' && !valid_email($email)) $errors['email']   = 'Please enter a valid email address.';
if (!in_array($service, $allowedServices, true)) $errors['service'] = 'Please choose a service.';
if (!in_array($slot, $allowedSlots, true))       $errors['slot']    = 'Please choose a time slot.';

$dateObj = DateTime::createFromFormat('Y-m-d', $date);
$today   = new DateTime('today');
if (!$dateObj || $dateObj->format('Y-m-d') !== $date) {
    $errors['date'] = 'Please pick a date.';
} elseif ($dateObj < $today) {
    $errors['date'] = 'Please pick a date from today onwards.';
} elseif ($dateObj > (clone $today)->modify('+60 days')) {
    $errors['date'] = 'Please pick a date within the next 60 days.';
}

if ($errors) {
    json_out(422, ['ok' => false, 'errors' => $errors]);
}

try {
    check_rate_limit();

    db()->prepare(
        'INSERT INTO bookings (name, phone, email, service, preferred_date, preferred_slot, area, notes)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    )->execute([$name, $phone, $email ?: null, $service, $date, $slot, $area ?: null, $notes ?: null]);

    log_submission();

    notify('New booking request from ' . $name, [
        'Name'    => $name,
        'Phone'   => $phone,
        'Email'   => $email ?: '—',
        'Service' => $service,
        'Date'    => $date,
        'Slot'    => $slot,
        'Area'    => $area ?: '—',
        'Notes'   => $notes ?: '—',
    ]);

    json_out(200, [
        'ok'      => true,
        'message' => "Booking request received! We'll confirm your slot on WhatsApp shortly.",
    ]);
} catch (PDOException $e) {
    error_log('booking.php: ' . $e->getMessage());
    json_out(500, ['ok' => false, 'error' => 'Something went wrong on our side. Please WhatsApp us to book directly.']);
}
