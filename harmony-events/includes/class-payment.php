<?php
/**
 * Payment Handler Class - Tranzila Integration
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Payment {
    
    /**
     * Generate payment URL for iframe
     */
    public static function generate_payment_url($registration_id, $amount, $description = '') {
        $registration = Harmony_Events_Database::get_registration($registration_id);
        
        if (!$registration) {
            return new WP_Error('not_found', __('التسجيل غير موجود', 'harmony-events'));
        }
        
        $terminal = get_option('harmony_events_terminal_name', HARMONY_EVENTS_TERMINAL);
        $return_url = admin_url('admin-post.php?action=harmony_events_payment_return');
        
        $params = array(
            'supplier'    => $terminal,
            'sum'         => $amount,
            'currency'    => '1', // NIS
            'tranmode'    => 'A', // Standard transaction
            'contact'     => $registration->full_name,
            'email'       => $registration->email,
            'phone'       => $registration->phone,
            'company'     => 'Harmony Community',
            'pdesc'       => $description ?: __('تسجيل في فعالية', 'harmony-events'),
            'iframe'      => '1',
            'nologo'      => '1',
            'trBgColor'   => 'ffffff',
            'trTextColor' => '1a1a1a',
            'lang'        => 'il',
            'success_url_address' => $return_url,
            'fail_url_address'    => $return_url,
            'notify_url_address'  => $return_url,
            'user1'       => $registration_id, // Registration ID for tracking
        );
        
        $query_string = http_build_query($params);
        $iframe_url = "https://directng.tranzila.com/{$terminal}/iframenew.php?{$query_string}";
        
        return $iframe_url;
    }
    
    /**
     * Handle payment return from Tranzila
     */
    public static function handle_return() {
        $response = isset($_REQUEST['Response']) ? sanitize_text_field($_REQUEST['Response']) : '';
        $index = isset($_REQUEST['index']) ? sanitize_text_field($_REQUEST['index']) : '';
        $registration_id = isset($_REQUEST['user1']) ? intval($_REQUEST['user1']) : 0;
        
        $is_success = ($response === '000');
        
        if ($registration_id > 0) {
            $status = $is_success ? 'completed' : 'failed';
            
            Harmony_Events_Registration::update_payment_status(
                $registration_id,
                $status,
                $index,
                $response,
                $_REQUEST
            );
        }
        
        // Get registration for redirect info
        $registration = Harmony_Events_Database::get_registration($registration_id);
        $event_data = $registration ? Harmony_Events_Post_Types::get_event_data($registration->event_id) : null;
        
        // Determine redirect URL
        $redirect_url = '';
        if ($is_success && $event_data) {
            if ($event_data['success_redirect'] === 'custom_url' && !empty($event_data['success_url'])) {
                $redirect_url = $event_data['success_url'];
            }
        }
        
        // Output result page
        self::render_payment_result($is_success, $index, $response, $registration, $redirect_url);
        exit;
    }
    
    /**
     * Render payment result page
     */
    private static function render_payment_result($is_success, $transaction_id, $response_code, $registration, $redirect_url = '') {
        ?>
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1.0">
            <title><?php echo $is_success ? __('تم الدفع بنجاح', 'harmony-events') : __('فشل الدفع', 'harmony-events'); ?></title>
            <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">
            <style>
                body {
                    font-family: 'Tajawal', sans-serif;
                    text-align: center;
                    padding: 30px 20px;
                    background: #fff;
                    display: flex;
                    flex-direction: column;
                    align-items: center;
                    justify-content: center;
                    min-height: 100vh;
                    margin: 0;
                }
                .icon { font-size: 4rem; margin-bottom: 15px; }
                h2 { margin: 0 0 15px; color: #1a1a1a; font-size: 1.8rem; }
                p { color: #666; margin-bottom: 15px; font-size: 1.1rem; line-height: 1.6; }
                .success-text { color: #016D47; font-weight: bold; }
                .info-box {
                    background: #f8f9fa;
                    padding: 15px 25px;
                    border-radius: 10px;
                    margin: 20px 0;
                    text-align: right;
                }
                .info-row {
                    display: flex;
                    justify-content: space-between;
                    padding: 8px 0;
                    border-bottom: 1px solid #eee;
                }
                .info-row:last-child { border-bottom: none; }
                .btn {
                    display: inline-block;
                    background: #016D47;
                    color: #fff;
                    padding: 12px 30px;
                    text-decoration: none;
                    border-radius: 25px;
                    font-weight: bold;
                    cursor: pointer;
                    border: none;
                    font-family: inherit;
                    font-size: 1rem;
                    margin: 10px 5px;
                }
                .btn.secondary {
                    background: #6c757d;
                }
                .btn.error {
                    background: #dc3545;
                }
            </style>
        </head>
        <body>
            <?php if ($is_success): ?>
                <div class="icon">🎉</div>
                <h2><?php _e('تم التسجيل بنجاح!', 'harmony-events'); ?></h2>
                
                <?php if ($registration): ?>
                    <div class="info-box">
                        <div class="info-row">
                            <span><?php _e('رقم المعاملة:', 'harmony-events'); ?></span>
                            <span class="success-text"><?php echo esc_html($transaction_id); ?></span>
                        </div>
                        <div class="info-row">
                            <span><?php _e('الاسم:', 'harmony-events'); ?></span>
                            <span><?php echo esc_html($registration->full_name); ?></span>
                        </div>
                        <div class="info-row">
                            <span><?php _e('المبلغ:', 'harmony-events'); ?></span>
                            <span><?php echo number_format($registration->total_amount, 2); ?> ₪</span>
                        </div>
                    </div>
                    
                    <p><?php _e('تم إرسال تأكيد التسجيل والـ QR Code إلى بريدك الإلكتروني', 'harmony-events'); ?></p>
                <?php endif; ?>
                
                <?php if ($redirect_url): ?>
                    <script>
                        setTimeout(function() {
                            window.top.location.href = '<?php echo esc_js($redirect_url); ?>';
                        }, 3000);
                    </script>
                    <p style="color: #888; font-size: 0.9rem;"><?php _e('سيتم تحويلك خلال ثوانٍ...', 'harmony-events'); ?></p>
                <?php else: ?>
                    <script>
                        setTimeout(function() {
                            if (window.parent && window.parent.harmonyEventsPaymentSuccess) {
                                window.parent.harmonyEventsPaymentSuccess(<?php echo json_encode(array(
                                    'registration_id' => $registration ? $registration->id : 0,
                                    'transaction_id' => $transaction_id,
                                )); ?>);
                            }
                        }, 2000);
                    </script>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="icon">❌</div>
                <h2><?php _e('فشلت عملية الدفع', 'harmony-events'); ?></h2>
                <p>
                    <?php _e('رمز الخطأ:', 'harmony-events'); ?> <strong><?php echo esc_html($response_code); ?></strong><br>
                    <?php echo esc_html(self::get_error_message($response_code)); ?>
                </p>
                <button onclick="window.parent.harmonyEventsPaymentFailed()" class="btn error">
                    <?php _e('حاول مرة أخرى', 'harmony-events'); ?>
                </button>
            <?php endif; ?>
        </body>
        </html>
        <?php
    }
    
    /**
     * Process refund via Tranzila
     */
    public static function process_refund($registration) {
        $terminal = get_option('harmony_events_terminal_name', HARMONY_EVENTS_TERMINAL);
        $terminal_pass = HARMONY_EVENTS_TERMINAL_PASS;
        
        $api_url = 'https://secure5.tranzila.com/cgi-bin/tranzila71u.cgi';
        
        $params = array(
            'supplier'    => $terminal,
            'TranzilaPW'  => $terminal_pass,
            'tranmode'    => 'C', // Credit (refund)
            'sum'         => $registration->total_amount,
            'currency'    => '1', // NIS
            'index'       => $registration->transaction_id,
            'Rone'        => '1', // Return one transaction
        );
        
        $query_string = http_build_query($params);
        $full_url = $api_url . '?' . $query_string;
        
        // Make API request
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $full_url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $curl_error = curl_error($ch);
        curl_close($ch);
        
        if ($curl_error) {
            return new WP_Error('connection_error', __('خطأ في الاتصال: ', 'harmony-events') . $curl_error);
        }
        
        // Parse response
        parse_str($response, $result);
        
        // Log for debugging
        error_log('Tranzila Refund Response: ' . print_r($result, true));
        
        if (isset($result['Response']) && $result['Response'] === '000') {
            return array(
                'success' => true,
                'refund_index' => $result['index'] ?? '',
                'response' => $result,
            );
        }
        
        $error_code = $result['Response'] ?? 'UNKNOWN';
        return new WP_Error('refund_failed', self::get_error_message($error_code) . ' (Code: ' . $error_code . ')');
    }
    
    /**
     * Get Tranzila error message
     */
    public static function get_error_message($code) {
        $errors = array(
            '000' => __('نجاح', 'harmony-events'),
            '001' => __('البطاقة محظورة', 'harmony-events'),
            '002' => __('البطاقة مسروقة', 'harmony-events'),
            '003' => __('اتصل بشركة الائتمان', 'harmony-events'),
            '004' => __('رفض', 'harmony-events'),
            '005' => __('بطاقة مزورة', 'harmony-events'),
            '006' => __('خطأ في CVV', 'harmony-events'),
            '012' => __('خطأ في رقم البطاقة', 'harmony-events'),
            '013' => __('البطاقة منتهية الصلاحية', 'harmony-events'),
            '033' => __('البطاقة منتهية الصلاحية', 'harmony-events'),
            '036' => __('البطاقة منتهية الصلاحية', 'harmony-events'),
            '057' => __('البطاقة محظورة', 'harmony-events'),
            '066' => __('خطأ في الاتصال', 'harmony-events'),
            '067' => __('خطأ في الاتصال', 'harmony-events'),
            '070' => __('رصيد غير كافٍ', 'harmony-events'),
            '099' => __('خطأ تقني', 'harmony-events'),
        );
        
        return $errors[$code] ?? __('خطأ غير معروف', 'harmony-events');
    }
    
    /**
     * Handle free registration (no payment needed)
     */
    public static function process_free_registration($registration_id) {
        // Generate a pseudo transaction ID
        $transaction_id = 'FREE-' . time() . '-' . $registration_id;
        
        Harmony_Events_Registration::update_payment_status(
            $registration_id,
            'completed',
            $transaction_id,
            '000',
            array('type' => 'free')
        );
        
        return $transaction_id;
    }
}

// Register payment return handler
add_action('admin_post_harmony_events_payment_return', array('Harmony_Events_Payment', 'handle_return'));
add_action('admin_post_nopriv_harmony_events_payment_return', array('Harmony_Events_Payment', 'handle_return'));
