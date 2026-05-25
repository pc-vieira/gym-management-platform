<?php

 
declare(strict_types=1);
 
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/data.php';
 
require_role('admin', '/dashboard.php');
 
$classes = admin_get_all_classes();
 
$dayLabels = [
    'mon' => 'Monday', 'tue' => 'Tuesday', 'wed' => 'Wednesday',
    'thu' => 'Thursday', 'fri' => 'Friday', 'sat' => 'Saturday', 'sun' => 'Sunday',
];
 
$pageTitle  = 'Manage Classes | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../includes/header.php';
?>
 
<main class="container">
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1>Manage <br/><span>Classes</span></h1>
    <div class="page-header-actions">
      <a href="/admin/class_form.php" class="btn btn-primary">+ New Class</a>
      <a href="/dashboard/admin.php" class="btn btn-outline">← Dashboard</a>
    </div>
  </header>
 
  <div class="table-wrapper mt-l">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Category</th>
          <th>Level</th>
          <th>Trainer</th>
          <th>Day / Time</th>
          <th>Spots</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($classes as $class): ?>
        <tr class="<?= $class['is_active'] ? '' : 'row-inactive' ?>">
          <td><?= e($class['name']) ?></td>
          <td><span class="badge"><?= e($class['category']) ?></span></td>
          <td><?= e($class['level']) ?></td>
          <td><?= $class['trainer_name'] ? e($class['trainer_name']) : '<em>Unassigned</em>' ?></td>
          <td><?= e($dayLabels[$class['day_of_week']] ?? $class['day_of_week']) ?> <?= e($class['start_time']) ?></td>
          <td><?= (int)$class['enrolled_count'] ?> / <?= (int)$class['capacity'] ?></td>
          <td>
            <?php if ($class['is_active']): ?>
              <span class="status-dot status-dot--available">Active</span>
            <?php else: ?>
              <span class="status-dot status-dot--maintenance">Inactive</span>
            <?php endif; ?>
          </td>
          <td class="actions-cell">
            <a href="/admin/class_form.php?id=<?= (int)$class['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
 
            <?php if ($class['is_active']): ?>
              <form method="post" action="/actions/admin_delete_class.php" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="class_id" value="<?= (int)$class['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"
                        onclick="return confirm('Remove class &quot;<?= e($class['name']) ?>&quot;?')">
                  Remove
                </button>
              </form>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
 
<?php require __DIR__ . '/../includes/footer.php'; ?>