<?php
// class.php — Class detail: info, reviews, roster (trainer), admin edit

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/data.php';
require_once __DIR__ . '/../../includes/components.php';

$classId = positive_int_filter($_GET['id'] ?? 0);
$class   = $classId > 0 ? get_class_with_trainer($classId) : null;

if (!$class) {
    flash_set('error', 'Class not found.');
    redirect('/pages/classes/list.php');
}

$currentUser = current_user();
$isLoggedIn  = is_logged_in();
$isMember    = $isLoggedIn && $currentUser['role'] === 'member';
$isTrainer   = $isLoggedIn && $currentUser['role'] === 'trainer';
$isAdmin     = $isLoggedIn && $currentUser['role'] === 'admin';
$isOwnClass  = $isTrainer && (int)($class['trainer_id'] ?? 0) === (int)$currentUser['id'];
$isEditMode  = $isAdmin && isset($_GET['edit']);

// ─── Enrollment state (member) ───────────────────────────────
$myEnrollment = null;
$canReview    = false;
$myReview     = null;
$memberHasPlan = false;

if ($isMember) {
    $memberHasPlan  = ($currentUser['plan'] ?? 'none') !== 'none';
    $allEnrollments = get_member_enrollment_details((int)$currentUser['id']);
    $myEnrollment   = $allEnrollments[$classId] ?? null;
    $isEnrolled = ($myEnrollment['status'] ?? '') === 'enrolled';
    $myReview   = get_member_class_review((int)$currentUser['id'], $classId);
    $canReview  = $isEnrolled || $myReview !== null;
}

// ─── Capacity ───────────────────────────────────────────────
$enrollInfo = get_class_enrollment_info($classId);
$enrolled   = (int)$enrollInfo['enrolled'];
$capacity   = (int)$enrollInfo['capacity'];
$isFull     = $enrolled >= $capacity;

// ─── Reviews ────────────────────────────────────────────────
$reviews       = get_class_reviews($classId);
$ratingSummary = get_class_rating_summary($classId);

// ─── Roster (trainer of this class or admin) ─────────────────
$roster   = [];
$waitlist = [];
if ($isOwnClass || $isAdmin) {
    $roster   = get_class_roster($classId, 'enrolled');
    $waitlist = get_class_roster($classId, 'waitlist');
}

$from = safe_back_url(trim($_GET['from'] ?? ''), '/pages/classes/list.php');

$dayLabels  = day_labels();
$trainers   = $isEditMode ? get_trainers() : [];
$pageTitle  = ($isEditMode ? 'Edit ' : '') . e($class['name']) . ' | LTW Gym';
$activePage = 'classes';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container">
  <a href="<?= attr($from) ?>" class="btn btn-outline btn-sm btn-back">← Back</a>

  <header class="page-header">
    <div>
      <span class="badge"><?= e(category_label($class['category'])) ?></span>
      <span class="badge"><?= e(category_label($class['level'])) ?></span>
      <?php if ($ratingSummary['review_count'] > 0): ?>
        <span class="class-rating-inline">
          <?= render_star_rating($ratingSummary['avg_rating']) ?>
          <span class="rating-value"><?= number_format($ratingSummary['avg_rating'], 1) ?></span>
          <span class="text-muted">(<?= $ratingSummary['review_count'] ?> <?= $ratingSummary['review_count'] === 1 ? 'review' : 'reviews' ?>)</span>
        </span>
      <?php endif; ?>
    </div>
    <h1><?= e($class['name']) ?><br/><span><?= $isEditMode ? 'Edit Class' : 'Class Details' ?></span></h1>
    <?php if ($isAdmin && !$isEditMode): ?>
      <div class="page-header-actions">
        <a href="/pages/classes/detail.php?id=<?= $classId ?>&edit=1&from=<?= rawurlencode($from) ?>" class="btn btn-outline">Edit Class</a>
      </div>
    <?php elseif ($isEditMode): ?>
      <div class="page-header-actions">
        <a href="/pages/classes/detail.php?id=<?= $classId ?>&from=<?= rawurlencode($from) ?>" class="btn btn-outline">Cancel</a>
      </div>
    <?php endif; ?>
  </header>

  <?php if ($isEditMode): ?>
  <!-- ─── Edit Mode ──────────────────────────────────────────── -->
  <div class="form-card mt-l">
    <form method="POST" action="/actions/classes/edit.php">
      <?= csrf_field() ?>
      <input type="hidden" name="class_id" value="<?= $classId ?>">

      <div class="form-group">
        <label for="name">Class Name</label>
        <input type="text" id="name" name="name" value="<?= e($class['name']) ?>" required>
      </div>

      <div class="form-group">
        <label for="description">Description</label>
        <textarea id="description" name="description" rows="3" required><?= e($class['description'] ?? '') ?></textarea>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="category">Category</label>
          <select id="category" name="category">
            <option value="mobility"   <?= $class['category'] === 'mobility'   ? 'selected' : '' ?>>Mobility</option>
            <option value="strength"   <?= $class['category'] === 'strength'   ? 'selected' : '' ?>>Strength</option>
            <option value="cardio"     <?= $class['category'] === 'cardio'     ? 'selected' : '' ?>>Cardio</option>
            <option value="functional" <?= $class['category'] === 'functional' ? 'selected' : '' ?>>Functional</option>
          </select>
        </div>
        <div class="form-group">
          <label for="level">Level</label>
          <select id="level" name="level">
            <option value="beginner"     <?= $class['level'] === 'beginner'     ? 'selected' : '' ?>>Beginner</option>
            <option value="intermediate" <?= $class['level'] === 'intermediate' ? 'selected' : '' ?>>Intermediate</option>
            <option value="advanced"     <?= $class['level'] === 'advanced'     ? 'selected' : '' ?>>Advanced</option>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="trainer_id">Trainer</label>
          <select id="trainer_id" name="trainer_id" required>
            <option value="">— Select a trainer —</option>
            <?php foreach ($trainers as $t): ?>
              <option value="<?= (int)$t['id'] ?>"
                      <?= (int)($class['trainer_id'] ?? 0) === (int)$t['id'] ? 'selected' : '' ?>>
                <?= e($t['full_name']) ?>
              </option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group">
          <label for="day_of_week">Day</label>
          <select id="day_of_week" name="day_of_week">
            <?php foreach ($dayLabels as $val => $label): ?>
              <option value="<?= $val ?>" <?= $class['day_of_week'] === $val ? 'selected' : '' ?>><?= $label ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="start_time">Start Time</label>
          <input type="time" id="start_time" name="start_time" value="<?= e($class['start_time']) ?>" required>
        </div>
        <div class="form-group">
          <label for="duration_min">Duration (minutes)</label>
          <input type="number" id="duration_min" name="duration_min"
                 value="<?= (int)$class['duration_min'] ?>" min="1" required>
        </div>
      </div>

      <div class="form-row">
        <div class="form-group">
          <label for="capacity">Capacity</label>
          <input type="number" id="capacity" name="capacity"
                 value="<?= (int)$class['capacity'] ?>" min="1" required>
        </div>
        <div class="form-group form-checkbox justify-end">
          <label>
            <input type="checkbox" name="is_active" value="1"
                   <?= ($class['is_active'] ?? 1) ? 'checked' : '' ?>>
            Active class
          </label>
        </div>
      </div>

      <div class="form-actions">
        <button type="submit" class="btn btn-primary">Save Changes</button>
        <a href="/pages/classes/detail.php?id=<?= $classId ?>&from=<?= rawurlencode($from) ?>" class="btn btn-outline">Cancel</a>
      </div>
    </form>
  </div>

  <?php else: ?>
  <div class="sidebar-layout mt-l">

    <!-- ─── Left: class info + enrollment action ─────────────── -->
    <div>
      <article class="card">
        <header class="card-header">
          <h2 class="card-title">About This Class</h2>
        </header>
        <p class="card-body"><?= nl2br(e($class['description'] ?? 'No description available.')) ?></p>

        <hr class="divider">
        <dl class="class-meta class-meta--bare">
          <?php if ($class['trainer_name']): ?>
          <div class="meta-item">
            <dt class="sr-only">Trainer</dt>
            <dd>Trainer: <strong><a class="trainer-link" href="/pages/users/public.php?id=<?= (int)$class['trainer_user_id'] ?>&from=<?= rawurlencode('/pages/classes/detail.php?id=' . $classId) ?>"><?= e($class['trainer_name']) ?></a></strong></dd>
          </div>
          <?php endif; ?>
          <div class="meta-item">
            <dt class="sr-only">Level</dt>
            <dd>Level: <strong><?= e(category_label($class['level'])) ?></strong></dd>
          </div>
          <div class="meta-item">
            <dt class="sr-only">Schedule</dt>
            <dd><?= e($dayLabels[$class['day_of_week']] ?? $class['day_of_week']) ?> at <strong><?= e(format_class_time($class['start_time'])) ?></strong></dd>
          </div>
          <div class="meta-item">
            <dt class="sr-only">Duration</dt>
            <dd>Duration: <strong><?= (int)$class['duration_min'] ?> min</strong></dd>
          </div>
          <div class="meta-item" data-meta="spots">
            <dt class="sr-only">Spots</dt>
            <dd>
              <?php
                $spotsLeft = $capacity - $enrolled;
                if ($isFull):
              ?>
                Spots: <strong class="text-danger"><?= $enrolled ?> / <?= $capacity ?></strong> &mdash; Full
              <?php elseif ($spotsLeft <= 3): ?>
                Spots: <strong class="text-primary"><?= $enrolled ?> / <?= $capacity ?></strong> &mdash; Almost full
              <?php else: ?>
                Spots: <strong><?= $enrolled ?> / <?= $capacity ?></strong>
              <?php endif; ?>
            </dd>
          </div>
        </dl>

        <div id="detail-enroll-area">
        <?php if ($isMember && $myEnrollment): ?>
          <div class="btn-row mt-m">
            <span class="status-badge <?= e(enrollment_status_class($myEnrollment['status'])) ?>">
              <?= e(enrollment_status_label($myEnrollment['status'])) ?>
            </span>
            <?php if ($myEnrollment['status'] === 'waitlist' && isset($myEnrollment['waitlist_position'])): ?>
              <span class="text-muted text-sm">Position #<?= (int)$myEnrollment['waitlist_position'] ?></span>
            <?php endif; ?>
            <?= cancel_action_html($classId, '/pages/classes/detail.php?id=' . $classId) ?>
          </div>
        <?php elseif ($isMember && $memberHasPlan): ?>
          <div class="mt-m">
            <?= enroll_action_html($classId, $isFull, '/pages/classes/detail.php?id=' . $classId) ?>
          </div>
        <?php elseif ($isMember): ?>
          <div class="mt-m">
            <a href="/pages/payment/" class="btn btn-outline btn-sm">Get a Plan to Book</a>
          </div>
        <?php elseif (!$isLoggedIn): ?>
          <div class="mt-m">
            <a href="/pages/auth/login.php" class="btn btn-outline btn-sm">Log in to Book</a>
          </div>
        <?php endif; ?>
        </div>
      </article>
    </div>

    <!-- ─── Right: reviews + review form ────────────────────── -->
    <div>
      <section id="reviews" aria-labelledby="reviews-heading">
        <article class="card">
          <header class="card-header">
            <h2 id="reviews-heading" class="card-title">
              Reviews
              <?php if ($ratingSummary['review_count'] > 0): ?>
                <span class="text-muted text-sm">
                  — <?= number_format($ratingSummary['avg_rating'], 1) ?> avg
                </span>
              <?php endif; ?>
            </h2>
            <?php if ($canReview && !$myReview): ?>
              <button type="button" class="btn btn-outline btn-sm" id="write-review-btn"
                      onclick="document.getElementById('review-form').hidden=false;this.hidden=true;document.getElementById('review-form').scrollIntoView({behavior:'smooth'})">
                Write a Review
              </button>
            <?php endif; ?>
          </header>

          <?php if (empty($reviews)): ?>
            <p class="card-body text-muted">No reviews yet. Be the first to share your experience!</p>
          <?php else: ?>
            <ul class="review-list" role="list">
              <?php foreach ($reviews as $review): ?>
                <li class="review-item">
                  <div class="review-header">
                    <div class="profile-photo profile-photo--sm" aria-hidden="true">
                      <?php if ($review['profile_picture']): ?>
                        <img src="<?= attr($review['profile_picture']) ?>" alt="">
                      <?php else: ?>
                        <span class="profile-photo-placeholder"><?= e(strtoupper(substr($review['full_name'], 0, 1))) ?></span>
                      <?php endif; ?>
                    </div>
                    <div>
                      <strong><?= e($review['full_name']) ?></strong>
                      <span class="text-muted"> · <?= e(date('d M Y', strtotime($review['created_at']))) ?></span>
                    </div>
                    <?= render_star_rating((float)$review['rating']) ?>
                    <?php if ($isMember && (int)$review['member_id'] === (int)$currentUser['id']): ?>
                      <div class="review-actions">
                        <?php if ($canReview): ?>
                        <button type="button" class="btn btn-outline btn-sm" id="edit-review-btn"
                                onclick="document.getElementById('review-form').hidden=false;this.hidden=true;document.getElementById('review-form').scrollIntoView({behavior:'smooth'})">
                          Edit
                        </button>
                        <?php endif; ?>
                        <form action="/actions/reviews/delete.php" method="POST" class="inline-form review-delete-form"
                              data-confirm="Remove your review? This cannot be undone.">
                          <?= csrf_field() ?>
                          <input type="hidden" name="class_id" value="<?= $classId ?>">
                          <input type="hidden" name="redirect_to" value="/pages/classes/detail.php?id=<?= $classId ?>#reviews">
                          <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                        </form>
                      </div>
                    <?php elseif ($isAdmin): ?>
                      <div class="review-actions">
                        <form action="/actions/reviews/delete.php" method="POST" class="inline-form review-delete-form"
                              data-confirm="Remove this review?">
                          <?= csrf_field() ?>
                          <input type="hidden" name="class_id" value="<?= $classId ?>">
                          <input type="hidden" name="member_id" value="<?= (int)$review['member_id'] ?>">
                          <input type="hidden" name="redirect_to" value="/pages/classes/detail.php?id=<?= $classId ?>#reviews">
                          <button type="submit" class="btn btn-sm btn-danger">Remove</button>
                        </form>
                      </div>
                    <?php endif; ?>
                  </div>
                  <?php if (!empty($review['comment'])): ?>
                    <p class="review-comment"><?= nl2br(e($review['comment'])) ?></p>
                  <?php endif; ?>
                </li>
              <?php endforeach; ?>
            </ul>
          <?php endif; ?>
        </article>
      </section>

      <?php if ($canReview): ?>
      <section id="review-form" class="mt-m" aria-labelledby="review-form-heading" hidden>
        <article class="card">
          <header class="card-header">
            <h2 id="review-form-heading" class="card-title">
              <?= $myReview ? 'Edit Your Review' : 'Write a Review' ?>
            </h2>
            <button type="button" class="btn btn-outline btn-sm" id="cancel-review-btn"
                    onclick="document.getElementById('review-form').hidden=true;
                             var wb=document.getElementById('write-review-btn');if(wb)wb.hidden=false;
                             var eb=document.getElementById('edit-review-btn');if(eb)eb.hidden=false;">
              Cancel
            </button>
          </header>
          <form action="/actions/reviews/add.php" method="POST" class="form mt-s">
            <?= csrf_field() ?>
            <input type="hidden" name="class_id" value="<?= $classId ?>">
            <input type="hidden" name="redirect_to" value="/pages/classes/detail.php?id=<?= $classId ?>#reviews">

            <div class="input-group">
              <span class="label">Your Rating</span>
              <div class="star-rating-input">
                <?php
                  $currentRating = $myReview ? (float)$myReview['rating'] : 0;
                  foreach ([5,4.5,4,3.5,3,2.5,2,1.5,1,0.5] as $val):
                    $id      = 'star' . str_replace('.', '_', (string)$val);
                    $isHalf  = fmod($val, 1) !== 0.0;
                    $checked = $currentRating == $val ? 'checked' : '';
                ?>
                  <input type="radio" id="<?= $id ?>" name="rating" value="<?= $val ?>" <?= $checked ?> <?= $val == 5 ? 'required' : '' ?> class="sr-only">
                  <label for="<?= $id ?>" title="<?= $val ?> star<?= $val != 1 ? 's' : '' ?>" class="<?= $isHalf ? 'half' : 'full' ?>">
                    <?php if (!$isHalf): ?><span class="inner">★</span><?php else: ?>★<?php endif; ?>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>

            <div class="input-group">
              <label for="review-comment" class="label">Comment <span class="text-muted">(optional)</span></label>
              <textarea name="comment" id="review-comment" class="input textarea" rows="4"
                placeholder="Share your experience..."><?= e($myReview['comment'] ?? '') ?></textarea>
            </div>

            <button type="submit" class="btn btn-primary mt-s">
              <?= $myReview ? 'Update Review' : 'Submit Review' ?>
            </button>
          </form>
        </article>
      </section>
      <?php endif; ?>
    </div>

  </div>

  <?php if ($isOwnClass || $isAdmin): ?>
  <!-- ─── Roster (trainer/admin only) ─────────────────────── -->
  <section class="mt-xl" aria-labelledby="roster-heading">
    <header class="section-header">
      <h2 id="roster-heading">
        Enrolled Members
        <span class="text-muted text-sm"><?= count($roster) ?> / <?= $capacity ?></span>
      </h2>
    </header>

    <?php if (empty($roster)): ?>
      <p class="text-muted">No members enrolled yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="data-table">
          <thead>
            <tr>
              <th scope="col" class="roster-photo-cell"><span class="sr-only">Photo</span></th>
              <th scope="col">Member</th>
              <th scope="col">Username</th>
              <th scope="col">Enrolled</th>
              <th scope="col"><span class="sr-only">Actions</span></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($roster as $member): ?>
              <tr>
                <td class="roster-photo-cell">
                  <div class="profile-photo profile-photo--sm" aria-hidden="true">
                    <?php if ($member['profile_picture']): ?>
                      <img src="<?= attr($member['profile_picture']) ?>" alt="">
                    <?php else: ?>
                      <span class="profile-photo-placeholder"><?= e(strtoupper(substr($member['full_name'], 0, 1))) ?></span>
                    <?php endif; ?>
                  </div>
                </td>
                <th scope="row" class="roster-name-cell">
                  <a href="/pages/users/public.php?id=<?= (int)$member['id'] ?>&from=<?= rawurlencode('/pages/classes/detail.php?id=' . $classId) ?>" class="trainer-link"><?= e($member['full_name']) ?></a>
                </th>
                <td class="roster-muted">@<?= e($member['username']) ?></td>
                <td class="roster-muted"><?= e(date('d M Y', strtotime($member['enrolled_at']))) ?></td>
                <?php if ($isAdmin): ?>
                <td>
                  <form action="/actions/enrollments/remove.php" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <input type="hidden" name="class_id" value="<?= $classId ?>">
                    <input type="hidden" name="member_id" value="<?= (int)$member['id'] ?>">
                    <input type="hidden" name="redirect_to" value="/pages/classes/detail.php?id=<?= $classId ?>#roster-heading">
                    <button type="submit" class="btn btn-sm btn-danger"
                            onclick="return confirm(<?= json_encode('Remove ' . $member['full_name'] . ' from this class?') ?>)">
                      Remove
                    </button>
                  </form>
                </td>
                <?php else: ?>
                <td></td>
                <?php endif; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>

    <?php if (!empty($waitlist)): ?>
    <h2 class="mt-l" id="waitlist-heading">Waitlist</h2>
    <div class="table-wrap">
      <table class="data-table">
        <thead>
          <tr>
            <th scope="col" class="roster-position-cell">#</th>
            <th scope="col" class="roster-photo-cell"><span class="sr-only">Photo</span></th>
            <th scope="col">Member</th>
            <th scope="col">Username</th>
            <th scope="col">Joined</th>
            <th scope="col"><span class="sr-only">Actions</span></th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($waitlist as $i => $member): ?>
            <tr>
              <td class="roster-position-cell"><?= $i + 1 ?></td>
              <td class="roster-photo-cell">
                <div class="profile-photo profile-photo--sm" aria-hidden="true">
                  <?php if ($member['profile_picture']): ?>
                    <img src="<?= attr($member['profile_picture']) ?>" alt="">
                  <?php else: ?>
                    <span class="profile-photo-placeholder"><?= e(strtoupper(substr($member['full_name'], 0, 1))) ?></span>
                  <?php endif; ?>
                </div>
              </td>
              <th scope="row" class="roster-name-cell">
                <a href="/pages/users/public.php?id=<?= (int)$member['id'] ?>&from=<?= rawurlencode('/pages/classes/detail.php?id=' . $classId) ?>"><?= e($member['full_name']) ?></a>
              </th>
              <td class="roster-muted">@<?= e($member['username']) ?></td>
              <td class="roster-muted"><?= e(date('d M Y', strtotime($member['enrolled_at']))) ?></td>
              <?php if ($isAdmin): ?>
              <td>
                <form action="/actions/enrollments/remove.php" method="POST" class="inline-form">
                  <?= csrf_field() ?>
                  <input type="hidden" name="class_id" value="<?= $classId ?>">
                  <input type="hidden" name="member_id" value="<?= (int)$member['id'] ?>">
                  <input type="hidden" name="redirect_to" value="/pages/classes/detail.php?id=<?= $classId ?>#roster-heading">
                  <button type="submit" class="btn btn-sm btn-danger"
                          onclick="return confirm(<?= json_encode('Remove ' . $member['full_name'] . ' from the waitlist?') ?>)">
                    Remove
                  </button>
                </form>
              </td>
              <?php else: ?>
              <td></td>
              <?php endif; ?>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>
  </section>
  <?php endif; ?>

  <?php endif; // end else (view mode) ?>

</main>

<script src="/js/class-detail.js"></script>
<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
