<?php
/**
 * Helper Functions
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Format date in Arabic
 */
function harmony_events_format_date($date, $format = 'full') {
    if (empty($date)) {
        return '';
    }
    
    $timestamp = strtotime($date);
    
    $arabic_days = array(
        'Sunday' => 'الأحد',
        'Monday' => 'الإثنين',
        'Tuesday' => 'الثلاثاء',
        'Wednesday' => 'الأربعاء',
        'Thursday' => 'الخميس',
        'Friday' => 'الجمعة',
        'Saturday' => 'السبت',
    );
    
    $arabic_months = array(
        'January' => 'يناير',
        'February' => 'فبراير',
        'March' => 'مارس',
        'April' => 'أبريل',
        'May' => 'مايو',
        'June' => 'يونيو',
        'July' => 'يوليو',
        'August' => 'أغسطس',
        'September' => 'سبتمبر',
        'October' => 'أكتوبر',
        'November' => 'نوفمبر',
        'December' => 'ديسمبر',
    );
    
    switch ($format) {
        case 'full':
            $day = $arabic_days[date('l', $timestamp)];
            $date_num = date('j', $timestamp);
            $month = $arabic_months[date('F', $timestamp)];
            $year = date('Y', $timestamp);
            return "{$day}، {$date_num} {$month} {$year}";
            
        case 'short':
            return date('d/m/Y', $timestamp);
            
        case 'day':
            return $arabic_days[date('l', $timestamp)];
            
        case 'month':
            return $arabic_months[date('F', $timestamp)];
            
        default:
            return date($format, $timestamp);
    }
}

/**
 * Format time
 */
function harmony_events_format_time($time) {
    if (empty($time)) {
        return '';
    }
    
    $timestamp = strtotime($time);
    return date('g:i A', $timestamp);
}

/**
 * Format price
 */
function harmony_events_format_price($price, $currency = '₪') {
    if ($price <= 0) {
        return __('مجاناً', 'harmony-events');
    }
    
    return number_format($price, 2) . ' ' . $currency;
}

/**
 * Get gender label
 */
function harmony_events_get_gender_label($gender) {
    $labels = array(
        'male' => __('ذكر', 'harmony-events'),
        'female' => __('أنثى', 'harmony-events'),
    );
    
    return $labels[$gender] ?? $gender;
}

/**
 * Get payment status label
 */
function harmony_events_get_status_label($status) {
    $labels = array(
        'pending' => __('قيد الانتظار', 'harmony-events'),
        'completed' => __('مكتمل', 'harmony-events'),
        'failed' => __('فاشل', 'harmony-events'),
        'refunded' => __('مسترد', 'harmony-events'),
        'cancelled' => __('ملغي', 'harmony-events'),
    );
    
    return $labels[$status] ?? $status;
}

/**
 * Get payment status badge HTML
 */
function harmony_events_get_status_badge($status) {
    $colors = array(
        'pending' => '#ffc107',
        'completed' => '#28a745',
        'failed' => '#dc3545',
        'refunded' => '#6c757d',
        'cancelled' => '#6c757d',
    );
    
    $color = $colors[$status] ?? '#6c757d';
    $label = harmony_events_get_status_label($status);
    
    return sprintf(
        '<span class="harmony-status-badge" style="background: %s; color: #fff; padding: 3px 10px; border-radius: 12px; font-size: 12px;">%s</span>',
        $color,
        $label
    );
}

/**
 * Check if event has passed
 */
function harmony_events_has_passed($event_date, $event_time = '') {
    $datetime = $event_date;
    if ($event_time) {
        $datetime .= ' ' . $event_time;
    } else {
        $datetime .= ' 23:59:59';
    }
    
    return strtotime($datetime) < current_time('timestamp');
}

/**
 * Get event status
 */
function harmony_events_get_event_status($event_data) {
    if ($event_data['has_passed']) {
        return array(
            'status' => 'ended',
            'label' => __('انتهت', 'harmony-events'),
            'color' => '#6c757d',
        );
    }
    
    if ($event_data['is_full']) {
        return array(
            'status' => 'full',
            'label' => __('اكتمل العدد', 'harmony-events'),
            'color' => '#dc3545',
        );
    }
    
    return array(
        'status' => 'open',
        'label' => __('التسجيل مفتوح', 'harmony-events'),
        'color' => '#28a745',
    );
}

/**
 * Time ago in Arabic
 */
function harmony_events_time_ago($datetime) {
    $timestamp = strtotime($datetime);
    $diff = current_time('timestamp') - $timestamp;
    
    if ($diff < 60) {
        return __('الآن', 'harmony-events');
    } elseif ($diff < 3600) {
        $minutes = floor($diff / 60);
        return sprintf(__('منذ %d دقيقة', 'harmony-events'), $minutes);
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return sprintf(__('منذ %d ساعة', 'harmony-events'), $hours);
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return sprintf(__('منذ %d يوم', 'harmony-events'), $days);
    } else {
        return harmony_events_format_date($datetime, 'short');
    }
}

/**
 * Sanitize phone number
 */
function harmony_events_sanitize_phone($phone) {
    // Remove all non-numeric characters except +
    $phone = preg_replace('/[^0-9+]/', '', $phone);
    return $phone;
}

/**
 * Generate random string
 */
function harmony_events_random_string($length = 10) {
    return substr(str_shuffle(str_repeat('0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ', ceil($length / 36))), 1, $length);
}

/**
 * Get admin page URL
 */
function harmony_events_admin_url($page, $args = array()) {
    $url = admin_url('admin.php?page=harmony-events-' . $page);
    
    if (!empty($args)) {
        $url = add_query_arg($args, $url);
    }
    
    return $url;
}

/**
 * Render admin notice
 */
function harmony_events_admin_notice($message, $type = 'success') {
    ?>
    <div class="notice notice-<?php echo esc_attr($type); ?> is-dismissible">
        <p><?php echo wp_kses_post($message); ?></p>
    </div>
    <?php
}

/**
 * Log message for debugging
 */
function harmony_events_log($message, $data = null) {
    if (defined('WP_DEBUG') && WP_DEBUG) {
        $log = '[Harmony Events] ' . $message;
        if ($data !== null) {
            $log .= ' | Data: ' . print_r($data, true);
        }
        error_log($log);
    }
}
