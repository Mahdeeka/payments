<?php
/**
 * QR Code Generation Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_QRCode {
    
    /**
     * Get QR code URL using Google Charts API
     */
    public static function get_url($code, $size = 200) {
        // Use Google Charts API for QR code generation
        $data = urlencode($code);
        return "https://chart.googleapis.com/chart?chs={$size}x{$size}&cht=qr&chl={$data}&choe=UTF-8&chld=H|0";
    }
    
    /**
     * Get QR code as base64 image
     */
    public static function get_base64($code, $size = 200) {
        $url = self::get_url($code, $size);
        
        $response = wp_remote_get($url, array(
            'timeout' => 10,
        ));
        
        if (is_wp_error($response)) {
            return false;
        }
        
        $image_data = wp_remote_retrieve_body($response);
        
        if (empty($image_data)) {
            return false;
        }
        
        return 'data:image/png;base64,' . base64_encode($image_data);
    }
    
    /**
     * Generate QR code image file
     */
    public static function generate_file($code, $size = 200) {
        $upload_dir = wp_upload_dir();
        $qr_dir = $upload_dir['basedir'] . '/harmony-events-qr';
        
        // Create directory if not exists
        if (!file_exists($qr_dir)) {
            wp_mkdir_p($qr_dir);
            
            // Add index.php for security
            file_put_contents($qr_dir . '/index.php', '<?php // Silence is golden');
        }
        
        $filename = sanitize_file_name($code) . '.png';
        $filepath = $qr_dir . '/' . $filename;
        $fileurl = $upload_dir['baseurl'] . '/harmony-events-qr/' . $filename;
        
        // Check if file already exists
        if (file_exists($filepath)) {
            return $fileurl;
        }
        
        // Get QR code image
        $url = self::get_url($code, $size);
        $response = wp_remote_get($url, array('timeout' => 15));
        
        if (is_wp_error($response)) {
            return self::get_url($code, $size); // Fallback to direct URL
        }
        
        $image_data = wp_remote_retrieve_body($response);
        
        if (empty($image_data)) {
            return self::get_url($code, $size); // Fallback to direct URL
        }
        
        // Save file
        file_put_contents($filepath, $image_data);
        
        return $fileurl;
    }
    
    /**
     * Delete QR code file
     */
    public static function delete_file($code) {
        $upload_dir = wp_upload_dir();
        $filename = sanitize_file_name($code) . '.png';
        $filepath = $upload_dir['basedir'] . '/harmony-events-qr/' . $filename;
        
        if (file_exists($filepath)) {
            unlink($filepath);
            return true;
        }
        
        return false;
    }
    
    /**
     * Clean up old QR codes (for cancelled/refunded registrations)
     */
    public static function cleanup_old_codes() {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        // Get QR codes for cancelled/refunded registrations older than 30 days
        $old_codes = $wpdb->get_col($wpdb->prepare(
            "SELECT qr_code FROM {$tables['registrations']} 
             WHERE payment_status IN ('cancelled', 'refunded') 
             AND updated_at < %s",
            date('Y-m-d H:i:s', strtotime('-30 days'))
        ));
        
        $deleted = 0;
        foreach ($old_codes as $code) {
            if (self::delete_file($code)) {
                $deleted++;
            }
        }
        
        return $deleted;
    }
}
