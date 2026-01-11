<?php
/**
 * Admin Waiting List Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Waiting_List {
    
    public static function init() {
        // Initialize
    }
    
    /**
     * Render waiting list page
     */
    public static function render_page() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : 'waiting';
        
        // Build query
        $where = "WHERE 1=1";
        $params = array();
        
        if ($event_id) {
            $where .= " AND w.event_id = %d";
            $params[] = $event_id;
        }
        
        if ($status) {
            $where .= " AND w.status = %s";
            $params[] = $status;
        }
        
        // Get waiting list
        $query = "SELECT w.*, p.post_title as event_title
                  FROM {$tables['waiting_list']} w
                  LEFT JOIN {$wpdb->posts} p ON w.event_id = p.ID
                  $where
                  ORDER BY w.created_at ASC";
        
        $waiting_list = empty($params) 
            ? $wpdb->get_results($query)
            : $wpdb->get_results($wpdb->prepare($query, $params));
        
        // Get events for filter
        $events = get_posts(array(
            'post_type' => 'harmony_event',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));
        
        include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/waiting-list.php';
    }
}
