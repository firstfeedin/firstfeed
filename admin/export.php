<?php
/** CSV export for the admin dashboard. */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

admin_require();

$tables = [
    'bookings'     => 'bookings',
    'inquiries'    => 'inquiries',
    'applications' => 'applications',
];

$tab = $_GET['tab'] ?? '';
if (!isset($tables[$tab])) {
    http_response_code(400);
    exit('Unknown export type.');
}

$table = $tables[$tab];

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="firstfeed-' . $tab . '-' . date('Y-m-d') . '.csv"');

$out = fopen('php://output', 'w');

// UTF-8 BOM so Excel opens it correctly
fwrite($out, "\xEF\xBB\xBF");

$stmt = db()->query("SELECT * FROM {$table} ORDER BY created_at DESC");
$first = true;

while ($row = $stmt->fetch()) {
    if ($first) {
        fputcsv($out, array_keys($row));
        $first = false;
    }
    fputcsv($out, $row);
}

if ($first) {
    fputcsv($out, ['No records']);
}

fclose($out);
