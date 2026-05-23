<?php
// roster.php — Class member roster (trainer only)

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/data.php';

require_role('trainer', '/dashboard.php');

$classId  = (int)($_GET['class_id'] ?? 0);
$trainerId = (int)current_user()['id'];

if ($classId <= 0) {
    redirect('/dashboard.php');
}

$class = get_class_for_trainer($classId, $trainerId);
if (!$class) {
    flash_set('error', 'Class not found or access denied.');
    redirect('/dashboard.php');
}

$enrolled  = get_class_roster($classId, 'enrolled');
$waitlist  = get_class_roster($classId, 'waitlist');

$from      = ($_GET['from'] ?? '') === 'classes' ? 'classes' : 'dashboard';
$backUrl   = $from === 'classes' ? '/classes.php' : '/dashboard.php';
$backLabel = $from === 'classes' ? '← Classes' : '← Your Classes';

$pageTitle  = e($class['name']) . ' Roster | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/includes/header.php';
?>

<main class="container">
  <a class="btn btn-outline btn-sm btn-back" href="<?= attr($backUrl) ?>"><?= e($backLabel) ?></a>
  <header class="page-header">
    <span class="badge"><?= e(ucfirst($class['category'])) ?></span>
    <h1><?= e($class['name']) ?><br /><span>Roster</span></h1>
    <p class="page-subtitle">
      <?= e(day_label($class['day_of_week'])) ?> &mdash;
      <time datetime="<?= attr($class['start_time']) ?>"><?= e(format_class_time($class['start_time'])) ?></time>
      &mdash; <?= (int)$class['duration_min'] ?> min
    </p>
  </header>

  <!-- Enrolled -->
  <section aria-labelledby="enrolled-heading">
    <h2 id="enrolled-heading">
      Enrolled
      <span class="page-subtitle"><?= count($enrolled) ?> / <?= (int)$class['capacity'] ?></span>
    </h2>

    <?php if (empty($enrolled)): ?>
      <p class="text-muted">No members enrolled yet.</p>
    <?php else: ?>
      <div class="table-wrap">
        <table class="roster-table">
          <thead>
            <tr>
              <th scope="col" class="roster-photo-cell"><span class="sr-only">Photo</span></th>
              <th scope="col">Member</th>
              <th scope="col">Username</th>
              <th scope="col">Enrolled</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($enrolled as $member): ?>
              <?php $initial = e(strtoupper(substr($member['username'], 0, 1))); ?>
              <tr>
                <td class="roster-photo-cell">
                  <div class="profile-photo profile-photo--sm" aria-hidden="true">
                    <?php if ($member['profile_picture']): ?>
                      <img src="<?= attr($member['profile_picture']) ?>" alt="" />
                    <?php else: ?>
                      <span class="profile-photo-placeholder"><?= $initial ?></span>
                    <?php endif; ?>
                  </div>
                </td>
                <th scope="row" class="roster-name-cell"><?= e($member['full_name']) ?></th>
                <td class="roster-muted">@<?= e($member['username']) ?></td>
                <td class="roster-muted"><?= e(date('d M Y', strtotime($member['enrolled_at']))) ?></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    <?php endif; ?>
  </section>

  <!-- Waitlist -->
  <?php if (!empty($waitlist)): ?>
  <section aria-labelledby="waitlist-heading">
    <h2 id="waitlist-heading">
      Waitlist
    </h2>
    <div class="table-wrap">
      <table class="roster-table">
        <thead>
          <tr>
            <th scope="col" class="roster-position-cell">#</th>
            <th scope="col" class="roster-photo-cell"><span class="sr-only">Photo</span></th>
            <th scope="col">Member</th>
            <th scope="col">Username</th>
            <th scope="col">Enrolled</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($waitlist as $i => $member): ?>
            <?php $initial = e(strtoupper(substr($member['full_name'], 0, 1))); ?>
            <tr>
              <td class="roster-position-cell"><?= $i + 1 ?></td>
              <td class="roster-photo-cell">
                <div class="profile-photo profile-photo--sm" aria-hidden="true">
                  <?php if ($member['profile_picture']): ?>
                    <img src="<?= attr($member['profile_picture']) ?>" alt="" />
                  <?php else: ?>
                    <span class="profile-photo-placeholder"><?= $initial ?></span>
                  <?php endif; ?>
                </div>
              </td>
              <th scope="row" class="roster-name-cell"><?= e($member['full_name']) ?></th>
              <td class="roster-muted">@<?= e($member['username']) ?></td>
              <td class="roster-muted"><?= e(date('d M Y', strtotime($member['enrolled_at']))) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </section>
  <?php endif; ?>

</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
