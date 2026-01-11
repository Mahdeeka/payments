<?php
/**
 * Shortcodes Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Shortcodes {
    
    /**
     * Initialize shortcodes
     */
    public static function init() {
        add_shortcode('harmony_event', array(__CLASS__, 'single_event'));
        add_shortcode('harmony_events', array(__CLASS__, 'events_list'));
        add_shortcode('harmony_event_form', array(__CLASS__, 'registration_form'));
    }
    
    /**
     * Single event shortcode
     * [harmony_event id="123"]
     */
    public static function single_event($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
        ), $atts);
        
        $event_id = intval($atts['id']);
        
        if (!$event_id) {
            return '<p class="harmony-error">' . __('الرجاء تحديد رقم الفعالية', 'harmony-events') . '</p>';
        }
        
        $event_data = Harmony_Events_Post_Types::get_event_data($event_id);
        
        if (!$event_data) {
            return '<p class="harmony-error">' . __('الفعالية غير موجودة', 'harmony-events') . '</p>';
        }
        
        ob_start();
        include HARMONY_EVENTS_PLUGIN_DIR . 'templates/single-event.php';
        return ob_get_clean();
    }
    
    /**
     * Events list shortcode
     * [harmony_events limit="6" category="meetups" show_past="false"]
     */
    public static function events_list($atts) {
        $atts = shortcode_atts(array(
            'limit' => 12,
            'category' => '',
            'show_past' => 'false',
            'columns' => 3,
            'orderby' => 'event_date',
            'order' => 'ASC',
        ), $atts);
        
        $args = array(
            'post_type' => 'harmony_event',
            'post_status' => 'publish',
            'posts_per_page' => intval($atts['limit']),
            'orderby' => 'meta_value',
            'meta_key' => '_event_date',
            'order' => $atts['order'],
        );
        
        // Filter by category
        if (!empty($atts['category'])) {
            $args['tax_query'] = array(
                array(
                    'taxonomy' => 'event_category',
                    'field' => 'slug',
                    'terms' => $atts['category'],
                ),
            );
        }
        
        // Filter past events
        if ($atts['show_past'] !== 'true') {
            $args['meta_query'] = array(
                array(
                    'key' => '_event_date',
                    'value' => date('Y-m-d'),
                    'compare' => '>=',
                    'type' => 'DATE',
                ),
            );
        }
        
        $events = new WP_Query($args);
        
        ob_start();
        include HARMONY_EVENTS_PLUGIN_DIR . 'templates/events-list.php';
        return ob_get_clean();
    }
    
    /**
     * Registration form shortcode
     * [harmony_event_form id="123"]
     */
    public static function registration_form($atts) {
        $atts = shortcode_atts(array(
            'id' => 0,
        ), $atts);
        
        $event_id = intval($atts['id']);
        
        if (!$event_id) {
            // Try to get from current post
            global $post;
            if ($post && $post->post_type === 'harmony_event') {
                $event_id = $post->ID;
            }
        }
        
        if (!$event_id) {
            return '<p class="harmony-error">' . __('الرجاء تحديد رقم الفعالية', 'harmony-events') . '</p>';
        }
        
        $event_data = Harmony_Events_Post_Types::get_event_data($event_id);
        
        if (!$event_data) {
            return '<p class="harmony-error">' . __('الفعالية غير موجودة', 'harmony-events') . '</p>';
        }
        
        // Check for invite token
        $invite_token = isset($_GET['invite']) ? sanitize_text_field($_GET['invite']) : '';
        $invite_data = null;
        
        if ($invite_token) {
            $invite_result = Harmony_Events_Waiting_List::validate_invite($invite_token);
            if (!is_wp_error($invite_result)) {
                $invite_data = $invite_result;
            }
        }
        
        ob_start();
        include HARMONY_EVENTS_PLUGIN_DIR . 'templates/registration-form.php';
        return ob_get_clean();
    }
}
