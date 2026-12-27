<?php
require_once __DIR__ . '/../../../includes/db.php';
require_once __DIR__ . '/../../../includes/auth.php';
require_role('admin');

$days = [
    1 => 'Monday',
    2 => 'Tuesday',
    3 => 'Wednesday',
    4 => 'Thursday',
    5 => 'Friday',
    6 => 'Saturday',
    7 => 'Sunday',
];

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'delete') {
    $csrfValid = true;
    if (function_exists('verify_csrf')) {
        $csrfValid = verify_csrf($_POST['csrf_token'] ?? '');
    } elseif (function_exists('csrf_verify')) {
        $csrfValid = csrf_verify($_POST['csrf_token'] ?? '');
    }

    if (!$csrfValid) {
        $error = 'Invalid CSRF token.';
    } else {
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM doctor_schedules WHERE id = ?');
            $stmt->execute([$id]);
            $success = 'Schedule deleted.';
        }
    }
}

$sql = "
    SELECT
        ds.id,
        ds.doctor_id,
        ds.day_of_week,
        ds.start_time,
        ds.end_time,
        ds.slot_minutes,
        u.full_name AS doctor_name
    FROM doctor_schedules ds
    INNER JOIN doctors d ON d.id = ds.doctor_id
    INNER JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name ASC, ds.day_of_week ASC, ds.start_time ASC
";
$schedules = $pdo->query($sql)->fetchAll(PDO::FETCH_ASSOC);

$pageTitle = 'Doctor schedules';
require_once __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Doctor schedules</h1>
    <a class="btn" href="create.php">+ Add schedule</a>
</div>

<?php if ($success !== ''): ?>
    <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
<?php endif; ?>
<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card">
    <table class="table">
        <thead>
            <tr>
                <th>Doctor</th>
                <th>Day</th>
                <th>Start</th>
                <th>End</th>
                <th>Slot</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($schedules)): ?>
                <tr>
                    <td colspan="6">No schedules yet. Click "Add schedule".</td>
                </tr>
            <?php else: ?>
                <?php foreach ($schedules as $row): ?>
                    <?php $dayNum = (int) $row['day_of_week']; ?>
                    <tr>
                        <td><?= htmlspecialchars($row['doctor_name']) ?></td>
                        <td><?= htmlspecialchars($days[$dayNum] ?? (string) $dayNum) ?></td>
                        <td><?= htmlspecialchars(substr((string) $row['start_time'], 0, 5)) ?></td>
                        <td><?= htmlspecialchars(substr((string) $row['end_time'], 0, 5)) ?></td>
                        <td><?= (int) $row['slot_minutes'] ?> min</td>
                        <td>
                            <a href="edit.php?id=<?= (int) $row['id'] ?>">Edit</a>
                            <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this schedule?');">
                                <?php if (function_exists('csrf_field')): ?>
                                    <?= csrf_field() ?>
                                <?php endif; ?>
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                <button type="submit">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>