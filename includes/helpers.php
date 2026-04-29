<?php
// includes/helpers.php
// Small shared presentation helpers used across pages.

declare(strict_types=1);

function day_labels(): array {
    return [
        'mon' => 'Monday',
        'tue' => 'Tuesday',
        'wed' => 'Wednesday',
        'thu' => 'Thursday',
        'fri' => 'Friday',
        'sat' => 'Saturday',
        'sun' => 'Sunday',
    ];
}

function day_label(?string $day): string {
    if ($day === null) {
        return '';
    }

    $labels = day_labels();
    return $labels[$day] ?? $day;
}

function format_class_time(string $time): string {
    return date('g:i A', strtotime($time));
}

function valid_filter(string $value, array $allowed): string {
    $value = trim($value);
    return in_array($value, $allowed, true) ? $value : '';
}

function positive_int_filter(mixed $value): int {
    return max(0, (int)$value);
}

function category_label(?string $category): string {
    return ucfirst((string)$category);
}

function enrollment_status_label(string $status): string {
    return $status === 'waitlist' ? 'Waitlisted' : 'Enrolled';
}

function enrollment_status_class(string $status): string {
    return $status === 'waitlist' ? 'status-waitlist' : 'status-available';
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
