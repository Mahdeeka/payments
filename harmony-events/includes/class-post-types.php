<?php
/**
 * Custom Post Types for Harmony Events
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Post_Types {
    
    /**
     * Register post types and taxonomies
     */
    public static function register() {
        self::register_event_post_type();
        self::register_event_taxonomies();
        self::register_meta_boxes();
    }
    
    /**
     * Register Event post type
     */
    private static function register_event_post_type() {
        $labels = array(
            'name'                  => __('الفعاليات', 'harmony-events'),
            'singular_name'         => __('فعالية', 'harmony-events'),
            'menu_name'             => __('Harmony Events', 'harmony-events'),
            'add_new'               => __('إضافة فعالية', 'harmony-events'),
            'add_new_item'          => __('إضافة فعالية جديدة', 'harmony-events'),
            'edit_item'             => __('تعديل الفعالية', 'harmony-events'),
            'new_item'              => __('فعالية جديدة', 'harmony-events'),
            'view_item'             => __('عرض الفعالية', 'harmony-events'),
            'search_items'          => __('البحث في الفعاليات', 'harmony-events'),
            'not_found'             => __('لم يتم العثور على فعاليات', 'harmony-events'),
            'not_found_in_trash'    => __('لم يتم العثور على فعاليات في سلة المهملات', 'harmony-events'),
            'all_items'             => __('جميع الفعاليات', 'harmony-events'),
            'archives'              => __('أرشيف الفعاليات', 'harmony-events'),
        );
        
        $args = array(
            'labels'              => $labels,
            'public'              => true,
            'publicly_queryable'  => true,
            'show_ui'             => true,
            'show_in_menu'        => false, // We'll add it to our custom menu
            'query_var'           => true,
            'rewrite'             => array('slug' => 'event', 'with_front' => false),
            'capability_type'     => 'post',
            'has_archive'         => 'events',
            'hierarchical'        => false,
            'menu_position'       => 26,
            'menu_icon'           => 'dashicons-calendar-alt',
            'supports'            => array('title', 'editor', 'thumbnail', 'excerpt'),
            'show_in_rest'        => true,
        );
        
        register_post_type('harmony_event', $args);
    }
    
    /**
     * Register taxonomies
     */
    private static function register_event_taxonomies() {
        // Event Category
        $labels = array(
            'name'              => __('تصنيفات الفعاليات', 'harmony-events'),
            'singular_name'     => __('تصنيف', 'harmony-events'),
            'search_items'      => __('بحث', 'harmony-events'),
            'all_items'         => __('جميع التصنيفات', 'harmony-events'),
            'edit_item'         => __('تعديل التصنيف', 'harmony-events'),
            'update_item'       => __('تحديث التصنيف', 'harmony-events'),
            'add_new_item'      => __('إضافة تصنيف جديد', 'harmony-events'),
            'new_item_name'     => __('اسم التصنيف الجديد', 'harmony-events'),
            'menu_name'         => __('التصنيفات', 'harmony-events'),
        );
        
        register_taxonomy('event_category', 'harmony_event', array(
            'hierarchical'      => true,
            'labels'            => $labels,
            'show_ui'           => true,
            'show_admin_column' => true,
            'query_var'         => true,
            'rewrite'           => array('slug' => 'event-category'),
            'show_in_rest'      => true,
        ));
    }
    
    /**
     * Register meta boxes
     */
    private static function register_meta_boxes() {
        add_action('add_meta_boxes', array(__CLASS__, 'add_meta_boxes'));
        add_action('save_post_harmony_event', array(__CLASS__, 'save_meta_boxes'), 10, 2);
    }
    
    /**
     * Add meta boxes
     */
    public static function add_meta_boxes() {
        add_meta_box(
            'harmony_event_details',
            __('تفاصيل الفعالية', 'harmony-events'),
            array(__CLASS__, 'render_event_details_meta_box'),
            'harmony_event',
            'normal',
            'high'
        );
        
        add_meta_box(
            'harmony_event_tickets',
            __('أنواع التذاكر', 'harmony-events'),
            array(__CLASS__, 'render_ticket_types_meta_box'),
            'harmony_event',
            'normal',
            'high'
        );
        
        add_meta_box(
            'harmony_event_settings',
            __('إعدادات التسجيل', 'harmony-events'),
            array(__CLASS__, 'render_settings_meta_box'),
            'harmony_event',
            'side',
            'default'
        );
        
        add_meta_box(
            'harmony_event_stats',
            __('إحصائيات سريعة', 'harmony-events'),
            array(__CLASS__, 'render_stats_meta_box'),
            'harmony_event',
            'side',
            'default'
        );
    }
    
    /**
     * Render event details meta box
     */
    public static function render_event_details_meta_box($post) {
        wp_nonce_field('harmony_event_details_nonce', 'harmony_event_nonce');
        
        $event_date = get_post_meta($post->ID, '_event_date', true);
        $event_time = get_post_meta($post->ID, '_event_time', true);
        $event_end_date = get_post_meta($post->ID, '_event_end_date', true);
        $event_end_time = get_post_meta($post->ID, '_event_end_time', true);
        $location = get_post_meta($post->ID, '_event_location', true);
        $location_url = get_post_meta($post->ID, '_event_location_url', true);
        $price = get_post_meta($post->ID, '_event_price', true);
        $capacity = get_post_meta($post->ID, '_event_capacity', true);
        
        ?>
        <style>
            .harmony-meta-row { margin-bottom: 15px; }
            .harmony-meta-row label { display: block; font-weight: 600; margin-bottom: 5px; }
            .harmony-meta-row input[type="text"],
            .harmony-meta-row input[type="number"],
            .harmony-meta-row input[type="url"],
            .harmony-meta-row input[type="date"],
            .harmony-meta-row input[type="time"] { width: 100%; max-width: 300px; }
            .harmony-meta-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 20px; }
            .harmony-meta-section { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 15px; }
            .harmony-meta-section h4 { margin-top: 0; color: #016D47; }
        </style>
        
        <div class="harmony-meta-section">
            <h4>📅 التاريخ والوقت</h4>
            <div class="harmony-meta-grid">
                <div class="harmony-meta-row">
                    <label for="event_date"><?php _e('تاريخ البداية', 'harmony-events'); ?> *</label>
                    <input type="date" id="event_date" name="event_date" value="<?php echo esc_attr($event_date); ?>" required>
                </div>
                <div class="harmony-meta-row">
                    <label for="event_time"><?php _e('وقت البداية', 'harmony-events'); ?> *</label>
                    <input type="time" id="event_time" name="event_time" value="<?php echo esc_attr($event_time); ?>" required>
                </div>
                <div class="harmony-meta-row">
                    <label for="event_end_date"><?php _e('تاريخ النهاية', 'harmony-events'); ?></label>
                    <input type="date" id="event_end_date" name="event_end_date" value="<?php echo esc_attr($event_end_date); ?>">
                </div>
                <div class="harmony-meta-row">
                    <label for="event_end_time"><?php _e('وقت النهاية', 'harmony-events'); ?></label>
                    <input type="time" id="event_end_time" name="event_end_time" value="<?php echo esc_attr($event_end_time); ?>">
                </div>
            </div>
        </div>
        
        <div class="harmony-meta-section">
            <h4>📍 الموقع</h4>
            <div class="harmony-meta-row">
                <label for="event_location"><?php _e('اسم المكان / العنوان', 'harmony-events'); ?></label>
                <input type="text" id="event_location" name="event_location" value="<?php echo esc_attr($location); ?>" style="width: 100%;">
            </div>
            <div class="harmony-meta-row">
                <label for="event_location_url"><?php _e('رابط الموقع (Google Maps)', 'harmony-events'); ?></label>
                <input type="url" id="event_location_url" name="event_location_url" value="<?php echo esc_url($location_url); ?>" style="width: 100%;">
            </div>
        </div>
        
        <div class="harmony-meta-section">
            <h4>💰 السعر والسعة</h4>
            <div class="harmony-meta-grid">
                <div class="harmony-meta-row">
                    <label for="event_price"><?php _e('السعر الأساسي (₪)', 'harmony-events'); ?></label>
                    <input type="number" id="event_price" name="event_price" value="<?php echo esc_attr($price); ?>" min="0" step="0.01">
                    <p class="description"><?php _e('اتركه فارغاً أو 0 للفعاليات المجانية', 'harmony-events'); ?></p>
                </div>
                <div class="harmony-meta-row">
                    <label for="event_capacity"><?php _e('السعة الكلية', 'harmony-events'); ?></label>
                    <input type="number" id="event_capacity" name="event_capacity" value="<?php echo esc_attr($capacity); ?>" min="0">
                    <p class="description"><?php _e('اتركه فارغاً لعدد غير محدود', 'harmony-events'); ?></p>
                </div>
            </div>
        </div>
        <?php
    }
    
    /**
     * Render ticket types meta box
     */
    public static function render_ticket_types_meta_box($post) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $enable_ticket_types = get_post_meta($post->ID, '_enable_ticket_types', true);
        $ticket_types = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$tables['ticket_types']} WHERE event_id = %d ORDER BY sort_order ASC",
            $post->ID
        ));
        
        ?>
        <style>
            .ticket-types-wrapper { margin-top: 15px; }
            .ticket-type-row { background: #f9f9f9; padding: 15px; border-radius: 8px; margin-bottom: 10px; display: grid; grid-template-columns: 2fr 1fr 1fr 1fr auto; gap: 10px; align-items: end; }
            .ticket-type-row input { width: 100%; }
            .ticket-type-row .remove-ticket { color: #dc3545; cursor: pointer; padding: 5px 10px; }
            #add-ticket-type { margin-top: 10px; }
        </style>
        
        <div class="harmony-meta-row">
            <label>
                <input type="checkbox" name="enable_ticket_types" value="1" <?php checked($enable_ticket_types, '1'); ?>>
                <?php _e('تفعيل أنواع تذاكر متعددة', 'harmony-events'); ?>
            </label>
            <p class="description"><?php _e('إذا لم يتم التفعيل، سيتم استخدام السعر الأساسي فقط', 'harmony-events'); ?></p>
        </div>
        
        <div class="ticket-types-wrapper" id="ticket-types-wrapper" style="<?php echo $enable_ticket_types ? '' : 'display:none;'; ?>">
            <div id="ticket-types-list">
                <?php if (!empty($ticket_types)): ?>
                    <?php foreach ($ticket_types as $index => $ticket): ?>
                        <div class="ticket-type-row" data-index="<?php echo $index; ?>">
                            <div>
                                <label><?php _e('اسم التذكرة', 'harmony-events'); ?></label>
                                <input type="text" name="ticket_types[<?php echo $index; ?>][name]" value="<?php echo esc_attr($ticket->name); ?>" required>
                                <input type="hidden" name="ticket_types[<?php echo $index; ?>][id]" value="<?php echo $ticket->id; ?>">
                            </div>
                            <div>
                                <label><?php _e('السعر (₪)', 'harmony-events'); ?></label>
                                <input type="number" name="ticket_types[<?php echo $index; ?>][price]" value="<?php echo esc_attr($ticket->price); ?>" min="0" step="0.01" required>
                            </div>
                            <div>
                                <label><?php _e('السعة', 'harmony-events'); ?></label>
                                <input type="number" name="ticket_types[<?php echo $index; ?>][capacity]" value="<?php echo esc_attr($ticket->capacity); ?>" min="0">
                            </div>
                            <div>
                                <label><?php _e('الحالة', 'harmony-events'); ?></label>
                                <select name="ticket_types[<?php echo $index; ?>][status]">
                                    <option value="active" <?php selected($ticket->status, 'active'); ?>><?php _e('مفعّل', 'harmony-events'); ?></option>
                                    <option value="inactive" <?php selected($ticket->status, 'inactive'); ?>><?php _e('معطّل', 'harmony-events'); ?></option>
                                </select>
                            </div>
                            <div>
                                <span class="remove-ticket dashicons dashicons-trash" title="<?php _e('حذف', 'harmony-events'); ?>"></span>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <button type="button" class="button" id="add-ticket-type">
                <?php _e('+ إضافة نوع تذكرة', 'harmony-events'); ?>
            </button>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('input[name="enable_ticket_types"]').on('change', function() {
                $('#ticket-types-wrapper').toggle(this.checked);
            });
            
            var ticketIndex = <?php echo count($ticket_types); ?>;
            
            $('#add-ticket-type').on('click', function() {
                var html = `
                    <div class="ticket-type-row" data-index="${ticketIndex}">
                        <div>
                            <label><?php _e('اسم التذكرة', 'harmony-events'); ?></label>
                            <input type="text" name="ticket_types[${ticketIndex}][name]" required>
                        </div>
                        <div>
                            <label><?php _e('السعر (₪)', 'harmony-events'); ?></label>
                            <input type="number" name="ticket_types[${ticketIndex}][price]" min="0" step="0.01" required>
                        </div>
                        <div>
                            <label><?php _e('السعة', 'harmony-events'); ?></label>
                            <input type="number" name="ticket_types[${ticketIndex}][capacity]" min="0">
                        </div>
                        <div>
                            <label><?php _e('الحالة', 'harmony-events'); ?></label>
                            <select name="ticket_types[${ticketIndex}][status]">
                                <option value="active"><?php _e('مفعّل', 'harmony-events'); ?></option>
                                <option value="inactive"><?php _e('معطّل', 'harmony-events'); ?></option>
                            </select>
                        </div>
                        <div>
                            <span class="remove-ticket dashicons dashicons-trash"></span>
                        </div>
                    </div>
                `;
                $('#ticket-types-list').append(html);
                ticketIndex++;
            });
            
            $(document).on('click', '.remove-ticket', function() {
                $(this).closest('.ticket-type-row').remove();
            });
        });
        </script>
        <?php
    }
    
    /**
     * Render settings meta box
     */
    public static function render_settings_meta_box($post) {
        $allow_multiple = get_post_meta($post->ID, '_allow_multiple_registration', true);
        $max_per_registration = get_post_meta($post->ID, '_max_per_registration', true) ?: 1;
        $cancellation_policy = get_post_meta($post->ID, '_cancellation_policy', true) ?: 'no_cancel';
        $cancellation_hours = get_post_meta($post->ID, '_cancellation_hours', true) ?: 48;
        $success_redirect = get_post_meta($post->ID, '_success_redirect', true) ?: 'same_page';
        $success_url = get_post_meta($post->ID, '_success_url', true);
        $enable_waiting_list = get_post_meta($post->ID, '_enable_waiting_list', true);
        
        ?>
        <style>
            .harmony-settings-row { margin-bottom: 12px; }
            .harmony-settings-row label { display: block; margin-bottom: 3px; }
            .harmony-settings-row input[type="number"],
            .harmony-settings-row input[type="url"],
            .harmony-settings-row select { width: 100%; }
        </style>
        
        <div class="harmony-settings-row">
            <label>
                <input type="checkbox" name="allow_multiple_registration" value="1" <?php checked($allow_multiple, '1'); ?>>
                <?php _e('السماح بتسجيل متعدد', 'harmony-events'); ?>
            </label>
        </div>
        
        <div class="harmony-settings-row" id="max-per-registration-row" style="<?php echo $allow_multiple ? '' : 'display:none;'; ?>">
            <label for="max_per_registration"><?php _e('أقصى عدد للتسجيل الواحد', 'harmony-events'); ?></label>
            <input type="number" id="max_per_registration" name="max_per_registration" value="<?php echo esc_attr($max_per_registration); ?>" min="1" max="20">
        </div>
        
        <hr>
        
        <div class="harmony-settings-row">
            <label for="cancellation_policy"><?php _e('سياسة الإلغاء', 'harmony-events'); ?></label>
            <select id="cancellation_policy" name="cancellation_policy">
                <option value="no_cancel" <?php selected($cancellation_policy, 'no_cancel'); ?>><?php _e('لا يمكن الإلغاء', 'harmony-events'); ?></option>
                <option value="before_hours" <?php selected($cancellation_policy, 'before_hours'); ?>><?php _e('قبل ساعات محددة', 'harmony-events'); ?></option>
                <option value="anytime" <?php selected($cancellation_policy, 'anytime'); ?>><?php _e('أي وقت', 'harmony-events'); ?></option>
            </select>
        </div>
        
        <div class="harmony-settings-row" id="cancellation-hours-row" style="<?php echo $cancellation_policy === 'before_hours' ? '' : 'display:none;'; ?>">
            <label for="cancellation_hours"><?php _e('ساعات قبل الفعالية', 'harmony-events'); ?></label>
            <input type="number" id="cancellation_hours" name="cancellation_hours" value="<?php echo esc_attr($cancellation_hours); ?>" min="1">
        </div>
        
        <hr>
        
        <div class="harmony-settings-row">
            <label for="success_redirect"><?php _e('بعد الدفع الناجح', 'harmony-events'); ?></label>
            <select id="success_redirect" name="success_redirect">
                <option value="same_page" <?php selected($success_redirect, 'same_page'); ?>><?php _e('رسالة نجاح في نفس الصفحة', 'harmony-events'); ?></option>
                <option value="custom_url" <?php selected($success_redirect, 'custom_url'); ?>><?php _e('تحويل لرابط مخصص', 'harmony-events'); ?></option>
            </select>
        </div>
        
        <div class="harmony-settings-row" id="success-url-row" style="<?php echo $success_redirect === 'custom_url' ? '' : 'display:none;'; ?>">
            <label for="success_url"><?php _e('رابط التحويل', 'harmony-events'); ?></label>
            <input type="url" id="success_url" name="success_url" value="<?php echo esc_url($success_url); ?>">
        </div>
        
        <hr>
        
        <div class="harmony-settings-row">
            <label>
                <input type="checkbox" name="enable_waiting_list" value="1" <?php checked($enable_waiting_list, '1'); ?>>
                <?php _e('تفعيل قائمة الانتظار', 'harmony-events'); ?>
            </label>
            <p class="description" style="font-size: 11px;"><?php _e('عند امتلاء الفعالية', 'harmony-events'); ?></p>
        </div>
        
        <script>
        jQuery(document).ready(function($) {
            $('input[name="allow_multiple_registration"]').on('change', function() {
                $('#max-per-registration-row').toggle(this.checked);
            });
            
            $('#cancellation_policy').on('change', function() {
                $('#cancellation-hours-row').toggle(this.value === 'before_hours');
            });
            
            $('#success_redirect').on('change', function() {
                $('#success-url-row').toggle(this.value === 'custom_url');
            });
        });
        </script>
        <?php
    }
    
    /**
     * Render stats meta box
     */
    public static function render_stats_meta_box($post) {
        if ($post->post_status !== 'publish') {
            echo '<p>' . __('انشر الفعالية لرؤية الإحصائيات', 'harmony-events') . '</p>';
            return;
        }
        
        $capacity = get_post_meta($post->ID, '_event_capacity', true);
        $total_registered = Harmony_Events_Database::get_event_registration_count($post->ID);
        $gender_stats = Harmony_Events_Database::get_event_gender_stats($post->ID);
        
        $remaining = $capacity ? max(0, $capacity - $total_registered) : '∞';
        $percentage = $capacity ? min(100, round(($total_registered / $capacity) * 100)) : 0;
        
        ?>
        <style>
            .harmony-stat { margin-bottom: 10px; padding: 10px; background: #f0f0f0; border-radius: 5px; }
            .harmony-stat-value { font-size: 24px; font-weight: bold; color: #016D47; }
            .harmony-stat-label { font-size: 12px; color: #666; }
            .harmony-progress { height: 10px; background: #ddd; border-radius: 5px; overflow: hidden; margin-top: 5px; }
            .harmony-progress-bar { height: 100%; background: #016D47; transition: width 0.3s; }
        </style>
        
        <div class="harmony-stat">
            <div class="harmony-stat-value"><?php echo $total_registered; ?></div>
            <div class="harmony-stat-label"><?php _e('مسجّل', 'harmony-events'); ?></div>
            <?php if ($capacity): ?>
                <div class="harmony-progress">
                    <div class="harmony-progress-bar" style="width: <?php echo $percentage; ?>%;"></div>
                </div>
                <small><?php echo $remaining; ?> <?php _e('متبقي', 'harmony-events'); ?></small>
            <?php endif; ?>
        </div>
        
        <div class="harmony-stat" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
            <div>
                <div class="harmony-stat-value" style="color: #2196F3;"><?php echo $gender_stats['male']; ?></div>
                <div class="harmony-stat-label">👨 <?php _e('ذكور', 'harmony-events'); ?></div>
            </div>
            <div>
                <div class="harmony-stat-value" style="color: #E91E63;"><?php echo $gender_stats['female']; ?></div>
                <div class="harmony-stat-label">👩 <?php _e('إناث', 'harmony-events'); ?></div>
            </div>
        </div>
        
        <p style="margin-top: 15px;">
            <a href="<?php echo admin_url('admin.php?page=harmony-events-registrations&event_id=' . $post->ID); ?>" class="button button-small">
                <?php _e('عرض جميع التسجيلات', 'harmony-events'); ?>
            </a>
        </p>
        <?php
    }
    
    /**
     * Save meta boxes
     */
    public static function save_meta_boxes($post_id, $post) {
        // Verify nonce
        if (!isset($_POST['harmony_event_nonce']) || !wp_verify_nonce($_POST['harmony_event_nonce'], 'harmony_event_details_nonce')) {
            return;
        }
        
        // Check autosave
        if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
            return;
        }
        
        // Check permissions
        if (!current_user_can('edit_post', $post_id)) {
            return;
        }
        
        // Save event details
        $fields = array(
            'event_date', 'event_time', 'event_end_date', 'event_end_time',
            'event_location', 'event_location_url', 'event_price', 'event_capacity'
        );
        
        foreach ($fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                update_post_meta($post_id, '_' . $field, $value);
            }
        }
        
        // Save settings
        $checkbox_fields = array('enable_ticket_types', 'allow_multiple_registration', 'enable_waiting_list');
        foreach ($checkbox_fields as $field) {
            $value = isset($_POST[$field]) ? '1' : '';
            update_post_meta($post_id, '_' . $field, $value);
        }
        
        $settings_fields = array(
            'max_per_registration', 'cancellation_policy', 'cancellation_hours',
            'success_redirect', 'success_url'
        );
        
        foreach ($settings_fields as $field) {
            if (isset($_POST[$field])) {
                $value = sanitize_text_field($_POST[$field]);
                update_post_meta($post_id, '_' . $field, $value);
            }
        }
        
        // Save ticket types
        self::save_ticket_types($post_id);
    }
    
    /**
     * Save ticket types
     */
    private static function save_ticket_types($post_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $enable_ticket_types = isset($_POST['enable_ticket_types']);
        
        if (!$enable_ticket_types || empty($_POST['ticket_types'])) {
            // Delete all ticket types for this event
            $wpdb->delete($tables['ticket_types'], array('event_id' => $post_id));
            return;
        }
        
        $existing_ids = array();
        $sort_order = 0;
        
        foreach ($_POST['ticket_types'] as $ticket) {
            $data = array(
                'event_id' => $post_id,
                'name' => sanitize_text_field($ticket['name']),
                'price' => floatval($ticket['price']),
                'capacity' => !empty($ticket['capacity']) ? intval($ticket['capacity']) : null,
                'status' => sanitize_text_field($ticket['status']),
                'sort_order' => $sort_order++,
            );
            
            if (!empty($ticket['id'])) {
                // Update existing
                $wpdb->update($tables['ticket_types'], $data, array('id' => intval($ticket['id'])));
                $existing_ids[] = intval($ticket['id']);
            } else {
                // Insert new
                $wpdb->insert($tables['ticket_types'], $data);
                $existing_ids[] = $wpdb->insert_id;
            }
        }
        
        // Delete removed ticket types
        if (!empty($existing_ids)) {
            $placeholders = implode(',', array_fill(0, count($existing_ids), '%d'));
            $wpdb->query($wpdb->prepare(
                "DELETE FROM {$tables['ticket_types']} WHERE event_id = %d AND id NOT IN ($placeholders)",
                array_merge(array($post_id), $existing_ids)
            ));
        }
    }
    
    /**
     * Get event data
     */
    public static function get_event_data($post_id) {
        $post = get_post($post_id);
        
        if (!$post || $post->post_type !== 'harmony_event') {
            return null;
        }
        
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $data = array(
            'id' => $post->ID,
            'title' => $post->post_title,
            'content' => $post->post_content,
            'excerpt' => $post->post_excerpt,
            'image' => get_the_post_thumbnail_url($post->ID, 'large'),
            'permalink' => get_permalink($post->ID),
            'date' => get_post_meta($post->ID, '_event_date', true),
            'time' => get_post_meta($post->ID, '_event_time', true),
            'end_date' => get_post_meta($post->ID, '_event_end_date', true),
            'end_time' => get_post_meta($post->ID, '_event_end_time', true),
            'location' => get_post_meta($post->ID, '_event_location', true),
            'location_url' => get_post_meta($post->ID, '_event_location_url', true),
            'price' => floatval(get_post_meta($post->ID, '_event_price', true)),
            'capacity' => intval(get_post_meta($post->ID, '_event_capacity', true)),
            'enable_ticket_types' => get_post_meta($post->ID, '_enable_ticket_types', true),
            'allow_multiple' => get_post_meta($post->ID, '_allow_multiple_registration', true),
            'max_per_registration' => intval(get_post_meta($post->ID, '_max_per_registration', true)) ?: 1,
            'cancellation_policy' => get_post_meta($post->ID, '_cancellation_policy', true) ?: 'no_cancel',
            'cancellation_hours' => intval(get_post_meta($post->ID, '_cancellation_hours', true)) ?: 48,
            'success_redirect' => get_post_meta($post->ID, '_success_redirect', true) ?: 'same_page',
            'success_url' => get_post_meta($post->ID, '_success_url', true),
            'enable_waiting_list' => get_post_meta($post->ID, '_enable_waiting_list', true),
            'registered_count' => Harmony_Events_Database::get_event_registration_count($post->ID),
            'ticket_types' => array(),
        );
        
        // Calculate remaining spots
        $data['remaining'] = $data['capacity'] > 0 ? max(0, $data['capacity'] - $data['registered_count']) : -1;
        $data['is_full'] = $data['capacity'] > 0 && $data['remaining'] <= 0;
        
        // Check if event has passed
        $event_datetime = $data['date'] . ' ' . ($data['time'] ?: '23:59');
        $data['has_passed'] = strtotime($event_datetime) < current_time('timestamp');
        
        // Get ticket types if enabled
        if ($data['enable_ticket_types']) {
            $data['ticket_types'] = $wpdb->get_results($wpdb->prepare(
                "SELECT * FROM {$tables['ticket_types']} WHERE event_id = %d AND status = 'active' ORDER BY sort_order ASC",
                $post->ID
            ));
            
            // Calculate remaining for each ticket type
            foreach ($data['ticket_types'] as &$ticket) {
                $ticket->registered_count = $wpdb->get_var($wpdb->prepare(
                    "SELECT COALESCE(SUM(quantity), 0) FROM {$tables['registrations']} 
                     WHERE event_id = %d AND ticket_type_id = %d AND payment_status = 'completed'",
                    $post->ID, $ticket->id
                ));
                $ticket->remaining = $ticket->capacity ? max(0, $ticket->capacity - $ticket->registered_count) : -1;
            }
        }
        
        return $data;
    }
}
