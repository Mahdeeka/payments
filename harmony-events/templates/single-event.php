<?php
/**
 * Single Event Template
 * 
 * @var array $event_data Event data array
 */

if (!defined('ABSPATH')) {
    exit;
}

// Check for invite token
$invite_token = isset($_GET['invite']) ? sanitize_text_field($_GET['invite']) : '';
$invite_entry = null;

if ($invite_token) {
    $invite_entry = Harmony_Events_Waiting_List::validate_invite($invite_token);
    if (is_wp_error($invite_entry)) {
        $invite_entry = null;
    }
}

// Format date
$event_date_formatted = '';
$event_time_formatted = '';
if ($event_data['date']) {
    $timestamp = strtotime($event_data['date'] . ' ' . $event_data['time']);
    $event_date_formatted = date_i18n('l، j F Y', $timestamp);
    $event_time_formatted = $event_data['time'] ? date('g:i A', $timestamp) : '';
}

// Status checks
$is_full = $event_data['is_full'];
$has_passed = $event_data['has_passed'];
$has_waiting_list = $event_data['enable_waiting_list'];
$show_form = !$has_passed && (!$is_full || $invite_entry);
?>

<div class="harmony-event-single" id="harmony-event-<?php echo $event_data['id']; ?>" data-event-id="<?php echo $event_data['id']; ?>">
    
    <!-- Event Header -->
    <div class="harmony-event-header">
        <?php if ($event_data['image']): ?>
            <div class="harmony-event-image">
                <img src="<?php echo esc_url($event_data['image']); ?>" alt="<?php echo esc_attr($event_data['title']); ?>">
                
                <?php if ($has_passed): ?>
                    <div class="harmony-event-badge badge-ended">انتهت</div>
                <?php elseif ($is_full && !$has_waiting_list): ?>
                    <div class="harmony-event-badge badge-full">اكتمل العدد</div>
                <?php elseif ($is_full && $has_waiting_list): ?>
                    <div class="harmony-event-badge badge-waiting">قائمة انتظار</div>
                <?php endif; ?>
            </div>
        <?php endif; ?>
        
        <div class="harmony-event-meta">
            <?php if ($event_date_formatted): ?>
                <div class="harmony-meta-item">
                    <span class="harmony-meta-icon">📅</span>
                    <span><?php echo esc_html($event_date_formatted); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($event_time_formatted): ?>
                <div class="harmony-meta-item">
                    <span class="harmony-meta-icon">🕐</span>
                    <span><?php echo esc_html($event_time_formatted); ?></span>
                </div>
            <?php endif; ?>
            
            <?php if ($event_data['location']): ?>
                <div class="harmony-meta-item">
                    <span class="harmony-meta-icon">📍</span>
                    <?php if ($event_data['location_url']): ?>
                        <a href="<?php echo esc_url($event_data['location_url']); ?>" target="_blank">
                            <?php echo esc_html($event_data['location']); ?>
                        </a>
                    <?php else: ?>
                        <span><?php echo esc_html($event_data['location']); ?></span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            
            <?php if ($event_data['capacity'] > 0 && !$has_passed): ?>
                <div class="harmony-meta-item">
                    <span class="harmony-meta-icon">👥</span>
                    <span>
                        <?php if ($is_full): ?>
                            <strong style="color: #dc3545;">اكتمل العدد</strong>
                        <?php else: ?>
                            <?php echo $event_data['remaining']; ?> <?php _e('مكان متبقي', 'harmony-events'); ?>
                        <?php endif; ?>
                    </span>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Event Content -->
    <?php if ($event_data['content']): ?>
        <div class="harmony-event-content">
            <?php echo wpautop($event_data['content']); ?>
        </div>
    <?php endif; ?>
    
    <!-- Registration Section -->
    <?php if ($show_form): ?>
        <div class="harmony-registration-section" id="registration-section">
            
            <!-- Step 1: Phone Input -->
            <div class="harmony-step" id="step-phone">
                <div class="harmony-step-header">
                    <h3>📱 <?php _e('أدخل رقم هاتفك للتسجيل', 'harmony-events'); ?></h3>
                    <p class="harmony-step-desc"><?php _e('يمكنك إدخال الرقم بأي صيغة', 'harmony-events'); ?></p>
                </div>
                
                <div class="harmony-phone-input-wrapper">
                    <input type="tel" 
                           id="harmony-phone-input" 
                           class="harmony-phone-input" 
                           placeholder="0509000674"
                           autocomplete="tel"
                           dir="ltr">
                    <button type="button" id="harmony-check-phone" class="harmony-btn harmony-btn-primary">
                        <?php _e('تحقق', 'harmony-events'); ?>
                    </button>
                </div>
                
                <div class="harmony-phone-formats">
                    <small>
                        <?php _e('أمثلة:', 'harmony-events'); ?>
                        <code>0509000674</code>
                        <code>+972509000674</code>
                        <code>509000674</code>
                    </small>
                </div>
            </div>
            
            <!-- Step 2: User Form -->
            <div class="harmony-step" id="step-form" style="display: none;">
                <div class="harmony-step-header">
                    <h3 id="form-greeting"></h3>
                </div>
                
                <form id="harmony-registration-form" class="harmony-form">
                    <input type="hidden" name="event_id" value="<?php echo $event_data['id']; ?>">
                    <input type="hidden" name="interested_id" id="interested_id" value="">
                    <input type="hidden" name="is_from_interested" id="is_from_interested" value="0">
                    <?php if ($invite_entry): ?>
                        <input type="hidden" name="invite_token" value="<?php echo esc_attr($invite_token); ?>">
                    <?php endif; ?>
                    
                    <div class="harmony-form-row">
                        <div class="harmony-form-group">
                            <label for="full_name"><?php _e('الاسم الكامل', 'harmony-events'); ?> *</label>
                            <input type="text" name="full_name" id="full_name" required>
                        </div>
                        
                        <div class="harmony-form-group">
                            <label for="email"><?php _e('البريد الإلكتروني', 'harmony-events'); ?> *</label>
                            <input type="email" name="email" id="email" required dir="ltr">
                        </div>
                    </div>
                    
                    <div class="harmony-form-row">
                        <div class="harmony-form-group">
                            <label for="phone"><?php _e('رقم الهاتف', 'harmony-events'); ?> *</label>
                            <input type="tel" name="phone" id="phone" required dir="ltr">
                        </div>
                        
                        <div class="harmony-form-group">
                            <label for="gender"><?php _e('الجنس', 'harmony-events'); ?> *</label>
                            <select name="gender" id="gender" required>
                                <option value=""><?php _e('اختر...', 'harmony-events'); ?></option>
                                <option value="male"><?php _e('ذكر', 'harmony-events'); ?></option>
                                <option value="female"><?php _e('أنثى', 'harmony-events'); ?></option>
                            </select>
                        </div>
                    </div>
                    
                    <?php if ($event_data['enable_ticket_types'] && !empty($event_data['ticket_types'])): ?>
                        <div class="harmony-form-group">
                            <label><?php _e('نوع التذكرة', 'harmony-events'); ?> *</label>
                            <div class="harmony-ticket-types">
                                <?php foreach ($event_data['ticket_types'] as $index => $ticket): ?>
                                    <?php 
                                    $is_available = $ticket->remaining < 0 || $ticket->remaining > 0;
                                    ?>
                                    <label class="harmony-ticket-option <?php echo !$is_available ? 'disabled' : ''; ?>">
                                        <input type="radio" 
                                               name="ticket_type_id" 
                                               value="<?php echo $ticket->id; ?>"
                                               data-price="<?php echo $ticket->price; ?>"
                                               <?php echo $index === 0 && $is_available ? 'checked' : ''; ?>
                                               <?php echo !$is_available ? 'disabled' : ''; ?>>
                                        <span class="harmony-ticket-name"><?php echo esc_html($ticket->name); ?></span>
                                        <span class="harmony-ticket-price"><?php echo number_format($ticket->price, 0); ?> ₪</span>
                                        <?php if (!$is_available): ?>
                                            <span class="harmony-ticket-soldout"><?php _e('نفذت', 'harmony-events'); ?></span>
                                        <?php endif; ?>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <?php if ($event_data['allow_multiple']): ?>
                        <div class="harmony-form-group">
                            <label for="quantity"><?php _e('عدد التذاكر', 'harmony-events'); ?></label>
                            <select name="quantity" id="quantity">
                                <?php for ($i = 1; $i <= min($event_data['max_per_registration'], $event_data['remaining'] > 0 ? $event_data['remaining'] : 10); $i++): ?>
                                    <option value="<?php echo $i; ?>"><?php echo $i; ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    <?php else: ?>
                        <input type="hidden" name="quantity" value="1">
                    <?php endif; ?>
                    
                    <!-- Coupon Section -->
                    <div class="harmony-coupon-section">
                        <div class="harmony-coupon-toggle">
                            <a href="#" id="toggle-coupon"><?php _e('هل لديك كوبون خصم؟', 'harmony-events'); ?></a>
                        </div>
                        <div class="harmony-coupon-input" id="coupon-input-wrapper" style="display: none;">
                            <input type="text" name="coupon_code" id="coupon_code" placeholder="<?php _e('أدخل كود الكوبون', 'harmony-events'); ?>" dir="ltr">
                            <button type="button" id="apply-coupon" class="harmony-btn harmony-btn-secondary">
                                <?php _e('تطبيق', 'harmony-events'); ?>
                            </button>
                        </div>
                        <div class="harmony-coupon-result" id="coupon-result"></div>
                    </div>
                    
                    <!-- Price Summary -->
                    <div class="harmony-price-summary" id="price-summary">
                        <div class="harmony-price-row">
                            <span><?php _e('السعر:', 'harmony-events'); ?></span>
                            <span id="subtotal-display"><?php echo number_format($event_data['price'], 0); ?> ₪</span>
                        </div>
                        <div class="harmony-price-row harmony-discount-row" id="discount-row" style="display: none;">
                            <span><?php _e('الخصم:', 'harmony-events'); ?></span>
                            <span id="discount-display">-0 ₪</span>
                        </div>
                        <div class="harmony-price-row harmony-total-row">
                            <span><?php _e('الإجمالي:', 'harmony-events'); ?></span>
                            <span id="total-display"><?php echo number_format($event_data['price'], 0); ?> ₪</span>
                        </div>
                    </div>
                    
                    <input type="hidden" name="unit_price" id="unit_price" value="<?php echo $event_data['price']; ?>">
                    <input type="hidden" name="total_amount" id="total_amount" value="<?php echo $event_data['price']; ?>">
                    <input type="hidden" name="discount_amount" id="discount_amount" value="0">
                    
                    <button type="submit" class="harmony-btn harmony-btn-primary harmony-btn-large" id="submit-registration">
                        <?php 
                        if ($event_data['price'] > 0) {
                            echo '💳 ' . __('احجز الآن', 'harmony-events');
                        } else {
                            echo '✓ ' . __('سجّل الآن', 'harmony-events');
                        }
                        ?>
                    </button>
                </form>
            </div>
            
            <!-- Step 3: Payment -->
            <div class="harmony-step" id="step-payment" style="display: none;">
                <div class="harmony-step-header">
                    <h3>💳 <?php _e('إتمام الدفع', 'harmony-events'); ?></h3>
                </div>
                <div class="harmony-payment-wrapper">
                    <iframe id="harmony-payment-iframe" src="" frameborder="0"></iframe>
                </div>
                <div class="harmony-payment-footer">
                    <button type="button" id="cancel-payment" class="harmony-btn harmony-btn-link">
                        <?php _e('إلغاء', 'harmony-events'); ?>
                    </button>
                </div>
            </div>
            
            <!-- Step 4: Success -->
            <div class="harmony-step" id="step-success" style="display: none;">
                <div class="harmony-success-content">
                    <div class="harmony-success-icon">🎉</div>
                    <h2><?php _e('تم التسجيل بنجاح!', 'harmony-events'); ?></h2>
                    <p><?php _e('تم إرسال تأكيد التسجيل والـ QR Code إلى بريدك الإلكتروني', 'harmony-events'); ?></p>
                    <div id="success-details"></div>
                </div>
            </div>
            
        </div>
        
    <?php elseif ($has_passed): ?>
        <div class="harmony-event-notice notice-ended">
            <span class="notice-icon">📅</span>
            <p><?php _e('هذه الفعالية انتهت', 'harmony-events'); ?></p>
        </div>
        
    <?php elseif ($is_full && $has_waiting_list): ?>
        <div class="harmony-waiting-list-section" id="waiting-list-section">
            <div class="harmony-event-notice notice-full">
                <span class="notice-icon">⏳</span>
                <h3><?php _e('اكتمل العدد - سجّل في قائمة الانتظار', 'harmony-events'); ?></h3>
                <p><?php _e('سنتواصل معك إذا توفر مكان', 'harmony-events'); ?></p>
            </div>
            
            <!-- Waiting List Form - Similar to registration form -->
            <div class="harmony-step" id="step-waiting-phone">
                <div class="harmony-phone-input-wrapper">
                    <input type="tel" 
                           id="harmony-waiting-phone" 
                           class="harmony-phone-input" 
                           placeholder="0509000674"
                           dir="ltr">
                    <button type="button" id="harmony-check-waiting-phone" class="harmony-btn harmony-btn-secondary">
                        <?php _e('تحقق', 'harmony-events'); ?>
                    </button>
                </div>
            </div>
            
            <div class="harmony-step" id="step-waiting-form" style="display: none;">
                <form id="harmony-waiting-form" class="harmony-form">
                    <input type="hidden" name="event_id" value="<?php echo $event_data['id']; ?>">
                    <input type="hidden" name="interested_id" id="waiting_interested_id" value="">
                    <input type="hidden" name="is_from_interested" id="waiting_is_from_interested" value="0">
                    
                    <div class="harmony-form-row">
                        <div class="harmony-form-group">
                            <label for="waiting_full_name"><?php _e('الاسم الكامل', 'harmony-events'); ?> *</label>
                            <input type="text" name="full_name" id="waiting_full_name" required>
                        </div>
                        
                        <div class="harmony-form-group">
                            <label for="waiting_email"><?php _e('البريد الإلكتروني', 'harmony-events'); ?> *</label>
                            <input type="email" name="email" id="waiting_email" required dir="ltr">
                        </div>
                    </div>
                    
                    <div class="harmony-form-row">
                        <div class="harmony-form-group">
                            <label for="waiting_phone"><?php _e('رقم الهاتف', 'harmony-events'); ?> *</label>
                            <input type="tel" name="phone" id="waiting_phone" required dir="ltr">
                        </div>
                        
                        <div class="harmony-form-group">
                            <label for="waiting_gender"><?php _e('الجنس', 'harmony-events'); ?> *</label>
                            <select name="gender" id="waiting_gender" required>
                                <option value=""><?php _e('اختر...', 'harmony-events'); ?></option>
                                <option value="male"><?php _e('ذكر', 'harmony-events'); ?></option>
                                <option value="female"><?php _e('أنثى', 'harmony-events'); ?></option>
                            </select>
                        </div>
                    </div>
                    
                    <button type="submit" class="harmony-btn harmony-btn-secondary harmony-btn-large">
                        <?php _e('سجّل في قائمة الانتظار', 'harmony-events'); ?>
                    </button>
                </form>
            </div>
            
            <div class="harmony-step" id="step-waiting-success" style="display: none;">
                <div class="harmony-success-content">
                    <div class="harmony-success-icon">✅</div>
                    <h3><?php _e('تم تسجيلك في قائمة الانتظار', 'harmony-events'); ?></h3>
                    <p><?php _e('سنرسل لك رابط للتسجيل والدفع عند توفر مكان', 'harmony-events'); ?></p>
                </div>
            </div>
        </div>
        
    <?php else: ?>
        <div class="harmony-event-notice notice-full">
            <span class="notice-icon">😔</span>
            <p><?php _e('عذراً، اكتمل عدد المسجلين في هذه الفعالية', 'harmony-events'); ?></p>
        </div>
    <?php endif; ?>
    
</div>

<!-- Floating CTA Button (Mobile) -->
<?php if ($show_form && !$has_passed): ?>
<div class="harmony-floating-cta" id="floating-cta">
    <div class="harmony-floating-price">
        <?php if ($event_data['price'] > 0): ?>
            <span class="price-amount"><?php echo number_format($event_data['price'], 0); ?> ₪</span>
        <?php else: ?>
            <span class="price-free"><?php _e('مجاناً', 'harmony-events'); ?></span>
        <?php endif; ?>
    </div>
    <button type="button" class="harmony-btn harmony-btn-primary" id="scroll-to-register">
        <?php _e('احجز الآن', 'harmony-events'); ?>
    </button>
</div>
<?php endif; ?>

<script>
    var harmonyEventData = <?php echo json_encode(array(
        'id' => $event_data['id'],
        'price' => $event_data['price'],
        'enable_ticket_types' => $event_data['enable_ticket_types'],
        'allow_multiple' => $event_data['allow_multiple'],
        'is_free' => $event_data['price'] <= 0,
    )); ?>;
    
    <?php if ($invite_entry): ?>
    // Pre-fill form with invite data
    jQuery(document).ready(function($) {
        $('#step-phone').hide();
        $('#step-form').show();
        $('#form-greeting').html('مرحباً <?php echo esc_js($invite_entry->full_name); ?>! 👋');
        $('#full_name').val('<?php echo esc_js($invite_entry->full_name); ?>');
        $('#email').val('<?php echo esc_js($invite_entry->email); ?>');
        $('#phone').val('<?php echo esc_js($invite_entry->phone); ?>');
        $('#gender').val('<?php echo esc_js($invite_entry->gender); ?>');
        $('#interested_id').val('<?php echo intval($invite_entry->interested_id); ?>');
        $('#is_from_interested').val('<?php echo $invite_entry->is_from_interested ? '1' : '0'; ?>');
    });
    <?php endif; ?>
</script>
