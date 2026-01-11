<?php
/**
 * Registration Handler Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Registration {
    
    /**
     * Create a new registration
     */
    public static function create($data) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Generate QR code
        $qr_code = Harmony_Events_Database::generate_qr_code();
        
        $insert_data = array(
            'event_id' => intval($data['event_id']),
            'ticket_type_id' => !empty($data['ticket_type_id']) ? intval($data['ticket_type_id']) : null,
            'full_name' => sanitize_text_field($data['full_name']),
            'email' => sanitize_email($data['email']),
            'phone' => sanitize_text_field($data['phone']),
            'gender' => sanitize_text_field($data['gender']),
            'quantity' => intval($data['quantity']) ?: 1,
            'unit_price' => floatval($data['unit_price']),
            'total_amount' => floatval($data['total_amount']),
            'discount_amount' => floatval($data['discount_amount'] ?? 0),
            'coupon_id' => !empty($data['coupon_id']) ? intval($data['coupon_id']) : null,
            'coupon_code' => !empty($data['coupon_code']) ? sanitize_text_field($data['coupon_code']) : null,
            'payment_status' => 'pending',
            'qr_code' => $qr_code,
            'interested_id' => !empty($data['interested_id']) ? intval($data['interested_id']) : null,
            'is_from_interested' => !empty($data['is_from_interested']) ? 1 : 0,
            'additional_registrants' => !empty($data['additional_registrants']) ? wp_json_encode($data['additional_registrants']) : null,
            'notes' => !empty($data['notes']) ? sanitize_textarea_field($data['notes']) : null,
            'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '',
            'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? '',
        );
        
        $result = $wpdb->insert($tables['registrations'], $insert_data);
        
        if ($result === false) {
            return new WP_Error('db_error', __('فشل في إنشاء التسجيل', 'harmony-events'));
        }
        
        return $wpdb->insert_id;
    }
    
    /**
     * Update registration after payment
     */
    public static function update_payment_status($registration_id, $status, $transaction_id = '', $response_code = '', $response_data = array()) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $update_data = array(
            'payment_status' => $status,
        );
        
        if ($transaction_id) {
            $update_data['transaction_id'] = $transaction_id;
        }
        
        if ($response_code) {
            $update_data['response_code'] = $response_code;
        }
        
        if (!empty($response_data)) {
            $update_data['tranzila_response'] = wp_json_encode($response_data);
        }
        
        $result = $wpdb->update(
            $tables['registrations'],
            $update_data,
            array('id' => $registration_id)
        );
        
        if ($result === false) {
            return false;
        }
        
        // If payment completed, trigger post-payment actions
        if ($status === 'completed') {
            self::on_payment_completed($registration_id);
        }
        
        return true;
    }
    
    /**
     * Actions after payment is completed
     */
    private static function on_payment_completed($registration_id) {
        $registration = Harmony_Events_Database::get_registration($registration_id);
        
        if (!$registration) {
            return;
        }
        
        // Update coupon usage
        if ($registration->coupon_id) {
            Harmony_Events_Coupons::record_usage($registration->coupon_id, $registration_id, $registration->discount_amount);
        }
        
        // Send confirmation email
        Harmony_Events_Emails::send_confirmation($registration);
        
        // Send receipt email
        Harmony_Events_Emails::send_receipt($registration);
        
        // Create notification
        $event = get_post($registration->event_id);
        Harmony_Events_Database::create_notification(
            'new_registration',
            __('تسجيل جديد', 'harmony-events'),
            sprintf(__('%s سجّل في فعالية %s', 'harmony-events'), $registration->full_name, $event->post_title),
            $registration->event_id,
            $registration_id
        );
        
        // Check if event is now full
        $event_data = Harmony_Events_Post_Types::get_event_data($registration->event_id);
        if ($event_data && $event_data['is_full']) {
            Harmony_Events_Database::create_notification(
                'event_full',
                __('الفعالية اكتملت', 'harmony-events'),
                sprintf(__('فعالية %s اكتمل عدد المسجلين فيها', 'harmony-events'), $event->post_title),
                $registration->event_id
            );
        }
    }
    
    /**
     * Cancel registration
     */
    public static function cancel($registration_id, $refund = false) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $registration = Harmony_Events_Database::get_registration($registration_id);
        
        if (!$registration) {
            return new WP_Error('not_found', __('التسجيل غير موجود', 'harmony-events'));
        }
        
        // Check cancellation policy
        $event_data = Harmony_Events_Post_Types::get_event_data($registration->event_id);
        
        if ($event_data['cancellation_policy'] === 'no_cancel') {
            return new WP_Error('not_allowed', __('لا يمكن إلغاء هذا التسجيل', 'harmony-events'));
        }
        
        if ($event_data['cancellation_policy'] === 'before_hours') {
            $event_datetime = strtotime($event_data['date'] . ' ' . $event_data['time']);
            $deadline = $event_datetime - ($event_data['cancellation_hours'] * 3600);
            
            if (current_time('timestamp') > $deadline) {
                return new WP_Error('deadline_passed', __('انتهت مهلة الإلغاء', 'harmony-events'));
            }
        }
        
        $new_status = $refund ? 'refunded' : 'cancelled';
        
        // Process refund if requested
        if ($refund && $registration->transaction_id && $registration->total_amount > 0) {
            $refund_result = Harmony_Events_Payment::process_refund($registration);
            
            if (is_wp_error($refund_result)) {
                return $refund_result;
            }
        }
        
        // Update status
        $wpdb->update(
            $tables['registrations'],
            array('payment_status' => $new_status),
            array('id' => $registration_id)
        );
        
        // Create notification
        $event = get_post($registration->event_id);
        Harmony_Events_Database::create_notification(
            'registration_cancelled',
            __('إلغاء تسجيل', 'harmony-events'),
            sprintf(__('تم إلغاء تسجيل %s من فعالية %s', 'harmony-events'), $registration->full_name, $event->post_title),
            $registration->event_id,
            $registration_id
        );
        
        // Send cancellation email
        Harmony_Events_Emails::send_cancellation($registration);
        
        // Check waiting list and invite next person
        if ($event_data['enable_waiting_list']) {
            Harmony_Events_Waiting_List::check_and_invite($registration->event_id);
        }
        
        return true;
    }
    
    /**
     * Check in registration
     */
    public static function check_in($registration_id, $method = 'manual', $notes = '') {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $registration = Harmony_Events_Database::get_registration($registration_id);
        
        if (!$registration) {
            return new WP_Error('not_found', __('التسجيل غير موجود', 'harmony-events'));
        }
        
        if ($registration->payment_status !== 'completed') {
            return new WP_Error('not_paid', __('هذا التسجيل غير مدفوع', 'harmony-events'));
        }
        
        // Check if already checked in
        $existing = $wpdb->get_var($wpdb->prepare(
            "SELECT id FROM {$tables['checkins']} WHERE registration_id = %d",
            $registration_id
        ));
        
        if ($existing) {
            return new WP_Error('already_checked_in', __('تم تسجيل الحضور مسبقاً', 'harmony-events'));
        }
        
        // Create check-in record
        $wpdb->insert($tables['checkins'], array(
            'registration_id' => $registration_id,
            'event_id' => $registration->event_id,
            'method' => $method,
            'notes' => $notes,
            'checked_in_by' => get_current_user_id(),
        ));
        
        return true;
    }
    
    /**
     * Check in by QR code
     */
    public static function check_in_by_qr($qr_code) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $registration = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['registrations']} WHERE qr_code = %s",
            $qr_code
        ));
        
        if (!$registration) {
            return new WP_Error('not_found', __('الكود غير صالح', 'harmony-events'));
        }
        
        return self::check_in($registration->id, 'qr');
    }
    
    /**
     * Get registration by QR code
     */
    public static function get_by_qr($qr_code) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        return $wpdb->get_row($wpdb->prepare(
            "SELECT r.*, e.post_title as event_title,
                    (SELECT checked_in_at FROM {$tables['checkins']} WHERE registration_id = r.id) as checked_in_at
             FROM {$tables['registrations']} r
             LEFT JOIN {$wpdb->posts} e ON r.event_id = e.ID
             WHERE r.qr_code = %s",
            $qr_code
        ));
    }
    
    /**
     * Validate registration data
     */
    public static function validate($data, $event_data) {
        $errors = array();
        
        // Required fields
        if (empty($data['full_name'])) {
            $errors[] = __('الاسم مطلوب', 'harmony-events');
        }
        
        if (empty($data['email']) || !is_email($data['email'])) {
            $errors[] = __('البريد الإلكتروني غير صالح', 'harmony-events');
        }
        
        if (empty($data['phone'])) {
            $errors[] = __('رقم الهاتف مطلوب', 'harmony-events');
        }
        
        if (empty($data['gender']) || !in_array($data['gender'], array('male', 'female'))) {
            $errors[] = __('الجنس مطلوب', 'harmony-events');
        }
        
        // Check event availability
        if ($event_data['has_passed']) {
            $errors[] = __('هذه الفعالية انتهت', 'harmony-events');
        }
        
        if ($event_data['is_full'] && !$event_data['enable_waiting_list']) {
            $errors[] = __('عذراً، الفعالية ممتلئة', 'harmony-events');
        }
        
        // Check quantity
        $quantity = intval($data['quantity'] ?? 1);
        
        if ($quantity > 1 && !$event_data['allow_multiple']) {
            $errors[] = __('التسجيل المتعدد غير متاح لهذه الفعالية', 'harmony-events');
        }
        
        if ($quantity > $event_data['max_per_registration']) {
            $errors[] = sprintf(__('الحد الأقصى للتسجيل الواحد هو %d', 'harmony-events'), $event_data['max_per_registration']);
        }
        
        if ($event_data['remaining'] > 0 && $quantity > $event_data['remaining']) {
            $errors[] = sprintf(__('المقاعد المتبقية هي %d فقط', 'harmony-events'), $event_data['remaining']);
        }
        
        // Check ticket type if enabled
        if ($event_data['enable_ticket_types'] && !empty($data['ticket_type_id'])) {
            $ticket_found = false;
            foreach ($event_data['ticket_types'] as $ticket) {
                if ($ticket->id == $data['ticket_type_id']) {
                    $ticket_found = true;
                    if ($ticket->remaining >= 0 && $quantity > $ticket->remaining) {
                        $errors[] = sprintf(__('المقاعد المتبقية لهذا النوع هي %d فقط', 'harmony-events'), $ticket->remaining);
                    }
                    break;
                }
            }
            
            if (!$ticket_found) {
                $errors[] = __('نوع التذكرة غير صالح', 'harmony-events');
            }
        }
        
        return $errors;
    }
    
    /**
     * Calculate price
     */
    public static function calculate_price($event_data, $ticket_type_id = null, $quantity = 1, $coupon_code = '') {
        $unit_price = $event_data['price'];
        
        // Get ticket type price if applicable
        if ($event_data['enable_ticket_types'] && $ticket_type_id) {
            foreach ($event_data['ticket_types'] as $ticket) {
                if ($ticket->id == $ticket_type_id) {
                    $unit_price = floatval($ticket->price);
                    break;
                }
            }
        }
        
        $subtotal = $unit_price * $quantity;
        $discount = 0;
        $coupon_data = null;
        
        // Apply coupon if provided
        if ($coupon_code) {
            $coupon_result = Harmony_Events_Coupons::validate_and_calculate(
                $coupon_code,
                $event_data['id'],
                $subtotal
            );
            
            if (!is_wp_error($coupon_result)) {
                $discount = $coupon_result['discount'];
                $coupon_data = $coupon_result['coupon'];
            }
        }
        
        return array(
            'unit_price' => $unit_price,
            'quantity' => $quantity,
            'subtotal' => $subtotal,
            'discount' => $discount,
            'total' => max(0, $subtotal - $discount),
            'coupon' => $coupon_data,
        );
    }
}
