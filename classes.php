<?php
// classes.php — Browse & filter fitness classes

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/data.php';
require_once __DIR__ . '/includes/components.php';

if (!is_logged_in()) {
    flash_set('error', 'Please log in to access gym classes.');
    redirect('/auth/login.php');
} elseif (current_role() === 'member' && (current_user()['plan'] ?? 'none') === 'none') {
    flash_set('error', 'Please choose a membership plan to access gym classes.');
    redirect('/payment.php');
}

$pageTitle       = 'Classes | LTW Gym';
$pageDescription = 'Browse and filter available fitness classes by type, trainer, day, and experience level.';
$activePage      = 'classes';

// ─── Filters ──────────────────────────────────────────────────
$validTypes  = ['mobility', 'strength', 'cardio', 'functional'];
$validDays   = ['mon','tue','wed','thu','fri','sat','sun'];
$validLevels = ['beginner','intermediate','advanced'];
$validEnrollmentStatuses = ['enrolled', 'waitlist'];

$filterType      = valid_filter($_GET['type'] ?? '', $validTypes);
$filterDay       = valid_filter($_GET['day'] ?? '', $validDays);
$filterLevel     = valid_filter($_GET['level'] ?? '', $validLevels);
$filterTrainerId = positive_int_filter($_GET['trainer'] ?? 0);

// ─── Current user ────────────────────────────────────────────
$currentUser   = current_user();
$isMember      = $currentUser && $currentUser['role'] === 'member';
$memberHasPlan = $isMember && ($currentUser['plan'] ?? 'none') !== 'none';
$isTrainer     = $currentUser && $currentUser['role'] === 'trainer';
$filterEnrollment = $isMember
    ? valid_filter($_GET['enrollment'] ?? '', $validEnrollmentStatuses)
    : '';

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

// ─── Per-user state ───────────────────────────────────────────
$myEnrollments = [];
if ($isMember) {
    $myEnrollments = get_member_enrollment_details((int)$currentUser['id']);
}

if ($isMember && $filterEnrollment !== '') {
    $classes = array_filter($classes, function (array $class) use ($myEnrollments, $filterEnrollment): bool {
        $classId = (int)$class['id'];
        return ($myEnrollments[$classId]['status'] ?? null) === $filterEnrollment;
    });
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

          <button type="submit" class="btn btn-primary btn-full btn-sm mt-s">
            Apply Filters
          </button>

          <a
            href="/classes.php"
            id="class-clear-filters"
            class="btn btn-outline btn-full btn-sm mt-s<?= ($filterType || $filterTrainerId || $filterDay || $filterLevel || $filterEnrollment) ? '' : ' hidden' ?>"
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
            No classes match your filters. <a href="/classes.php">Clear filters</a>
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
              ]); ?>
            </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
  <!-- ─── Modals ────────────────────────────────────────────────── -->
  <!-- View Reviews Modal -->
  <div id="reviews-view-modal" class="modal-overlay hidden" aria-hidden="true" role="dialog">
    <div class="modal-card">
      <header class="modal-header">
        <h3 id="modal-reviews-title" class="card-title">Class Reviews</h3>
        <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
      </header>
      <div class="modal-body">
        <div id="reviews-list-container">
          <!-- Reviews list will be injected here by JS -->
        </div>
      </div>
    </div>
  </div>

  <!-- Add Review Modal -->
  <div id="add-review-modal" class="modal-overlay hidden" aria-hidden="true" role="dialog">
    <div class="modal-card">
      <header class="modal-header">
        <h3 id="modal-write-title" class="card-title">Write a Review</h3>
        <button type="button" class="modal-close-btn" aria-label="Close modal">&times;</button>
      </header>
      <div class="modal-body">
        <form id="add-review-form" action="/actions/add_review.php" method="POST" class="form">
          <?= csrf_field() ?>
          <input type="hidden" name="class_id" id="review-class-id">
          <input type="hidden" name="redirect_to" value="/classes.php">
          
          <div class="input-group">
            <span class="label">Your Rating</span>
            <div class="star-rating-input">
              <!-- Star 5 -->
              <input type="radio" id="star5" name="rating" value="5" required class="sr-only">
              <label for="star5" title="5 stars" class="full"><span class="inner">★</span></label>
              <input type="radio" id="star4_5" name="rating" value="4.5" class="sr-only">
              <label for="star4_5" title="4.5 stars" class="half">★</label>
              
              <!-- Star 4 -->
              <input type="radio" id="star4" name="rating" value="4" class="sr-only">
              <label for="star4" title="4 stars" class="full"><span class="inner">★</span></label>
              <input type="radio" id="star3_5" name="rating" value="3.5" class="sr-only">
              <label for="star3_5" title="3.5 stars" class="half">★</label>
              
              <!-- Star 3 -->
              <input type="radio" id="star3" name="rating" value="3" class="sr-only">
              <label for="star3" title="3 stars" class="full"><span class="inner">★</span></label>
              <input type="radio" id="star2_5" name="rating" value="2.5" class="sr-only">
              <label for="star2_5" title="2.5 stars" class="half">★</label>
              
              <!-- Star 2 -->
              <input type="radio" id="star2" name="rating" value="2" class="sr-only">
              <label for="star2" title="2 stars" class="full"><span class="inner">★</span></label>
              <input type="radio" id="star1_5" name="rating" value="1.5" class="sr-only">
              <label for="star1_5" title="1.5 stars" class="half">★</label>
              
              <!-- Star 1 -->
              <input type="radio" id="star1" name="rating" value="1" class="sr-only">
              <label for="star1" title="1 star" class="full"><span class="inner">★</span></label>
              <input type="radio" id="star0_5" name="rating" value="0.5" class="sr-only">
              <label for="star0_5" title="0.5 star" class="half">★</label>
            </div>
          </div>

          <div class="input-group">
            <label for="review-comment" class="label">Comment (optional)</label>
            <textarea name="comment" id="review-comment" class="input textarea" rows="4" placeholder="Tell others about your experience in this class..."></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-full mt-s">Submit Review</button>
        </form>
      </div>
    </div>
  </div>

</main>

<script src="/js/classes.js"></script>
<?php require __DIR__ . '/includes/footer.php'; ?>

