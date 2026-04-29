<?php
// dashboard/admin.php — Admin dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/data.php';

require_role('admin', '/dashboard.php');

$stats = get_admin_stats();

$pageTitle  = 'Admin Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container dashboard-page">
  <header class="page-header">
    <span class="badge">Management</span>
    <h1>Admin <br/><span>Dashboard</span></h1>
  </header>

  <dl class="equipment-stats dashboard-stats" aria-label="Gym overview">
    <div class="stat-item">
      <dd class="stat-number"><?= (int)$stats['members'] ?></dd>
      <dt class="stat-label">Members</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number stat-number--primary"><?= (int)$stats['trainers'] ?></dd>
      <dt class="stat-label">Trainers</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number stat-number--warning"><?= (int)$stats['classes'] ?></dd>
      <dt class="stat-label">Active Classes</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number stat-number--info"><?= (int)$stats['equipment'] ?></dd>
      <dt class="stat-label">Equipment</dt>
    </div>
  </dl>

  <ul class="grid dashboard-actions" role="list">
    <li>
      <article class="card card-centered">
        <h2 class="card-title card-title-spaced">Manage Users</h2>
        <p class="card-body">View, edit, or deactivate members and trainers.</p>
        <span class="btn btn-outline btn-full btn-disabled mt-s" aria-disabled="true">Not implemented</span>
      </article>
    </li>
    <li>
      <article class="card card-centered">
        <h2 class="card-title card-title-spaced">Manage Classes</h2>
        <p class="card-body">Create new classes or assign trainers.</p>
        <span class="btn btn-outline btn-full btn-disabled mt-s" aria-disabled="true">Not implemented</span>
      </article>
    </li>
    <li>
      <article class="card card-centered">
        <h2 class="card-title card-title-spaced">Manage Equipment</h2>
        <p class="card-body">Update equipment status and details.</p>
        <span class="btn btn-outline btn-full btn-disabled mt-s" aria-disabled="true">Not implemented</span>
      </article>
    </li>
  </ul>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
