<?php
// includes/components.php
// Shared render helpers for repeated UI fragments.

declare(strict_types=1);

require_once __DIR__ . '/sanitize.php';
require_once __DIR__ . '/session.php';
require_once __DIR__ . '/helpers.php';

function render_class_card(array $class, array $options = []): void {
    $statusLabel = $options['status_label'] ?? null;
    $statusClass = $options['status_class'] ?? '';
    $showDescription = $options['show_description'] ?? false;
    $actionHtml = $options['action_html'] ?? '';
    $metaItems = $options['meta'] ?? default_class_meta($class);
    $enrollmentStatus = $options['enrollment_status'] ?? '';
    ?>
    <article
      class="card class-card"
      <?= $enrollmentStatus !== '' ? 'data-enrollment-status="' . attr($enrollmentStatus) . '"' : '' ?>
    >
      <header class="card-header">
        <div>
          <span class="badge"><?= e(category_label($class['category'])) ?></span>
          <h3 class="card-title"><?= e($class['name']) ?></h3>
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
        <?= $actionHtml ?>
      </footer>
    </article>
    <?php
}

function default_class_meta(array $class): array {
    $items = [];

    if (array_key_exists('trainer_name', $class)) {
        $trainerId   = $class['trainer_id'] ?? null;
        $trainerName = e($class['trainer_name'] ?? 'TBA');
        $trainerHtml = $trainerId
            ? '<a class="trainer-link" href="/trainer.php?id=' . (int)$trainerId . '">' . $trainerName . '</a>'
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
    $label = $isFull ? 'Join Waitlist' : 'Book';
    $class = $isFull ? 'btn btn-outline btn-waitlist btn-sm' : 'btn btn-outline btn-sm';

    if (!$redirectTo) {
        $redirectTo = $_SERVER['REQUEST_URI'] ?? '/dashboard.php';
    }

    return '<form action="/actions/enroll.php" method="POST" class="inline-form"'
        . ' data-action="enroll" data-class-id="' . $classId . '">'
        . csrf_field()
        . '<input type="hidden" name="class_id" value="' . $classId . '">'
        . '<input type="hidden" name="redirect_to" value="' . attr($redirectTo) . '">'
        . '<button type="submit" class="' . $class . '">' . $label . '</button>'
        . '</form>';
}

function cancel_action_html(int $classId, string $redirectTo = ''): string {
    if (!$redirectTo) {
        $redirectTo = $_SERVER['REQUEST_URI'] ?? '/dashboard.php';
    }
    return '<form action="/actions/cancel_enrollment.php" method="POST" class="inline-form"'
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

function render_equipment_card(array $item): void {
    $status      = $item['status'];
    $statusClass = equipment_status_class($status);
    $statusLabel = equipment_status_label($status);
    $categoryLabel = category_label($item['category']);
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
    return match(true) {
        str_contains($zoneName, 'Cardio')     => '🏃',
        str_contains($zoneName, 'Strength')   => '🏋️',
        str_contains($zoneName, 'Functional') => '⚡',
        str_contains($zoneName, 'Recovery')   => '🧘',
        default                               => '🔧',
    };
}
