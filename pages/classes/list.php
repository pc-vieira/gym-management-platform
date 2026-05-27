<?php
// classes.php — Browse & filter fitness classes

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';
require_once __DIR__ . '/../../includes/components.php';

if (!is_logged_in()) {
    flash_set('error', 'Please log in to access gym classes.');
    redirect('/pages/auth/login.php');
} elseif (current_role() === 'member' && (current_user()['plan'] ?? 'none') === 'none') {
    flash_set('error', 'Please choose a membership plan to access gym classes.');
    redirect('/pages/payment/');
}

$pageTitle       = 'Classes | LTW Gym';
$pageDescription = 'Browse and filter available fitness classes by type, trainer, day, time, and experience level.';
$activePage      = 'classes';

// ─── Filters ──────────────────────────────────────────────────
$validTypes  = ['mobility', 'strength', 'cardio', 'functional'];
$validDays   = ['mon','tue','wed','thu','fri','sat','sun'];
$validLevels = ['beginner','intermediate','advanced'];
$validEnrollmentStatuses = ['enrolled', 'waitlist'];
$validTimes      = ['morning', 'afternoon', 'evening'];

$filterType      = valid_filter($_GET['type'] ?? '', $validTypes);
$filterDay       = valid_filter($_GET['day'] ?? '', $validDays);
$filterLevel     = valid_filter($_GET['level'] ?? '', $validLevels);
$filterTime      = valid_filter($_GET['time'] ?? '', $validTimes);
$filterTrainerId = positive_int_filter($_GET['trainer'] ?? 0);

// ─── Current user ────────────────────────────────────────────
$currentUser   = current_user();
$isMember      = $currentUser && $currentUser['role'] === 'member';
$memberHasPlan = $isMember && ($currentUser['plan'] ?? 'none') !== 'none';
$isTrainer     = $currentUser && $currentUser['role'] === 'trainer';
$isAdmin       = $currentUser && $currentUser['role'] === 'admin';
$filterEnrollment = $isMember
    ? valid_filter($_GET['enrollment'] ?? '', $validEnrollmentStatuses)
    : '';
$filterMyClasses = $isTrainer && !empty($_GET['my_classes']);
if ($filterMyClasses) {
    $filterTrainerId = (int)$currentUser['id'];
}

// ─── Trainers for dropdown ────────────────────────────────────
$trainers = get_trainers();

// ─── Classes query ────────────────────────────────────────────
$classes = get_active_classes([
    'type'       => $filterType,
    'trainer_id' => $filterTrainerId,
    'day'        => $filterDay,
    'level'      => $filterLevel,
    'time'       => $filterTime,
]);

// ─── Enrollment counts (all classes) ─────────────────────────
$enrollCounts = get_enrollment_counts();

// ─── Per-user state ───────────────────────────────────────────
$myEnrollments = [];
if ($isMember) {
    $myEnrollments = get_member_enrollment_details((int)$currentUser['id']);
}

// ─── Pre-fetch ratings and member reviews (avoids N+1 queries) ─
$classIds        = array_column($classes, 'id');
$ratingSummaries = get_rating_summaries($classIds);
$myReviews       = $isMember ? get_member_reviews_for_classes((int)$currentUser['id'], $classIds) : [];

if ($isMember && $filterEnrollment !== '') {
    $classes = array_filter($classes, function (array $class) use ($myEnrollments, $filterEnrollment): bool {
        $classId = (int)$class['id'];
        return ($myEnrollments[$classId]['status'] ?? null) === $filterEnrollment;
    });
}

$dayLabels = day_labels();

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Class Schedule</span>
    <h1>Find your<br /><span>Next Session</span></h1>
  </header>

  <div class="sidebar-layout">

    <!-- ─── Filters sidebar ──────────────────────────────────── -->
    <aside class="card sidebar-sticky" aria-label="Class filters">
      <form id="class-filter-form" action="/pages/classes/list.php" method="GET" class="filters-form">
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
            <label for="filter-time" class="label">Time of Day</label>
            <select id="filter-time" name="time" class="input">
              <option value="">Any Time</option>
              <option value="morning"   <?= $filterTime === 'morning'   ? 'selected' : '' ?>>Morning (before 12pm)</option>
              <option value="afternoon" <?= $filterTime === 'afternoon' ? 'selected' : '' ?>>Afternoon (12pm – 5pm)</option>
              <option value="evening"   <?= $filterTime === 'evening'   ? 'selected' : '' ?>>Evening (after 5pm)</option>
            </select>
          </div>

          <div class="input-group">
            <span class="label" id="level-label">Experience Level</span>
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
            <div class="input-group">
              <span class="label" id="enrollment-label">Enrollment</span>
              <div class="radio-group" role="group" aria-labelledby="enrollment-label">
                <label>
                  <input type="radio" name="enrollment" value=""
                    <?= $filterEnrollment === '' ? 'checked' : '' ?> />
                  Any Enrollment
                </label>
                <label>
                  <input type="radio" name="enrollment" value="enrolled"
                    <?= $filterEnrollment === 'enrolled' ? 'checked' : '' ?> />
                  Enrolled
                </label>
                <label>
                  <input type="radio" name="enrollment" value="waitlist"
                    <?= $filterEnrollment === 'waitlist' ? 'checked' : '' ?> />
                  Waitlisted
                </label>
              </div>
            </div>
          <?php endif; ?>

          <?php if ($isTrainer): ?>
            <div class="input-group">
              <label class="checkbox-label">
                <input type="checkbox" name="my_classes" value="1"
                  <?= $filterMyClasses ? 'checked' : '' ?> />
                My Classes only
              </label>
            </div>
          <?php endif; ?>

          <button type="submit" class="btn btn-primary btn-full btn-sm mt-s">
            Apply Filters
          </button>

          <a
            href="/pages/classes/list.php"
            id="class-clear-filters"
            class="btn btn-outline btn-full btn-sm mt-s<?= ($filterType || $filterTrainerId || $filterDay || $filterLevel || $filterTime || $filterEnrollment || $filterMyClasses) ? '' : ' hidden' ?>"
          >
            Clear Filters
          </a>
        </fieldset>
      </form>
    </aside>

    <!-- ─── Classes grid ─────────────────────────────────────── -->
    <section aria-labelledby="classes-heading">
      <h2 id="classes-heading" class="sr-only">Available Classes</h2>

      <div id="classes-region">
        <?php if (empty($classes)): ?>
          <p class="empty-state">
            No classes match your filters. <a href="/pages/classes/list.php">Clear filters</a>
          </p>
        <?php else: ?>
          <ul class="grid" role="list">
            <?php foreach ($classes as $class):
              $classId  = (int)$class['id'];
              $enrolled = $enrollCounts[$classId] ?? 0;
              $isFull   = $enrolled >= (int)$class['capacity'];
              $myEnrollment = $myEnrollments[$classId] ?? null;
              $myStatus = $myEnrollment['status'] ?? null;
              $isOwnClass = $isTrainer && (int)$class['trainer_id'] === (int)$currentUser['id'];

              $statusLabel = null;
              $statusClass = '';
              $actionHtml  = '';
              $cardStatus  = '';

              $viewDetails = '<a href="/pages/classes/detail.php?id=' . $classId . '&from=/pages/classes/list.php" class="btn btn-outline btn-sm">View Details</a>';

              if (!is_logged_in()) {
                  $actionHtml = '<a href="/pages/auth/login.php" class="btn btn-outline btn-sm">Book</a>';
              } elseif ($isOwnClass) {
                  $statusLabel = 'Your Class';
                  $statusClass = 'status-available';
                  $actionHtml  = $viewDetails;
              } elseif ($isMember && $myStatus !== null) {
                  $statusLabel = enrollment_status_label($myStatus);
                  $statusClass = enrollment_status_class($myStatus);
                  $cardStatus  = $myStatus;
                  $actionHtml  = $viewDetails . cancel_action_html($classId);
              } elseif ($isMember && $memberHasPlan) {
                  $cardStatus = $isFull ? 'waitlist-available' : '';
                  $actionHtml = $viewDetails . enroll_action_html($classId, $isFull);
              } elseif ($isMember) {
                  $actionHtml = $viewDetails . '<a href="/pages/payment/" class="btn btn-outline btn-sm">Get a Plan</a>';
              } elseif ($isAdmin || $isTrainer) {
                  $actionHtml = $viewDetails;
              }

              $meta = array_merge(
                  default_class_meta($class, '/pages/classes/list.php'),
                  [class_availability_meta($enrolled, (int)$class['capacity'])]
              );

              if ($myStatus === 'waitlist') {
                  $meta[] = waitlist_position_meta((int)($myEnrollment['waitlist_position'] ?? 1));
              }
            ?>
            <li>
              <?php render_class_card($class, [
                  'status_label'      => $statusLabel,
                  'status_class'      => $statusClass,
                  'meta'              => $meta,
                  'show_description'  => true,
                  'action_html'       => $actionHtml,
                  'enrollment_status' => $cardStatus,
                  'rating_summary'    => $ratingSummaries[$classId] ?? null,
                  'member_review'     => $myReviews[$classId] ?? null,
                  'from'              => '/pages/classes/list.php',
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
<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>

