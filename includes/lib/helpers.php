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
function category_label(?string $category): string {
    return ucfirst((string)$category);
}

function enrollment_status_label(string $status): string {
    if ($status === 'confirmed') {
        return 'Confirmed';
    }
    if ($status === 'pending') {
        return 'Pending';
    }
    return $status === 'waitlist' ? 'Waitlisted' : 'Enrolled';
}

function enrollment_status_class(string $status): string {
    if ($status === 'confirmed') {
        return 'status-available';
    }
    if ($status === 'pending') {
        return 'status-waitlist';
    }
    return $status === 'waitlist' ? 'status-waitlist' : 'status-available';
}

function safe_back_url(string $url, string $default): string {
    if ($url !== '' && str_starts_with($url, '/') && !str_contains($url, '://')) {
        return $url;
    }
    return $default;
}
