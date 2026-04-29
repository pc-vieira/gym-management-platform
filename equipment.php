<?php
// equipment.php — Equipment Availability page

declare(strict_types=1);

require_once __DIR__ . '/database/database.php';
require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';

$pageTitle       = 'Equipment | LTW Gym';
$pageDescription = 'Check real-time availability of gym equipment in the main training area.';
$activePage      = 'equipment';

$db = getDB();

// ─── Filters from GET ──────────────────────────────────────────
$filterCategory = trim($_GET['category'] ?? '');
$filterStatus   = trim($_GET['status']   ?? '');
$filterSearch   = trim($_GET['search']   ?? '');

$validCategories = ['cardio', 'strength', 'functional', 'recovery'];
$validStatuses   = ['available', 'in-use', 'maintenance'];

if (!in_array($filterCategory, $validCategories, true)) $filterCategory = '';
if (!in_array($filterStatus,   $validStatuses,   true)) $filterStatus   = '';

// ─── Build query ───────────────────────────────────────────────
$sql    = 'SELECT * FROM Equipment WHERE 1=1';
$params = [];

if ($filterCategory !== '') {
    $sql     .= ' AND category = :category';
    $params[':category'] = $filterCategory;
}
if ($filterStatus !== '') {
    $sql     .= ' AND status = :status';
    $params[':status'] = $filterStatus;
}
if ($filterSearch !== '') {
    $sql     .= ' AND (name LIKE :search OR description LIKE :search)';
    $params[':search'] = '%' . $filterSearch . '%';
}

$sql .= ' ORDER BY zone, equipment_code';

$stmt = $db->prepare($sql);
$stmt->execute($params);
$equipment = $stmt->fetchAll();

// ─── Stats ─────────────────────────────────────────────────────
$statsStmt = $db->query(
    "SELECT
        SUM(status = 'available')   AS available,
        SUM(status = 'in-use')      AS in_use,
        SUM(status = 'maintenance') AS maintenance
     FROM Equipment"
);
$stats = $statsStmt->fetch();

// ─── Group by zone ─────────────────────────────────────────────
$zones = [];
foreach ($equipment as $item) {
    $zone = $item['zone'] ?? 'Other';
    $zones[$zone][] = $item;
}

require __DIR__ . '/includes/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Training Area</span>
    <h1>Equipment<br /><span>Availability</span></h1>
    <p class="page-subtitle">
      Check live status of every machine before you arrive. Updated in real time.
    </p>
  </header>

  <!-- Stats Bar -->
  <dl class="equipment-stats" aria-label="Equipment overview">
    <div class="stat-item">
      <dd class="stat-number" id="stat-available"><?= e($stats['available'] ?? 0) ?></dd>
      <dt class="stat-label">Available</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number stat-number--in-use" id="stat-in-use"><?= e($stats['in_use'] ?? 0) ?></dd>
      <dt class="stat-label">In Use</dt>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dd class="stat-number stat-number--maintenance" id="stat-maintenance"><?= e($stats['maintenance'] ?? 0) ?></dd>
      <dt class="stat-label">Maintenance</dt>
    </div>
  </dl>

  <div class="sidebar-layout">

    <!-- Filter Sidebar -->
    <aside class="filters-sidebar" aria-label="Equipment filters">
      <form action="/equipment.php" method="GET" class="filters-form" id="equipment-filter-form">
        <fieldset>
          <legend>Filter Equipment</legend>

          <div class="input-group">
            <label for="filter-category" class="label">Category</label>
            <select id="filter-category" name="category" class="input">
              <option value="">All Categories</option>
              <option value="cardio"      <?= $filterCategory === 'cardio'      ? 'selected' : '' ?>>Cardio</option>
              <option value="strength"   <?= $filterCategory === 'strength'    ? 'selected' : '' ?>>Strength</option>
              <option value="functional" <?= $filterCategory === 'functional'  ? 'selected' : '' ?>>Functional</option>
              <option value="recovery"   <?= $filterCategory === 'recovery'    ? 'selected' : '' ?>>Recovery</option>
            </select>
          </div>

          <div class="input-group">
            <p class="label" id="status-label">Availability Status</p>
            <div class="radio-group" role="group" aria-labelledby="status-label">
              <label>
                <input type="radio" name="status" value=""
                  <?= $filterStatus === '' ? 'checked' : '' ?> />
                All Status
              </label>
              <label>
                <input type="radio" name="status" value="available"
                  <?= $filterStatus === 'available' ? 'checked' : '' ?> />
                Available
              </label>
              <label>
                <input type="radio" name="status" value="in-use"
                  <?= $filterStatus === 'in-use' ? 'checked' : '' ?> />
                In Use
              </label>
              <label>
                <input type="radio" name="status" value="maintenance"
                  <?= $filterStatus === 'maintenance' ? 'checked' : '' ?> />
                Maintenance
              </label>
            </div>
          </div>

          <div class="input-group">
            <label for="filter-search" class="label">Search Equipment</label>
            <input
              type="search"
              id="filter-search"
              name="search"
              class="input"
              placeholder="e.g. treadmill…"
              value="<?= attr($filterSearch) ?>"
              aria-label="Search by equipment name"
            />
          </div>

          <button type="submit" class="btn btn-primary btn-full btn-sm mt-s">
            Apply Filters
          </button>

          <?php if ($filterCategory || $filterStatus || $filterSearch): ?>
            <a href="/equipment.php" class="btn btn-outline btn-full btn-sm mt-s">
              Clear Filters
            </a>
          <?php endif; ?>
        </fieldset>
      </form>
    </aside>

    <!-- Equipment Grid -->
    <section aria-labelledby="equipment-heading">
      <h2 id="equipment-heading" class="sr-only">Equipment List</h2>

      <?php if (empty($zones)): ?>
        <p class="text-muted" style="padding: var(--space-l) 0;">
          No equipment matches your filters. <a href="/equipment.php">Clear filters</a>
        </p>
      <?php endif; ?>

      <?php foreach ($zones as $zoneName => $items): ?>
        <div class="equipment-zone">
          <h3 class="zone-title">
            <?php
              $icon = match(true) {
                  str_contains($zoneName, 'Cardio')     => '🏃',
                  str_contains($zoneName, 'Strength')   => '🏋️',
                  str_contains($zoneName, 'Functional') => '⚡',
                  str_contains($zoneName, 'Recovery')   => '🧘',
                  default                               => '🔧',
              };
            ?>
            <span class="zone-icon" aria-hidden="true"><?= $icon ?></span>
            <?= e($zoneName) ?>
          </h3>
          <ul class="equipment-grid" role="list">
            <?php foreach ($items as $item):
              $status      = $item['status'];
              $statusClass = match($status) {
                  'available'   => 'status-available',
                  'in-use'      => 'status-in-use',
                  'maintenance' => 'status-maintenance',
                  default       => '',
              };
              $statusLabel = match($status) {
                  'available'   => 'Available',
                  'in-use'      => 'In Use',
                  'maintenance' => 'Maintenance',
                  default       => ucfirst($status),
              };
              $categoryLabel = ucfirst($item['category']);
            ?>
            <li>
              <article
                class="card"
                data-category="<?= attr($item['category']) ?>"
                data-status="<?= attr($status) ?>"
              >
                <div class="card-header">
                  <div>
                    <span class="badge"><?= e($categoryLabel) ?></span>
                    <h3 class="card-title"><?= e($item['name']) ?></h3>
                  </div>
                  <span class="status-badge <?= $statusClass ?>"
                        aria-label="Status: <?= attr($statusLabel) ?>">
                    <?= e($statusLabel) ?>
                  </span>
                </div>
                <p class="card-body"><?= e($item['description'] ?? '') ?></p>
              </article>
            </li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endforeach; ?>
    </section>

  </div><!-- .sidebar-layout -->
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
