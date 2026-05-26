<?php

 
declare(strict_types=1);
 
require_once __DIR__ . '/../../../includes/lib/session.php';
require_once __DIR__ . '/../../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../../includes/data.php';
 
require_role('admin', '/pages/dashboard/');
 
$equipment = admin_get_all_equipment();
 
$pageTitle  = 'Manage Equipment | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../../../includes/layout/header.php';
?>
 
<main class="container">
  <a href="/pages/dashboard/admin.php" class="btn btn-outline btn-sm btn-back">← Back</a>
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1>Manage <br/><span>Equipment</span></h1>
    <div class="page-header-actions">
      <a href="/pages/admin/equipment/create.php" class="btn btn-primary btn-sm">+ New Equipment</a>
    </div>
  </header>
 
  <div class="filter-bar">
    <input type="search" id="equip-search" placeholder="Search name or code…">
    <select id="equip-category">
      <option value="">All categories</option>
      <option value="cardio">Cardio</option>
      <option value="strength">Strength</option>
      <option value="functional">Functional</option>
      <option value="recovery">Recovery</option>
    </select>
    <select id="equip-status">
      <option value="">All statuses</option>
      <option value="available">Available</option>
      <option value="in-use">In use</option>
      <option value="maintenance">Maintenance</option>
    </select>
  </div>

  <div class="table-wrap mt-m">
    <table class="data-table" id="equipment-table">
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
        <tr data-search="<?= e(strtolower($item['name'] . ' ' . $item['equipment_code'] . ' ' . ($item['zone'] ?? ''))) ?>"
            data-category="<?= e($item['category']) ?>"
            data-status="<?= e($item['status']) ?>">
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
          <td>
            <div class="actions-cell">
              <a href="/pages/admin/equipment/create.php?id=<?= (int)$item['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
              <form method="post" action="/actions/equipment/delete.php">
                <?= csrf_field() ?>
                <input type="hidden" name="equipment_id" value="<?= (int)$item['id'] ?>">
                <button type="submit" class="btn btn-sm btn-danger"
                        onclick='return confirm(<?= json_encode('Delete "' . $item['name'] . '"? This cannot be undone.') ?>)'>
                  Delete
                </button>
              </form>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr id="equipment-table-empty" class="table-empty-state hidden">
          <td colspan="6">No equipment matches your filters.</td>
        </tr>
      </tbody>
    </table>
  </div>
</main>

<script src="/js/table-filter.js"></script>
<script>
initTableFilter({
    tableId:  'equipment-table',
    searchId: 'equip-search',
    filters:  [
        { id: 'equip-category', attr: 'category' },
        { id: 'equip-status',   attr: 'status'   }
    ]
});
</script>

<?php require __DIR__ . '/../../../includes/layout/footer.php'; ?>