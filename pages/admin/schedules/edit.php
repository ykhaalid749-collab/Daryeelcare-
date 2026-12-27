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

$id = (int) ($_GET['id'] ?? $_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: index.php');
    exit;
}

// Soo qaado jadwalka la rabo in la beddelo
$stmt = $pdo->prepare("SELECT * FROM doctor_schedules WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$schedule = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$schedule) {
    header('Location: index.php');
    exit;
}

// Soo qaado dhakhaatiirta
$doctors = $pdo->query("
    SELECT d.id, u.full_name, d.specialization
    FROM doctors d
    INNER JOIN users u ON u.id = d.user_id
    ORDER BY u.full_name ASC
")->fetchAll(PDO::FETCH_ASSOC);

$error = '';
$doctor_id    = (int) ($_POST['doctor_id'] ?? $schedule['doctor_id']);
$day_of_week  = (int) ($_POST['day_of_week'] ?? $schedule['day_of_week']);
$start_time   = trim((string) ($_POST['start_time'] ?? substr((string) $schedule['start_time'], 0, 5)));
$end_time     = trim((string) ($_POST['end_time'] ?? substr((string) $schedule['end_time'], 0, 5)));
$slot_minutes = (int) ($_POST['slot_minutes'] ?? $schedule['slot_minutes']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrfValid = true;
    if (function_exists('verify_csrf')) {
        $csrfValid = verify_csrf($_POST['csrf_token'] ?? '');
    } elseif (function_exists('csrf_verify')) {
        $csrfValid = csrf_verify($_POST['csrf_token'] ?? '');
    }

    if (!$csrfValid) {
        $error = 'Invalid CSRF token.';
    } elseif ($doctor_id <= 0) {
        $error = 'Fadlan dooro dhakhtar.';
    } elseif (!isset($days[$day_of_week])) {
        $error = 'Maalinta aad dooratay ma saxna (1–7).';
    } elseif ($start_time === '' || $end_time === '' || $start_time >= $end_time) {
        $error = 'Start time waa inuu ka horreeyaa End time.';
    } elseif ($slot_minutes < 5 || $slot_minutes > 180) {
        $error = 'Slot minutes waa inuu u dhexeeyaa 5 iyo 180.';
    } else {
        $update = $pdo->prepare("
            UPDATE doctor_schedules
            SET doctor_id = ?, day_of_week = ?, start_time = ?, end_time = ?, slot_minutes = ?
            WHERE id = ?
        ");
        $update->execute([$doctor_id, $day_of_week, $start_time, $end_time, $slot_minutes, $id]);

        header('Location: index.php');
        exit;
    }
}

$pageTitle = 'Edit schedule';
require_once __DIR__ . '/../../../includes/header.php';
?>
<div class="page-head">
    <h1>Edit schedule</h1>
    <a class="btn" href="index.php">Back to list</a>
</div>

<?php if ($error !== ''): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<div class="card">
    <form method="POST">
        <?php if (function_exists('csrf_field')): ?>
            <?= csrf_field() ?>
        <?php endif; ?>
        <input type="hidden" name="id" value="<?= (int) $id ?>">

        <div class="form-group">
            <label for="doctor_id">Doctor</label>
            <select name="doctor_id" id="doctor_id" required>
                <?php foreach ($doctors as $doc): ?>
                    <option value="<?= (int) $doc['id'] ?>" <?= $doctor_id === (int) $doc['id'] ? 'selected' : '' ?>>
                        <?= htmlspecialchars($doc['full_name']) ?>
                        <?php if (!empty($doc['specialization'])): ?>
                            (<?= htmlspecialchars($doc['specialization']) ?>)
                        <?php endif; ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="day_of_week">Day</label>
            <select name="day_of_week" id="day_of_week" required>
                <?php foreach ($days as $num => $label): ?>
                    <option value="<?= $num ?>" <?= $day_of_week === $num ? 'selected' : '' ?>>
                        <?= $num ?> - <?= htmlspecialchars($label) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="start_time">Start time</label>
            <input type="time" name="start_time" id="start_time" value="<?= htmlspecialchars($start_time) ?>" required>
        </div>

        <div class="form-group">
            <label for="end_time">End time</label>
            <input type="time" name="end_time" id="end_time" value="<?= htmlspecialchars($end_time) ?>" required>
        </div>

        <div class="form-group">
            <label for="slot_minutes">Slot length (minutes)</label>
            <input type="number" name="slot_minutes" id="slot_minutes" value="<?= (int) $slot_minutes ?>" min="5" max="180" required>
        </div>

        <button type="submit" class="btn">Update schedule</button>
        <a href="index.php">Cancel</a>
    </form>
</div>
<?php require_once __DIR__ . '/../../../includes/footer.php'; ?>