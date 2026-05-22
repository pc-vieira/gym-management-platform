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

<main class="container">
  <header class="page-header">
    <span class="badge">Management</span>
    <h1>Admin <br/><span>Dashboard</span></h1>
  </header>

  <div class="mt-l">
    <dl class="stats-bar" aria-label="Gym overview">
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
  </div>

  <div class="mt-l">
    <ul class="grid" role="list">
      <li>
        <article class="card card-centered">
          <h2 class="card-title">Manage Users</h2>
          <p class="card-body">View, edit, or deactivate members and trainers.</p>
          <button type="button" class="btn btn-outline btn-full btn-disabled mt-s" disabled>Not implemented</button>
        </article>
      </li>
      <li>
        <article class="card card-centered">
          <h2 class="card-title">Manage Classes</h2>
          <p class="card-body">Create new classes or assign trainers.</p>
          <button type="button" class="btn btn-outline btn-full btn-disabled mt-s" disabled>Not implemented</button>
        </article>
      </li>
      <li>
        <article class="card card-centered">
          <h2 class="card-title">Manage Equipment</h2>
          <p class="card-body">Update equipment status and details.</p>
          <button type="button" class="btn btn-outline btn-full btn-disabled mt-s" disabled>Not implemented</button>
        </article>
      </li>
    </ul>
  </div>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
