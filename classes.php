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

// ─── Trainers for dropdown ────────────────────────────────────
$trainers = get_trainers();

// ─── Classes query ────────────────────────────────────────────
$classes = get_active_classes([
    'type'       => $filterType,
    'trainer_id' => $filterTrainerId,
    'day'        => $filterDay,
    'level'      => $filterLevel,
]);

// ─── Enrollment counts (all classes) ─────────────────────────
$enrollCounts = get_enrollment_counts();

// ─── Current user's enrollments (members only) ───────────────
// Map: class_id => 'enrolled' | 'waitlist'
$myEnrollments = [];
$currentUser   = current_user();
$isMember      = $currentUser && $currentUser['role'] === 'member';
$isTrainer     = $currentUser && $currentUser['role'] === 'trainer';

if ($isMember) {
    $myEnrollments = get_member_enrollments((int)$currentUser['id']);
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
        <p class="empty-state">
          No classes match your filters. <a href="/classes.php">Clear filters</a>
        </p>
      <?php endif; ?>

      <ul class="grid" role="list">
        <?php foreach ($classes as $class):
          $classId   = (int)$class['id'];
          $enrolled  = $enrollCounts[$classId] ?? 0;
          $spotsLeft = (int)$class['capacity'] - $enrolled;
          $isFull    = $spotsLeft <= 0;
          // Determine what this user can do with this class
          $myStatus      = $myEnrollments[$classId] ?? null;  // null | 'enrolled' | 'waitlist'
          $isOwnClass    = $isTrainer && (int)$class['trainer_id'] === (int)$currentUser['id'];

          $statusLabel = null;
          $statusClass = '';
          $actionHtml = '';
          $cardStatus = '';

          if (!is_logged_in()) {
              $actionHtml = '<a href="/auth/login.php" class="btn btn-outline btn-sm">Book</a>';
          } elseif ($isOwnClass) {
              $statusLabel = 'Your Class';
              $statusClass = 'status-available';
          } elseif ($isMember && $myStatus !== null) {
              $statusLabel = enrollment_status_label($myStatus);
              $statusClass = enrollment_status_class($myStatus);
              $cardStatus = $myStatus;
          } elseif ($isMember) {
              $buttonLabel = $isFull ? 'Join Waitlist' : 'Book';
              $buttonClass = $isFull ? 'btn btn-outline btn-waitlist btn-sm' : 'btn btn-outline btn-sm';
              $cardStatus = $isFull ? 'waitlist-available' : '';
              $actionHtml = '<form action="/actions/enroll.php" method="POST" class="inline-form">'
                  . csrf_field()
                  . '<input type="hidden" name="class_id" value="' . $classId . '">'
                  . '<button type="submit" class="' . $buttonClass . '">' . $buttonLabel . '</button>'
                  . '</form>';
          }

          $meta = array_merge(
              default_class_meta($class),
              [class_availability_meta($spotsLeft, $isFull)]
          );
        ?>
        <li>
          <?php render_class_card($class, [
              'status_label' => $statusLabel,
              'status_class' => $statusClass,
              'meta' => $meta,
              'show_description' => true,
              'action_html' => $actionHtml,
              'enrollment_status' => $cardStatus,
          ]); ?>
        </li>
        <?php endforeach; ?>
      </ul>
    </section>
  </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
