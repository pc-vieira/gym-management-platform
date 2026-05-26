<?php
 
declare(strict_types=1);
 
require_once __DIR__ . '/../../../includes/lib/session.php';
require_once __DIR__ . '/../../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../../includes/data.php';
 
require_role('admin', '/pages/dashboard/');
 
$classes = admin_get_all_classes();
 
$dayLabels = [
    'mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed',
    'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun',
];
 
$pageTitle  = 'Manage Classes | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../../../includes/layout/header.php';
?>
 
<main class="container">
  <a href="/pages/dashboard/admin.php" class="btn btn-outline btn-sm btn-back">← Back</a>
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1>Manage <br/><span>Classes</span></h1>
    <div class="page-header-actions">
      <a href="/pages/admin/classes/create.php" class="btn btn-primary btn-sm">+ New Class</a>
    </div>
  </header>
 
  <div class="filter-bar">
    <input type="search" id="classes-search" placeholder="Search name or trainer…">
    <select id="classes-category">
      <option value="">All categories</option>
      <option value="cardio">Cardio</option>
      <option value="strength">Strength</option>
      <option value="mobility">Mobility</option>
      <option value="functional">Functional</option>
    </select>
    <select id="classes-level">
      <option value="">All levels</option>
      <option value="beginner">Beginner</option>
      <option value="intermediate">Intermediate</option>
      <option value="advanced">Advanced</option>
    </select>
    <select id="classes-status">
      <option value="">All statuses</option>
      <option value="1">Active</option>
      <option value="0">Inactive</option>
    </select>
  </div>

  <div class="table-wrap mt-m">
    <table class="data-table" id="classes-table">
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
        <tr class="<?= $class['is_active'] ? '' : 'row-inactive' ?>"
            data-search="<?= e(strtolower($class['name'] . ' ' . ($class['trainer_name'] ?? ''))) ?>"
            data-category="<?= e($class['category']) ?>"
            data-level="<?= e($class['level']) ?>"
            data-active="<?= $class['is_active'] ? '1' : '0' ?>">
          <td><?= e($class['name']) ?></td>
          <td><span class="badge"><?= e($class['category']) ?></span></td>
          <td><?= e($class['level']) ?></td>
          <td><?= $class['trainer_name'] ? e($class['trainer_name']) : '<em>Unassigned</em>' ?></td>
          <td><?= e($dayLabels[$class['day_of_week']] ?? $class['day_of_week']) ?> <?= e($class['start_time']) ?></td>
          <td><?= (int)$class['enrolled_count'] ?> / <?= (int)$class['capacity'] ?></td>
          <td>
            <?php if ($class['is_active']): ?>
              <span class="status-badge status-available">Active</span>
            <?php else: ?>
              <span class="status-badge status-maintenance">Inactive</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="actions-cell">
              <a href="/pages/classes/detail.php?id=<?= (int)$class['id'] ?>&from=/pages/admin/classes/manage.php" class="btn btn-sm btn-outline">View/Edit</a>

              <?php if ($class['is_active']): ?>
                <form method="post" action="/actions/classes/toggle.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="class_id" value="<?= (int)$class['id'] ?>">
                  <input type="hidden" name="active" value="0">
                  <button type="submit" class="btn btn-sm btn-warning"
                          onclick='return confirm(<?= json_encode('Deactivate "' . $class['name'] . '"? It will be hidden from the schedule.') ?>)'>
                    Deactivate
                  </button>
                </form>
              <?php else: ?>
                <form method="post" action="/actions/classes/toggle.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="class_id" value="<?= (int)$class['id'] ?>">
                  <input type="hidden" name="active" value="1">
                  <button type="submit" class="btn btn-sm btn-outline">Activate</button>
                </form>
              <?php endif; ?>

              <form method="post" action="/actions/classes/delete.php">
                <?= csrf_field() ?>
                <input type="hidden" name="class_id" value="<?= (int)$class['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"
                        onclick='return confirm(<?= json_encode('Permanently delete "' . $class['name'] . '"? This will remove all enrollments and cannot be undone.') ?>)'>
                  Delete
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr id="classes-table-empty" class="table-empty-state hidden">
          <td colspan="8">No classes match your filters.</td>
        </tr>
      </tbody>
    </table>
  </div>
</main>

<script src="/js/table-filter.js"></script>
<script>
initTableFilter({
    tableId:  'classes-table',
    searchId: 'classes-search',
    filters:  [
        { id: 'classes-category', attr: 'category' },
        { id: 'classes-level',    attr: 'level'    },
        { id: 'classes-status',   attr: 'active'   }
    ]
});
</script>

<?php require __DIR__ . '/../../../includes/layout/footer.php'; ?>