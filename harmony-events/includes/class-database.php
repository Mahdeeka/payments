<?php
/**
 * Database Management Class
 * Creates and manages all database tables for Harmony Events
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Database {
    
    /**
     * Get table names
     */
    public static function get_table_names() {
        global $wpdb;
        return array(
            'registrations' => $wpdb->prefix . 'harmony_event_registrations',
            'waiting_list' => $wpdb->prefix . 'harmony_event_waiting_list',
            'coupons' => $wpdb->prefix . 'harmony_event_coupons',
            'coupon_usage' => $wpdb->prefix . 'harmony_event_coupon_usage',
            'notifications' => $wpdb->prefix . 'harmony_event_notifications',
            'checkins' => $wpdb->prefix . 'harmony_event_checkins',
            'ticket_types' => $wpdb->prefix . 'harmony_event_ticket_types',
        );
    }
    
    /**
     * Create all database tables
     */
    public static function create_tables() {
        global $wpdb;
        $charset_collate = $wpdb->get_charset_collate();
        $tables = self::get_table_names();
        
        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        
        // Registrations table
        $sql_registrations = "CREATE TABLE IF NOT EXISTS {$tables['registrations']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id bigint(20) UNSIGNED NOT NULL,
            ticket_type_id bigint(20) UNSIGNED DEFAULT NULL,
            transaction_id varchar(100) DEFAULT NULL,
            full_name varchar(200) NOT NULL,
            email varchar(200) NOT NULL,
            phone varchar(50) NOT NULL,
            gender enum('male','female') NOT NULL,
            quantity int(11) NOT NULL DEFAULT 1,
            unit_price decimal(10,2) NOT NULL,
            total_amount decimal(10,2) NOT NULL,
            discount_amount decimal(10,2) DEFAULT 0,
            coupon_id bigint(20) UNSIGNED DEFAULT NULL,
            coupon_code varchar(50) DEFAULT NULL,
            payment_status enum('pending','completed','failed','refunded','cancelled') NOT NULL DEFAULT 'pending',
            qr_code varchar(100) DEFAULT NULL,
            interested_id bigint(20) UNSIGNED DEFAULT NULL,
            is_from_interested tinyint(1) DEFAULT 0,
            additional_registrants text DEFAULT NULL,
            notes text DEFAULT NULL,
            response_code varchar(10) DEFAULT NULL,
            tranzila_response text DEFAULT NULL,
            ip_address varchar(45) DEFAULT NULL,
            user_agent text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY event_id (event_id),
            KEY transaction_id (transaction_id),
            KEY phone (phone),
            KEY email (email),
            KEY payment_status (payment_status),
            KEY qr_code (qr_code),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        dbDelta($sql_registrations);
        
        // Waiting list table
        $sql_waiting = "CREATE TABLE IF NOT EXISTS {$tables['waiting_list']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id bigint(20) UNSIGNED NOT NULL,
            ticket_type_id bigint(20) UNSIGNED DEFAULT NULL,
            full_name varchar(200) NOT NULL,
            email varchar(200) NOT NULL,
            phone varchar(50) NOT NULL,
            gender enum('male','female') NOT NULL,
            quantity int(11) NOT NULL DEFAULT 1,
            interested_id bigint(20) UNSIGNED DEFAULT NULL,
            is_from_interested tinyint(1) DEFAULT 0,
            status enum('waiting','invited','registered','expired') NOT NULL DEFAULT 'waiting',
            invite_sent_at datetime DEFAULT NULL,
            invite_expires_at datetime DEFAULT NULL,
            invite_token varchar(100) DEFAULT NULL,
            notes text DEFAULT NULL,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY event_id (event_id),
            KEY status (status),
            KEY phone (phone),
            KEY email (email),
            KEY invite_token (invite_token)
        ) $charset_collate;";
        
        dbDelta($sql_waiting);
        
        // Coupons table
        $sql_coupons = "CREATE TABLE IF NOT EXISTS {$tables['coupons']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            code varchar(50) NOT NULL,
            description varchar(255) DEFAULT NULL,
            discount_type enum('percentage','fixed') NOT NULL DEFAULT 'percentage',
            discount_value decimal(10,2) NOT NULL,
            event_id bigint(20) UNSIGNED DEFAULT NULL,
            usage_limit int(11) DEFAULT NULL,
            usage_count int(11) NOT NULL DEFAULT 0,
            min_amount decimal(10,2) DEFAULT NULL,
            max_discount decimal(10,2) DEFAULT NULL,
            start_date datetime DEFAULT NULL,
            end_date datetime DEFAULT NULL,
            status enum('active','inactive','expired') NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            UNIQUE KEY code (code),
            KEY event_id (event_id),
            KEY status (status)
        ) $charset_collate;";
        
        dbDelta($sql_coupons);
        
        // Coupon usage table
        $sql_coupon_usage = "CREATE TABLE IF NOT EXISTS {$tables['coupon_usage']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            coupon_id bigint(20) UNSIGNED NOT NULL,
            registration_id bigint(20) UNSIGNED NOT NULL,
            discount_amount decimal(10,2) NOT NULL,
            used_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY coupon_id (coupon_id),
            KEY registration_id (registration_id)
        ) $charset_collate;";
        
        dbDelta($sql_coupon_usage);
        
        // Notifications table
        $sql_notifications = "CREATE TABLE IF NOT EXISTS {$tables['notifications']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            type varchar(50) NOT NULL,
            title varchar(255) NOT NULL,
            message text NOT NULL,
            event_id bigint(20) UNSIGNED DEFAULT NULL,
            registration_id bigint(20) UNSIGNED DEFAULT NULL,
            is_read tinyint(1) NOT NULL DEFAULT 0,
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY type (type),
            KEY is_read (is_read),
            KEY created_at (created_at)
        ) $charset_collate;";
        
        dbDelta($sql_notifications);
        
        // Check-ins table
        $sql_checkins = "CREATE TABLE IF NOT EXISTS {$tables['checkins']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            registration_id bigint(20) UNSIGNED NOT NULL,
            event_id bigint(20) UNSIGNED NOT NULL,
            checked_in_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            checked_in_by bigint(20) UNSIGNED DEFAULT NULL,
            method enum('qr','manual','search') NOT NULL DEFAULT 'manual',
            notes text DEFAULT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY registration_id (registration_id),
            KEY event_id (event_id),
            KEY checked_in_at (checked_in_at)
        ) $charset_collate;";
        
        dbDelta($sql_checkins);
        
        // Ticket types table
        $sql_ticket_types = "CREATE TABLE IF NOT EXISTS {$tables['ticket_types']} (
            id bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT,
            event_id bigint(20) UNSIGNED NOT NULL,
            name varchar(200) NOT NULL,
            description text DEFAULT NULL,
            price decimal(10,2) NOT NULL,
            capacity int(11) DEFAULT NULL,
            sort_order int(11) NOT NULL DEFAULT 0,
            status enum('active','inactive') NOT NULL DEFAULT 'active',
            created_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            PRIMARY KEY (id),
            KEY event_id (event_id),
            KEY status (status)
        ) $charset_collate;";
        
        dbDelta($sql_ticket_types);
    }
    
    /**
     * Drop all tables (for uninstall)
     */
    public static function drop_tables() {
        global $wpdb;
        $tables = self::get_table_names();
        
        foreach ($tables as $table) {
            $wpdb->query("DROP TABLE IF EXISTS {$table}");
        }
    }
    
    /**
     * Get registration by ID
     */
    public static function get_registration($id) {
        global $wpdb;
        $tables = self::get_table_names();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['registrations']} WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Get registrations for an event
     */
    public static function get_event_registrations($event_id, $args = array()) {
        global $wpdb;
        $tables = self::get_table_names();
        
        $defaults = array(
            'status' => '',
            'gender' => '',
            'search' => '',
            'orderby' => 'created_at',
            'order' => 'DESC',
            'limit' => -1,
            'offset' => 0,
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = "WHERE event_id = %d";
        $params = array($event_id);
        
        if (!empty($args['status'])) {
            $where .= " AND payment_status = %s";
            $params[] = $args['status'];
        }
        
        if (!empty($args['gender'])) {
            $where .= " AND gender = %s";
            $params[] = $args['gender'];
        }
        
        if (!empty($args['search'])) {
            $where .= " AND (full_name LIKE %s OR email LIKE %s OR phone LIKE %s OR transaction_id LIKE %s)";
            $search = '%' . $wpdb->esc_like($args['search']) . '%';
            $params[] = $search;
            $params[] = $search;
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
        
        $query = $wpdb->prepare(
            "SELECT * FROM {$tables['registrations']} $where ORDER BY $orderby $limit_clause",
            $params
        );
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Get registration count for an event
     */
    public static function get_event_registration_count($event_id, $status = 'completed') {
        global $wpdb;
        $tables = self::get_table_names();
        
        $where = "WHERE event_id = %d";
        $params = array($event_id);
        
        if ($status) {
            $where .= " AND payment_status = %s";
            $params[] = $status;
        }
        
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COALESCE(SUM(quantity), 0) FROM {$tables['registrations']} $where",
            $params
        ));
    }
    
    /**
     * Get gender breakdown for an event
     */
    public static function get_event_gender_stats($event_id) {
        global $wpdb;
        $tables = self::get_table_names();
        
        $results = $wpdb->get_results($wpdb->prepare(
            "SELECT gender, COUNT(*) as count, COALESCE(SUM(quantity), 0) as total
             FROM {$tables['registrations']} 
             WHERE event_id = %d AND payment_status = 'completed'
             GROUP BY gender",
            $event_id
        ), OBJECT_K);
        
        return array(
            'male' => isset($results['male']) ? (int) $results['male']->total : 0,
            'female' => isset($results['female']) ? (int) $results['female']->total : 0,
        );
    }
    
    /**
     * Create notification
     */
    public static function create_notification($type, $title, $message, $event_id = null, $registration_id = null) {
        global $wpdb;
        $tables = self::get_table_names();
        
        return $wpdb->insert($tables['notifications'], array(
            'type' => $type,
            'title' => $title,
            'message' => $message,
            'event_id' => $event_id,
            'registration_id' => $registration_id,
        ));
    }
    
    /**
     * Get unread notifications count
     */
    public static function get_unread_notifications_count() {
        global $wpdb;
        $tables = self::get_table_names();
        
        return (int) $wpdb->get_var(
            "SELECT COUNT(*) FROM {$tables['notifications']} WHERE is_read = 0"
        );
    }
    
    /**
     * Get recent notifications
     */
    public static function get_notifications($limit = 20, $unread_only = false) {
        global $wpdb;
        $tables = self::get_table_names();
        
        $where = $unread_only ? "WHERE is_read = 0" : "";
        
        return $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$tables['notifications']} $where ORDER BY created_at DESC LIMIT %d",
            $limit
        ));
    }
    
    /**
     * Mark notification as read
     */
    public static function mark_notification_read($id) {
        global $wpdb;
        $tables = self::get_table_names();
        
        return $wpdb->update(
            $tables['notifications'],
            array('is_read' => 1),
            array('id' => $id)
        );
    }
    
    /**
     * Mark all notifications as read
     */
    public static function mark_all_notifications_read() {
        global $wpdb;
        $tables = self::get_table_names();
        
        return $wpdb->update(
            $tables['notifications'],
            array('is_read' => 1),
            array('is_read' => 0)
        );
    }
    
    /**
     * Check if phone exists in interested CPT
     */
    public static function find_in_interested($phone) {
        global $wpdb;
        
        // Normalize phone number
        $normalized = self::normalize_phone($phone);
        
        if (empty($normalized)) {
            return null;
        }
        
        // Search with various phone formats
        $phone_variations = array(
            $phone,
            $normalized,
            '0' . $normalized,
            '+972' . $normalized,
            '972' . $normalized,
        );
        
        $placeholders = implode(',', array_fill(0, count($phone_variations), '%s'));
        
        // Search in interested CPT
        $query = $wpdb->prepare(
            "SELECT p.ID, p.post_title as name, pm_email.meta_value as email, pm_phone.meta_value as phone, pm_gender.meta_value as gender
             FROM {$wpdb->posts} p
             LEFT JOIN {$wpdb->postmeta} pm_email ON p.ID = pm_email.post_id AND pm_email.meta_key IN ('email', 'field_email')
             LEFT JOIN {$wpdb->postmeta} pm_phone ON p.ID = pm_phone.post_id AND pm_phone.meta_key IN ('phone', 'field_phone')
             LEFT JOIN {$wpdb->postmeta} pm_gender ON p.ID = pm_gender.post_id AND pm_gender.meta_key IN ('gender', 'field_gender')
             WHERE p.post_type = 'interested'
             AND p.post_status = 'publish'
             AND pm_phone.meta_value IN ($placeholders)
             LIMIT 1",
            $phone_variations
        );
        
        $result = $wpdb->get_row($query);
        
        if ($result) {
            // Normalize gender
            $gender_map = array(
                'ذكر' => 'male',
                'شب' => 'male',
                'شاب' => 'male',
                'male' => 'male',
                'أنثى' => 'female',
                'صبية' => 'female',
                'female' => 'female',
            );
            
            $result->gender = isset($gender_map[strtolower($result->gender)]) 
                ? $gender_map[strtolower($result->gender)] 
                : '';
        }
        
        return $result;
    }
    
    /**
     * Normalize phone number
     */
    public static function normalize_phone($phone) {
        // Remove all non-numeric characters
        $phone = preg_replace('/[^0-9]/', '', trim($phone));
        
        // Remove leading zeros
        $phone = ltrim($phone, '0');
        
        // Remove country code if present
        if (substr($phone, 0, 3) === '972') {
            $phone = substr($phone, 3);
        }
        
        return $phone;
    }
    
    /**
     * Generate unique QR code
     */
    public static function generate_qr_code() {
        return 'HE-' . strtoupper(substr(md5(uniqid(mt_rand(), true)), 0, 12));
    }
}
