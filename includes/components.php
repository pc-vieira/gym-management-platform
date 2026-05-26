<?php
// includes/components.php
// Shared render helpers for repeated UI fragments.

declare(strict_types=1);

require_once __DIR__ . '/lib/sanitize.php';
require_once __DIR__ . '/lib/session.php';
require_once __DIR__ . '/lib/helpers.php';
require_once __DIR__ . '/data.php';

function render_star_rating(float $rating): string {
    $html = '<div class="star-rating" aria-label="Rating: ' . number_format($rating, 1) . ' out of 5 stars">';
    for ($i = 1; $i <= 5; $i++) {
        if ($rating >= $i) {
            $html .= '<span class="star star--full">★</span>';
        } elseif ($rating > ($i - 1) && $rating < $i) {
            $percent = (int)round(($rating - ($i - 1)) * 100);
            $html .= '<span class="star star--half"><span style="width: ' . $percent . '%;">★</span>☆</span>';
        } else {
            $html .= '<span class="star star--empty">☆</span>';
        }
    }
    $html .= '</div>';
    return $html;
}


function render_class_card(array $class, array $options = []): void {
    $statusLabel      = $options['status_label'] ?? null;
    $statusClass      = $options['status_class'] ?? '';
    $showDescription  = $options['show_description'] ?? false;
    $actionHtml       = $options['action_html'] ?? '';
    $metaItems        = $options['meta'] ?? default_class_meta($class);
    $enrollmentStatus = $options['enrollment_status'] ?? '';
    $cardFrom         = $options['from'] ?? '';
    // Use pre-fetched data when available (avoids N+1 queries)
    $ratingSummary    = $options['rating_summary'] ?? get_class_rating_summary((int)$class['id']);
    $memberReview     = $options['member_review'] ?? null;
    $fromParam        = $cardFrom !== '' ? '&from=' . rawurlencode($cardFrom) : '';
    $detailUrl        = !empty($class['id']) ? '/pages/classes/detail.php?id=' . (int)$class['id'] . $fromParam : null;
    ?>
    <article
      class="card class-card"
      <?= $enrollmentStatus !== '' ? 'data-enrollment-status="' . attr($enrollmentStatus) . '"' : '' ?>
    >
      <header class="card-header">
        <div>
          <span class="badge"><?= e(category_label($class['category'])) ?></span>
          <h3 class="card-title">
            <?php if ($detailUrl): ?>
              <a href="<?= attr($detailUrl) ?>"><?= e($class['name']) ?></a>
            <?php else: ?>
              <?= e($class['name']) ?>
            <?php endif; ?>
          </h3>
          <?php if ($ratingSummary['review_count'] > 0): ?>
            <div class="class-rating-wrapper">
              <?= render_star_rating($ratingSummary['avg_rating']) ?>
              <span class="rating-value"><?= number_format($ratingSummary['avg_rating'], 1) ?></span>
              <?php if ($detailUrl): ?>
                <a href="<?= attr($detailUrl) ?>#reviews" class="view-reviews-link">
                  <?= $ratingSummary['review_count'] ?> <?= $ratingSummary['review_count'] === 1 ? 'review' : 'reviews' ?>
                </a>
              <?php endif; ?>
            </div>
          <?php endif; ?>
        </div>
        <?php if ($statusLabel): ?>
          <span class="status-badge <?= e($statusClass) ?>">
            <?= e($statusLabel) ?>
          </span>
        <?php endif; ?>
      </header>

      <?php if (!empty($metaItems)): ?>
        <dl class="class-meta">
          <?php foreach ($metaItems as $item): ?>
            <div class="meta-item">
              <dt class="sr-only"><?= e($item['label']) ?></dt>
              <dd><?= $item['html'] ?></dd>
            </div>
          <?php endforeach; ?>
        </dl>
      <?php endif; ?>

      <?php if ($showDescription): ?>
        <p class="card-body"><?= e($class['description'] ?? '') ?></p>
      <?php endif; ?>

      <footer class="card-footer">
        <div class="schedule-info">
          <span class="day-label"><?= e(day_label($class['day_of_week'])) ?></span>
          <time datetime="<?= attr($class['start_time']) ?>"><?= e(format_class_time($class['start_time'])) ?></time>
        </div>
        <div class="card-actions">
          <?= $actionHtml ?>
        </div>
      </footer>
    </article>
    <?php
}

function weekly_schedule_days(): array {
    return [
        'mon' => ['label' => 'Mon', 'column' => 2],
        'tue' => ['label' => 'Tue', 'column' => 3],
        'wed' => ['label' => 'Wed', 'column' => 4],
        'thu' => ['label' => 'Thu', 'column' => 5],
        'fri' => ['label' => 'Fri', 'column' => 6],
        'sat' => ['label' => 'Sat', 'column' => 7],
        'sun' => ['label' => 'Sun', 'column' => 8],
    ];
}

function render_weekly_schedule(array $classes, array $options = []): void {
    $days = weekly_schedule_days();
    $startHour = (int)($options['start_hour'] ?? 6);
    $endHour   = (int)($options['end_hour']   ?? 22);

    // Auto-shrink to the actual range of classes (+1h padding on each side)
    if (!empty($classes) && !array_key_exists('start_hour', $options) && !array_key_exists('end_hour', $options)) {
        $minHour = PHP_INT_MAX;
        $maxEnd  = 0;
        foreach ($classes as $c) {
            $h = (int)substr($c['start_time'], 0, 2);
            $m = (int)substr($c['start_time'], 3, 2);
            $endMin = $h * 60 + $m + (int)($c['duration_min'] ?? 60);
            $minHour = min($minHour, $h);
            $maxEnd  = max($maxEnd, (int)ceil($endMin / 60));
        }
        $startHour = max(6, $minHour - 1);
        $endHour   = min(23, $maxEnd);
    }
    $compact = !empty($options['compact']);
    $linkResolver = $options['link_resolver'] ?? null;
    $statusResolver = $options['status_resolver'] ?? null;
    ?>
    <div class="schedule-wrapper<?= $compact ? ' schedule-wrapper--compact' : '' ?>">
      <div class="schedule-grid<?= $compact ? ' schedule-grid--compact' : '' ?>">
        <div class="schedule-corner"></div>

        <?php foreach ($days as $day): ?>
          <div class="schedule-day-header"><?= e($day['label']) ?></div>
        <?php endforeach; ?>

        <?php for ($hour = $startHour; $hour <= $endHour; $hour++): ?>
          <?php
          $displayHour = $hour % 12 ?: 12;
          $period = $hour >= 12 ? 'PM' : 'AM';
          ?>
          <div
            class="schedule-time-label"
            style="grid-row: <?= ($hour - $startHour) * 2 + 2 ?> / span 2;"
          >
            <?= $displayHour . ':00 ' . $period ?>
          </div>
        <?php endfor; ?>

        <?php for ($hour = $startHour; $hour <= $endHour; $hour++): ?>
          <div
            class="schedule-row-line"
            style="grid-row: <?= ($hour - $startHour) * 2 + 2 ?>;"
          ></div>
        <?php endfor; ?>

        <?php foreach ($classes as $class): ?>
          <?php
          if (!isset($days[$class['day_of_week']])) {
              continue;
          }

          $hour = (int)substr($class['start_time'], 0, 2);
          $minute = (int)substr($class['start_time'], 3, 2);
          $rowStart = (($hour - $startHour) * 2) + ($minute >= 30 ? 3 : 2);
          $durationBlocks = max(2, (int)ceil(((int)$class['duration_min']) / 30));
          $column = $days[$class['day_of_week']]['column'];
          $href = is_callable($linkResolver) ? (string)$linkResolver($class) : '/pages/classes/list.php';
          $status = is_callable($statusResolver) ? (string)$statusResolver($class) : '';
          $details = trim(
              $class['name'] . ' • '
              . category_label($class['category'] ?? '') . ' • '
              . category_label($class['level'] ?? '') . ' • '
              . (int)$class['duration_min'] . ' min',
              " •"
          );
          ?>
          <a
            href="<?= attr($href) ?>"
            class="schedule-class<?= $status !== '' ? ' schedule-class--' . attr($status) : '' ?>"
            title="<?= e($details) ?>"
            style="grid-column: <?= $column ?>; grid-row: <?= $rowStart ?> / span <?= $durationBlocks ?>;"
          >
            <div class="schedule-class-top">
              <time class="schedule-class-time" datetime="<?= attr($class['start_time']) ?>"><?= e(format_class_time($class['start_time'])) ?></time>
              <span class="schedule-class-duration">· <?= (int)$class['duration_min'] ?>m</span>
            </div>

            <h3 class="schedule-class-title"><?= e($class['name']) ?></h3>

            <p class="schedule-class-category">
              <?= e(category_label($class['category'] ?? '')) ?>
              <?php if ($status !== ''): ?>
                <span>
                  <?= e(enrollment_status_label($status)) ?>
                  <?php if ($status === 'waitlist' && isset($class['waitlist_position'])): ?>
                    #<?= (int)$class['waitlist_position'] ?>
                  <?php endif; ?>
                </span>
              <?php endif; ?>
            </p>
          </a>
        <?php endforeach; ?>
      </div>
    </div>
    <?php
}

function default_class_meta(array $class, string $from = ''): array {
    $items = [];

    if (array_key_exists('trainer_name', $class)) {
        $trainerId   = $class['trainer_id'] ?? null;
        $trainerName = e($class['trainer_name'] ?? 'TBA');
        $fromParam   = $from !== '' ? '&from=' . rawurlencode($from) : '';
        $trainerHtml = $trainerId
            ? '<a class="trainer-link" href="/pages/users/public.php?id=' . (int)$trainerId . $fromParam . '">' . $trainerName . '</a>'
            : $trainerName;
        $items[] = [
            'label' => 'Trainer',
            'html'  => 'Trainer: <strong>' . $trainerHtml . '</strong>',
        ];
    }

    $items[] = [
        'label' => 'Level',
        'html'  => 'Level: <strong>' . e(category_label($class['level'])) . '</strong>',
    ];

    if (!empty($class['duration_min'])) {
        $items[] = [
            'label' => 'Duration',
            'html'  => 'Duration: <strong>' . (int)$class['duration_min'] . ' min</strong>',
        ];
    }

    return $items;
}

function class_availability_meta(int $enrolled, int $capacity): array {
    $isFull    = $enrolled >= $capacity;
    $spotsLeft = $capacity - $enrolled;
    $ratio     = $enrolled . ' / ' . $capacity;

    if ($isFull) {
        $inner = '<strong class="text-danger">' . $ratio . '</strong> &mdash; Full';
    } elseif ($spotsLeft <= 3) {
        $inner = '<strong class="text-primary">' . $ratio . '</strong> &mdash; Almost full';
    } else {
        $inner = '<strong>' . $ratio . '</strong>';
    }

    return [
        'label' => 'Spots',
        'html'  => 'Spots: ' . $inner,
    ];
}

function enroll_action_html(int $classId, bool $isFull, string $redirectTo = ''): string {
    $label = $isFull ? 'Waitlist' : 'Book';
    $class = $isFull ? 'btn btn-outline btn-waitlist btn-sm' : 'btn btn-outline btn-sm';

    if (!$redirectTo) {
        $redirectTo = $_SERVER['REQUEST_URI'] ?? '/pages/dashboard/';
    }

    return '<form action="/actions/enrollments/enroll.php" method="POST" class="inline-form"'
        . ' data-action="enroll" data-class-id="' . $classId . '">'
        . csrf_field()
        . '<input type="hidden" name="class_id" value="' . $classId . '">'
        . '<input type="hidden" name="redirect_to" value="' . attr($redirectTo) . '">'
        . '<button type="submit" class="' . $class . '">' . $label . '</button>'
        . '</form>';
}

function cancel_action_html(int $classId, string $redirectTo = ''): string {
    if (!$redirectTo) {
        $redirectTo = $_SERVER['REQUEST_URI'] ?? '/pages/dashboard/';
    }
    return '<form action="/actions/enrollments/cancel.php" method="POST" class="inline-form"'
        . ' data-action="cancel" data-class-id="' . $classId . '">'
        . csrf_field()
        . '<input type="hidden" name="class_id" value="' . $classId . '">'
        . '<input type="hidden" name="redirect_to" value="' . attr($redirectTo) . '">'
        . '<button type="submit" class="btn btn-outline btn-sm">Cancel</button>'
        . '</form>';
}

function class_roster_meta(int $enrolledCount, int $capacity, int $waitlistCount): array {
    $items = [
        [
            'label' => 'Enrolled',
            'html'  => 'Enrolled: <strong>' . $enrolledCount . ' / ' . $capacity . '</strong>',
        ],
    ];

    if ($waitlistCount > 0) {
        $items[] = [
            'label' => 'Waitlist',
            'html'  => '<span class="text-warning">Waitlist: <strong>' . $waitlistCount . '</strong></span>',
        ];
    }

    return $items;
}

function waitlist_position_meta(?int $position): array {
    return [
        'label' => 'Waitlist position',
        'html'  => 'Waitlist position: <strong>' . e((string)max(1, (int)$position)) . '</strong>',
    ];
}

function render_equipment_card(array $item, array $options = []): void {
    $status      = $item['status'];
    $statusClass = equipment_status_class($status);
    $statusLabel = equipment_status_label($status);
    $categoryLabel = category_label($item['category']);
    $editUrl     = $options['edit_url'] ?? null;
    ?>
    <article
      class="card"
      data-category="<?= attr($item['category']) ?>"
      data-status="<?= attr($status) ?>"
    >
      <header class="card-header">
        <div>
          <span class="badge"><?= e($categoryLabel) ?></span>
          <h3 class="card-title"><?= e($item['name']) ?></h3>
        </div>
        <span class="status-badge <?= e($statusClass) ?>"
              aria-label="Status: <?= attr($statusLabel) ?>">
          <?= e($statusLabel) ?>
        </span>
      </header>
      <p class="card-body"><?= e($item['description'] ?? '') ?></p>
      <?php if ($editUrl): ?>
        <footer class="card-footer">
          <div class="card-actions">
            <a href="<?= attr($editUrl) ?>" class="btn btn-outline btn-sm">Edit</a>
          </div>
        </footer>
      <?php endif; ?>
    </article>
    <?php
}

function equipment_status_label(string $status): string {
    return match($status) {
        'available'   => 'Available',
        'in-use'      => 'In Use',
        'maintenance' => 'Maintenance',
        default       => ucfirst($status),
    };
}

function equipment_status_class(string $status): string {
    return match($status) {
        'available'   => 'status-available',
        'in-use'      => 'status-in-use',
        'maintenance' => 'status-maintenance',
        default       => '',
    };
}

function equipment_zone_icon(string $zoneName): string {
    return '';
}

