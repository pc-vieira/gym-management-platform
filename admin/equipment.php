<?php

 
declare(strict_types=1);
 
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/data.php';
 
require_role('admin', '/dashboard.php');
 
$equipment = admin_get_all_equipment();
 
$pageTitle  = 'Manage Equipment | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../includes/header.php';
?>
 
<main class="container">
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1>Manage <br/><span>Equipment</span></h1>
    <div class="page-header-actions">
      <a href="/admin/equipment_form.php" class="btn btn-primary">+ New Equipment</a>
      <a href="/dashboard/admin.php" class="btn btn-outline">← Dashboard</a>
    </div>
  </header>
 
  <div class="table-wrapper mt-l">
    <table class="admin-table">
      <thead>
        <tr>
          <th>Code</th>
          <th>Name</th>
          <th>Category</th>
          <th>Zone</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($equipment as $item): ?>
        <tr>
          <td><code><?= e($item['equipment_code']) ?></code></td>
          <td><?= e($item['name']) ?></td>
          <td><span class="badge"><?= e($item['category']) ?></span></td>
          <td><?= e($item['zone'] ?? '—') ?></td>
          <td>
            <?php
              $statusClass = match($item['status']) {
                'available'   => 'status-dot--available',
                'in-use'      => 'status-dot--in-use',
                'maintenance' => 'status-dot--maintenance',
                default       => '',
              };
            ?>
            <span class="status-dot <?= $statusClass ?>">
              <?= e($item['status']) ?>
            </span>
          </td>
          <td class="actions-cell">
            <a href="/admin/equipment_form.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
 
            <form method="post" action="/actions/admin_delete_equipment.php" style="display:inline">
              <?= csrf_field() ?>
              <input type="hidden" name="equipment_id" value="<?= (int)$item['id'] ?>">
              <button type="submit" class="btn btn-sm btn-danger"
                      onclick="return confirm('Delete &quot;<?= e($item['name']) ?>&quot;? This cannot be undone.')">
                Delete
              </button>
            </form>
          </td>
        </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</main>
 
<?php require __DIR__ . '/../includes/footer.php'; ?>