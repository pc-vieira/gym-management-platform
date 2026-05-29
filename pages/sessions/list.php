<?php
// sessions.php
// Private personal training bookings page

declare(strict_types=1);

require_once __DIR__ . '/../../includes/lib/session.php';
require_once __DIR__ . '/../../includes/lib/sanitize.php';
require_once __DIR__ . '/../../includes/data.php';

require_login();

$user   = current_user();
$userId = (int)$user['id'];
$role   = current_role();

if ($role === 'member') {
    if (($user['plan'] ?? 'none') !== 'elite') {
        flash_set('error', 'Private sessions are exclusive to Elite Club members.');
        redirect('/pages/dashboard/');
    }
} elseif ($role !== 'trainer' && $role !== 'admin') {
    redirect('/pages/dashboard/');
}

// ─── Define standard training slots ──────────────────────────
$timeSlots = ['08:00', '09:00', '10:00', '11:00', '12:00', '14:00', '15:00', '16:00', '17:00', '18:00'];
$today     = date('Y-m-d');
cancel_expired_pending_bookings();

// ─── Member data ──────────────────────────────────────────────
$trainers    = [];
$bookings    = [];
$bookedSlots = [];
$selectedTrainerId = 0;
$selectedDate      = '';

if ($role === 'member') {
    $trainers          = get_trainers();
    $bookings          = get_member_private_bookings($userId);
    $selectedTrainerId = positive_int_filter($_GET['trainer_id'] ?? 0);
    $selectedDate      = trim($_GET['date'] ?? '');

    if ($selectedDate !== '') {
        if ($selectedDate < $today) {
            flash_set('error', 'Please select a future date.');
            $selectedDate = '';
        } elseif ($selectedTrainerId > 0) {
            $bookedSlots = get_trainer_booked_slots($selectedTrainerId, $selectedDate);
        }
    }
}

// ─── Trainer data ─────────────────────────────────────────────
if ($role === 'trainer') {
    $bookings = get_trainer_private_bookings($userId);
}

$pageTitle  = 'Private Sessions | LTW Gym';
$activePage = 'dashboard';

require __DIR__ . '/../../includes/layout/header.php';
?>

<main class="container">
  <a href="/pages/dashboard/" class="btn btn-outline btn-sm btn-back">← Back</a>

  <header class="page-header">
    <span class="badge">1-on-1 Training</span>
    <h1>Private<br /><span>Sessions</span></h1>
  </header>

  <?php if ($role === 'member'): ?>

    <!-- Book a Private Session -->
    <article class="card mt-l">
      <header class="card-header">
        <h2 class="card-title">Book a Private Session</h2>
      </header>
      <form id="booking-selection-form" method="GET" class="form mt-s">
        <div class="grid grid-2-col">
          <div class="input-group">
            <label for="trainer_id" class="label">Select Trainer</label>
            <select name="trainer_id" id="trainer_id" class="input" required>
              <option value="">-- Choose a Trainer --</option>
              <?php foreach ($trainers as $t): ?>
                <option value="<?= (int)$t['id'] ?>" <?= $selectedTrainerId === (int)$t['id'] ? 'selected' : '' ?>>
                  <?= e($t['full_name']) ?>
                </option>
              <?php endforeach; ?>
            </select>
          </div>

          <div class="input-group">
            <label for="date" class="label">Select Date</label>
            <input type="date" name="date" id="date" class="input"
                   min="<?= $today ?>" value="<?= e($selectedDate) ?>" required>
          </div>
        </div>
      </form>

      <?php if ($selectedTrainerId > 0 && $selectedDate !== ''): ?>
        <form action="/actions/sessions/book.php" method="POST" class="form mt-m">
          <?= csrf_field() ?>
          <input type="hidden" name="trainer_id" value="<?= $selectedTrainerId ?>">
          <input type="hidden" name="booking_date" value="<?= e($selectedDate) ?>">

          <fieldset class="input-group">
            <legend class="label">Choose Time Slot</legend>
            <div class="time-slots-grid">
              <?php foreach ($timeSlots as $time):
                $isBooked = in_array($time, $bookedSlots, true);
              ?>
                <label class="time-slot-label <?= $isBooked ? 'time-slot-label--booked' : '' ?>">
                  <input type="radio" name="booking_time" value="<?= $time ?>" <?= $isBooked ? 'disabled' : '' ?> required>
                  <span class="time-slot-box">
                    <?= e($time) ?>
                    <small class="time-slot-status"><?= $isBooked ? 'Booked' : 'Available' ?></small>
                  </span>
                </label>
              <?php endforeach; ?>
            </div>
          </fieldset>

          <div class="input-group mt-s">
            <label for="notes" class="label">Notes for the trainer (optional)</label>
            <textarea name="notes" id="notes" class="input textarea" rows="2"
                      placeholder="e.g. Focus on mobility, rehabilitation, conditioning..."></textarea>
          </div>

          <button type="submit" class="btn btn-primary btn-full mt-s">Book Session</button>
        </form>
      <?php else: ?>
        <p class="text-muted mt-m">Please select a trainer and a date to view available time slots.</p>
      <?php endif; ?>
    </article>

    <script>
      (function () {
          const form = document.getElementById('booking-selection-form');
          if (!form) return;
          document.getElementById('trainer_id')?.addEventListener('change', () => form.submit());
          document.getElementById('date')?.addEventListener('change', (e) => { if (e.target.value) form.submit(); });
      })();
    </script>

    <!-- Bookings list -->
    <article class="card mt-l">
      <header class="card-header">
        <h2 class="card-title">Your Private Bookings</h2>
      </header>

      <?php if (empty($bookings)): ?>
        <p class="card-body text-muted">You have no private sessions booked yet.</p>
      <?php else: ?>
        <div class="table-wrap">
          <table class="data-table data-table--centered">
            <thead>
              <tr>
                <th scope="col">Date</th>
                <th scope="col">Time</th>
                <th scope="col">Trainer</th>
                <th scope="col">Status</th>
                <th scope="col">Notes</th>
                <th scope="col"><span class="sr-only">Actions</span></th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($bookings as $b):
                $isPast        = $b['booking_date'] < $today;
                $displayStatus = ($b['status'] === 'confirmed' && $isPast) ? 'completed' : $b['status'];
                $statusClass   = match($displayStatus) {
                    'confirmed'  => 'status-available',
                    'completed'  => 'status-in-use',
                    'pending'    => 'status-waitlist',
                    'cancelled'  => 'status-maintenance',
                    default      => ''
                };
              ?>
                <tr>
                  <th scope="row"><?= e(date('d M Y', strtotime($b['booking_date']))) ?></th>
                  <td><strong><?= e($b['booking_time']) ?></strong></td>
                  <td>
                    <a href="/pages/users/public.php?id=<?= (int)$b['trainer_id'] ?>" class="trainer-link">
                      <?= e($b['trainer_name']) ?>
                    </a>
                  </td>
                  <td>
                    <span class="status-badge <?= $statusClass ?>">
                      <?= e(ucfirst($displayStatus)) ?>
                    </span>
                  </td>
                  <td class="text-muted small"><?= e($b['notes'] ?? '—') ?></td>
                  <td>
                    <?php if (!$isPast && ($b['status'] === 'pending' || $b['status'] === 'confirmed')): ?>
                      <form action="/actions/sessions/update.php" method="POST"
                            data-confirm="Cancel this booking?">
                        <?= csrf_field() ?>
                        <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                        <input type="hidden" name="status" value="cancelled">
                        <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
                      </form>
                    <?php endif; ?>
                  </td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>
      <?php endif; ?>
    </article>

  <?php elseif ($role === 'trainer'): ?>

    <section class="main-content mt-l">
      <div class="filter-bar">
        <input type="search" id="sessions-search" placeholder="Search member…">
        <select id="sessions-status">
          <option value="">All statuses</option>
          <option value="pending">Pending</option>
          <option value="confirmed">Confirmed</option>
          <option value="completed">Completed</option>
          <option value="cancelled">Cancelled</option>
        </select>
      </div>

      <article class="card mt-m">
        <header class="card-header">
          <h2 class="card-title">Private Bookings Schedule</h2>
        </header>

        <?php if (empty($bookings)): ?>
          <p class="card-body text-muted">No members have booked private sessions with you yet.</p>
        <?php else: ?>
          <div class="table-wrap">
            <table class="data-table" id="sessions-table">
              <thead>
                <tr>
                  <th scope="col">Date</th>
                  <th scope="col">Time</th>
                  <th scope="col">Member</th>
                  <th scope="col">Status</th>
                  <th scope="col">Notes</th>
                  <th scope="col">Actions</th>
                </tr>
              </thead>
              <tbody>
                <?php foreach ($bookings as $b):
                  $isPast        = $b['booking_date'] < $today;
                  $displayStatus = ($b['status'] === 'confirmed' && $isPast) ? 'completed' : $b['status'];
                  $statusClass   = match($displayStatus) {
                      'confirmed'  => 'status-available',
                      'completed'  => 'status-in-use',
                      'pending'    => 'status-waitlist',
                      'cancelled'  => 'status-maintenance',
                      default      => ''
                  };
                ?>
                  <tr data-search="<?= e(strtolower($b['member_name'] . ' ' . $b['member_username'])) ?>"
                      data-status="<?= e($displayStatus) ?>">
                    <th scope="row"><?= e(date('d M Y', strtotime($b['booking_date']))) ?></th>
                    <td><strong><?= e($b['booking_time']) ?></strong></td>
                    <td>
                      <a href="/pages/users/public.php?id=<?= (int)$b['member_id'] ?>&from=/pages/sessions/list.php" class="trainer-link">
                        <?= e($b['member_name']) ?>
                      </a>
                      <span class="text-muted">(@<?= e($b['member_username']) ?>)</span>
                    </td>
                    <td>
                      <span class="status-badge <?= $statusClass ?>">
                        <?= e(ucfirst($displayStatus)) ?>
                      </span>
                    </td>
                    <td class="text-muted small"><?= e($b['notes'] ?? '—') ?></td>
                    <td>
                      <div class="card-actions">
                        <?php if (!$isPast && $b['status'] === 'pending'): ?>
                          <form action="/actions/sessions/update.php" method="POST">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                            <input type="hidden" name="status" value="confirmed">
                            <button type="submit" class="btn btn-primary btn-sm">Confirm</button>
                          </form>
                          <form action="/actions/sessions/update.php" method="POST"
                                data-confirm="Decline this booking?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                            <input type="hidden" name="status" value="cancelled">
                            <button type="submit" class="btn btn-outline btn-sm">Decline</button>
                          </form>
                        <?php elseif (!$isPast && $b['status'] === 'confirmed'): ?>
                          <form action="/actions/sessions/update.php" method="POST"
                                data-confirm="Cancel this booking?">
                            <?= csrf_field() ?>
                            <input type="hidden" name="booking_id" value="<?= (int)$b['id'] ?>">
                            <input type="hidden" name="status" value="cancelled">
                            <button type="submit" class="btn btn-outline btn-sm">Cancel</button>
                          </form>
                        <?php endif; ?>
                      </div>
                    </td>
                  </tr>
                <?php endforeach; ?>
                <tr id="sessions-table-empty" class="table-empty-state hidden">
                  <td colspan="6">No bookings match the current filters.</td>
                </tr>
              </tbody>
            </table>
          </div>
        <?php endif; ?>
      </article>
    </section>
    <script src="/js/table-filter.js"></script>
    <script src="/js/sessions.js"></script>
    <script>
      initTableFilter({
        tableId:  'sessions-table',
        searchId: 'sessions-search',
        filters:  [{ id: 'sessions-status', attr: 'status' }]
      });
    </script>

  <?php endif; ?>
</main>

<?php require __DIR__ . '/../../includes/layout/footer.php'; ?>