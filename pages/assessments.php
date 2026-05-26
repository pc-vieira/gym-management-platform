<?php
// assessments.php
// Page to manage and view physical assessments

declare(strict_types=1);

require_once __DIR__ . '/../includes/session.php';
require_once __DIR__ . '/../includes/sanitize.php';
require_once __DIR__ . '/../includes/helpers.php';
require_once __DIR__ . '/../includes/data.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];
$role = current_role();

// Restrict access for members based on plan tier (must be Pro or Elite)
if ($role === 'member') {
    $plan = $user['plan'] ?? 'none';
    if ($plan !== 'pro' && $plan !== 'elite') {
        flash_set('error', 'Physical assessments require a Pro or Elite membership plan.');
        redirect('/pages/dashboard/');
    }
} elseif ($role !== 'trainer' && $role !== 'admin') {
    redirect('/pages/dashboard/');
}

// ─── SVG Chart Generator Helper ─────────────────────────────────
function generate_svg_chart(array $assessments, string $metric, string $color, string $label): string {
    if (count($assessments) < 2) {
        return '<div class="chart-placeholder"><p class="text-muted">Not enough data points to plot a trend chart. Add at least 2 assessments.</p></div>';
    }

    // Sort chronologically ascending for plotting
    $data = array_reverse($assessments);
    $count = count($data);

    $width = 500;
    $height = 200;
    $padding = 40;

    $vals = array_column($data, $metric);
    $minVal = min($vals);
    $maxVal = max($vals);

    // Calculate scale bounds in steps of 2.0
    $scaleMin = (double)(floor($minVal / 2) * 2);
    $scaleMax = (double)(ceil($maxVal / 2) * 2);
    if ($scaleMax === $scaleMin) {
        $scaleMin -= 2.0;
        $scaleMax += 2.0;
    }
    $range = $scaleMax - $scaleMin;
    $gridCount = (int)($range / 2);

    $points = [];
    for ($i = 0; $i < $count; $i++) {
        $x = $padding + (($width - 2 * $padding) / ($count - 1)) * $i;
        $y = $height - $padding - (($data[$i][$metric] - $scaleMin) / $range) * ($height - 2 * $padding);
        $points[] = "$x,$y";
    }

    $polylinePoints = implode(' ', $points);

    $svg = '<svg viewBox="0 0 ' . $width . ' ' . $height . '" class="assessment-chart">';
    // Grid Lines & Labels
    for ($j = 0; $j <= $gridCount; $j++) {
        $yGrid = $padding + (($height - 2 * $padding) / $gridCount) * $j;
        $valGrid = $scaleMax - 2.0 * $j;
        $svg .= '<line x1="' . $padding . '" y1="' . $yGrid . '" x2="' . ($width - $padding) . '" y2="' . $yGrid . '" stroke="rgba(255,255,255,0.05)" stroke-width="1" />';
        $svg .= '<text x="' . ($padding - 10) . '" y="' . ($yGrid + 4) . '" fill="var(--text-muted)" font-size="10" text-anchor="end">' . number_format((float)$valGrid, 1) . '</text>';
    }

    // Trend line
    $svg .= '<polyline points="' . $polylinePoints . '" fill="none" stroke="' . $color . '" stroke-width="3" stroke-linecap="round" stroke-linejoin="round" />';

    // Data points & Tooltips
    for ($i = 0; $i < $count; $i++) {
        list($px, $py) = explode(',', $points[$i]);
        $dateStr = date('d M', strtotime($data[$i]['assessment_date']));
        $valStr = number_format((float)$data[$i][$metric], 1);
        $svg .= '<circle cx="' . $px . '" cy="' . $py . '" r="5" fill="' . $color . '" stroke="var(--bg-card)" stroke-width="2" />';
        // Text label under node
        $svg .= '<text x="' . $px . '" y="' . ($py - 10) . '" fill="var(--text)" font-size="10" font-weight="600" text-anchor="middle">' . $valStr . '</text>';
        $svg .= '<text x="' . $px . '" y="' . ($height - 12) . '" fill="var(--text-muted)" font-size="10" text-anchor="middle">' . $dateStr . '</text>';
    }

    $svg .= '</svg>';
    return $svg;
}

$pageTitle = 'Physical Assessments | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../includes/header.php';
?>

<main class="container">
  <a href="/pages/dashboard/" class="btn btn-outline btn-sm btn-back">← Back</a>

  <header class="page-header">
    <span class="badge">Fitness Progress</span>
    <h1>Physical<br /><span>Assessments</span></h1>
  </header>

  <?php if ($role === 'member'): ?>
    <?php
    $assessments = get_member_assessments($userId);
    ?>
    
    <?php if (empty($assessments)): ?>
      <article class="standalone-card-lg card card-centered mt-l">
        <h2 class="card-title">No Assessments Yet</h2>
        <p class="card-body">Your trainer hasn't added any physical assessments yet. Let them know next time you train!</p>
      </article>
    <?php else: ?>
      <?php 
      $latest = $assessments[0];
      ?>
      
      <!-- Top: Latest Metrics centered and full width -->
      <article class="card card-featured card-centered mt-l">
        <header class="card-header">
          <h3 class="card-title">Latest Metrics</h3>
        </header>
        <p class="text-muted mb-s"><?= e(date('d M Y', strtotime($latest['assessment_date']))) ?></p>
        
        <div class="metrics-horizontal">
          <div class="metric-card-item">
            <span class="metric-label">Weight</span>
            <span class="metric-value"><?= e($latest['weight']) ?> kg</span>
          </div>
          <div class="metric-card-item">
            <span class="metric-label">Body Fat</span>
            <span class="metric-value"><?= e($latest['body_fat_percent']) ?>%</span>
          </div>
          <div class="metric-card-item">
            <span class="metric-label">Muscle Mass</span>
            <span class="metric-value"><?= e($latest['muscle_mass']) ?> kg</span>
          </div>
          <div class="metric-card-item">
            <span class="metric-label">Height</span>
            <span class="metric-value"><?= e($latest['height']) ?> cm</span>
          </div>
        </div>
      </article>

      <!-- Middle: Two charts (weight progress left, body fat progress right) -->
      <div class="grid grid-2-col mt-l">
        <article class="card">
          <header class="card-header">
            <h3 class="card-title">Weight Progress (kg)</h3>
          </header>
          <div class="chart-container mt-s">
            <?= generate_svg_chart($assessments, 'weight', 'var(--info)', 'Weight') ?>
          </div>
        </article>

        <article class="card">
          <header class="card-header">
            <h3 class="card-title">Body Fat Progress (%)</h3>
          </header>
          <div class="chart-container mt-s">
            <?= generate_svg_chart($assessments, 'body_fat_percent', 'var(--warning)', 'Body Fat') ?>
          </div>
        </article>
      </div>

      <!-- Bottom: Assessment History table -->
      <article class="card mt-l">
        <header class="card-header">
          <h3 class="card-title">Assessment History</h3>
        </header>
        <div class="table-wrap">
          <table class="roster-table table-centered">
            <thead>
              <tr>
                <th scope="col">Date</th>
                <th scope="col">Weight</th>
                <th scope="col">Body Fat %</th>
                <th scope="col">Muscle Mass</th>
                <th scope="col">Height</th>
                <th scope="col">Trainer</th>
                <th scope="col">Notes</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($assessments as $pa): ?>
                <tr>
                  <th scope="row"><?= e(date('d M Y', strtotime($pa['assessment_date']))) ?></th>
                  <td><strong><?= e($pa['weight']) ?> kg</strong></td>
                  <td><?= e($pa['body_fat_percent']) ?> %</td>
                  <td><?= e($pa['muscle_mass']) ?> kg</td>
                  <td><?= e($pa['height']) ?> cm</td>
                  <td>
                    <?php if (!empty($pa['trainer_id'])): ?>
                      <a href="/pages/user.php?id=<?= (int)$pa['trainer_id'] ?>&from=/pages/assessments.php" class="trainer-link">
                        <?= e($pa['trainer_name'] ?? 'Trainer') ?>
                      </a>
                    <?php else: ?>
                      <span class="text-muted">TBA</span>
                    <?php endif; ?>
                  </td>
                  <td class="text-muted small"><?= e($pa['notes'] ?? '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      </article>
    <?php endif; ?>

  <?php elseif ($role === 'trainer'): ?>
    <?php
    $members = get_trainer_members($userId);
    $selectedMemberId = positive_int_filter($_GET['member_id'] ?? 0);
    $selectedMember = null;
    $assessments = [];

    if ($selectedMemberId > 0) {
        foreach ($members as $m) {
            if ((int)$m['id'] === $selectedMemberId) {
                $selectedMember = $m;
                break;
            }
        }
        if ($selectedMember) {
            $assessments = get_member_assessments($selectedMemberId);
        }
    }
    ?>

    <?php if (!$selectedMember): ?>
      <!-- Member list (admin-style) -->
      <div class="admin-filters mt-l">
        <input type="search" id="members-search" placeholder="Search name, username or email…">
      </div>

      <?php if (empty($members)): ?>
        <p class="text-muted mt-m">No members enrolled in your classes yet.</p>
      <?php else: ?>
        <div class="table-wrap mt-m">
          <table class="admin-table" id="members-table">
            <thead>
              <tr>
                <th>Name</th>
                <th>Username</th>
                <th>Email</th>
                <th>Assessments</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($members as $m): ?>
                <tr data-search="<?= e(strtolower($m['full_name'] . ' ' . $m['username'] . ' ' . $m['email'])) ?>">
                  <td>
                    <a href="/pages/user.php?id=<?= (int)$m['id'] ?>&from=/pages/assessments.php" class="trainer-link">
                      <?= e($m['full_name']) ?>
                    </a>
                  </td>
                  <td><code><?= e($m['username']) ?></code></td>
                  <td><?= e($m['email']) ?></td>
                  <td><?= count(get_member_assessments((int)$m['id'])) ?></td>
                  <td>
                    <a href="?member_id=<?= (int)$m['id'] ?>" class="btn btn-sm btn-outline">View / Add</a>
                  </td>
                </tr>
              <?php endforeach; ?>
              <tr id="members-table-empty" style="display:none">
                <td colspan="5" class="text-muted" style="text-align:center;padding:var(--space-m)">No members match your search.</td>
              </tr>
            </tbody>
          </table>
        </div>
        <script src="/js/admin-filter.js"></script>
        <script>
          initAdminTableFilter({ tableId: 'members-table', searchId: 'members-search', filters: [] });
        </script>
      <?php endif; ?>

    <?php else: ?>
      <!-- Assessment content for selected member -->
      <div class="mt-l">
        <div style="display:flex;gap:var(--space-xs);flex-wrap:wrap">
          <a href="/pages/assessments.php" class="btn btn-outline btn-sm">← Back to Members</a>
          <a href="/pages/user.php?id=<?= $selectedMemberId ?>&from=<?= rawurlencode('/pages/assessments.php?member_id=' . $selectedMemberId) ?>" class="btn btn-outline btn-sm">View Profile</a>
        </div>
        <header class="standalone-card-header mb-s mt-m">
          <h2>Progress: <span><?= e($selectedMember['full_name']) ?></span></h2>
          <p class="text-muted">@<?= e($selectedMember['username']) ?> &mdash; <?= e($selectedMember['email']) ?></p>
        </header>

        <div class="grid grid-2-col">
              <article class="card">
                <header class="card-header">
                  <h3 class="card-title" id="form-title">Add Assessment</h3>
                </header>
                <form action="/actions/assessments/add.php" method="POST" class="form mt-s">
                  <?= csrf_field() ?>
                  <input type="hidden" name="member_id" value="<?= $selectedMemberId ?>">
                  <input type="hidden" name="assessment_id" id="assessment_id_input" value="">

                  <div class="input-group">
                    <label for="assessment_date" class="label">Assessment Date</label>
                    <input type="date" name="assessment_date" id="assessment_date" class="input" required value="<?= date('Y-m-d') ?>">
                  </div>

                  <div class="input-group">
                    <label for="weight" class="label">Weight (kg)</label>
                    <input type="number" step="0.1" name="weight" id="weight" class="input" required min="30" max="250">
                  </div>
                  
                  <div class="input-group">
                    <label for="body_fat_percent" class="label">Body Fat %</label>
                    <input type="number" step="0.1" name="body_fat_percent" id="body_fat_percent" class="input" required min="2" max="60">
                  </div>
                  
                  <div class="input-group">
                    <label for="muscle_mass" class="label">Muscle Mass (kg)</label>
                    <input type="number" step="0.1" name="muscle_mass" id="muscle_mass" class="input" required min="10" max="150">
                  </div>
                  
                  <div class="input-group">
                    <label for="height" class="label">Height (cm)</label>
                    <input type="number" step="0.1" name="height" id="height" class="input" required min="100" max="250" value="<?= !empty($assessments) ? e($assessments[0]['height']) : '' ?>">
                  </div>

                  <div class="input-group">
                    <label for="notes" class="label">Notes / Progress comments</label>
                    <textarea name="notes" id="notes" class="input textarea" rows="3"></textarea>
                  </div>

                  <div style="display: flex; gap: var(--space-xs); width: 100%; margin-top: var(--space-s);">
                    <button type="submit" class="btn btn-primary btn-full">Save Assessment</button>
                    <button type="button" id="cancel-edit-btn" class="btn btn-outline" style="display: none; white-space: nowrap;" onclick="cancelEdit()">Cancel</button>
                  </div>
                </form>
              </article>

              <div class="grid-vertical">
                <?php if (empty($assessments)): ?>
                  <article class="card card-centered">
                    <header class="card-header">
                      <h3 class="card-title">No Assessments Yet</h3>
                    </header>
                    <p class="card-body">Add the first assessment on the left.</p>
                  </article>
                <?php else: ?>
                  <article class="card">
                    <header class="card-header">
                      <h3 class="card-title">Weight Progress (kg)</h3>
                    </header>
                    <div class="chart-container mt-s">
                      <?= generate_svg_chart($assessments, 'weight', 'var(--info)', 'Weight') ?>
                    </div>
                  </article>
                  <article class="card mt-m">
                    <header class="card-header">
                      <h3 class="card-title">Body Fat Progress (%)</h3>
                    </header>
                    <div class="chart-container mt-s">
                      <?= generate_svg_chart($assessments, 'body_fat_percent', 'var(--warning)', 'Body Fat') ?>
                    </div>
                  </article>
                <?php endif; ?>
              </div>
            </div>

            <?php if (!empty($assessments)): ?>
              <!-- Table history -->
              <article class="card mt-l">
                <header class="card-header">
                  <h3 class="card-title">Assessment History</h3>
                </header>
                <div class="table-wrap">
                  <table class="roster-table table-centered">
                    <thead>
                      <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Weight</th>
                        <th scope="col">Body Fat %</th>
                        <th scope="col">Muscle Mass</th>
                        <th scope="col">Height</th>
                        <th scope="col">Notes</th>
                        <th scope="col">Actions</th>
                      </tr>
                    </thead>
                    <tbody>
                      <?php foreach ($assessments as $pa): ?>
                        <tr>
                          <th scope="row"><strong><?= e(date('d M Y', strtotime($pa['assessment_date']))) ?></strong></th>
                          <td><strong><?= e($pa['weight']) ?> kg</strong></td>
                          <td><?= e($pa['body_fat_percent']) ?> %</td>
                          <td><?= e($pa['muscle_mass']) ?> kg</td>
                          <td><?= e($pa['height']) ?> cm</td>
                          <td class="text-muted small"><?= e($pa['notes'] ?? '—') ?></td>
                          <td>
                            <button type="button" class="btn btn-outline btn-sm" onclick="editAssessment(<?= attr(json_encode([
                              'id' => (int)$pa['id'],
                              'date' => $pa['assessment_date'],
                              'weight' => (float)$pa['weight'],
                              'body_fat' => (float)$pa['body_fat_percent'],
                              'muscle' => (float)$pa['muscle_mass'],
                              'height' => (float)$pa['height'],
                              'notes' => $pa['notes'] ?? ''
                            ])) ?>)">Edit</button>
                          </td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </article>
            <?php endif; ?>
          </div><!-- grid -->
        </div><!-- assessment content -->
    <?php endif; ?>
  <?php endif; ?>
</main>

<script>
function editAssessment(assessment) {
    const formTitle = document.getElementById('form-title');
    if (formTitle) formTitle.innerText = 'Edit Assessment';
    
    const idInput = document.getElementById('assessment_id_input');
    if (idInput) idInput.value = assessment.id;
    
    const dateInput = document.getElementById('assessment_date');
    if (dateInput) dateInput.value = assessment.date;
    
    const weightInput = document.getElementById('weight');
    if (weightInput) weightInput.value = assessment.weight;
    
    const bfInput = document.getElementById('body_fat_percent');
    if (bfInput) bfInput.value = assessment.body_fat;
    
    const muscleInput = document.getElementById('muscle_mass');
    if (muscleInput) muscleInput.value = assessment.muscle;
    
    const heightInput = document.getElementById('height');
    if (heightInput) heightInput.value = assessment.height;
    
    const notesInput = document.getElementById('notes');
    if (notesInput) notesInput.value = assessment.notes;
    
    const cancelBtn = document.getElementById('cancel-edit-btn');
    if (cancelBtn) cancelBtn.style.display = 'inline-block';
    
    const formElement = document.querySelector('.sidebar-layout .main-content article.card form');
    if (formElement) {
        formElement.scrollIntoView({ behavior: 'smooth', block: 'center' });
    }
}

function cancelEdit() {
    const formTitle = document.getElementById('form-title');
    if (formTitle) formTitle.innerText = 'Add Assessment';
    
    const idInput = document.getElementById('assessment_id_input');
    if (idInput) idInput.value = '';
    
    const dateInput = document.getElementById('assessment_date');
    if (dateInput) dateInput.value = '<?= date('Y-m-d') ?>';
    
    const weightInput = document.getElementById('weight');
    if (weightInput) weightInput.value = '';
    
    const bfInput = document.getElementById('body_fat_percent');
    if (bfInput) bfInput.value = '';
    
    const muscleInput = document.getElementById('muscle_mass');
    if (muscleInput) muscleInput.value = '';
    
    const heightInput = document.getElementById('height');
    if (heightInput) heightInput.value = '<?= !empty($assessments) ? e($assessments[0]['height']) : '' ?>';
    
    const notesInput = document.getElementById('notes');
    if (notesInput) notesInput.value = '';
    
    const cancelBtn = document.getElementById('cancel-edit-btn');
    if (cancelBtn) cancelBtn.style.display = 'none';
}
</script>

<?php require __DIR__ . '/../includes/footer.php'; ?>
