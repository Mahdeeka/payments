<?php
/**
 * Admin Registrations Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Registrations {
    
    public static function init() {
        // Initialize
    }
    
    /**
     * Render registrations page
     */
    public static function render_page() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Get filters
        $event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        $gender = isset($_GET['gender']) ? sanitize_text_field($_GET['gender']) : '';
        $search = isset($_GET['s']) ? sanitize_text_field($_GET['s']) : '';
        $paged = isset($_GET['paged']) ? intval($_GET['paged']) : 1;
        $per_page = 20;
        
        // Build query
        $where = "WHERE 1=1";
        $params = array();
        
        if ($event_id) {
            $where .= " AND r.event_id = %d";
            $params[] = $event_id;
        }
        
        if ($status) {
            $where .= " AND r.payment_status = %s";
            $params[] = $status;
        }
        
        if ($gender) {
            $where .= " AND r.gender = %s";
            $params[] = $gender;
        }
        
        if ($search) {
            $where .= " AND (r.full_name LIKE %s OR r.email LIKE %s OR r.phone LIKE %s OR r.transaction_id LIKE %s)";
            $search_like = '%' . $wpdb->esc_like($search) . '%';
            $params[] = $search_like;
            $params[] = $search_like;
            $params[] = $search_like;
            $params[] = $search_like;
        }
        
        // Count total
        $count_query = "SELECT COUNT(*) FROM {$tables['registrations']} r $where";
        $total_items = empty($params) 
            ? $wpdb->get_var($count_query)
            : $wpdb->get_var($wpdb->prepare($count_query, $params));
        
        $total_pages = ceil($total_items / $per_page);
        $offset = ($paged - 1) * $per_page;
        
        // Get registrations
        $query = "SELECT r.*, p.post_title as event_title,
                         (SELECT checked_in_at FROM {$tables['checkins']} WHERE registration_id = r.id) as checked_in_at
                  FROM {$tables['registrations']} r
                  LEFT JOIN {$wpdb->posts} p ON r.event_id = p.ID
                  $where
                  ORDER BY r.created_at DESC
                  LIMIT %d OFFSET %d";
        
        $params[] = $per_page;
        $params[] = $offset;
        
        $registrations = $wpdb->get_results($wpdb->prepare($query, $params));
        
        // Get events for filter
        $events = get_posts(array(
            'post_type' => 'harmony_event',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));
        
        // Get current event if selected
        $current_event = $event_id ? get_post($event_id) : null;
        
        include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/registrations.php';
    }
}
