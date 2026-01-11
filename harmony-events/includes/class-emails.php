<?php
/**
 * Email Management Class
 */

if (!defined('ABSPATH')) {
    exit;
}

class Harmony_Events_Emails {
    
    /**
     * Send confirmation email (Arabic)
     */
    public static function send_confirmation($registration) {
        $event = get_post($registration->event_id);
        $event_data = Harmony_Events_Post_Types::get_event_data($registration->event_id);
        
        $to = $registration->email;
        $subject = sprintf(__('تأكيد التسجيل - %s', 'harmony-events'), $event->post_title);
        
        // Generate QR code image
        $qr_image_url = Harmony_Events_QRCode::get_url($registration->qr_code);
        
        // Format date
        $event_date = '';
        if ($event_data['date']) {
            $timestamp = strtotime($event_data['date'] . ' ' . $event_data['time']);
            $event_date = date_i18n('l، j F Y', $timestamp);
            if ($event_data['time']) {
                $event_date .= ' - ' . date('g:i A', $timestamp);
            }
        }
        
        $message = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; direction: rtl; text-align: right; line-height: 1.8; color: #333; margin: 0; padding: 0; background: #f4f4f4; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #016D47 0%, #02a66a 100%); color: #ffffff; padding: 30px; text-align: center; }
                .header h1 { margin: 0; font-size: 28px; }
                .header p { margin: 10px 0 0; opacity: 0.9; }
                .content { padding: 30px; }
                .event-card { background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0; border-right: 4px solid #016D47; }
                .event-title { font-size: 20px; font-weight: bold; color: #016D47; margin-bottom: 15px; }
                .info-row { display: flex; align-items: center; margin-bottom: 10px; }
                .info-icon { width: 24px; margin-left: 10px; font-size: 18px; }
                .qr-section { text-align: center; margin: 30px 0; padding: 20px; background: #fff3e0; border-radius: 10px; }
                .qr-code { width: 200px; height: 200px; margin: 15px auto; }
                .qr-text { font-size: 14px; color: #666; margin-top: 10px; }
                .qr-number { font-family: monospace; font-size: 16px; font-weight: bold; color: #016D47; background: #e8f5e9; padding: 8px 15px; border-radius: 5px; display: inline-block; margin-top: 10px; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 14px; color: #666; }
                .footer a { color: #016D47; text-decoration: none; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🎉 تم تأكيد تسجيلك!</h1>
                    <p>نتطلع لرؤيتك</p>
                </div>
                
                <div class="content">
                    <p>مرحباً <strong>' . esc_html($registration->full_name) . '</strong>،</p>
                    
                    <p>تم تأكيد تسجيلك بنجاح في الفعالية التالية:</p>
                    
                    <div class="event-card">
                        <div class="event-title">' . esc_html($event->post_title) . '</div>
                        
                        <div class="info-row">
                            <span class="info-icon">📅</span>
                            <span>' . esc_html($event_date) . '</span>
                        </div>
                        
                        ' . ($event_data['location'] ? '
                        <div class="info-row">
                            <span class="info-icon">📍</span>
                            <span>' . esc_html($event_data['location']) . '</span>
                        </div>
                        ' : '') . '
                        
                        <div class="info-row">
                            <span class="info-icon">💰</span>
                            <span>' . number_format($registration->total_amount, 2) . ' ₪</span>
                        </div>
                        
                        <div class="info-row">
                            <span class="info-icon">🎫</span>
                            <span>عدد التذاكر: ' . $registration->quantity . '</span>
                        </div>
                    </div>
                    
                    <div class="qr-section">
                        <h3 style="margin-top: 0; color: #e65100;">📱 كود QR للدخول</h3>
                        <p>أظهر هذا الكود عند الدخول للفعالية</p>
                        <img src="' . esc_url($qr_image_url) . '" alt="QR Code" class="qr-code">
                        <div class="qr-number">' . esc_html($registration->qr_code) . '</div>
                        <p class="qr-text">يمكنك أيضاً إظهار هذا الرقم إذا لم يعمل الكود</p>
                    </div>
                    
                    <p><strong>معلومات مهمة:</strong></p>
                    <ul>
                        <li>احتفظ بهذا الإيميل أو خذ لقطة شاشة للـ QR Code</li>
                        <li>كن في المكان قبل 15 دقيقة من بداية الفعالية</li>
                        ' . ($event_data['location_url'] ? '<li><a href="' . esc_url($event_data['location_url']) . '" style="color: #016D47;">🗺️ رابط الموقع على الخريطة</a></li>' : '') . '
                    </ul>
                    
                    <p style="margin-top: 30px;">رقم المعاملة: <strong>' . esc_html($registration->transaction_id) . '</strong></p>
                </div>
                
                <div class="footer">
                    <p style="margin: 0 0 10px;">مع تحياتنا،<br><strong>فريق هارموني</strong></p>
                    <p style="margin: 0;">
                        <a href="https://harmony-network.org">harmony-network.org</a> | 
                        <a href="https://wa.me/972509507009">واتساب: 050-950-7009</a>
                    </p>
                </div>
            </div>
        </body>
        </html>';
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Harmony Community <noreply@harmony-network.org>'
        );
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Send receipt email (Hebrew)
     */
    public static function send_receipt($registration) {
        $event = get_post($registration->event_id);
        
        $to = $registration->email;
        $subject = 'קבלה על רישום - ' . $event->post_title;
        
        $receipt_date = date('d/m/Y');
        $receipt_time = date('H:i');
        
        $message = '
        <!DOCTYPE html>
        <html dir="rtl" lang="he">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; direction: rtl; text-align: right; line-height: 1.6; color: #000; }
                .receipt { max-width: 700px; margin: 20px auto; background: #ffffff; border: 2px solid #333; }
                .header { background: #f8f9fa; padding: 25px; border-bottom: 2px solid #333; }
                .logo { font-size: 28px; font-weight: bold; color: #016D47; margin-bottom: 10px; }
                .org-details { font-size: 14px; line-height: 1.8; }
                .title { background: #016D47; color: #ffffff; padding: 15px; text-align: center; font-size: 22px; font-weight: bold; }
                .content { padding: 25px; }
                .info-row { display: flex; justify-content: space-between; padding: 10px 0; border-bottom: 1px solid #ddd; }
                .info-row:last-child { border-bottom: none; }
                .info-label { font-weight: bold; color: #495057; }
                .amount-section { background: #e8f5e9; border: 2px solid #016D47; padding: 20px; margin: 25px 0; text-align: center; border-radius: 8px; }
                .amount-large { font-size: 36px; font-weight: bold; color: #016D47; margin: 10px 0; }
                .footer { border-top: 2px solid #333; padding: 20px; background: #f8f9fa; text-align: center; font-size: 12px; }
            </style>
        </head>
        <body>
            <div class="receipt">
                <div class="header">
                    <div class="logo">🤝 קהילת הארמוני</div>
                    <div class="org-details">
                        <strong>קהילת הארמוני ע"ר</strong><br>
                        מספר ארגון (ע"ר): <strong>580789972</strong><br>
                        אתר: harmony-network.org<br>
                        טלפון: 050-950-7009
                    </div>
                </div>
                
                <div class="title">
                    קבלה על רישום לאירוע
                </div>
                
                <div class="content">
                    <div class="info-row">
                        <span class="info-label">תאריך:</span>
                        <span>' . $receipt_date . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">שעה:</span>
                        <span>' . $receipt_time . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">מספר קבלה:</span>
                        <span><strong>' . esc_html($registration->transaction_id) . '</strong></span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">שם הנרשם/ת:</span>
                        <span>' . esc_html($registration->full_name) . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">אימייל:</span>
                        <span>' . esc_html($registration->email) . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">טלפון:</span>
                        <span>' . esc_html($registration->phone) . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">אירוע:</span>
                        <span>' . esc_html($event->post_title) . '</span>
                    </div>
                    
                    <div class="info-row">
                        <span class="info-label">כמות כרטיסים:</span>
                        <span>' . $registration->quantity . '</span>
                    </div>
                    
                    ' . ($registration->discount_amount > 0 ? '
                    <div class="info-row">
                        <span class="info-label">הנחה:</span>
                        <span>-' . number_format($registration->discount_amount, 2) . ' ₪</span>
                    </div>
                    ' : '') . '
                    
                    <div class="amount-section">
                        <div style="font-size: 16px;">סכום ששולם</div>
                        <div class="amount-large">₪' . number_format($registration->total_amount, 2) . '</div>
                    </div>
                    
                    <div style="background: #fff3cd; padding: 15px; border-radius: 8px; border-right: 4px solid #ffc107; margin: 20px 0; font-size: 14px;">
                        <strong>⚠️ שימו לב:</strong> קבלה זו אינה כוללת מע"מ (העמותה פטורה ממע"מ)
                    </div>
                </div>
                
                <div class="footer">
                    <p style="margin: 0;"><strong>קהילת הארמוני ע"ר</strong> • מספר ארגון: 580789972</p>
                    <p style="margin: 5px 0;">harmony-network.org • 050-950-7009</p>
                    <p style="margin: 10px 0 0; font-size: 11px; color: #999;">
                        מסמך זה הופק אלקטרונית ב-' . date('d/m/Y H:i') . '
                    </p>
                </div>
            </div>
        </body>
        </html>';
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Harmony Community <noreply@harmony-network.org>'
        );
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Send cancellation email
     */
    public static function send_cancellation($registration) {
        $event = get_post($registration->event_id);
        
        $to = $registration->email;
        $subject = sprintf(__('إلغاء التسجيل - %s', 'harmony-events'), $event->post_title);
        
        $is_refunded = ($registration->payment_status === 'refunded');
        
        $message = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; direction: rtl; text-align: right; line-height: 1.8; color: #333; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
                .header { background: #6c757d; color: #ffffff; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .info-box { background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 14px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🔔 تم إلغاء التسجيل</h1>
                </div>
                
                <div class="content">
                    <p>مرحباً <strong>' . esc_html($registration->full_name) . '</strong>،</p>
                    
                    <p>نؤكد لك أنه تم إلغاء تسجيلك في الفعالية التالية:</p>
                    
                    <div class="info-box">
                        <strong>' . esc_html($event->post_title) . '</strong><br>
                        رقم المعاملة: ' . esc_html($registration->transaction_id) . '
                    </div>
                    
                    ' . ($is_refunded ? '
                    <div style="background: #d4edda; padding: 15px; border-radius: 8px; border-right: 4px solid #28a745; margin: 20px 0;">
                        <strong>✓ تم استرداد المبلغ</strong><br>
                        سيتم إرجاع مبلغ ' . number_format($registration->total_amount, 2) . ' ₪ إلى بطاقتك الائتمانية خلال 5-10 أيام عمل.
                    </div>
                    ' : '') . '
                    
                    <p>نتمنى رؤيتك في فعالياتنا القادمة!</p>
                </div>
                
                <div class="footer">
                    <p>مع تحياتنا،<br><strong>فريق هارموني</strong></p>
                </div>
            </div>
        </body>
        </html>';
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Harmony Community <noreply@harmony-network.org>'
        );
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Send waiting list confirmation
     */
    public static function send_waiting_list_confirmation($waiting_id) {
        global $wpdb;
        $tables = Harmony_Events_Database::get_table_names();
        
        $entry = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM {$tables['waiting_list']} WHERE id = %d",
            $waiting_id
        ));
        
        if (!$entry) {
            return false;
        }
        
        $event = get_post($entry->event_id);
        
        $to = $entry->email;
        $subject = sprintf(__('تم إضافتك لقائمة الانتظار - %s', 'harmony-events'), $event->post_title);
        
        $message = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; direction: rtl; text-align: right; line-height: 1.8; color: #333; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
                .header { background: #17a2b8; color: #ffffff; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .info-box { background: #e7f3ff; padding: 20px; border-radius: 10px; margin: 20px 0; border-right: 4px solid #17a2b8; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 14px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>⏳ أنت في قائمة الانتظار</h1>
                </div>
                
                <div class="content">
                    <p>مرحباً <strong>' . esc_html($entry->full_name) . '</strong>،</p>
                    
                    <p>تم إضافتك بنجاح إلى قائمة الانتظار للفعالية التالية:</p>
                    
                    <div class="info-box">
                        <strong style="font-size: 18px;">' . esc_html($event->post_title) . '</strong>
                    </div>
                    
                    <p><strong>ماذا يحدث الآن؟</strong></p>
                    <ul>
                        <li>إذا توفر مكان، سنرسل لك رابط للتسجيل والدفع</li>
                        <li>الدعوة ستكون صالحة لمدة 48 ساعة</li>
                        <li>لا تحتاج للقيام بأي شيء الآن</li>
                    </ul>
                    
                    <p style="color: #666; font-size: 14px;">إذا لم ترغب بالاستمرار في قائمة الانتظار، يمكنك تجاهل هذا الإيميل.</p>
                </div>
                
                <div class="footer">
                    <p>مع تحياتنا،<br><strong>فريق هارموني</strong></p>
                </div>
            </div>
        </body>
        </html>';
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Harmony Community <noreply@harmony-network.org>'
        );
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Send waiting list invite
     */
    public static function send_waiting_list_invite($entry) {
        $event = get_post($entry->event_id);
        $event_data = Harmony_Events_Post_Types::get_event_data($entry->event_id);
        
        // Generate registration URL with token
        $registration_url = add_query_arg(array(
            'invite' => $entry->invite_token,
        ), get_permalink($entry->event_id));
        
        $to = $entry->email;
        $subject = sprintf(__('🎉 مكان متاح لك! - %s', 'harmony-events'), $event->post_title);
        
        $expires_date = date_i18n('l، j F Y - g:i A', strtotime($entry->invite_expires_at));
        
        $message = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; direction: rtl; text-align: right; line-height: 1.8; color: #333; }
                .container { max-width: 600px; margin: 20px auto; background: #ffffff; border-radius: 15px; overflow: hidden; box-shadow: 0 4px 15px rgba(0,0,0,0.1); }
                .header { background: linear-gradient(135deg, #28a745 0%, #20c997 100%); color: #ffffff; padding: 30px; text-align: center; }
                .content { padding: 30px; }
                .cta-button { display: inline-block; background: #016D47; color: #ffffff; padding: 15px 40px; text-decoration: none; border-radius: 25px; font-weight: bold; font-size: 18px; margin: 20px 0; }
                .warning-box { background: #fff3cd; padding: 15px; border-radius: 8px; border-right: 4px solid #ffc107; margin: 20px 0; }
                .footer { background: #f8f9fa; padding: 20px; text-align: center; font-size: 14px; color: #666; }
            </style>
        </head>
        <body>
            <div class="container">
                <div class="header">
                    <h1>🎉 أخبار رائعة!</h1>
                    <p>مكان متاح لك الآن</p>
                </div>
                
                <div class="content">
                    <p>مرحباً <strong>' . esc_html($entry->full_name) . '</strong>،</p>
                    
                    <p>يسعدنا إعلامك أن مكاناً أصبح متاحاً في الفعالية التي كنت تنتظرها:</p>
                    
                    <div style="background: #e8f5e9; padding: 20px; border-radius: 10px; margin: 20px 0; text-align: center;">
                        <h2 style="margin: 0 0 10px; color: #016D47;">' . esc_html($event->post_title) . '</h2>
                        <p style="margin: 0; color: #666;">' . esc_html($event_data['location']) . '</p>
                    </div>
                    
                    <p style="text-align: center;">
                        <a href="' . esc_url($registration_url) . '" class="cta-button">
                            سجّل الآن 🚀
                        </a>
                    </p>
                    
                    <div class="warning-box">
                        <strong>⚠️ مهم جداً:</strong><br>
                        هذه الدعوة صالحة حتى: <strong>' . $expires_date . '</strong><br>
                        بعد انتهاء المهلة، سيتم إلغاء حجزك وتقديم المكان للشخص التالي في القائمة.
                    </div>
                    
                    <p>إذا لم تعد ترغب بالتسجيل، لا تحتاج للقيام بأي شيء.</p>
                </div>
                
                <div class="footer">
                    <p>مع تحياتنا،<br><strong>فريق هارموني</strong></p>
                </div>
            </div>
        </body>
        </html>';
        
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: Harmony Community <noreply@harmony-network.org>'
        );
        
        return wp_mail($to, $subject, $message, $headers);
    }
    
    /**
     * Send custom email
     */
    public static function send_custom($to, $subject, $message, $from_name = 'Harmony Community') {
        $headers = array(
            'Content-Type: text/html; charset=UTF-8',
            'From: ' . $from_name . ' <noreply@harmony-network.org>'
        );
        
        $full_message = '
        <!DOCTYPE html>
        <html dir="rtl" lang="ar">
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; direction: rtl; text-align: right; line-height: 1.8; color: #333; }
            </style>
        </head>
        <body>' . $message . '</body>
        </html>';
        
        return wp_mail($to, $subject, $full_message, $headers);
    }
}
