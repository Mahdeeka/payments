<?php
/**
 * AJAX Handlers Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Ajax {
    
    /**
     * Initialize AJAX handlers
     */
    public static function init() {
        // Public AJAX actions
        $public_actions = array(
            'harmony_events_check_phone',
            'harmony_events_validate_coupon',
            'harmony_events_register',
            'harmony_events_join_waiting_list',
        );
        
        foreach ($public_actions as $action) {
            add_action('wp_ajax_' . $action, array(__CLASS__, str_replace('harmony_events_', '', $action)));
            add_action('wp_ajax_nopriv_' . $action, array(__CLASS__, str_replace('harmony_events_', '', $action)));
        }
        
        // Admin AJAX actions
        $admin_actions = array(
            'harmony_events_admin_update_registration',
            'harmony_events_admin_cancel_registration',
            'harmony_events_admin_refund_registration',
            'harmony_events_admin_send_email',
            'harmony_events_admin_check_in',
            'harmony_events_admin_send_invite',
            'harmony_events_admin_mark_notifications_read',
            'harmony_events_admin_get_notifications',
            'harmony_events_admin_export_csv',
        );
        
        foreach ($admin_actions as $action) {
            add_action('wp_ajax_' . $action, array(__CLASS__, str_replace('harmony_events_admin_', 'admin_', $action)));
        }
    }
    
    /**
     * Check phone number in Interested CPT
     */
    public static function check_phone() {
        check_ajax_referer('harmony_events_nonce', 'nonce');
        
        $phone = isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '';
        
        if (empty($phone)) {
            wp_send_json_error(array('message' => __('الرجاء إدخال رقم الهاتف', 'harmony-events')));
        }
        
        // Search in Interested CPT
        $person = Harmony_Events_Database::find_in_interested($phone);
        
        if ($person) {
            wp_send_json_success(array(
                'found' => true,
                'data' => array(
                    'id' => $person->ID,
                    'name' => $person->name,
                    'email' => $person->email,
                    'phone' => $person->phone,
                    'gender' => $person->gender,
                ),
                'message' => sprintf(__('مرحباً %s!', 'harmony-events'), $person->name),
            ));
        }
        
        wp_send_json_success(array(
            'found' => false,
            'message' => __('لم نجد حسابك، الرجاء إدخال بياناتك', 'harmony-events'),
        ));
    }
    
    /**
     * Validate coupon code
     */
    public static function validate_coupon() {
        check_ajax_referer('harmony_events_nonce', 'nonce');
        
        $coupon_code = isset($_POST['coupon']) ? sanitize_text_field($_POST['coupon']) : '';
        $event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
        $subtotal = isset($_POST['subtotal']) ? floatval($_POST['subtotal']) : 0;
        
        if (empty($coupon_code)) {
            wp_send_json_error(array('message' => __('الرجاء إدخال كود الكوبون', 'harmony-events')));
        }
        
        $result = Harmony_Events_Coupons::validate_and_calculate($coupon_code, $event_id, $subtotal);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        $discount_text = '';
        if ($result['coupon']->discount_type === 'percentage') {
            $discount_text = $result['coupon']->discount_value . '%';
        } else {
            $discount_text = number_format($result['coupon']->discount_value, 2) . ' ₪';
        }
        
        wp_send_json_success(array(
            'valid' => true,
            'discount' => $result['discount'],
            'discount_text' => $discount_text,
            'new_total' => max(0, $subtotal - $result['discount']),
            'coupon_id' => $result['coupon']->id,
            'message' => sprintf(__('تم تطبيق خصم %s', 'harmony-events'), $discount_text),
        ));
    }
    
    /**
     * Process registration
     */
    public static function register() {
        check_ajax_referer('harmony_events_nonce', 'nonce');
        
        $event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
        $event_data = Harmony_Events_Post_Types::get_event_data($event_id);
        
        if (!$event_data) {
            wp_send_json_error(array('message' => __('الفعالية غير موجودة', 'harmony-events')));
        }
        
        // Collect form data
        $data = array(
            'event_id' => $event_id,
            'full_name' => isset($_POST['full_name']) ? sanitize_text_field($_POST['full_name']) : '',
            'email' => isset($_POST['email']) ? sanitize_email($_POST['email']) : '',
            'phone' => isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '',
            'gender' => isset($_POST['gender']) ? sanitize_text_field($_POST['gender']) : '',
            'quantity' => isset($_POST['quantity']) ? intval($_POST['quantity']) : 1,
            'ticket_type_id' => isset($_POST['ticket_type_id']) ? intval($_POST['ticket_type_id']) : 0,
            'coupon_code' => isset($_POST['coupon_code']) ? sanitize_text_field($_POST['coupon_code']) : '',
            'interested_id' => isset($_POST['interested_id']) ? intval($_POST['interested_id']) : 0,
            'is_from_interested' => isset($_POST['is_from_interested']) ? true : false,
            'invite_token' => isset($_POST['invite_token']) ? sanitize_text_field($_POST['invite_token']) : '',
        );
        
        // Handle multiple registrations
        if ($data['quantity'] > 1 && !empty($_POST['additional_registrants'])) {
            $data['additional_registrants'] = array();
            foreach ($_POST['additional_registrants'] as $reg) {
                $data['additional_registrants'][] = array(
                    'name' => sanitize_text_field($reg['name']),
                    'gender' => sanitize_text_field($reg['gender']),
                );
            }
        }
        
        // Validate data
        $errors = Harmony_Events_Registration::validate($data, $event_data);
        
        if (!empty($errors)) {
            wp_send_json_error(array('message' => implode('<br>', $errors)));
        }
        
        // If event is full, check if should go to waiting list
        if ($event_data['is_full']) {
            if ($event_data['enable_waiting_list'] && empty($data['invite_token'])) {
                // Add to waiting list instead
                $waiting_result = Harmony_Events_Waiting_List::add($data);
                
                if (is_wp_error($waiting_result)) {
                    wp_send_json_error(array('message' => $waiting_result->get_error_message()));
                }
                
                wp_send_json_success(array(
                    'waiting_list' => true,
                    'message' => __('تمت إضافتك لقائمة الانتظار بنجاح! سنتواصل معك عند توفر مكان.', 'harmony-events'),
                ));
            } else {
                wp_send_json_error(array('message' => __('عذراً، الفعالية ممتلئة', 'harmony-events')));
            }
        }
        
        // Calculate price
        $price_data = Harmony_Events_Registration::calculate_price(
            $event_data,
            $data['ticket_type_id'],
            $data['quantity'],
            $data['coupon_code']
        );
        
        $data['unit_price'] = $price_data['unit_price'];
        $data['total_amount'] = $price_data['total'];
        $data['discount_amount'] = $price_data['discount'];
        
        if ($price_data['coupon']) {
            $data['coupon_id'] = $price_data['coupon']->id;
        }
        
        // Create registration
        $registration_id = Harmony_Events_Registration::create($data);
        
        if (is_wp_error($registration_id)) {
            wp_send_json_error(array('message' => $registration_id->get_error_message()));
        }
        
        // If invite token, update waiting list entry
        if (!empty($data['invite_token'])) {
            $invite_entry = Harmony_Events_Waiting_List::get_by_token($data['invite_token']);
            if ($invite_entry) {
                Harmony_Events_Waiting_List::convert_to_registration($invite_entry->id, $registration_id);
            }
        }
        
        // If free event, complete registration immediately
        if ($price_data['total'] <= 0) {
            $transaction_id = Harmony_Events_Payment::process_free_registration($registration_id);
            
            wp_send_json_success(array(
                'free' => true,
                'registration_id' => $registration_id,
                'transaction_id' => $transaction_id,
                'message' => __('تم التسجيل بنجاح!', 'harmony-events'),
                'redirect' => $event_data['success_redirect'] === 'custom_url' && !empty($event_data['success_url']) 
                    ? $event_data['success_url'] 
                    : '',
            ));
        }
        
        // Generate payment URL
        $event = get_post($event_id);
        $payment_url = Harmony_Events_Payment::generate_payment_url(
            $registration_id,
            $price_data['total'],
            $event->post_title
        );
        
        if (is_wp_error($payment_url)) {
            wp_send_json_error(array('message' => $payment_url->get_error_message()));
        }
        
        wp_send_json_success(array(
            'registration_id' => $registration_id,
            'payment_url' => $payment_url,
            'amount' => $price_data['total'],
        ));
    }
    
    /**
     * Join waiting list
     */
    public static function join_waiting_list() {
        check_ajax_referer('harmony_events_nonce', 'nonce');
        
        $event_id = isset($_POST['event_id']) ? intval($_POST['event_id']) : 0;
        
        $data = array(
            'event_id' => $event_id,
            'full_name' => isset($_POST['full_name']) ? sanitize_text_field($_POST['full_name']) : '',
            'email' => isset($_POST['email']) ? sanitize_email($_POST['email']) : '',
            'phone' => isset($_POST['phone']) ? sanitize_text_field($_POST['phone']) : '',
            'gender' => isset($_POST['gender']) ? sanitize_text_field($_POST['gender']) : '',
            'quantity' => isset($_POST['quantity']) ? intval($_POST['quantity']) : 1,
            'ticket_type_id' => isset($_POST['ticket_type_id']) ? intval($_POST['ticket_type_id']) : 0,
            'interested_id' => isset($_POST['interested_id']) ? intval($_POST['interested_id']) : 0,
            'is_from_interested' => isset($_POST['is_from_interested']) ? true : false,
        );
        
        // Basic validation
        if (empty($data['full_name']) || empty($data['email']) || empty($data['phone']) || empty($data['gender'])) {
            wp_send_json_error(array('message' => __('الرجاء ملء جميع الحقول', 'harmony-events')));
        }
        
        $result = Harmony_Events_Waiting_List::add($data);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array(
            'message' => __('تمت إضافتك لقائمة الانتظار بنجاح! سنتواصل معك عند توفر مكان.', 'harmony-events'),
        ));
    }
    
    // ============================================
    // Admin AJAX Actions
    // ============================================
    
    /**
     * Update registration (admin)
     */
    public static function admin_update_registration() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $registration_id = isset($_POST['registration_id']) ? intval($_POST['registration_id']) : 0;
        $field = isset($_POST['field']) ? sanitize_text_field($_POST['field']) : '';
        $value = isset($_POST['value']) ? sanitize_text_field($_POST['value']) : '';
        
        $allowed_fields = array('full_name', 'email', 'phone', 'gender', 'notes', 'payment_status');
        
        if (!in_array($field, $allowed_fields)) {
            wp_send_json_error(array('message' => __('حقل غير مسموح', 'harmony-events')));
        }
        
        $result = $wpdb->update(
            $tables['registrations'],
            array($field => $value),
            array('id' => $registration_id)
        );
        
        if ($result === false) {
            wp_send_json_error(array('message' => __('فشل التحديث', 'harmony-events')));
        }
        
        wp_send_json_success(array('message' => __('تم التحديث', 'harmony-events')));
    }
    
    /**
     * Cancel registration (admin)
     */
    public static function admin_cancel_registration() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        $registration_id = isset($_POST['registration_id']) ? intval($_POST['registration_id']) : 0;
        
        $result = Harmony_Events_Registration::cancel($registration_id, false);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('تم الإلغاء بنجاح', 'harmony-events')));
    }
    
    /**
     * Refund registration (admin)
     */
    public static function admin_refund_registration() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        $registration_id = isset($_POST['registration_id']) ? intval($_POST['registration_id']) : 0;
        
        $result = Harmony_Events_Registration::cancel($registration_id, true);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('تم الإلغاء والاسترداد بنجاح', 'harmony-events')));
    }
    
    /**
     * Send email (admin)
     */
    public static function admin_send_email() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        $to = isset($_POST['to']) ? sanitize_email($_POST['to']) : '';
        $subject = isset($_POST['subject']) ? sanitize_text_field($_POST['subject']) : '';
        $message = isset($_POST['message']) ? wp_kses_post($_POST['message']) : '';
        
        if (empty($to) || empty($subject) || empty($message)) {
            wp_send_json_error(array('message' => __('الرجاء ملء جميع الحقول', 'harmony-events')));
        }
        
        $result = Harmony_Events_Emails::send_custom($to, $subject, $message);
        
        if (!$result) {
            wp_send_json_error(array('message' => __('فشل إرسال الإيميل', 'harmony-events')));
        }
        
        wp_send_json_success(array('message' => __('تم إرسال الإيميل بنجاح', 'harmony-events')));
    }
    
    /**
     * Check in (admin)
     */
    public static function admin_check_in() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        $registration_id = isset($_POST['registration_id']) ? intval($_POST['registration_id']) : 0;
        $qr_code = isset($_POST['qr_code']) ? sanitize_text_field($_POST['qr_code']) : '';
        
        if ($qr_code) {
            $result = Harmony_Events_Registration::check_in_by_qr($qr_code);
        } else {
            $result = Harmony_Events_Registration::check_in($registration_id, 'manual');
        }
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('تم تسجيل الحضور', 'harmony-events')));
    }
    
    /**
     * Send invite from waiting list (admin)
     */
    public static function admin_send_invite() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        $waiting_id = isset($_POST['waiting_id']) ? intval($_POST['waiting_id']) : 0;
        
        $result = Harmony_Events_Waiting_List::send_invite($waiting_id);
        
        if (is_wp_error($result)) {
            wp_send_json_error(array('message' => $result->get_error_message()));
        }
        
        wp_send_json_success(array('message' => __('تم إرسال الدعوة بنجاح', 'harmony-events')));
    }
    
    /**
     * Mark notifications as read (admin)
     */
    public static function admin_mark_notifications_read() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        $notification_id = isset($_POST['notification_id']) ? intval($_POST['notification_id']) : 0;
        
        if ($notification_id) {
            Harmony_Events_Database::mark_notification_read($notification_id);
        } else {
            Harmony_Events_Database::mark_all_notifications_read();
        }
        
        wp_send_json_success();
    }
    
    /**
     * Get notifications (admin)
     */
    public static function admin_get_notifications() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_send_json_error(array('message' => __('غير مصرح', 'harmony-events')));
        }
        
        $notifications = Harmony_Events_Database::get_notifications(20);
        $unread_count = Harmony_Events_Database::get_unread_notifications_count();
        
        wp_send_json_success(array(
            'notifications' => $notifications,
            'unread_count' => $unread_count,
        ));
    }
    
    /**
     * Export CSV (admin)
     */
    public static function admin_export_csv() {
        check_ajax_referer('harmony_events_admin_nonce', 'nonce');
        
        if (!current_user_can('manage_options')) {
            wp_die(__('غير مصرح', 'harmony-events'));
        }
        
        $event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
        $status = isset($_GET['status']) ? sanitize_text_field($_GET['status']) : '';
        
        $args = array(
            'status' => $status,
        );
        
        $registrations = Harmony_Events_Database::get_event_registrations($event_id, $args);
        $event = get_post($event_id);
        
        // Set headers for CSV download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="registrations-' . $event_id . '-' . date('Y-m-d') . '.csv"');
        
        // Add BOM for Excel UTF-8 compatibility
        echo "\xEF\xBB\xBF";
        
        $output = fopen('php://output', 'w');
        
        // Header row
        fputcsv($output, array(
            'ID',
            'الاسم',
            'البريد الإلكتروني',
            'الهاتف',
            'الجنس',
            'الكمية',
            'المبلغ',
            'الخصم',
            'كود الكوبون',
            'حالة الدفع',
            'رقم المعاملة',
            'QR Code',
            'من Interested',
            'تاريخ التسجيل',
        ));
        
        foreach ($registrations as $reg) {
            fputcsv($output, array(
                $reg->id,
                $reg->full_name,
                $reg->email,
                $reg->phone,
                $reg->gender === 'male' ? 'ذكر' : 'أنثى',
                $reg->quantity,
                $reg->total_amount,
                $reg->discount_amount,
                $reg->coupon_code,
                $reg->payment_status,
                $reg->transaction_id,
                $reg->qr_code,
                $reg->is_from_interested ? 'نعم' : 'لا',
                $reg->created_at,
            ));
        }
        
        fclose($output);
        exit;
    }
}
