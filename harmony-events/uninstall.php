<?php
/**
 * Uninstall Harmony Events
 * 
 * This file runs when the plugin is uninstalled/deleted.
 */

// If uninstall not called from WordPress, exit
if (!defined('WP_UNINSTALL_PLUGIN')) {
    exit;
}

// Check if we should delete data
$delete_data = get_option('harmony_events_delete_data_on_uninstall', false);

if (!$delete_data) {
    return;
}

global $wpdb;

// Delete custom tables
$tables = array(
    $wpdb->prefix . 'harmony_event_registrations',
    $wpdb->prefix . 'harmony_event_waiting_list',
    $wpdb->prefix . 'harmony_event_coupons',
    $wpdb->prefix . 'harmony_event_coupon_usage',
    $wpdb->prefix . 'harmony_event_notifications',
    $wpdb->prefix . 'harmony_event_checkins',
    $wpdb->prefix . 'harmony_event_ticket_types',
);

foreach ($tables as $table) {
    $wpdb->query("DROP TABLE IF EXISTS {$table}");
}

// Delete all events
$events = get_posts(array(
    'post_type' => 'harmony_event',
    'numberposts' => -1,
    'post_status' => 'any',
));

foreach ($events as $event) {
    wp_delete_post($event->ID, true);
}

// Delete all options
$options = array(
    'harmony_events_terminal_name',
    'harmony_events_currency',
    'harmony_events_success_redirect',
    'harmony_events_success_url',
    'harmony_events_reminder_enabled',
    'harmony_events_reminder_hours',
    'harmony_events_email_from_name',
    'harmony_events_email_from_address',
    'harmony_events_delete_data_on_uninstall',
);

foreach ($options as $option) {
    delete_option($option);
}

// Delete QR code images directory
$upload_dir = wp_upload_dir();
$qr_dir = $upload_dir['basedir'] . '/harmony-events-qr/';

if (is_dir($qr_dir)) {
    $files = glob($qr_dir . '*');
    foreach ($files as $file) {
        if (is_file($file)) {
            unlink($file);
        }
    }
    rmdir($qr_dir);
}

// Clear scheduled cron jobs
wp_clear_scheduled_hook('harmony_events_expire_invites');

// Flush rewrite rules
flush_rewrite_rules();
