<?php
// classes.php — Browse & filter fitness classes

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/components.php';

$pageTitle       = 'Classes | LTW Gym';
$pageDescription = 'Browse and filter available fitness classes by type, trainer, day, and experience level.';
$activePage      = 'classes';

// ─── Filters ──────────────────────────────────────────────────
$validTypes  = ['mobility', 'strength', 'cardio', 'functional'];
$validDays   = ['mon','tue','wed','thu','fri','sat','sun'];
$validLevels = ['beginner','intermediate','advanced'];

$filterType      = valid_filter($_GET['type'] ?? '', $validTypes);
$filterDay       = valid_filter($_GET['day'] ?? '', $validDays);
$filterLevel     = valid_filter($_GET['level'] ?? '', $validLevels);
$filterTrainerId = positive_int_filter($_GET['trainer'] ?? 0);

// ─── Current user ────────────────────────────────────────────
$currentUser   = current_user();
$isMember      = $currentUser && $currentUser['role'] === 'member';
$memberHasPlan = $isMember && ($currentUser['plan'] ?? 'none') !== 'none';
$isTrainer     = $currentUser && $currentUser['role'] === 'trainer';

// ─── Trainers for dropdown ────────────────────────────────────
$trainers = get_trainers();

// ─── Classes query ────────────────────────────────────────────
$showMyClasses = $isTrainer && isset($_GET['my_classes']);

$classes = get_active_classes([
    'type'       => $filterType,
    'trainer_id' => $filterTrainerId,
    'day'        => $filterDay,
    'level'      => $filterLevel,
]);

// ─── Enrollment counts (all classes) ─────────────────────────
$enrollCounts = get_enrollment_counts();

// ─── Per-user filters ─────────────────────────────────────────
$myEnrollments = [];
if ($isMember) {
    $myEnrollments = get_member_enrollments((int)$currentUser['id']);
}

// Members: hide already-enrolled by default
$showEnrolled = $isMember && isset($_GET['show_enrolled']);
if ($isMember && !$showEnrolled) {
    $classes = array_filter($classes, fn(array $c) => ($myEnrollments[(int)$c['id']] ?? null) === null);
}

// Trainers: hide their own classes unless checkbox is on
if ($isTrainer && !$showMyClasses) {
    $classes = array_filter($classes, fn(array $c) => (int)$c['trainer_id'] !== (int)$currentUser['id']);
}

$dayLabels = day_labels();

require __DIR__ . '/includes/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Class Schedule</span>
    <h1>Find your<br /><span>Next Session</span></h1>
  </header>

  <div class="sidebar-layout">

    <!-- ─── Filters sidebar ──────────────────────────────────── -->
    <aside class="card sidebar-sticky" aria-label="Class filters">
      <form id="class-filter-form" action="/classes.php" method="GET" class="filters-form">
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

          <?php if ($isMember): ?>
            <div class="input-group mt-s">
              <div class="checkbox-group">
                <label>
                  <input type="checkbox" name="show_enrolled" value="1"
                    <?= $showEnrolled ? 'checked' : '' ?> />
                  Show enrolled &amp; waitlisted
                </label>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($isTrainer): ?>
            <div class="input-group mt-s">
              <div class="checkbox-group">
                <label>
                  <input type="checkbox" name="my_classes" value="1"
                    <?= $showMyClasses ? 'checked' : '' ?> />
                  Show my classes
                </label>
              </div>
            </div>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary btn-full btn-sm mt-s">
            Apply Filters
          </button>

          <?php if ($filterType || $filterTrainerId || $filterDay || $filterLevel || $showEnrolled || $showMyClasses): ?>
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

      <div id="classes-region">
        <?php if (empty($classes)): ?>
          <p class="empty-state">
            No classes match your filters. <a href="/classes.php">Clear filters</a>
          </p>
        <?php else: ?>
          <ul class="grid" role="list">
            <?php foreach ($classes as $class):
              $classId  = (int)$class['id'];
              $enrolled = $enrollCounts[$classId] ?? 0;
              $isFull   = $enrolled >= (int)$class['capacity'];
              $myStatus   = $myEnrollments[$classId] ?? null;
              $isOwnClass = $isTrainer && (int)$class['trainer_id'] === (int)$currentUser['id'];

              $statusLabel = null;
              $statusClass = '';
              $actionHtml  = '';
              $cardStatus  = '';

              if (!is_logged_in()) {
                  $actionHtml = '<a href="/auth/login.php" class="btn btn-outline btn-sm">Book</a>';
              } elseif ($isOwnClass) {
                  $statusLabel = 'Your Class';
                  $statusClass = 'status-available';
                  $actionHtml  = '<a href="/roster.php?class_id=' . $classId . '&from=classes" class="btn btn-outline btn-sm">View Roster</a>';
              } elseif ($isMember && $myStatus !== null) {
                  $statusLabel = enrollment_status_label($myStatus);
                  $statusClass = enrollment_status_class($myStatus);
                  $cardStatus  = $myStatus;
                  $actionHtml  = cancel_action_html($classId);
              } elseif ($isMember && $memberHasPlan) {
                  $actionHtml = enroll_action_html($classId, $isFull);
                  $cardStatus = $isFull ? 'waitlist-available' : '';
              } elseif ($isMember) {
                  $actionHtml = '<a href="/payment.php" class="btn btn-outline btn-sm">Get a Plan</a>';
              }

              $meta = array_merge(
                  default_class_meta($class),
                  [class_availability_meta($enrolled, (int)$class['capacity'])]
              );
            ?>
            <li>
              <?php render_class_card($class, [
                  'status_label'      => $statusLabel,
                  'status_class'      => $statusClass,
                  'meta'              => $meta,
                  'show_description'  => true,
                  'action_html'       => $actionHtml,
                  'enrollment_status' => $cardStatus,
              ]); ?>
            </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </div>
    </section>
  </div>
</main>

<script src="/js/classes.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
