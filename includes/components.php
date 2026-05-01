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
      <div class="card-header">
        <div>
          <span class="badge"><?= e(category_label($class['category'])) ?></span>
          <h3 class="card-title"><?= e($class['name']) ?></h3>
        </div>
        <?php if ($statusLabel): ?>
          <span class="status-badge <?= e($statusClass) ?>">
            <?= e($statusLabel) ?>
          </span>
        <?php endif; ?>
      </div>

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
        <p class="class-desc"><?= e($class['description'] ?? '') ?></p>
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
        $items[] = [
            'label' => 'Trainer',
            'html'  => 'Trainer: <strong>' . e($class['trainer_name'] ?? 'TBA') . '</strong>',
        ];
    }

    $items[] = [
        'label' => 'Level',
        'html'  => 'Level: <strong>' . e(category_label($class['level'])) . '</strong>',
    ];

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

function enroll_action_html(int $classId, bool $isFull): string {
    $label = $isFull ? 'Join Waitlist' : 'Book';
    $class = $isFull ? 'btn btn-outline btn-waitlist btn-sm' : 'btn btn-outline btn-sm';

    return '<form action="/actions/enroll.php" method="POST" class="inline-form">'
        . csrf_field()
        . '<input type="hidden" name="class_id" value="' . $classId . '">'
        . '<button type="submit" class="' . $class . '">' . $label . '</button>'
        . '</form>';
}

function cancel_action_html(int $classId): string {
    return '<form action="/actions/cancel_enrollment.php" method="POST" class="inline-form">'
        . csrf_field()
        . '<input type="hidden" name="class_id" value="' . $classId . '">'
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
