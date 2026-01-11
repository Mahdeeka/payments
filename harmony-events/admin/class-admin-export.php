<?php
/**
 * Admin Export Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Admin_Export {
    
    public static function init() {
        add_action('admin_init', array(__CLASS__, 'handle_export'));
    }
    
    /**
     * Handle export request
     */
    public static function handle_export() {
        if (!isset($_GET['harmony_export'])) {
            return;
        }
        
        if (!current_user_can('manage_options')) {
            return;
        }
        
        if (!wp_verify_nonce($_GET['_wpnonce'], 'harmony_export')) {
            return;
        }
        
        $type = sanitize_text_field($_GET['harmony_export']);
        $event_id = isset($_GET['event_id']) ? intval($_GET['event_id']) : 0;
        
        switch ($type) {
            case 'registrations':
                self::export_registrations($event_id);
                break;
            case 'waiting_list':
                self::export_waiting_list($event_id);
                break;
            case 'checkin':
                self::export_checkin($event_id);
                break;
        }
    }
    
    /**
     * Export registrations
     */
    private static function export_registrations($event_id = 0) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $where = "WHERE payment_status = 'completed'";
        $params = array();
        
        if ($event_id) {
            $where .= " AND event_id = %d";
            $params[] = $event_id;
        }
        
        $query = "SELECT r.*, p.post_title as event_title
                  FROM {$tables['registrations']} r
                  LEFT JOIN {$wpdb->posts} p ON r.event_id = p.ID
                  $where
                  ORDER BY r.created_at DESC";
        
        $registrations = empty($params) 
            ? $wpdb->get_results($query)
            : $wpdb->get_results($wpdb->prepare($query, $params));
        
        $filename = 'registrations-' . ($event_id ?: 'all') . '-' . date('Y-m-d') . '.csv';
        
        self::output_csv($filename, array(
            'ID', 'الفعالية', 'الاسم', 'البريد الإلكتروني', 'الهاتف', 'الجنس',
            'الكمية', 'المبلغ', 'الخصم', 'كود الكوبون', 'رقم المعاملة',
            'QR Code', 'من Interested', 'تاريخ التسجيل'
        ), $registrations, function($row) {
            return array(
                $row->id,
                $row->event_title,
                $row->full_name,
                $row->email,
                $row->phone,
                $row->gender === 'male' ? 'ذكر' : 'أنثى',
                $row->quantity,
                $row->total_amount,
                $row->discount_amount,
                $row->coupon_code,
                $row->transaction_id,
                $row->qr_code,
                $row->is_from_interested ? 'نعم' : 'لا',
                $row->created_at,
            );
        });
    }
    
    /**
     * Export waiting list
     */
    private static function export_waiting_list($event_id = 0) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $where = "WHERE 1=1";
        $params = array();
        
        if ($event_id) {
            $where .= " AND event_id = %d";
            $params[] = $event_id;
        }
        
        $query = "SELECT w.*, p.post_title as event_title
                  FROM {$tables['waiting_list']} w
                  LEFT JOIN {$wpdb->posts} p ON w.event_id = p.ID
                  $where
                  ORDER BY w.created_at ASC";
        
        $waiting_list = empty($params) 
            ? $wpdb->get_results($query)
            : $wpdb->get_results($wpdb->prepare($query, $params));
        
        $filename = 'waiting-list-' . ($event_id ?: 'all') . '-' . date('Y-m-d') . '.csv';
        
        self::output_csv($filename, array(
            'ID', 'الفعالية', 'الاسم', 'البريد الإلكتروني', 'الهاتف', 'الجنس',
            'الحالة', 'تاريخ الإضافة', 'تاريخ الدعوة'
        ), $waiting_list, function($row) {
            $status_labels = array(
                'waiting' => 'منتظر',
                'invited' => 'مدعو',
                'registered' => 'مسجل',
                'expired' => 'منتهي',
            );
            return array(
                $row->id,
                $row->event_title,
                $row->full_name,
                $row->email,
                $row->phone,
                $row->gender === 'male' ? 'ذكر' : 'أنثى',
                $status_labels[$row->status] ?? $row->status,
                $row->created_at,
                $row->invite_sent_at,
            );
        });
    }
    
    /**
     * Export check-in list
     */
    private static function export_checkin($event_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        if (!$event_id) {
            wp_die(__('الرجاء تحديد فعالية', 'harmony-events'));
        }
        
        $registrations = $wpdb->get_results($wpdb->prepare(
            "SELECT r.*, c.checked_in_at
             FROM {$tables['registrations']} r
             LEFT JOIN {$tables['checkins']} c ON r.id = c.registration_id
             WHERE r.event_id = %d AND r.payment_status = 'completed'
             ORDER BY r.full_name ASC",
            $event_id
        ));
        
        $event = get_post($event_id);
        $filename = 'checkin-' . sanitize_file_name($event->post_title) . '-' . date('Y-m-d') . '.csv';
        
        self::output_csv($filename, array(
            'ID', 'الاسم', 'الهاتف', 'الجنس', 'QR Code', 'حضر', 'وقت الحضور'
        ), $registrations, function($row) {
            return array(
                $row->id,
                $row->full_name,
                $row->phone,
                $row->gender === 'male' ? 'ذكر' : 'أنثى',
                $row->qr_code,
                $row->checked_in_at ? 'نعم' : 'لا',
                $row->checked_in_at,
            );
        });
    }
    
    /**
     * Output CSV file
     */
    private static function output_csv($filename, $headers, $data, $row_callback) {
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        
        // BOM for Excel
        echo "\xEF\xBB\xBF";
        
        $output = fopen('php://output', 'w');
        
        // Headers
        fputcsv($output, $headers);
        
        // Data rows
        foreach ($data as $row) {
            fputcsv($output, $row_callback($row));
        }
        
        fclose($output);
        exit;
    }
}
