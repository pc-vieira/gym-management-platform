<?php
// classes.php — Browse & filter fitness classes

declare(strict_types=1);

require_once __DIR__ . '/database/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';

$pageTitle       = 'Classes | LTW Gym';
$pageDescription = 'Browse and filter available fitness classes by type, trainer, day, and experience level.';
$activePage      = 'classes';

$db = getDB();

// ─── Filters ──────────────────────────────────────────────────
$filterType    = trim($_GET['type']    ?? '');
$filterDay     = trim($_GET['day']     ?? '');
$filterLevel   = trim($_GET['level']   ?? '');
$filterTrainer = trim($_GET['trainer'] ?? '');

$validTypes  = ['mobility', 'strength', 'cardio', 'functional'];
$validDays   = ['mon','tue','wed','thu','fri','sat','sun'];
$validLevels = ['beginner','intermediate','advanced'];

if (!in_array($filterType,  $validTypes,  true)) $filterType  = '';
if (!in_array($filterDay,   $validDays,   true)) $filterDay   = '';
if (!in_array($filterLevel, $validLevels, true)) $filterLevel = '';
$filterTrainerId = max(0, (int)$filterTrainer);

// ─── Trainers for dropdown ────────────────────────────────────
$trainers = $db->query(
    "SELECT id, full_name FROM Users WHERE role = 'trainer' AND is_active = 1 ORDER BY full_name"
)->fetchAll();

// ─── Classes query ────────────────────────────────────────────
$sql    = "SELECT c.*, u.full_name AS trainer_name
           FROM Classes c
           LEFT JOIN Users u ON c.trainer_id = u.id
           WHERE c.is_active = 1";
$params = [];

if ($filterType !== '') {
    $sql .= ' AND c.category = :type';
    $params[':type'] = $filterType;
}
if ($filterTrainerId > 0) {
    $sql .= ' AND c.trainer_id = :trainer';
    $params[':trainer'] = $filterTrainerId;
}
if ($filterDay !== '') {
    $sql .= ' AND c.day_of_week = :day';
    $params[':day'] = $filterDay;
}
if ($filterLevel !== '') {
    $sql .= ' AND c.level = :level';
    $params[':level'] = $filterLevel;
}
$sql .= ' ORDER BY c.day_of_week, c.start_time';

$stmt    = $db->prepare($sql);
$stmt->execute($params);
$classes = $stmt->fetchAll();

// ─── Enrollment counts (all classes) ─────────────────────────
$enrollCounts = [];
foreach ($db->query("SELECT class_id, COUNT(*) AS cnt FROM ClassEnrollments WHERE status = 'enrolled' GROUP BY class_id")->fetchAll() as $row) {
    $enrollCounts[$row['class_id']] = (int)$row['cnt'];
}

// ─── Current user's enrollments (members only) ───────────────
// Map: class_id => 'enrolled' | 'waitlist'
$myEnrollments = [];
$currentUser   = current_user();
$isMember      = $currentUser && $currentUser['role'] === 'member';
$isTrainer     = $currentUser && $currentUser['role'] === 'trainer';

if ($isMember) {
    $stmt = $db->prepare(
        "SELECT class_id, status FROM ClassEnrollments WHERE member_id = ?"
    );
    $stmt->execute([$currentUser['id']]);
    foreach ($stmt->fetchAll() as $row) {
        $myEnrollments[$row['class_id']] = $row['status'];
    }
}

// ─── Label helpers ────────────────────────────────────────────
$dayLabels = [
    'mon' => 'Monday',    'tue' => 'Tuesday', 'wed' => 'Wednesday',
    'thu' => 'Thursday',  'fri' => 'Friday',  'sat' => 'Saturday',
    'sun' => 'Sunday',
];

require __DIR__ . '/includes/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Class Schedule</span>
    <h1>Find your<br /><span>Next Session</span></h1>
  </header>

  <div class="sidebar-layout">

    <!-- ─── Filters sidebar ──────────────────────────────────── -->
    <aside class="filters-sidebar" aria-label="Class filters">
      <form action="/classes.php" method="GET" class="filters-form">
        <fieldset>
          <legend>Filter Classes</legend>

          <div class="input-group">
            <label for="filter-type" class="label">Category</label>
            <select id="filter-type" name="type" class="input">
              <option value="">All Categories</option>
              <option value="mobility"   <?= $filterType === 'mobility'   ? 'selected' : '' ?>>Mobility &amp; Yoga</option>
              <option value="strength"   <?= $filterType === 'strength'   ? 'selected' : '' ?>>Strength Training</option>
              <option value="cardio"     <?= $filterType === 'cardio'     ? 'selected' : '' ?>>High Intensity</option>
              <option value="functional" <?= $filterType === 'functional' ? 'selected' : '' ?>>Functional</option>
            </select>
          </div>

          <div class="input-group">
            <label for="filter-trainer" class="label">Trainer</label>
            <select id="filter-trainer" name="trainer" class="input">
              <option value="">All Trainers</option>
              <?php foreach ($trainers as $t): ?>
                <option value="<?= attr($t['id']) ?>"
                  <?= $filterTrainerId === (int)$t['id'] ? 'selected' : '' ?>>
                  <?= e($t['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="input-group">
            <label for="filter-day" class="label">Day of the Week</label>
            <select id="filter-day" name="day" class="input">
              <option value="">Any Day</option>
              <?php foreach ($dayLabels as $val => $label): ?>
                <option value="<?= $val ?>" <?= $filterDay === $val ? 'selected' : '' ?>>
                  <?= $label ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="input-group">
            <p class="label" id="level-label">Experience Level</p>
            <div class="radio-group" role="group" aria-labelledby="level-label">
              <label>
                <input type="radio" name="level" value=""
                  <?= $filterLevel === '' ? 'checked' : '' ?> />
                All Levels
              </label>
              <label>
                <input type="radio" name="level" value="beginner"
                  <?= $filterLevel === 'beginner' ? 'checked' : '' ?> />
                Beginner
              </label>
              <label>
                <input type="radio" name="level" value="intermediate"
                  <?= $filterLevel === 'intermediate' ? 'checked' : '' ?> />
                Intermediate
              </label>
              <label>
                <input type="radio" name="level" value="advanced"
                  <?= $filterLevel === 'advanced' ? 'checked' : '' ?> />
                Advanced
              </label>
            </div>
          </div>

          <button type="submit" class="btn btn-primary btn-full btn-sm mt-s">
            Apply Filters
          </button>

          <?php if ($filterType || $filterTrainerId || $filterDay || $filterLevel): ?>
            <a href="/classes.php" class="btn btn-outline btn-full btn-sm mt-s">
              Clear Filters
            </a>
          <?php endif; ?>
        </fieldset>
      </form>
    </aside>

    <!-- ─── Classes grid ─────────────────────────────────────── -->
    <section aria-labelledby="classes-heading">
      <h2 id="classes-heading" class="sr-only">Available Classes</h2>

      <?php if (empty($classes)): ?>
        <p style="padding: var(--space-l) 0; color: var(--text-muted);">
          No classes match your filters. <a href="/classes.php">Clear filters</a>
        </p>
      <?php endif; ?>

      <ul class="grid" role="list">
        <?php foreach ($classes as $class):
          $classId   = (int)$class['id'];
          $enrolled  = $enrollCounts[$classId] ?? 0;
          $spotsLeft = (int)$class['capacity'] - $enrolled;
          $isFull    = $spotsLeft <= 0;
          $time12    = date('g:i A', strtotime($class['start_time']));

          // Determine what this user can do with this class
          $myStatus      = $myEnrollments[$classId] ?? null;  // null | 'enrolled' | 'waitlist'
          $isOwnClass    = $isTrainer && (int)$class['trainer_id'] === (int)$currentUser['id'];
        ?>
        <li>
          <article class="card">
            <div class="card-header">
              <span class="badge"><?= e(ucfirst($class['category'])) ?></span>
            </div>
            <h3><?= e($class['name']) ?></h3>
            <dl class="class-meta">
              <div class="meta-item">
                <dt class="sr-only">Trainer</dt>
                <dd>Trainer: <strong><?= e($class['trainer_name'] ?? 'TBA') ?></strong></dd>
              </div>
              <div class="meta-item">
                <dt class="sr-only">Level</dt>
                <dd>Level: <strong><?= e(ucfirst($class['level'])) ?></strong></dd>
              </div>
              <div class="meta-item">
                <dt class="sr-only">Availability</dt>
                <dd>
                  Spots:
                  <strong <?= $spotsLeft <= 3 && !$isFull ? 'style="color:var(--primary)"' : '' ?>>
                    <?= $isFull ? 'Full' : $spotsLeft . ' left' ?>
                  </strong>
                </dd>
              </div>
            </dl>
            <p class="class-desc"><?= e($class['description'] ?? '') ?></p>
            <footer class="card-footer">
              <div class="schedule-info">
                <span class="day-label"><?= e($dayLabels[$class['day_of_week']] ?? $class['day_of_week']) ?></span>
                <time datetime="<?= attr($class['start_time']) ?>"><?= e($time12) ?></time>
              </div>

              <?php if (!is_logged_in()): ?>
                <!-- Guest: prompt to login -->
                <a href="/auth/login.php" class="btn btn-outline btn-sm">Book</a>

              <?php elseif ($isOwnClass): ?>
                <!-- Trainer viewing their own class -->
                <span class="status-badge status-available">Your Class</span>

              <?php elseif (!$isMember): ?>
                <!-- Trainer (other class) or Admin: no action -->

              <?php elseif ($myStatus === 'enrolled'): ?>
                <!-- Member already enrolled -->
                <span class="status-badge status-available">Enrolled</span>

              <?php elseif ($myStatus === 'waitlist'): ?>
                <!-- Member on waitlist -->
                <span class="status-badge status-in-use">Waitlisted</span>

              <?php else: ?>
                <!-- Member, not yet enrolled -->
                <form action="/actions/enroll.php" method="POST" style="margin: 0;">
                  <?= csrf_field() ?>
                  <input type="hidden" name="class_id" value="<?= $classId ?>">
                  <button type="submit" class="btn btn-outline btn-sm">
                    <?= $isFull ? 'Waitlist' : 'Book' ?>
                  </button>
                </form>
              <?php endif; ?>

            </footer>
          </article>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
