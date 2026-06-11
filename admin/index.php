<?php
/**
 * FirstFeed admin dashboard.
 * Login + management of inquiries, applications and bookings.
 */

require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/db.php';

admin_session_start();

$loginError = '';

// ---------- Login / logout ----------
if (isset($_POST['login_password'])) {
    if (admin_login_locked()) {
        $loginError = 'Too many failed attempts. Try again in 15 minutes.';
    } elseif (admin_attempt_login((string) $_POST['login_password'])) {
        header('Location: index.php');
        exit;
    } else {
        $loginError = 'Incorrect password.';
    }
}

if (isset($_GET['logout'])) {
    admin_logout();
    header('Location: index.php');
    exit;
}

// ---------- Tab configuration ----------
$tabs = [
    'bookings' => [
        'label'    => 'Bookings',
        'table'    => 'bookings',
        'statuses' => ['pending', 'confirmed', 'completed', 'cancelled'],
        'columns'  => ['id' => '#', 'name' => 'Name', 'phone' => 'Phone', 'service' => 'Service',
                       'preferred_date' => 'Date', 'preferred_slot' => 'Slot', 'area' => 'Area',
                       'notes' => 'Notes', 'status' => 'Status', 'created_at' => 'Received'],
    ],
    'inquiries' => [
        'label'    => 'Inquiries',
        'table'    => 'inquiries',
        'statuses' => ['new', 'contacted', 'closed'],
        'columns'  => ['id' => '#', 'name' => 'Name', 'email' => 'Email', 'phone' => 'Phone',
                       'message' => 'Message', 'status' => 'Status', 'created_at' => 'Received'],
    ],
    'applications' => [
        'label'    => 'Applications',
        'table'    => 'applications',
        'statuses' => ['new', 'reviewing', 'accepted', 'declined'],
        'columns'  => ['id' => '#', 'name' => 'Name', 'phone' => 'Phone', 'email' => 'Email',
                       'qualification' => 'Qualification', 'status' => 'Status', 'created_at' => 'Received'],
    ],
];

$activeTab = isset($tabs[$_GET['tab'] ?? '']) ? $_GET['tab'] : 'bookings';
$tab = $tabs[$activeTab];

$rows = [];
$counts = [];
$dbError = '';
$flash = '';

if (admin_is_logged_in()) {
    try {
        // ---------- Handle status update ----------
        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST' && isset($_POST['update_status'])) {
            if (!csrf_check()) {
                $flash = 'Session expired — please try again.';
            } else {
                $id = (int) ($_POST['row_id'] ?? 0);
                $newStatus = (string) ($_POST['status'] ?? '');
                if ($id > 0 && in_array($newStatus, $tab['statuses'], true)) {
                    db()->prepare("UPDATE {$tab['table']} SET status = ? WHERE id = ?")
                        ->execute([$newStatus, $id]);
                    $flash = 'Updated.';
                }
            }
        }

        // ---------- Fetch data ----------
        foreach ($tabs as $key => $t) {
            $counts[$key] = (int) db()->query("SELECT COUNT(*) FROM {$t['table']}")->fetchColumn();
        }
        $rows = db()->query("SELECT * FROM {$tab['table']} ORDER BY created_at DESC LIMIT 500")->fetchAll();
    } catch (PDOException $e) {
        $dbError = 'Database connection failed. Check includes/config.php and make sure database.sql has been imported.';
    }
}

function e(?string $s): string
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>FirstFeed Admin</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<?php if (!admin_is_logged_in()): ?>

    <main class="login-wrap">
        <form method="post" class="login-card" autocomplete="off">
            <h1>FirstFeed Admin</h1>
            <?php if ($loginError): ?><p class="error"><?= e($loginError) ?></p><?php endif; ?>
            <label for="pw">Password</label>
            <input type="password" id="pw" name="login_password" required autofocus>
            <button type="submit">Sign In</button>
        </form>
    </main>

<?php else: ?>

    <header class="topbar">
        <span class="brand">FirstFeed <small>admin</small></span>
        <nav class="tabs">
            <?php foreach ($tabs as $key => $t): ?>
                <a href="?tab=<?= e($key) ?>" class="<?= $key === $activeTab ? 'on' : '' ?>">
                    <?= e($t['label']) ?> <span class="count"><?= $counts[$key] ?? 0 ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="actions">
            <a class="btn-sm" href="export.php?tab=<?= e($activeTab) ?>">Export CSV</a>
            <a class="btn-sm ghost" href="?logout=1">Log out</a>
        </div>
    </header>

    <main class="content">
        <?php if ($flash): ?><p class="flash"><?= e($flash) ?></p><?php endif; ?>
        <?php if ($dbError): ?><p class="error big"><?= e($dbError) ?></p><?php endif; ?>

        <?php if (!$dbError): ?>
            <?php if (!$rows): ?>
                <p class="empty">No <?= e(strtolower($tab['label'])) ?> yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <?php foreach ($tab['columns'] as $label): ?>
                                    <th><?= e($label) ?></th>
                                <?php endforeach; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <tr>
                                    <?php foreach ($tab['columns'] as $col => $label): ?>
                                        <?php if ($col === 'status'): ?>
                                            <td>
                                                <form method="post" class="status-form">
                                                    <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">
                                                    <input type="hidden" name="update_status" value="1">
                                                    <input type="hidden" name="row_id" value="<?= (int) $row['id'] ?>">
                                                    <select name="status" class="status status-<?= e($row['status']) ?>"
                                                            onchange="this.form.submit()">
                                                        <?php foreach ($tab['statuses'] as $s): ?>
                                                            <option value="<?= e($s) ?>" <?= $s === $row['status'] ? 'selected' : '' ?>>
                                                                <?= e(ucfirst($s)) ?>
                                                            </option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </form>
                                            </td>
                                        <?php elseif ($col === 'created_at'): ?>
                                            <td class="nowrap"><?= e(date('d M Y, g:i a', strtotime($row['created_at']))) ?></td>
                                        <?php elseif ($col === 'phone' && !empty($row['phone'])): ?>
                                            <td class="nowrap"><a href="https://wa.me/91<?= e(preg_replace('/\D/', '', substr($row['phone'], -10))) ?>" target="_blank" rel="noopener"><?= e($row['phone']) ?></a></td>
                                        <?php else: ?>
                                            <td><?= e($row[$col] ?? '—') ?></td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </main>

<?php endif; ?>

</body>
</html>
