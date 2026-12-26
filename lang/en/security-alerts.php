<?php

declare(strict_types=1);

/*
| The page, its navigation badge, the dashboard widget and their notices.
| Publish with php artisan vendor:publish --tag=filament-security-alerts-lang
| and edit lang/vendor/filament-security-alerts/{locale}/security-alerts.php.
*/

return [
    'navigation_label' => 'Security alerts',

    // The navigation badge's tooltip
    'badge' => [
        'exploited' => ':count exploited in the wild',
        'critical' => ':count critical',
        'both' => ':critical critical, :exploited exploited in the wild',
    ],

    // Check now
    'check_now' => 'Check now',
    'not_set_up_title' => 'Security alerts isn’t set up yet',
    'not_set_up_body' => 'Run php artisan migrate, then check again.',
    'too_soon_title' => 'Checked a moment ago',
    'too_soon_body' => 'Try again in :count second.|Try again in :count seconds.',
    'new' => ':count new',
    'fixed' => ':count fixed',
    'incomplete_title' => 'Check incomplete',
    'incomplete_body' => ':problems Nothing was marked as fixed.',
    'all_clear' => 'All clear',
    'clear_body' => 'No known vulnerabilities in :packages.',
    'clear_body_changes' => 'No known vulnerabilities in :packages: :changes.',
    'open_body' => ':alerts.',
    'open_body_changes' => ':alerts: :changes.',
    'complete' => 'Check complete',
    'complete_exploited' => 'Check complete: exploited in the wild',
    'packages' => ':count package|:count packages',
    'open_alerts' => ':count open alert|:count open alerts',
    'hours' => ':count hour|:count hours',

    // The table
    'exploited' => 'Exploited',
    'severity' => 'Severity',
    'package' => 'Package',
    'dev' => 'dev',
    'advisory' => 'Advisory',
    'read_advisory' => 'Read the advisory',
    'installed' => 'Installed',
    'fixed_in' => 'Fixed in',
    'no_fix' => 'No fix yet',
    'affected' => 'Affected: :versions',
    'first_seen' => 'First seen',
    'ecosystem' => 'Ecosystem',
    'exploited_in_the_wild' => 'Exploited in the wild',
    'listed' => 'Listed :date',
    'due' => 'due :date',
    'ransomware' => 'ransomware',
    'nothing_matches' => 'Nothing matches',
    'nothing_matches_hint' => 'Try a different search or clear the filters.',

    // The status line above the table
    'not_set_up' => 'Not set up',
    'table_missing' => 'The alerts table is missing. Run <code>php artisan migrate</code>, then check.',
    'not_checked' => 'Not checked yet',
    'not_checked_hint' => 'Click “Check now”, or make sure the Laravel scheduler is running: the check runs daily.',
    'out_of_date' => 'Out of date',
    'last_checked_at' => 'Last checked :time.',
    'scheduler_running' => 'Is the Laravel scheduler running?',
    'checked' => 'Checked',
    'looked_at' => ':packages looked at',
    'via' => 'via :source',
    'incomplete' => 'Incomplete',
    'incomplete_hint' => 'A lockfile or advisory source couldn’t be read. Nothing was marked as fixed.',

    // Nothing open
    'nothing_found' => 'Nothing found yet',
    'no_check_hint' => 'No check has run. Click “Check now” to look at the packages this app runs.',
    'none_of_count' => 'None of the :count packages this app runs has a known vulnerability.',
    'none_of' => 'None of the packages this app runs has a known vulnerability.',
    'checked_ago' => 'Checked :when.',

    // The dashboard widget
    'widget' => [
        'heading' => 'Security alerts',
        'exploited' => 'Exploited in the wild',
        'nothing_under_attack' => 'Nothing under attack',
        'patch_today' => 'Patch today',
        'patch_package_today' => ':package :version · patch today',
        'critical' => 'Critical',
        'high' => 'High',
        'medium' => 'Medium',
        'low' => 'Low',
        'last_checked' => 'Last checked',
        'never' => 'Never',
        'run_a_check' => 'Run a check, or start the scheduler',
        'over' => 'Over :hours ago: is the scheduler running?',
        'packages_checked' => ':packages checked',
        'scheduled_daily' => 'Scheduled daily',
    ],
];
