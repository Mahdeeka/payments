<?php
/**
 * Admin Settings Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Settings {
    
    public static function init() {
        add_action('admin_init', array(__CLASS__, 'register_settings'));
    }
    
    /**
     * Register settings
     */
    public static function register_settings() {
        // Payment settings
        register_setting('harmony_events_settings', 'harmony_events_terminal_name');
        register_setting('harmony_events_settings', 'harmony_events_currency');
        
        // Email settings
        register_setting('harmony_events_settings', 'harmony_events_email_from_name');
        register_setting('harmony_events_settings', 'harmony_events_email_from_address');
        
        // Reminder settings
        register_setting('harmony_events_settings', 'harmony_events_reminder_enabled');
        register_setting('harmony_events_settings', 'harmony_events_reminder_hours');
    }
    
    /**
     * Render settings page
     */
    public static function render_page() {
        // Handle form submission
        if (isset($_POST['harmony_events_save_settings'])) {
            if (wp_verify_nonce($_POST['_wpnonce'], 'harmony_events_settings')) {
                // Payment
                update_option('harmony_events_terminal_name', sanitize_text_field($_POST['terminal_name']));
                update_option('harmony_events_currency', sanitize_text_field($_POST['currency']));
                
                // Email
                update_option('harmony_events_email_from_name', sanitize_text_field($_POST['email_from_name']));
                update_option('harmony_events_email_from_address', sanitize_email($_POST['email_from_address']));
                
                // Reminder
                update_option('harmony_events_reminder_enabled', isset($_POST['reminder_enabled']) ? '1' : '');
                update_option('harmony_events_reminder_hours', intval($_POST['reminder_hours']));
                
                echo '<div class="notice notice-success"><p>' . __('تم حفظ الإعدادات', 'harmony-events') . '</p></div>';
            }
        }
        
        // Get current values
        $settings = array(
            'terminal_name' => get_option('harmony_events_terminal_name', HARMONY_EVENTS_TERMINAL),
            'currency' => get_option('harmony_events_currency', 'ILS'),
            'email_from_name' => get_option('harmony_events_email_from_name', 'Harmony Community'),
            'email_from_address' => get_option('harmony_events_email_from_address', 'noreply@harmony-network.org'),
            'reminder_enabled' => get_option('harmony_events_reminder_enabled', ''),
            'reminder_hours' => get_option('harmony_events_reminder_hours', 24),
        );
        
        include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/settings.php';
    }
}
