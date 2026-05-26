<?php
declare(strict_types=1);

require_once __DIR__ . '/../../../includes/lib/session.php';
require_once __DIR__ . '/../../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../../includes/data.php';

require_role('admin', '/pages/dashboard/');

$editId = positive_int_filter($_GET['id'] ?? 0);

// Editing is now handled on the class detail page
if ($editId > 0) {
    header('Location: /pages/classes/detail.php?id=' . $editId . '&edit=1');
    exit;
}

$isEdit = false;
$class  = null;

$trainers = get_trainers();

$errors = [];
$values = [
    'name'         => $class['name']         ?? '',
    'description'  => $class['description']  ?? '',
    'category'     => $class['category']     ?? 'cardio',
    'level'        => $class['level']        ?? 'beginner',
    'trainer_id'   => $class['trainer_id']   ?? '',
    'day_of_week'  => $class['day_of_week']  ?? 'mon',
    'start_time'   => $class['start_time']   ?? '',
    'duration_min' => $class['duration_min'] ?? 60,
    'capacity'     => $class['capacity']     ?? 20,
    'is_active'    => $class['is_active']    ?? 1,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $values['name']         = trim($_POST['name'] ?? '');
    $values['description']  = trim($_POST['description'] ?? '');
    $values['category']     = valid_filter($_POST['category'] ?? '', ['mobility', 'strength', 'cardio', 'functional']);
    $values['level']        = valid_filter($_POST['level'] ?? '', ['beginner', 'intermediate', 'advanced']);
    $values['trainer_id']   = trim($_POST['trainer_id'] ?? '');
    $values['day_of_week']  = valid_filter($_POST['day_of_week'] ?? '', ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']);
    $values['start_time']   = trim($_POST['start_time'] ?? '');
    $values['duration_min'] = max(1, (int)($_POST['duration_min'] ?? 0));
    $values['capacity']     = max(1, (int)($_POST['capacity'] ?? 0));
    $values['is_active']    = isset($_POST['is_active']) ? 1 : 0;

    if ($values['name'] === '')          $errors[] = 'Name is required.';
    if ($values['description'] === '')   $errors[] = 'Description is required.';
    if ($values['category'] === '')      $errors[] = 'Invalid category.';
    if ($values['level'] === '')         $errors[] = 'Invalid level.';
    if ($values['trainer_id'] === '')    $errors[] = 'Trainer is required.';
    if ($values['day_of_week'] === '')   $errors[] = 'Day is required.';
    if ($values['start_time'] === '')    $errors[] = 'Start time is required.';
    elseif (!\DateTime::createFromFormat('H:i', $values['start_time'])) $errors[] = 'Invalid start time format.';

    $trainerId = $values['trainer_id'] !== '' ? (int)$values['trainer_id'] : null;

    if (empty($errors) && $trainerId !== null) {
        $dayLabels = ['mon'=>'Monday','tue'=>'Tuesday','wed'=>'Wednesday','thu'=>'Thursday','fri'=>'Friday','sat'=>'Saturday','sun'=>'Sunday'];
        $conflict  = trainer_schedule_conflict(
            $trainerId,
            $values['day_of_week'],
            $values['start_time'],
            $values['duration_min'],
            $isEdit ? $editId : 0
        );
        if ($conflict) {
            $endTime = date('H:i', strtotime($conflict['start_time']) + $conflict['duration_min'] * 60);
            $errors[] = 'Schedule conflict: this trainer already has "' . $conflict['name'] . '" on '
                . ($dayLabels[$conflict['day_of_week']] ?? $conflict['day_of_week'])
                . ' from ' . $conflict['start_time'] . ' to ' . $endTime . '.';
        }
    }

    if (empty($errors)) {
        if ($isEdit) {
            admin_update_class(
                $editId,
                $values['name'], $values['description'], $values['category'],
                $values['level'], $trainerId, $values['day_of_week'],
                $values['start_time'], $values['duration_min'], $values['capacity'],
                $values['is_active']
            );
            flash_set('success', 'Class updated successfully.');
        } else {
            admin_create_class(
                $values['name'], $values['description'], $values['category'],
                $values['level'], $trainerId, $values['day_of_week'],
                $values['start_time'], $values['duration_min'], $values['capacity']
            );
            flash_set('success', 'Class created successfully.');
        }
        header('Location: /pages/admin/classes/manage.php');
        exit;
    }
}

$pageTitle  = ($isEdit ? 'Edit Class' : 'New Class') . ' | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../../../includes/layout/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1><?= $isEdit ? 'Edit' : 'New' ?> <br/><span>Class</span></h1>
    <div class="page-header-actions">
      <a href="/pages/admin/classes/manage.php" class="btn btn-outline">← Back</a>
    </div>
  </header>

  <?php if (!empty($errors)): ?>
    <div class="flash flash--error mt-m">
      <?php foreach ($errors as $err): ?>
        <p><?= e($err) ?></p>
      <?php endforeach; ?>
    </div>
  <?php endif; ?>

  <div class="form-card mt-l">
    <form method="post" action="">
      <?= csrf_field() ?>

      <div class="form-group">
        <label for="name">Class Name</label>
        <input type="text" id="name" name="name" value="<?= e($values['name']) ?>" required>
      </div>

      <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" required><?= e($values['description']) ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="mobility"   <?= $values['category'] === 'mobility'   ? 'selected' : '' ?>>Mobility</option>
            <option value="strength"   <?= $values['category'] === 'strength'   ? 'selected' : '' ?>>Strength</option>
            <option value="cardio"     <?= $values['category'] === 'cardio'     ? 'selected' : '' ?>>Cardio</option>
            <option value="functional" <?= $values['category'] === 'functional' ? 'selected' : '' ?>>Functional</option>
          </select>
        </div>
        <div class="form-group">
          <label for="level">Level</label>
          <select id="level" name="level">
            <option value="beginner"     <?= $values['level'] === 'beginner'     ? 'selected' : '' ?>>Beginner</option>
            <option value="intermediate" <?= $values['level'] === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
            <option value="advanced"     <?= $values['level'] === 'advanced'     ? 'selected' : '' ?>>Advanced</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="trainer_id">Trainer</label>
          <select id="trainer_id" name="trainer_id" required>
            <option value="">— Select a trainer —</option>
            <?php foreach ($trainers as $trainer): ?>
              <option value="<?= (int)$trainer['id'] ?>"
                      <?= (string)($values['trainer_id'] ?? '') === (string)$trainer['id'] ? 'selected' : '' ?>>
                <?= e($trainer['full_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="day_of_week">Day</label>
          <select id="day_of_week" name="day_of_week">
            <?php foreach (['mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday', 'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday'] as $val => $label): ?>
              <option value="<?= $val ?>" <?= $values['day_of_week'] === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="start_time">Start Time</label>
          <input type="time" id="start_time" name="start_time"
                 value="<?= e($values['start_time']) ?>" required>
        </div>
        <div class="form-group">
          <label for="duration_min">Duration (minutes)</label>
          <input type="number" id="duration_min" name="duration_min"
                 value="<?= (int)$values['duration_min'] ?>" min="1" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="capacity">Capacity</label>
          <input type="number" id="capacity" name="capacity"
                 value="<?= (int)$values['capacity'] ?>" min="1" required>
        </div>
        <?php if ($isEdit): ?>
        <div class="form-group form-checkbox justify-end">
          <label>
            <input type="checkbox" name="is_active" value="1"
                   <?= $values['is_active'] ? 'checked' : '' ?>>
            Active class
          </label>
        </div>
        <?php endif; ?>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">
          <?= $isEdit ? 'Save Changes' : 'Create Class' ?>
        </button>
        <a href="/pages/admin/classes/manage.php" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>
</main>

<?php require __DIR__ . '/../../../includes/layout/footer.php'; ?>