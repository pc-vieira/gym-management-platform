<?php
// includes/helpers.php
// Small shared presentation helpers used across pages.

declare(strict_types=1);

// ─── Domain constants (single source of truth for validation) ──────
function class_types(): array              { return ['mobility', 'strength', 'cardio', 'functional']; }
function class_levels(): array             { return ['beginner', 'intermediate', 'advanced']; }
function class_time_buckets(): array       { return ['morning', 'afternoon', 'evening']; }
function enrollment_filter_statuses(): array { return ['enrolled', 'waitlist']; }
function weekdays(): array                 { return ['mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun']; }
function equipment_categories(): array     { return ['cardio', 'strength', 'functional', 'recovery']; }
function equipment_statuses(): array       { return ['available', 'in-use', 'maintenance']; }
function user_roles(): array               { return ['member', 'trainer', 'admin']; }
function user_plans(): array               { return ['none', 'starter', 'pro', 'elite']; }
function paid_user_plans(): array          { return ['starter', 'pro', 'elite']; }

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
    // Must be a site-relative path. Reject protocol-relative URLs ("//host")
    // and any scheme ("://") to prevent open redirects.
    if ($url !== '' && str_starts_with($url, '/') && !str_starts_with($url, '//') && !str_contains($url, '://')) {
        return $url;
    }
    return $default;
}
