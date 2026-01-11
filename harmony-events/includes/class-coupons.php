<?php
/**
 * Coupons Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Coupons {
    
    /**
     * Create a new coupon
     */
    public static function create($data) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Validate code uniqueness
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$tables['coupons']} WHERE code = %s",
            strtoupper($data['code'])
        ));
        
        if ($existing) {
            return new WP_Error('duplicate_code', __('كود الكوبون موجود مسبقاً', 'harmony-events'));
        }
        
        $insert_data = array(
            'code' => strtoupper(sanitize_text_field($data['code'])),
            'description' => sanitize_text_field($data['description'] ?? ''),
            'discount_type' => in_array($data['discount_type'], array('percentage', 'fixed')) ? $data['discount_type'] : 'percentage',
            'discount_value' => floatval($data['discount_value']),
            'event_id' => !empty($data['event_id']) ? intval($data['event_id']) : null,
            'usage_limit' => !empty($data['usage_limit']) ? intval($data['usage_limit']) : null,
            'min_amount' => !empty($data['min_amount']) ? floatval($data['min_amount']) : null,
            'max_discount' => !empty($data['max_discount']) ? floatval($data['max_discount']) : null,
            'start_date' => !empty($data['start_date']) ? sanitize_text_field($data['start_date']) : null,
            'end_date' => !empty($data['end_date']) ? sanitize_text_field($data['end_date']) : null,
            'status' => 'active',
        );
        
        $result = $wpdb->insert($tables['coupons'], $insert_data);
        
        if ($result === false) {
            return new WP_Error('db_error', __('فشل في إنشاء الكوبون', 'harmony-events'));
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Update coupon
     */
    public static function update($coupon_id, $data) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Check if code is being changed and if new code is unique
        if (!empty($data['code'])) {
            $existing = $wpdb->get_var($wpdb->prepare(
                "SELECT id FROM {$tables['coupons']} WHERE code = %s AND id != %d",
                strtoupper($data['code']),
                $coupon_id
            ));
            
            if ($existing) {
                return new WP_Error('duplicate_code', __('كود الكوبون موجود مسبقاً', 'harmony-events'));
            }
        }
        
        $update_data = array();
        
        if (isset($data['code'])) {
            $update_data['code'] = strtoupper(sanitize_text_field($data['code']));
        }
        if (isset($data['description'])) {
            $update_data['description'] = sanitize_text_field($data['description']);
        }
        if (isset($data['discount_type'])) {
            $update_data['discount_type'] = in_array($data['discount_type'], array('percentage', 'fixed')) ? $data['discount_type'] : 'percentage';
        }
        if (isset($data['discount_value'])) {
            $update_data['discount_value'] = floatval($data['discount_value']);
        }
        if (array_key_exists('event_id', $data)) {
            $update_data['event_id'] = !empty($data['event_id']) ? intval($data['event_id']) : null;
        }
        if (array_key_exists('usage_limit', $data)) {
            $update_data['usage_limit'] = !empty($data['usage_limit']) ? intval($data['usage_limit']) : null;
        }
        if (array_key_exists('min_amount', $data)) {
            $update_data['min_amount'] = !empty($data['min_amount']) ? floatval($data['min_amount']) : null;
        }
        if (array_key_exists('max_discount', $data)) {
            $update_data['max_discount'] = !empty($data['max_discount']) ? floatval($data['max_discount']) : null;
        }
        if (array_key_exists('start_date', $data)) {
            $update_data['start_date'] = !empty($data['start_date']) ? sanitize_text_field($data['start_date']) : null;
        }
        if (array_key_exists('end_date', $data)) {
            $update_data['end_date'] = !empty($data['end_date']) ? sanitize_text_field($data['end_date']) : null;
        }
        if (isset($data['status'])) {
            $update_data['status'] = in_array($data['status'], array('active', 'inactive', 'expired')) ? $data['status'] : 'active';
        }
        
        if (empty($update_data)) {
            return true;
        }
        
        return $wpdb->update($tables['coupons'], $update_data, array('id' => $coupon_id));
    }
    
    /**
     * Delete coupon
     */
    public static function delete($coupon_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Check if coupon has been used
        $usage_count = $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$tables['coupon_usage']} WHERE coupon_id = %d",
            $coupon_id
        ));
        
        if ($usage_count > 0) {
            // Soft delete - just mark as inactive
            return $wpdb->update(
                $tables['coupons'],
                array('status' => 'inactive'),
                array('id' => $coupon_id)
            );
        }
        
        // Hard delete
        return $wpdb->delete($tables['coupons'], array('id' => $coupon_id));
    }
    
    /**
     * Get coupon by ID
     */
    public static function get($coupon_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['coupons']} WHERE id = %d",
            $coupon_id
        ));
    }
    
    /**
     * Get coupon by code
     */
    public static function get_by_code($code) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['coupons']} WHERE code = %s",
            strtoupper($code)
        ));
    }
    
    /**
     * Get all coupons
     */
    public static function get_all($args = array()) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $defaults = array(
            'status' => '',
            'event_id' => '',
            'search' => '',
            'orderby' => 'created_at',
            'order' => 'DESC',
            'limit' => -1,
            'offset' => 0,
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = "WHERE 1=1";
        $params = array();
        
        if (!empty($args['status'])) {
            $where .= " AND status = %s";
            $params[] = $args['status'];
        }
        
        if (!empty($args['event_id'])) {
            if ($args['event_id'] === 'global') {
                $where .= " AND event_id IS NULL";
            } else {
                $where .= " AND (event_id = %d OR event_id IS NULL)";
                $params[] = intval($args['event_id']);
            }
        }
        
        if (!empty($args['search'])) {
            $where .= " AND (code LIKE %s OR description LIKE %s)";
            $search = '%' . $wpdb->esc_like($args['search']) . '%';
            $params[] = $search;
            $params[] = $search;
        }
        
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        if (!$orderby) {
            $orderby = 'created_at DESC';
        }
        
        $limit_clause = '';
        if ($args['limit'] > 0) {
            $limit_clause = $wpdb->prepare(" LIMIT %d OFFSET %d", $args['limit'], $args['offset']);
        }
        
        if (!empty($params)) {
            $query = $wpdb->prepare(
                "SELECT * FROM {$tables['coupons']} $where ORDER BY $orderby $limit_clause",
                $params
            );
        } else {
            $query = "SELECT * FROM {$tables['coupons']} $where ORDER BY $orderby $limit_clause";
        }
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Validate coupon and calculate discount
     */
    public static function validate_and_calculate($code, $event_id, $subtotal) {
        $coupon = self::get_by_code($code);
        
        if (!$coupon) {
            return new WP_Error('invalid_code', __('كود الكوبون غير صالح', 'harmony-events'));
        }
        
        // Check status
        if ($coupon->status !== 'active') {
            return new WP_Error('inactive', __('هذا الكوبون غير مفعّل', 'harmony-events'));
        }
        
        // Check event restriction
        if ($coupon->event_id && $coupon->event_id != $event_id) {
            return new WP_Error('wrong_event', __('هذا الكوبون غير متاح لهذه الفعالية', 'harmony-events'));
        }
        
        // Check usage limit
        if ($coupon->usage_limit && $coupon->usage_count >= $coupon->usage_limit) {
            return new WP_Error('limit_reached', __('تم استنفاد عدد مرات استخدام هذا الكوبون', 'harmony-events'));
        }
        
        // Check date range
        $now = current_time('mysql');
        
        if ($coupon->start_date && $now < $coupon->start_date) {
            return new WP_Error('not_started', __('هذا الكوبون لم يبدأ بعد', 'harmony-events'));
        }
        
        if ($coupon->end_date && $now > $coupon->end_date) {
            return new WP_Error('expired', __('هذا الكوبون منتهي الصلاحية', 'harmony-events'));
        }
        
        // Check minimum amount
        if ($coupon->min_amount && $subtotal < $coupon->min_amount) {
            return new WP_Error('min_amount', sprintf(
                __('الحد الأدنى لاستخدام هذا الكوبون هو %s ₪', 'harmony-events'),
                number_format($coupon->min_amount, 2)
            ));
        }
        
        // Calculate discount
        $discount = 0;
        
        if ($coupon->discount_type === 'percentage') {
            $discount = ($subtotal * $coupon->discount_value) / 100;
        } else {
            $discount = $coupon->discount_value;
        }
        
        // Apply max discount if set
        if ($coupon->max_discount && $discount > $coupon->max_discount) {
            $discount = $coupon->max_discount;
        }
        
        // Discount cannot exceed subtotal
        if ($discount > $subtotal) {
            $discount = $subtotal;
        }
        
        return array(
            'coupon' => $coupon,
            'discount' => round($discount, 2),
        );
    }
    
    /**
     * Record coupon usage
     */
    public static function record_usage($coupon_id, $registration_id, $discount_amount) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Insert usage record
        $wpdb->insert($tables['coupon_usage'], array(
            'coupon_id' => $coupon_id,
            'registration_id' => $registration_id,
            'discount_amount' => $discount_amount,
        ));
        
        // Increment usage count
        $wpdb->query($wpdb->prepare(
            "UPDATE {$tables['coupons']} SET usage_count = usage_count + 1 WHERE id = %d",
            $coupon_id
        ));
        
        return true;
    }
    
    /**
     * Get coupon usage statistics
     */
    public static function get_usage_stats($coupon_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT 
                COUNT(*) as usage_count,
                COALESCE(SUM(discount_amount), 0) as total_discount
             FROM {$tables['coupon_usage']}
             WHERE coupon_id = %d",
            $coupon_id
        ));
    }
    
    /**
     * Generate random coupon code
     */
    public static function generate_code($length = 8) {
        $characters = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $code = '';
        
        for ($i = 0; $i < $length; $i++) {
            $code .= $characters[rand(0, strlen($characters) - 1)];
        }
        
        // Check if code exists
        $existing = self::get_by_code($code);
        if ($existing) {
            return self::generate_code($length); // Recursively generate new code
        }
        
        return $code;
    }
    
    /**
     * Check and update expired coupons
     */
    public static function check_expired_coupons() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $now = current_time('mysql');
        
        $wpdb->query($wpdb->prepare(
            "UPDATE {$tables['coupons']} 
             SET status = 'expired' 
             WHERE status = 'active' 
             AND end_date IS NOT NULL 
             AND end_date < %s",
            $now
        ));
    }
}
