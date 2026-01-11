<?php
/**
 * Admin Events Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Events {
    
    public static function init() {
        add_filter('manage_harmony_event_posts_columns', array(__CLASS__, 'add_columns'));
        add_action('manage_harmony_event_posts_custom_column', array(__CLASS__, 'render_columns'), 10, 2);
        add_filter('manage_edit-harmony_event_sortable_columns', array(__CLASS__, 'sortable_columns'));
        
        // Row actions
        add_filter('post_row_actions', array(__CLASS__, 'row_actions'), 10, 2);
        
        // Duplicate event
        add_action('admin_action_harmony_duplicate_event', array(__CLASS__, 'duplicate_event'));
    }
    
    /**
     * Add custom columns
     */
    public static function add_columns($columns) {
        $new_columns = array();
        
        foreach ($columns as $key => $value) {
            if ($key === 'date') {
                $new_columns['event_date'] = __('تاريخ الفعالية', 'harmony-events');
                $new_columns['location'] = __('الموقع', 'harmony-events');
                $new_columns['registrations'] = __('المسجلين', 'harmony-events');
                $new_columns['status'] = __('الحالة', 'harmony-events');
            }
            $new_columns[$key] = $value;
        }
        
        return $new_columns;
    }
    
    /**
     * Render custom columns
     */
    public static function render_columns($column, $post_id) {
        $event_data = Harmony_Events_Post_Types::get_event_data($post_id);
        
        switch ($column) {
            case 'event_date':
                if ($event_data['date']) {
                    echo '<strong>' . esc_html(harmony_events_format_date($event_data['date'])) . '</strong>';
                    if ($event_data['time']) {
                        echo '<br><small>' . esc_html(harmony_events_format_time($event_data['time'])) . '</small>';
                    }
                } else {
                    echo '—';
                }
                break;
                
            case 'location':
                if ($event_data['location']) {
                    echo esc_html($event_data['location']);
                    if ($event_data['location_url']) {
                        echo ' <a href="' . esc_url($event_data['location_url']) . '" target="_blank">🗺️</a>';
                    }
                } else {
                    echo '—';
                }
                break;
                
            case 'registrations':
                $gender_stats = Harmony_Events_Database::get_event_gender_stats($post_id);
                echo '<strong>' . $event_data['registered_count'] . '</strong>';
                if ($event_data['capacity']) {
                    echo ' / ' . $event_data['capacity'];
                }
                echo '<br><small style="color: #2196F3;">👨 ' . $gender_stats['male'] . '</small>';
                echo ' <small style="color: #E91E63;">👩 ' . $gender_stats['female'] . '</small>';
                break;
                
            case 'status':
                $status = harmony_events_get_event_status($event_data);
                echo '<span style="background: ' . $status['color'] . '; color: #fff; padding: 3px 8px; border-radius: 10px; font-size: 11px;">' . $status['label'] . '</span>';
                break;
        }
    }
    
    /**
     * Sortable columns
     */
    public static function sortable_columns($columns) {
        $columns['event_date'] = 'event_date';
        return $columns;
    }
    
    /**
     * Add row actions
     */
    public static function row_actions($actions, $post) {
        if ($post->post_type === 'harmony_event') {
            // Add view registrations link
            $actions['registrations'] = sprintf(
                '<a href="%s">%s</a>',
                admin_url('admin.php?page=harmony-events-registrations&event_id=' . $post->ID),
                __('التسجيلات', 'harmony-events')
            );
            
            // Add duplicate link
            $actions['duplicate'] = sprintf(
                '<a href="%s">%s</a>',
                wp_nonce_url(admin_url('admin.php?action=harmony_duplicate_event&post=' . $post->ID), 'harmony_duplicate_event'),
                __('نسخ', 'harmony-events')
            );
            
            // Add check-in link
            $actions['checkin'] = sprintf(
                '<a href="%s">%s</a>',
                admin_url('admin.php?page=harmony-events-checkin&event_id=' . $post->ID),
                __('تسجيل الحضور', 'harmony-events')
            );
        }
        
        return $actions;
    }
    
    /**
     * Duplicate event
     */
    public static function duplicate_event() {
        if (!isset($_GET['post']) || !wp_verify_nonce($_GET['_wpnonce'], 'harmony_duplicate_event')) {
            wp_die(__('رابط غير صالح', 'harmony-events'));
        }
        
        $post_id = intval($_GET['post']);
        $post = get_post($post_id);
        
        if (!$post || $post->post_type !== 'harmony_event') {
            wp_die(__('الفعالية غير موجودة', 'harmony-events'));
        }
        
        // Create new post
        $new_post = array(
            'post_title' => $post->post_title . ' (' . __('نسخة', 'harmony-events') . ')',
            'post_content' => $post->post_content,
            'post_excerpt' => $post->post_excerpt,
            'post_status' => 'draft',
            'post_type' => 'harmony_event',
        );
        
        $new_post_id = wp_insert_post($new_post);
        
        if ($new_post_id) {
            // Copy meta
            $meta = get_post_meta($post_id);
            foreach ($meta as $key => $values) {
                if (strpos($key, '_') === 0 || strpos($key, 'event_') === 0) {
                    foreach ($values as $value) {
                        add_post_meta($new_post_id, $key, maybe_unserialize($value));
                    }
                }
            }
            
            // Copy taxonomy terms
            $taxonomies = get_object_taxonomies('harmony_event');
            foreach ($taxonomies as $taxonomy) {
                $terms = wp_get_object_terms($post_id, $taxonomy, array('fields' => 'ids'));
                wp_set_object_terms($new_post_id, $terms, $taxonomy);
            }
            
            // Redirect to edit
            wp_redirect(admin_url('post.php?action=edit&post=' . $new_post_id));
            exit;
        }
        
        wp_redirect(admin_url('edit.php?post_type=harmony_event'));
        exit;
    }
}
