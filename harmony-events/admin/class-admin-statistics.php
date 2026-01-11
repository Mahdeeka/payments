<?php
/**
 * Admin Statistics Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Statistics {
    
    public static function init() {
        // Initialize
    }
    
    /**
     * Render statistics page
     */
    public static function render_page() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
        $period = isset($_GET['period']) ? sanitize_text_field($_GET['period']) : '30';
        
        // Get events for dropdown
        $events = get_posts(array(
            'post_type' => 'harmony_event',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));
        
        // Date range
        $date_from = date('Y-m-d', strtotime("-{$period} days"));
        $date_to = date('Y-m-d');
        
        // Build query conditions
        $where = "WHERE r.payment_status = 'completed' AND DATE(r.created_at) >= %s";
        $params = array($date_from);
        
        if ($event_id) {
            $where .= " AND r.event_id = %d";
            $params[] = $event_id;
        }
        
        // Total stats
        $stats = $wpdb->get_row($wpdb->prepare(
            "SELECT 
                COUNT(*) as total_registrations,
                COALESCE(SUM(quantity), 0) as total_tickets,
                COALESCE(SUM(total_amount), 0) as total_revenue,
                COALESCE(AVG(total_amount), 0) as avg_order,
                COALESCE(SUM(discount_amount), 0) as total_discounts
             FROM {$tables['registrations']} r
             $where",
            $params
        ));
        
        // Gender breakdown
        $gender_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT gender, COUNT(*) as count, SUM(quantity) as tickets
             FROM {$tables['registrations']} r
             $where
             GROUP BY gender",
            $params
        ), OBJECT_K);
        
        // Daily stats for chart
        $daily_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                DATE(r.created_at) as date,
                COUNT(*) as registrations,
                COALESCE(SUM(total_amount), 0) as revenue
             FROM {$tables['registrations']} r
             $where
             GROUP BY DATE(r.created_at)
             ORDER BY date ASC",
            $params
        ));
        
        // Top events
        $top_events = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                r.event_id,
                p.post_title as event_title,
                COUNT(*) as registrations,
                COALESCE(SUM(r.total_amount), 0) as revenue
             FROM {$tables['registrations']} r
             LEFT JOIN {$wpdb->posts} p ON r.event_id = p.ID
             $where
             GROUP BY r.event_id
             ORDER BY revenue DESC
             LIMIT 10",
            $params
        ));
        
        // Coupon usage
        $coupon_stats = $wpdb->get_results($wpdb->prepare(
            "SELECT 
                c.code,
                c.discount_type,
                c.discount_value,
                COUNT(cu.id) as usage_count,
                COALESCE(SUM(cu.discount_amount), 0) as total_discount
             FROM {$tables['coupons']} c
             LEFT JOIN {$tables['coupon_usage']} cu ON c.id = cu.coupon_id
             WHERE cu.used_at >= %s
             GROUP BY c.id
             ORDER BY usage_count DESC
             LIMIT 10",
            array($date_from)
        ));
        
        // Payment status breakdown
        $status_stats = $wpdb->get_results(
            "SELECT payment_status, COUNT(*) as count
             FROM {$tables['registrations']}
             GROUP BY payment_status"
        , OBJECT_K);
        
        // From Interested vs New
        $source_stats = $wpdb->get_row($wpdb->prepare(
            "SELECT 
                SUM(CASE WHEN is_from_interested = 1 THEN 1 ELSE 0 END) as from_interested,
                SUM(CASE WHEN is_from_interested = 0 THEN 1 ELSE 0 END) as new_users
             FROM {$tables['registrations']} r
             $where",
            $params
        ));
        
        include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/statistics.php';
    }
}
