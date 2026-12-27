<?php
// pages/admin/dashboard.php — only a logged-in admin can open this page
require_once __DIR__ . '/../../includes/auth.php';
require_role('admin'); // authorisation: check the role on EVERY private page

$user = current_user();
$pageTitle = 'Admin dashboard';
require __DIR__ . '/../../includes/header.php';

$today = date('Y-m-d');
$todayTotal = 0;
$todayVisits = 0;
$todayNoShows = 0;

$db = $pdo ?? (function_exists('db') ? db() : ($GLOBALS['pdo'] ?? null));

if (!($db instanceof PDO)) {
    foreach (['db.php', 'database.php', 'config.php'] as $dbFile) {
        $fullPath = __DIR__ . '/../../includes/' . $dbFile;
        if (is_file($fullPath)) {
            require_once $fullPath;
            $db = $pdo ?? (function_exists('db') ? db() : ($GLOBALS['pdo'] ?? null));
            if ($db instanceof PDO) {
                break;
            }
        }
    }
}

if ($db instanceof PDO) {
    try {
        $stmt = $db->prepare("
            SELECT
                COUNT(*) AS total_appts,
                SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) AS visits,
                SUM(CASE WHEN status = 'no_show' THEN 1 ELSE 0 END) AS no_shows
            FROM appointments
            WHERE appointment_date = ?
        ");
        $stmt->execute([$today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($row) {
            $todayTotal = (int) ($row['total_appts'] ?? 0);
            $todayVisits = (int) ($row['visits'] ?? 0);
            $todayNoShows = (int) ($row['no_shows'] ?? 0);
        }
    } catch (Throwable $e) {
        error_log('Dashboard today stats error: ' . $e->getMessage());
    }
}
?>

<section class="welcome">
    <div>
        <p class="eyebrow">Admin dashboard</p>
        <h1>Welcome, <?= e($user['name']) ?></h1>
        <p>You are logged in as <b>admin</b>. Manage the clinic below.</p>
    </div>
    <span class="chip"><i class="icon ic-calendar"></i> <?= date('l, j F Y') ?></span>
</section>

<div class="section section-head"><h2>Manage the clinic</h2></div>
<div class="tiles">
    <a class="tile" href="<?= BASE_URL ?>/pages/admin/departments/index.php">
        <span class="icon-box"><i class="icon ic-building"></i></span>
        <b>Departments</b>
        <span>Add and edit clinic sections</span>
        <em>Open</em>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/doctors/index.php">
        <span class="icon-box"><i class="icon ic-users"></i></span>
        <b>Doctors</b>
        <span>Add, edit and deactivate doctors</span>
        <em>Open</em>
    </a>

    <a class="tile" href="<?= BASE_URL ?>/pages/admin/schedules/index.php">
        <span class="icon-box"><i class="icon ic-clock"></i></span>
        <b>Schedules</b>
        <span>Working days and hours</span>
        <em>Your task</em>
    </a>

    <div class="tile">
        <span class="icon-box"><i class="icon ic-chart"></i></span>
        <b>Today in numbers</b>
        <span><?= $todayTotal ?> appts · <?= $todayVisits ?> visits · <?= $todayNoShows ?> no-shows</span>
        <em>Your task</em>
    </div>
</div>

<?php require __DIR__ . '/../../includes/footer.php'; ?>