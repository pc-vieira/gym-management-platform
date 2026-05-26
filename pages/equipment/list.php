<?php
// equipment.php — Equipment Availability page

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/lib/helpers.php';
require_once __DIR__ . '/../../includes/components.php';
require_once __DIR__ . '/../../includes/data.php';

if (!is_logged_in()) {
    flash_set('error', 'Please log in to view gym equipment.');
    redirect('/pages/auth/login.php');
} elseif (current_role() === 'member' && (current_user()['plan'] ?? 'none') === 'none') {
    flash_set('error', 'Please choose a membership plan to view gym equipment.');
    redirect('/pages/payment/');
}

$pageTitle       = 'Equipment | LTW Gym';
$pageDescription = 'Check real-time availability of gym equipment in the main training area.';
$activePage      = 'equipment';
$isAdmin         = current_role() === 'admin';

// ─── Filters from GET ──────────────────────────────────────────
$validCategories = ['cardio', 'strength', 'functional', 'recovery'];
$validStatuses   = ['available', 'in-use', 'maintenance'];

$filterCategory = valid_filter($_GET['category'] ?? '', $validCategories);
$filterStatus   = valid_filter($_GET['status'] ?? '', $validStatuses);
$filterSearch   = trim($_GET['search'] ?? '');

// ─── Build query ───────────────────────────────────────────────
$equipment = get_equipment([
    'category' => $filterCategory,
    'status'   => $filterStatus,
    'search'   => $filterSearch,
]);

// ─── Stats ─────────────────────────────────────────────────────
$stats = get_equipment_stats();

// ─── Group by zone ─────────────────────────────────────────────
$zones = group_equipment_by_zone($equipment);

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Training Area</span>
    <h1>Equipment<br /><span>Availability</span></h1>
    <p class="text-muted">Check live status of every machine before you arrive. Updated in real time.</p>
  </header>

  <!-- Stats Bar -->
  <dl class="stats-bar" aria-label="Equipment overview">
    <div class="stat-item">
      <dt class="stat-label">Available</dt>
      <dd class="stat-number"><?= e($stats['available'] ?? 0) ?></dd>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dt class="stat-label">In Use</dt>
      <dd class="stat-number stat-number--warning"><?= e($stats['in_use'] ?? 0) ?></dd>
    </div>
    <div class="stat-divider" aria-hidden="true"></div>
    <div class="stat-item">
      <dt class="stat-label">Maintenance</dt>
      <dd class="stat-number stat-number--primary"><?= e($stats['maintenance'] ?? 0) ?></dd>
    </div>
  </dl>

  <div class="sidebar-layout mt-m">

    <!-- Filter Sidebar -->
    <aside class="card sidebar-sticky" aria-label="Equipment filters">
      <form id="equipment-filter-form" action="/pages/equipment/list.php" method="GET" class="filters-form">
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
            <span class="label" id="status-label">Availability Status</span>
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

          <a
            href="/pages/equipment/list.php"
            id="equipment-clear-filters"
            class="btn btn-outline btn-full btn-sm mt-s<?= ($filterCategory || $filterStatus || $filterSearch) ? '' : ' hidden' ?>"
          >
            Clear Filters
          </a>
        </fieldset>
      </form>
    </aside>

    <!-- Equipment Grid -->
    <section aria-labelledby="equipment-heading">
      <h2 id="equipment-heading" class="sr-only">Equipment List</h2>

      <div id="equipment-region">
        <?php if (empty($zones)): ?>
          <p class="empty-state">
            No equipment matches your filters. <a href="/pages/equipment/list.php">Clear filters</a>
          </p>
        <?php else: ?>
          <?php $zoneIndex = 0; foreach ($zones as $zoneName => $items): $zoneIndex++; $zoneHeadingId = 'zone-' . $zoneIndex; ?>
            <section class="equipment-zone" aria-labelledby="<?= $zoneHeadingId ?>">
              <h3 class="zone-title" id="<?= $zoneHeadingId ?>">
                <span class="zone-icon" aria-hidden="true"><?= equipment_zone_icon($zoneName) ?></span>
                <?= e($zoneName) ?>
              </h3>
              <ul class="grid" role="list">
                <?php foreach ($items as $item): ?>
                  <li><?php render_equipment_card($item, $isAdmin ? ['edit_url' => '/pages/admin/equipment/create.php?id=' . (int)$item['id'] . '&from=' . rawurlencode('/pages/equipment/list.php')] : []); ?></li>
                <?php endforeach; ?>
              </ul>
            </section>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>
    </section>

  </div><!-- .sidebar-layout -->
</main>

<script src="/js/equipment.js"></script>
<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>
