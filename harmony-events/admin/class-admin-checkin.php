<?php
/**
 * Admin Check-in Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Checkin {
    
    public static function init() {
        // Initialize
    }
    
    /**
     * Render check-in page
     */
    public static function render_page() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        
        // Get events for dropdown
        $events = get_posts(array(
            'post_type' => 'harmony_event',
            'posts_per_page' => -1,
            'meta_key' => '_event_date',
            'orderby' => 'meta_value',
            'order' => 'DESC',
        ));
        
        $registrations = array();
        $event_data = null;
        $checked_in_count = 0;
        
        if ($event_id) {
            $event_data = Harmony_Events_Post_Types::get_event_data($event_id);
            
            // Build query
            $where = "WHERE r.event_id = %d AND r.payment_status = 'completed'";
            $params = array($event_id);
            
            if ($search) {
                $where .= " AND (r.full_name LIKE %s OR r.phone LIKE %s OR r.qr_code LIKE %s)";
                $search_like = '%' . $wpdb->esc_like($search) . '%';
                $params[] = $search_like;
                $params[] = $search_like;
                $params[] = $search_like;
            }
            
            $registrations = $wpdb->get_results($wpdb->prepare(
                "SELECT r.*, c.checked_in_at, c.method as checkin_method
                 FROM {$tables['registrations']} r
                 LEFT JOIN {$tables['checkins']} c ON r.id = c.registration_id
                 $where
                 ORDER BY r.full_name ASC",
                $params
            ));
            
            // Count checked in
            $checked_in_count = $wpdb->get_var($wpdb->prepare(
                "SELECT COUNT(*) FROM {$tables['checkins']} WHERE event_id = %d",
                $event_id
            ));
        }
        
        include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/checkin.php';
    }
}
