<?php
/**
 * Waiting List Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Waiting_List {
    
    /**
     * Add to waiting list
     */
    public static function add($data) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Check if already in waiting list
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$tables['waiting_list']} 
             WHERE event_id = %d AND phone = %s AND status = 'waiting'",
            $data['event_id'],
            $data['phone']
        ));
        
        if ($existing) {
            return new WP_Error('already_in_list', __('أنت مسجل في قائمة الانتظار مسبقاً', 'harmony-events'));
        }
        
        // Check if already registered for the event
        $already_registered = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$tables['registrations']} 
             WHERE event_id = %d AND phone = %s AND payment_status = 'completed'",
            $data['event_id'],
            $data['phone']
        ));
        
        if ($already_registered) {
            return new WP_Error('already_registered', __('أنت مسجل في هذه الفعالية مسبقاً', 'harmony-events'));
        }
        
        $insert_data = array(
            'event_id' => intval($data['event_id']),
            'ticket_type_id' => !empty($data['ticket_type_id']) ? intval($data['ticket_type_id']) : null,
            'full_name' => sanitize_text_field($data['full_name']),
            'email' => sanitize_email($data['email']),
            'phone' => sanitize_text_field($data['phone']),
            'gender' => sanitize_text_field($data['gender']),
            'quantity' => intval($data['quantity']) ?: 1,
            'interested_id' => !empty($data['interested_id']) ? intval($data['interested_id']) : null,
            'is_from_interested' => !empty($data['is_from_interested']) ? 1 : 0,
            'status' => 'waiting',
        );
        
        $result = $wpdb->insert($tables['waiting_list'], $insert_data);
        
        if ($result === false) {
            return new WP_Error('db_error', __('فشل في إضافتك لقائمة الانتظار', 'harmony-events'));
        }
        
        $waiting_id = $wpdb->insert_id;
        
        // Send confirmation email
        Harmony_Events_Emails::send_waiting_list_confirmation($waiting_id);
        
        // Create notification
        $event = get_post($data['event_id']);
        Harmony_Events_Database::create_notification(
            'waiting_list',
            __('إضافة لقائمة الانتظار', 'harmony-events'),
            sprintf(__('%s تمت إضافته لقائمة انتظار فعالية %s', 'harmony-events'), $data['full_name'], $event->post_title),
            $data['event_id']
        );
        
        return $waiting_id;
    }
    
    /**
     * Get waiting list for an event
     */
    public static function get_event_list($event_id, $args = array()) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $defaults = array(
            'status' => '',
            'orderby' => 'created_at',
            'order' => 'ASC',
            'limit' => -1,
            'offset' => 0,
        );
        
        $args = wp_parse_args($args, $defaults);
        
        $where = "WHERE event_id = %d";
        $params = array($event_id);
        
        if (!empty($args['status'])) {
            $where .= " AND status = %s";
            $params[] = $args['status'];
        }
        
        $orderby = sanitize_sql_orderby($args['orderby'] . ' ' . $args['order']);
        if (!$orderby) {
            $orderby = 'created_at ASC';
        }
        
        $limit_clause = '';
        if ($args['limit'] > 0) {
            $limit_clause = $wpdb->prepare(" LIMIT %d OFFSET %d", $args['limit'], $args['offset']);
        }
        
        $query = $wpdb->prepare(
            "SELECT * FROM {$tables['waiting_list']} $where ORDER BY $orderby $limit_clause",
            $params
        );
        
        return $wpdb->get_results($query);
    }
    
    /**
     * Get waiting list count for an event
     */
    public static function get_count($event_id, $status = 'waiting') {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return (int) $wpdb->get_var($wpdb->prepare(
            "SELECT COUNT(*) FROM {$tables['waiting_list']} WHERE event_id = %d AND status = %s",
            $event_id,
            $status
        ));
    }
    
    /**
     * Get waiting list entry
     */
    public static function get($id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['waiting_list']} WHERE id = %d",
            $id
        ));
    }
    
    /**
     * Get by invite token
     */
    public static function get_by_token($token) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['waiting_list']} WHERE invite_token = %s",
            $token
        ));
    }
    
    /**
     * Send invite to next person in waiting list
     */
    public static function send_invite($waiting_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $entry = self::get($waiting_id);
        
        if (!$entry) {
            return new WP_Error('not_found', __('لم يتم العثور على السجل', 'harmony-events'));
        }
        
        if ($entry->status !== 'waiting') {
            return new WP_Error('invalid_status', __('تم إرسال دعوة لهذا الشخص مسبقاً', 'harmony-events'));
        }
        
        // Generate invite token
        $token = wp_generate_password(32, false);
        
        // Set expiration (48 hours)
        $expires_at = date('Y-m-d H:i:s', strtotime('+48 hours'));
        
        // Update entry
        $wpdb->update(
            $tables['waiting_list'],
            array(
                'status' => 'invited',
                'invite_sent_at' => current_time('mysql'),
                'invite_expires_at' => $expires_at,
                'invite_token' => $token,
            ),
            array('id' => $waiting_id)
        );
        
        // Send invite email
        $entry->invite_token = $token;
        $entry->invite_expires_at = $expires_at;
        Harmony_Events_Emails::send_waiting_list_invite($entry);
        
        // Create notification
        $event = get_post($entry->event_id);
        Harmony_Events_Database::create_notification(
            'invite_sent',
            __('تم إرسال دعوة', 'harmony-events'),
            sprintf(__('تم إرسال دعوة لـ %s للتسجيل في فعالية %s', 'harmony-events'), $entry->full_name, $event->post_title),
            $entry->event_id
        );
        
        return true;
    }
    
    /**
     * Check and invite next person when spot becomes available
     */
    public static function check_and_invite($event_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $event_data = Harmony_Events_Post_Types::get_event_data($event_id);
        
        // If event is still full, don't invite
        if ($event_data['is_full']) {
            return false;
        }
        
        // Get next person in waiting list
        $next = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['waiting_list']} 
             WHERE event_id = %d AND status = 'waiting' 
             ORDER BY created_at ASC LIMIT 1",
            $event_id
        ));
        
        if (!$next) {
            return false;
        }
        
        // Send invite
        return self::send_invite($next->id);
    }
    
    /**
     * Update status
     */
    public static function update_status($id, $status) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->update(
            $tables['waiting_list'],
            array('status' => $status),
            array('id' => $id)
        );
    }
    
    /**
     * Remove from waiting list
     */
    public static function remove($id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->delete($tables['waiting_list'], array('id' => $id));
    }
    
    /**
     * Mark expired invites
     */
    public static function expire_old_invites() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $now = current_time('mysql');
        
        // Get expired invites
        $expired = $wpdb->get_results($wpdb->prepare(
            "SELECT * FROM {$tables['waiting_list']} 
             WHERE status = 'invited' 
             AND invite_expires_at IS NOT NULL 
             AND invite_expires_at < %s",
            $now
        ));
        
        foreach ($expired as $entry) {
            // Update status
            $wpdb->update(
                $tables['waiting_list'],
                array('status' => 'expired'),
                array('id' => $entry->id)
            );
            
            // Check and invite next person
            self::check_and_invite($entry->event_id);
        }
        
        return count($expired);
    }
    
    /**
     * Validate invite token
     */
    public static function validate_invite($token) {
        $entry = self::get_by_token($token);
        
        if (!$entry) {
            return new WP_Error('invalid_token', __('رابط الدعوة غير صالح', 'harmony-events'));
        }
        
        if ($entry->status === 'registered') {
            return new WP_Error('already_registered', __('تم التسجيل مسبقاً', 'harmony-events'));
        }
        
        if ($entry->status === 'expired' || strtotime($entry->invite_expires_at) < current_time('timestamp')) {
            return new WP_Error('expired', __('انتهت صلاحية الدعوة', 'harmony-events'));
        }
        
        if ($entry->status !== 'invited') {
            return new WP_Error('invalid_status', __('رابط الدعوة غير صالح', 'harmony-events'));
        }
        
        return $entry;
    }
    
    /**
     * Convert waiting list entry to registration
     */
    public static function convert_to_registration($waiting_id, $registration_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->update(
            $tables['waiting_list'],
            array('status' => 'registered'),
            array('id' => $waiting_id)
        );
    }
}

// Schedule cron job to expire old invites
add_action('harmony_events_expire_invites', array('Harmony_Events_Waiting_List', 'expire_old_invites'));

if (!wp_next_scheduled('harmony_events_expire_invites')) {
    wp_schedule_event(time(), 'hourly', 'harmony_events_expire_invites');
}
