<?php
 
declare(strict_types=1);
 
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/data.php';
 
require_role('admin', '/dashboard.php');
 
$users = admin_get_all_users();
 
$pageTitle  = 'Manage Users | LTW Gym';
$activePage = 'dashboard';
 
require __DIR__ . '/../includes/header.php';
?>
 
<main class="container">
  <header class="page-header">
    <span class="badge">Admin</span>
    <h1>Manage <br/><span>Users</span></h1>
    <div class="page-header-actions">
      <a href="/admin/user_form.php" class="btn btn-primary">+ New User</a>
      <a href="/dashboard/admin.php" class="btn btn-outline">← Dashboard</a>
    </div>
  </header>
 
  <div class="table-wrapper mt-l">
    <table class="admin-table">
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
        <?php foreach ($users as $user): ?>
        <tr class="<?= $user['is_active'] ? '' : 'row-inactive' ?>">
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
              <span class="status-dot status-dot--available">Active</span>
            <?php else: ?>
              <span class="status-dot status-dot--maintenance">Inactive</span>
            <?php endif; ?>
          </td>
          <td class="actions-cell">
            <a href="/admin/user_form.php?id=<?= (int)$user['id'] ?>" class="btn btn-sm btn-outline">Edit</a>
 
            <?php if ($user['is_active']): ?>
              <form method="post" action="/actions/admin_toggle_user.php" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                <input type="hidden" name="active" value="0">
                <button type="submit" class="btn btn-sm btn-danger"
                        onclick="return confirm('Deactivate <?= e($user['full_name']) ?>?')">
                  Deactivate
                </button>
              </form>
            <?php else: ?>
              <form method="post" action="/actions/admin_toggle_user.php" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                <input type="hidden" name="active" value="1">
                <button type="submit" class="btn btn-sm btn-outline">Activate</button>
              </form>
            <?php endif; ?>
 
            <?php if ($user['role'] !== 'admin'): ?>
              <form method="post" action="/actions/admin_promote_user.php" style="display:inline">
                <?= csrf_field() ?>
                <input type="hidden" name="user_id" value="<?= (int)$user['id'] ?>">
                <button type="submit" class="btn btn-sm btn-warning"
                        onclick="return confirm('Promote <?= e($user['full_name']) ?> to Admin?')">
                  Promote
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
 