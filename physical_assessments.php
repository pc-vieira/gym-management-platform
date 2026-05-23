<?php
// physical_assessments.php
// Page to manage and view physical assessments

declare(strict_types=1);

require_once __DIR__ . '/includes/session.php';
require_once __DIR__ . '/includes/sanitize.php';
require_once __DIR__ . '/includes/helpers.php';
require_once __DIR__ . '/includes/data.php';

require_login();

$user = current_user();
$userId = (int)$user['id'];
$role = current_role();

// Restrict access for members based on plan tier (must be Pro or Elite)
if ($role === 'member') {
    $plan = $user['plan'] ?? 'none';
    if ($plan !== 'pro' && $plan !== 'elite') {
        flash_set('error', 'Physical assessments require a Pro or Elite membership plan.');
        redirect('/dashboard.php');
    }
} elseif ($role !== 'trainer' && $role !== 'admin') {
    redirect('/dashboard.php');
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
    // Add small buffer to top/bottom
    $range = $maxVal - $minVal;
    if ($range == 0) {
        $minVal -= 5;
        $maxVal += 5;
        $range = 10;
    } else {
        $minVal -= $range * 0.1;
        $maxVal += $range * 0.1;
        $range = $maxVal - $minVal;
    }

    $points = [];
    for ($i = 0; $i < $count; $i++) {
        $x = $padding + (($width - 2 * $padding) / ($count - 1)) * $i;
        $y = $height - $padding - (($data[$i][$metric] - $minVal) / $range) * ($height - 2 * $padding);
        $points[] = "$x,$y";
    }

    $polylinePoints = implode(' ', $points);

    $svg = '<svg viewBox="0 0 ' . $width . ' ' . $height . '" class="assessment-chart">';
    // Grid Lines & Labels
    $gridCount = 4;
    for ($j = 0; $j <= $gridCount; $j++) {
        $yGrid = $padding + (($height - 2 * $padding) / $gridCount) * $j;
        $valGrid = $maxVal - ($range / $gridCount) * $j;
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

require __DIR__ . '/includes/header.php';
?>

<main class="container">
  <header class="page-header">
    <span class="badge">Fitness Progress</span>
    <h1>Physical<br /><span>Assessments</span></h1>
  </header>

  <?php if ($role === 'member'): ?>
    <?php
    $assessments = get_member_assessments($userId);
    ?>
    
    <div class="sidebar-layout mt-l">
      <!-- Left side: Trend charts -->
      <section class="main-content" aria-label="Assessment Charts">
        <?php if (empty($assessments)): ?>
          <article class="card card-centered">
            <h2 class="card-title">No Assessments Yet</h2>
            <p class="card-body">Your trainer hasn't added any physical assessments yet. Let them know next time you train!</p>
          </article>
        <?php else: ?>
          <div class="grid grid-2-col">
            <article class="card">
              <h3 class="card-title">Weight Progress (kg)</h3>
              <div class="chart-container mt-s">
                <?= generate_svg_chart($assessments, 'weight', 'var(--info)', 'Weight') ?>
              </div>
            </article>

            <article class="card">
              <h3 class="card-title">Body Fat Progress (%)</h3>
              <div class="chart-container mt-s">
                <?= generate_svg_chart($assessments, 'body_fat_percent', 'var(--warning)', 'Body Fat') ?>
              </div>
            </article>
          </div>

          <!-- History table -->
          <article class="card mt-l">
            <header class="card-header">
              <h3 class="card-title">Assessment History</h3>
            </header>
            <div class="table-wrap">
              <table class="roster-table">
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
                      <td class="text-muted"><?= e($pa['trainer_name'] ?? 'TBA') ?></td>
                      <td class="text-muted small"><?= e($pa['notes'] ?? '—') ?></td>
                    </tr>
                  <?php endforeach; ?>
                </tbody>
              </table>
            </div>
          </article>
        <?php endif; ?>
      </section>

      <!-- Right side: Sidebar summary -->
      <?php if (!empty($assessments)): 
        $latest = $assessments[0];
      ?>
        <aside class="sidebar-sticky" aria-label="Latest assessment metrics">
          <article class="card card-featured">
            <h3 class="card-title">Latest Metrics</h3>
            <p class="text-muted mb-s"><?= e(date('d M Y', strtotime($latest['assessment_date']))) ?></p>
            <dl class="metrics-list">
              <div class="metric-item-row">
                <dt>Weight</dt>
                <dd><?= e($latest['weight']) ?> kg</dd>
              </div>
              <div class="metric-item-row">
                <dt>Body Fat</dt>
                <dd><?= e($latest['body_fat_percent']) ?>%</dd>
              </div>
              <div class="metric-item-row">
                <dt>Muscle Mass</dt>
                <dd><?= e($latest['muscle_mass']) ?> kg</dd>
              </div>
              <div class="metric-item-row">
                <dt>Height</dt>
                <dd><?= e($latest['height']) ?> cm</dd>
              </div>
            </dl>
          </article>
        </aside>
      <?php endif; ?>
    </div>

  <?php elseif ($role === 'trainer'): ?>
    <?php
    $members = get_trainer_members($userId);
    $selectedMemberId = positive_int_filter($_GET['member_id'] ?? 0);
    $selectedMember = null;
    $assessments = [];

    if ($selectedMemberId > 0) {
        // Verify this member is indeed one of the trainer's members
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

    <div class="sidebar-layout mt-l">
      <!-- Left side: Members roster selection -->
      <aside class="card sidebar-sticky" aria-label="Trainer Member List">
        <header class="card-header">
          <h2 class="card-title">Your Members</h2>
        </header>
        <?php if (empty($members)): ?>
          <p class="text-muted card-body">No members enrolled in your classes yet.</p>
        <?php else: ?>
          <ul class="member-list" role="list">
            <?php foreach ($members as $m): 
              $isActive = $selectedMemberId === (int)$m['id'];
              $initial = e(strtoupper(substr($m['username'], 0, 1)));
            ?>
              <li>
                <a href="?member_id=<?= (int)$m['id'] ?>" class="member-link-item <?= $isActive ? 'active' : '' ?>">
                  <div class="profile-photo profile-photo--sm" aria-hidden="true">
                    <?php if ($m['profile_picture']): ?>
                      <img src="<?= attr($m['profile_picture']) ?>" alt="" />
                    <?php else: ?>
                      <span class="profile-photo-placeholder"><?= $initial ?></span>
                    <?php endif; ?>
                  </div>
                  <div>
                    <span class="member-name"><?= e($m['full_name']) ?></span>
                    <span class="member-username">@<?= e($m['username']) ?></span>
                  </div>
                </a>
              </li>
            <?php endforeach; ?>
          </ul>
        <?php endif; ?>
      </aside>

      <!-- Right side: History view & Add Assessment form -->
      <section class="main-content">
        <?php if (!$selectedMember): ?>
          <article class="card card-centered">
            <h2 class="card-title">Select a Member</h2>
            <p class="card-body">Select a member from the sidebar to view their fitness history or create a new assessment.</p>
          </article>
        <?php else: ?>
          <div class="tabs-container">
            <header class="standalone-card-header mb-s">
              <h2>Progress: <span><?= e($selectedMember['full_name']) ?></span></h2>
              <p class="text-muted">@<?= e($selectedMember['username']) ?> &mdash; <?= e($selectedMember['email']) ?></p>
            </header>

            <div class="grid grid-2-col">
              <article class="card">
                <h3 class="card-title">Add Assessment</h3>
                <form action="/actions/add_assessment.php" method="POST" class="form mt-s">
                  <?= csrf_field() ?>
                  <input type="hidden" name="member_id" value="<?= $selectedMemberId ?>">
                  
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

                  <button type="submit" class="btn btn-primary btn-full mt-s">Save Assessment</button>
                </form>
              </article>

              <div class="grid-vertical">
                <?php if (empty($assessments)): ?>
                  <article class="card card-centered">
                    <h3 class="card-title">No Assessments Yet</h3>
                    <p class="card-body">Add the first assessment on the left.</p>
                  </article>
                <?php else: ?>
                  <article class="card">
                    <h3 class="card-title">Trends</h3>
                    <div class="chart-container mt-s">
                      <?= generate_svg_chart($assessments, 'weight', 'var(--info)', 'Weight') ?>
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
                  <table class="roster-table">
                    <thead>
                      <tr>
                        <th scope="col">Date</th>
                        <th scope="col">Weight</th>
                        <th scope="col">Body Fat %</th>
                        <th scope="col">Muscle Mass</th>
                        <th scope="col">Height</th>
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
                          <td class="text-muted small"><?= e($pa['notes'] ?? '—') ?></td>
                        </tr>
                      <?php endforeach; ?>
                    </tbody>
                  </table>
                </div>
              </article>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </section>
    </div>
  <?php endif; ?>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
