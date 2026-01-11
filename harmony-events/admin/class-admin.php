<?php
/**
 * Admin Main Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin {
    
    /**
     * Initialize admin
     */
    public static function init() {
        add_action('admin_menu', array(__CLASS__, 'add_menu'));
        add_action('admin_init', array(__CLASS__, 'handle_actions'));
        
        // Initialize sub-classes
        Harmony_Events_Admin_Events::init();
        Harmony_Events_Admin_Registrations::init();
        Harmony_Events_Admin_Coupons::init();
        Harmony_Events_Admin_Waiting_List::init();
        Harmony_Events_Admin_Checkin::init();
        Harmony_Events_Admin_Settings::init();
        Harmony_Events_Admin_Statistics::init();
        Harmony_Events_Admin_Export::init();
    }
    
    /**
     * Add admin menu
     */
    public static function add_menu() {
        $unread_count = Harmony_Events_Database::get_unread_notifications_count();
        $notification_bubble = $unread_count > 0 
            ? ' <span class="awaiting-mod">' . $unread_count . '</span>' 
            : '';
        
        // Main menu
        add_menu_page(
            __('Harmony Events', 'harmony-events'),
            __('Harmony Events', 'harmony-events') . $notification_bubble,
            'manage_options',
            'harmony-events',
            array(__CLASS__, 'render_dashboard'),
            'dashicons-calendar-alt',
            26
        );
        
        // Dashboard
        add_submenu_page(
            'harmony-events',
            __('لوحة التحكم', 'harmony-events'),
            __('لوحة التحكم', 'harmony-events') . $notification_bubble,
            'manage_options',
            'harmony-events',
            array(__CLASS__, 'render_dashboard')
        );
        
        // Events (post type)
        add_submenu_page(
            'harmony-events',
            __('الفعاليات', 'harmony-events'),
            __('الفعاليات', 'harmony-events'),
            'manage_options',
            'edit.php?post_type=harmony_event'
        );
        
        // Add new event
        add_submenu_page(
            'harmony-events',
            __('إضافة فعالية', 'harmony-events'),
            __('إضافة فعالية', 'harmony-events'),
            'manage_options',
            'post-new.php?post_type=harmony_event'
        );
        
        // Registrations
        add_submenu_page(
            'harmony-events',
            __('التسجيلات', 'harmony-events'),
            __('التسجيلات', 'harmony-events'),
            'manage_options',
            'harmony-events-registrations',
            array('Harmony_Events_Admin_Registrations', 'render_page')
        );
        
        // Check-in
        add_submenu_page(
            'harmony-events',
            __('تسجيل الحضور', 'harmony-events'),
            __('تسجيل الحضور', 'harmony-events'),
            'manage_options',
            'harmony-events-checkin',
            array('Harmony_Events_Admin_Checkin', 'render_page')
        );
        
        // Waiting List
        add_submenu_page(
            'harmony-events',
            __('قائمة الانتظار', 'harmony-events'),
            __('قائمة الانتظار', 'harmony-events'),
            'manage_options',
            'harmony-events-waiting-list',
            array('Harmony_Events_Admin_Waiting_List', 'render_page')
        );
        
        // Coupons
        add_submenu_page(
            'harmony-events',
            __('الكوبونات', 'harmony-events'),
            __('الكوبونات', 'harmony-events'),
            'manage_options',
            'harmony-events-coupons',
            array('Harmony_Events_Admin_Coupons', 'render_page')
        );
        
        // Statistics
        add_submenu_page(
            'harmony-events',
            __('الإحصائيات', 'harmony-events'),
            __('الإحصائيات', 'harmony-events'),
            'manage_options',
            'harmony-events-statistics',
            array('Harmony_Events_Admin_Statistics', 'render_page')
        );
        
        // Settings
        add_submenu_page(
            'harmony-events',
            __('الإعدادات', 'harmony-events'),
            __('الإعدادات', 'harmony-events'),
            'manage_options',
            'harmony-events-settings',
            array('Harmony_Events_Admin_Settings', 'render_page')
        );
    }
    
    /**
     * Handle admin actions
     */
    public static function handle_actions() {
        // Handle any POST actions
    }
    
    /**
     * Render dashboard page
     */
    public static function render_dashboard() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Get statistics
        $total_events = wp_count_posts('harmony_event')->publish;
        
        $total_registrations = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$tables['registrations']} WHERE payment_status = 'completed'"
        );
        
        $total_revenue = $wpdb->get_var(
            "SELECT COALESCE(SUM(total_amount), 0) FROM {$tables['registrations']} WHERE payment_status = 'completed'"
        );
        
        $today_registrations = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$tables['registrations']} 
             WHERE payment_status = 'completed' AND DATE(created_at) = %s",
            date('Y-m-d')
        ));
        
        $today_revenue = $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(total_amount), 0) FROM {$tables['registrations']} 
             WHERE payment_status = 'completed' AND DATE(created_at) = %s",
            date('Y-m-d')
        ));
        
        $waiting_count = $wpdb->get_var(
            "SELECT COUNT(*) FROM {$tables['waiting_list']} WHERE status = 'waiting'"
        );
        
        // Get recent registrations
        $recent_registrations = $wpdb->get_results(
            "SELECT r.*, p.post_title as event_title 
             FROM {$tables['registrations']} r
             LEFT JOIN {$wpdb->posts} p ON r.event_id = p.ID
             ORDER BY r.created_at DESC LIMIT 10"
        );
        
        // Get notifications
        $notifications = Harmony_Events_Database::get_notifications(10);
        
        // Get upcoming events
        $upcoming_events = get_posts(array(
            'post_type' => 'harmony_event',
            'posts_per_page' => 5,
            'meta_key' => '_event_date',
            'orderby' => 'meta_value',
            'order' => 'ASC',
            'meta_query' => array(
                array(
                    'key' => '_event_date',
                    'value' => date('Y-m-d'),
                    'compare' => '>=',
                    'type' => 'DATE',
                ),
            ),
        ));
        
        // Get chart data (last 30 days)
        $chart_data = $wpdb->get_results(
            "SELECT DATE(created_at) as date, 
                    COUNT(*) as count, 
                    COALESCE(SUM(total_amount), 0) as revenue
             FROM {$tables['registrations']}
             WHERE payment_status = 'completed'
             AND created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
             GROUP BY DATE(created_at)
             ORDER BY date ASC"
        );
        
        include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/dashboard.php';
    }
}
