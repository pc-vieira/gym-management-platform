<?php
// dashboard/admin.php — Admin dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';

require_role('admin', '/pages/dashboard/');

$stats = get_admin_stats();

$pageTitle  = 'Admin Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Management</span>
    <h1>Admin <br/><span>Dashboard</span></h1>
  </header>

  <dl class="stats-bar mt-l" aria-label="Gym overview">
      <div class="stat-item">
        <dt class="stat-label">Members</dt>
        <dd class="stat-number"><?= (int)$stats['members'] ?></dd>
      </div>
      <div class="stat-divider" aria-hidden="true"></div>
      <div class="stat-item">
        <dt class="stat-label">Trainers</dt>
        <dd class="stat-number stat-number--primary"><?= (int)$stats['trainers'] ?></dd>
      </div>
      <div class="stat-divider" aria-hidden="true"></div>
      <div class="stat-item">
        <dt class="stat-label">Active Classes</dt>
        <dd class="stat-number stat-number--warning"><?= (int)$stats['classes'] ?></dd>
      </div>
      <div class="stat-divider" aria-hidden="true"></div>
      <div class="stat-item">
        <dt class="stat-label">Equipment</dt>
        <dd class="stat-number stat-number--info"><?= (int)$stats['equipment'] ?></dd>
      </div>
    </dl>

  <ul class="grid mt-l" role="list">
      <li>
        <article class="card card-centered">
          <header class="card-header">
            <h2 class="card-title">Manage Users</h2>
          </header>
          <p class="card-body">View, edit, or deactivate members and trainers.</p>
          <a href="/pages/admin/users/manage.php" class="btn btn-primary btn-full mt-s">Manage Users</a>
        </article>
      </li>
      <li>
        <article class="card card-centered">
          <header class="card-header">
            <h2 class="card-title">Manage Classes</h2>
          </header>
          <p class="card-body">Create new classes or assign trainers.</p>
          <a href="/pages/admin/classes/manage.php" class="btn btn-primary btn-full mt-s">Manage Classes</a>
        </article>
      </li>
      <li>
        <article class="card card-centered">
          <header class="card-header">
            <h2 class="card-title">Manage Equipment</h2>
          </header>
          <p class="card-body">Update equipment status and details.</p>
          <a href="/pages/admin/equipment/manage.php" class="btn btn-primary btn-full mt-s">Manage Equipment</a>
        </article>
      </li>
    </ul>
</main>

<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
