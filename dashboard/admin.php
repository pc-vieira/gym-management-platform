<?php
// dashboard/admin.php — Admin dashboard view

declare(strict_types=1);

require_once __DIR__ . '/../database/database.php';
require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';

$user = current_user();
$db   = getDB();

$stats = [
    'members'   => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'member'")->fetchColumn(),
    'trainers'  => $db->query("SELECT COUNT(*) FROM Users WHERE role = 'trainer'")->fetchColumn(),
    'classes'   => $db->query("SELECT COUNT(*) FROM Classes WHERE is_active = 1")->fetchColumn(),
    'equipment' => $db->query("SELECT COUNT(*) FROM Equipment")->fetchColumn(),
];

$pageTitle  = 'Admin Dashboard | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container" style="padding-top: var(--space-xl); min-height: 70vh;">
  <header class="page-header">
    <span class="badge">Management</span>
    <h1>Admin <br/><span>Dashboard</span></h1>
  </header>

  <dl class="equipment-stats" style="margin-top: var(--space-l);" aria-label="Gym overview">
    <div class="stat-item">
      <dd class="stat-number"><?= (int)$stats['members'] ?></dd>
      <dt class="stat-label">Members</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number" style="color: var(--primary);"><?= (int)$stats['trainers'] ?></dd>
      <dt class="stat-label">Trainers</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number" style="color: #facc15;"><?= (int)$stats['classes'] ?></dd>
      <dt class="stat-label">Active Classes</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number" style="color: #60a5fa;"><?= (int)$stats['equipment'] ?></dd>
      <dt class="stat-label">Equipment</dt>
    </div>
  </dl>

  <ul class="grid" role="list" style="margin-top: var(--space-l);">
    <li>
      <article class="card card-centered">
        <h2 class="card-title" style="margin-bottom: var(--space-s);">Manage Users</h2>
        <p class="card-body">View, edit, or deactivate members and trainers.</p>
        <a href="#" class="btn btn-outline btn-full mt-s">User Management</a>
      </article>
    </li>
    <li>
      <article class="card card-centered">
        <h2 class="card-title" style="margin-bottom: var(--space-s);">Manage Classes</h2>
        <p class="card-body">Create new classes or assign trainers.</p>
        <a href="#" class="btn btn-outline btn-full mt-s">Class Catalog</a>
      </article>
    </li>
    <li>
      <article class="card card-centered">
        <h2 class="card-title" style="margin-bottom: var(--space-s);">Manage Equipment</h2>
        <p class="card-body">Update equipment status and details.</p>
        <a href="#" class="btn btn-outline btn-full mt-s">Equipment Inventory</a>
      </article>
    </li>
  </ul>
</main>

<?php require __DIR__ . '/../includes/footer.php'; ?>
