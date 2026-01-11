<?php
/**
 * Admin Coupons Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Coupons {
    
    public static function init() {
        // Handle form submissions
        add_action('admin_init', array(__CLASS__, 'handle_form'));
    }
    
    /**
     * Handle form submission
     */
    public static function handle_form() {
        if (!isset($_POST['harmony_coupon_action'])) {
            return;
        }
        
        if (!wp_verify_nonce($_POST['_wpnonce'], 'harmony_coupon_nonce')) {
            return;
        }
        
        if (!current_user_can('manage_options')) {
            return;
        }
        
        $action = sanitize_text_field($_POST['harmony_coupon_action']);
        
        if ($action === 'create' || $action === 'update') {
            $data = array(
                'code' => sanitize_text_field($_POST['code']),
                'description' => sanitize_text_field($_POST['description']),
                'discount_type' => sanitize_text_field($_POST['discount_type']),
                'discount_value' => floatval($_POST['discount_value']),
                'event_id' => !empty($_POST['event_id']) ? intval($_POST['event_id']) : null,
                'usage_limit' => !empty($_POST['usage_limit']) ? intval($_POST['usage_limit']) : null,
                'min_amount' => !empty($_POST['min_amount']) ? floatval($_POST['min_amount']) : null,
                'max_discount' => !empty($_POST['max_discount']) ? floatval($_POST['max_discount']) : null,
                'start_date' => !empty($_POST['start_date']) ? sanitize_text_field($_POST['start_date']) : null,
                'end_date' => !empty($_POST['end_date']) ? sanitize_text_field($_POST['end_date']) : null,
                'status' => sanitize_text_field($_POST['status']),
            );
            
            if ($action === 'create') {
                $result = Harmony_Events_Coupons::create($data);
            } else {
                $coupon_id = intval($_POST['coupon_id']);
                $result = Harmony_Events_Coupons::update($coupon_id, $data);
            }
            
            if (is_wp_error($result)) {
                add_settings_error('harmony_coupons', 'error', $result->get_error_message(), 'error');
            } else {
                wp_redirect(admin_url('admin.php?page=harmony-events-coupons&message=saved'));
                exit;
            }
        }
        
        if ($action === 'delete') {
            $coupon_id = intval($_POST['coupon_id']);
            Harmony_Events_Coupons::delete($coupon_id);
            wp_redirect(admin_url('admin.php?page=harmony-events-coupons&message=deleted'));
            exit;
        }
    }
    
    /**
     * Render coupons page
     */
    public static function render_page() {
        $action = isset($_GET['action']) ? sanitize_text_field($_GET['action']) : 'list';
        $coupon_id = isset($_GET['coupon_id']) ? intval($_GET['coupon_id']) : 0;
        
        // Get events for dropdown
        $events = get_posts(array(
            'post_type' => 'harmony_event',
            'posts_per_page' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ));
        
        if ($action === 'add' || $action === 'edit') {
            $coupon = $coupon_id ? Harmony_Events_Coupons::get($coupon_id) : null;
            include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/coupon-form.php';
        } else {
            $coupons = Harmony_Events_Coupons::get_all();
            include HARMONY_EVENTS_PLUGIN_DIR . 'admin/views/coupons.php';
        }
    }
}
