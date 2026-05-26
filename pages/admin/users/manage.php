<?php
 
declare(strict_types=1);
 
require_once __DIR__ . '/../../../includes/lib/session.php';
require_once __DIR__ . '/../../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../../includes/data.php';
 
require_role('admin', '/pages/dashboard/');
 
$users = admin_get_all_users();
 
$pageTitle  = 'Manage Users | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../../../includes/layout/header.php';
?>
 
<main class="container">
  <a href="/pages/dashboard/admin.php" class="btn btn-outline btn-sm btn-back">← Back</a>
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1>Manage <br/><span>Users</span></h1>
    <div class="page-header-actions">
      <a href="/pages/admin/users/create.php" class="btn btn-primary btn-sm">+ New User</a>
    </div>
  </header>
 
  <div class="filter-bar">
    <input type="search" id="users-search" placeholder="Search name, username or email…">
    <select id="users-role">
      <option value="">All roles</option>
      <option value="member">Member</option>
      <option value="trainer">Trainer</option>
      <option value="admin">Admin</option>
    </select>
    <select id="users-status">
      <option value="">All statuses</option>
      <option value="1">Active</option>
      <option value="0">Inactive</option>
    </select>
  </div>

  <div class="table-wrap mt-m">
    <table class="data-table" id="users-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Username</th>
          <th>Email</th>
          <th>Role</th>
          <th>Plan</th>
          <th>Status</th>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $currentUserId = (int)(current_user()['id'] ?? 0);
        foreach ($users as $user):
        ?>
        <tr class="<?= $user['is_active'] ? '' : 'row-inactive' ?>"
            data-search="<?= e(strtolower($user['full_name'] . ' ' . $user['username'] . ' ' . $user['email'])) ?>"
            data-role="<?= e($user['role']) ?>"
            data-active="<?= $user['is_active'] ? '1' : '0' ?>">
          <td><?= e($user['full_name']) ?></td>
          <td><code><?= e($user['username']) ?></code></td>
          <td><?= e($user['email']) ?></td>
          <td>
            <span class="badge badge--<?= e($user['role']) ?>">
              <?= e($user['role']) ?>
            </span>
          </td>
          <td><?= $user['plan'] !== 'none' ? e($user['plan']) : '—' ?></td>
          <td>
            <?php if ($user['is_active']): ?>
              <span class="status-badge status-available">Active</span>
            <?php else: ?>
              <span class="status-badge status-maintenance">Inactive</span>
            <?php endif; ?>
          </td>
          <td>
            <div class="actions-cell">
              <a href="/pages/users/public.php?id=<?= (int)$user['id'] ?>&from=/pages/admin/users/manage.php" class="btn btn-sm btn-outline">View/Edit</a>

              <?php if ($user['is_active'] && (int)$user['id'] !== $currentUserId): ?>
                <form method="post" action="/actions/users/toggle.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                  <input type="hidden" name="active" value="0">
                  <button type="submit" class="btn btn-sm btn-danger"
                          onclick='return confirm(<?= json_encode('Deactivate ' . $user['full_name'] . '? They will no longer be able to log in.') ?>)'>
                    Deactivate
                  </button>
                </form>
              <?php elseif (!$user['is_active']): ?>
                <form method="post" action="/actions/users/toggle.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                  <input type="hidden" name="active" value="1">
                  <button type="submit" class="btn btn-sm btn-outline">Activate</button>
                </form>
              <?php endif; ?>

              <?php if ($user['role'] !== 'admin'): ?>
                <form method="post" action="/actions/users/promote.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-warning"
                          onclick='return confirm(<?= json_encode('Promote ' . $user['full_name'] . ' to Admin?') ?>)'>
                    Promote
                  </button>
                </form>
              <?php endif; ?>
              <?php if ((int)$user['id'] !== $currentUserId): ?>
                <form method="post" action="/actions/users/delete.php">
                  <?= csrf_field() ?>
                  <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                  <button type="submit" class="btn btn-sm btn-danger"
                          onclick='return confirm(<?= json_encode('Permanently delete ' . $user['full_name'] . '? This removes all their data and cannot be undone.') ?>)'>
                    Delete
                  </button>
                </form>
              <?php endif; ?>
            </div>
          </td>
        </tr>
        <?php endforeach; ?>
        <tr id="users-table-empty" class="table-empty-state hidden">
          <td colspan="7">No users match your filters.</td>
        </tr>
      </tbody>
    </table>
  </div>
</main>

<script src="/js/table-filter.js"></script>
<script>
initTableFilter({
    tableId:  'users-table',
    searchId: 'users-search',
    filters:  [
        { id: 'users-role',   attr: 'role'   },
        { id: 'users-status', attr: 'active' }
    ]
});
</script>

<?php require __DIR__ . '/../../../includes/layout/footer.php'; ?>
 