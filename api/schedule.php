<?php
// api/schedule.php — AJAX endpoint for weekly schedule

declare(strict_types=1);

require_once __DIR__ . '/../includes/lib/session.php';
require_once __DIR__ . '/../includes/lib/sanitize.php';
require_once __DIR__ . '/../includes/lib/helpers.php';
require_once __DIR__ . '/../includes/data.php';
require_once __DIR__ . '/../includes/components.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    echo json_encode(['error' => 'Unauthorized']);
    exit;
}

$user       = current_user();
$role       = current_role();
$userId     = (int)$user['id'];
$trainerId  = positive_int_filter($_GET['trainer_id'] ?? 0);
$weekOffset = max(-52, min(52, (int)($_GET['week'] ?? 0)));

$baseMonday  = strtotime('monday this week');
$startOfWeek = date('Y-m-d', $baseMonday + $weekOffset * 604800);
$endOfWeek   = date('Y-m-d', $baseMonday + $weekOffset * 604800 + 6 * 86400);

// ─── Week label ───────────────────────────────────────────────
$prefix = match($weekOffset) { 0 => 'This week · ', 1 => 'Next week · ', -1 => 'Last week · ', default => '' };
$weekLabel = $prefix . date('d M', strtotime($startOfWeek)) . ' – ' . date('d M', strtotime($endOfWeek));

// ─── Build classes array based on context ────────────────────
$classes        = [];
$linkResolver   = null;
$statusResolver = null;

$filter_private_sessions = function (array $bookings, string $start, string $end, string $nameKey, string $statusKey): array {
    $result = [];
    foreach ($bookings as $b) {
        if ($b['status'] === 'cancelled') continue;
        if ($b['booking_date'] < $start || $b['booking_date'] > $end) continue;
        $result[] = [
            'id'          => 0,
            'name'        => $b[$nameKey],
            'day_of_week' => strtolower(date('D', strtotime($b['booking_date']))),
            'start_time'  => $b['booking_time'],
            'duration_min'=> 60,
            'category'    => 'Private',
            'level'       => 'Session',
            $statusKey    => $b['status'],
            'is_private'  => true,
        ];
    }
    return $result;
};

if ($trainerId > 0) {
    // ── Public trainer profile ────────────────────────────────
    $classes = get_trainer_classes($trainerId);
    $privates = $filter_private_sessions(
        get_trainer_private_bookings($trainerId), $startOfWeek, $endOfWeek, 'member_name', 'status'
    );
    foreach ($privates as &$p) { $p['name'] = 'Private Session'; }
    $classes = array_merge($classes, $privates);

    $linkResolver = fn(array $c): string => !empty($c['is_private'])
        ? '#'
        : '/pages/classes/detail.php?id=' . (int)$c['id'] . '&from=' . rawurlencode('/pages/users/public.php?id=' . $trainerId);

} elseif ($role === 'trainer') {
    // ── Trainer dashboard ─────────────────────────────────────
    $classes = array_merge(
        get_trainer_classes($userId),
        $filter_private_sessions(get_trainer_private_bookings($userId), $startOfWeek, $endOfWeek, 'member_name', 'status')
    );
    $linkResolver   = fn(array $c): string => !empty($c['is_private']) ? '/pages/sessions/list.php' : '/pages/classes/detail.php?id=' . (int)$c['id'] . '&from=/pages/dashboard/';
    $statusResolver = fn(array $c): string => !empty($c['is_private']) ? (string)($c['status'] ?? '') : '';

} elseif ($role === 'member') {
    // ── Member dashboard ──────────────────────────────────────
    $tiers = ['none' => 0, 'starter' => 1, 'pro' => 2, 'elite' => 3];
    $tier  = $tiers[$user['plan'] ?? 'none'] ?? 0;
    $classes = $tier >= 1 ? get_member_schedule($userId) : [];
    if ($tier >= 3) {
        foreach ($filter_private_sessions(get_member_private_bookings($userId), $startOfWeek, $endOfWeek, 'trainer_name', 'enroll_status') as $p) {
            $p['name'] = '1-on-1: ' . $p['name'];
            $classes[] = $p;
        }
    }
    $linkResolver   = fn(array $c): string => !empty($c['is_private']) ? '/pages/sessions/list.php' : '/pages/classes/detail.php?id=' . (int)$c['id'] . '&from=/pages/dashboard/';
    $statusResolver = fn(array $c): string => (string)($c['enroll_status'] ?? '');
}

// ─── Sort ─────────────────────────────────────────────────────
if (!empty($classes)) {
    $daysOrder = array_flip(weekdays());
    usort($classes, function ($a, $b) use ($daysOrder) {
        $da = $daysOrder[$a['day_of_week']] ?? 9;
        $db = $daysOrder[$b['day_of_week']] ?? 9;
        return $da !== $db ? $da <=> $db : strcmp($a['start_time'], $b['start_time']);
    });
}

// ─── Render ───────────────────────────────────────────────────
ob_start();
if (!empty($classes)) {
    render_weekly_schedule($classes, [
        'link_resolver'   => $linkResolver,
        'status_resolver' => $statusResolver,
    ]);
}
$html = ob_get_clean();

echo json_encode([
    'html'      => $html,
    'weekLabel' => $weekLabel,
    'empty'     => empty($classes),
]);